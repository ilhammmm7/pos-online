<?php
// setup.php - Setup Initial Database

include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Setup Database POS Online</h2>";
echo "<hr>";

try {
    $db->beginTransaction();
    
    // 1. Tenant Utama
    echo "<h3>1. Setup Tenant Utama</h3>";
    $query = "SELECT id, is_active FROM tenants WHERE name = 'Cabang Utama'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($tenant) {
        $tenant_id = $tenant['id'];
        
        if (!$tenant['is_active']) {
            $query = "UPDATE tenants SET is_active = 1 WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$tenant_id]);
            echo "✓ Tenant sudah ada, status diubah menjadi aktif<br>";
        } else {
            echo "✓ Tenant sudah ada dan aktif (ID: $tenant_id)<br>";
        }
    } else {
        $tenant_settings = json_encode([
            'receipt_header' => 'TOKO ABC UTAMA',
            'receipt_footer' => 'Terima kasih atas kunjungan Anda',
            'tax_enabled' => false,
            'tax_rate' => 0
        ]);
        
        $query = "INSERT INTO tenants (name, address, phone, email, settings, is_active) 
                  VALUES (?, ?, ?, ?, ?, 1)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            'Cabang Utama', 
            'Jl. Contoh No. 123, Jakarta', 
            '021-123456', 
            'admin@posonline.com', 
            $tenant_settings
        ]);
        $tenant_id = $db->lastInsertId();
        echo "✓ Tenant berhasil dibuat (ID: $tenant_id)<br>";
    }

    // 2. User Admin Global
    echo "<h3>2. Setup User Admin</h3>";
    $query = "SELECT id FROM users WHERE username = 'admin' AND role = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    if ($admin) {
        $query = "UPDATE users SET password = ?, is_active = 1 WHERE username = 'admin' AND role = 'admin'";
        $stmt = $db->prepare($query);
        $stmt->execute([$hashed_password]);
        echo "✓ User admin sudah ada, password diupdate<br>";
    } else {
        $query = "INSERT INTO users (tenant_id, username, password, name, role, is_active) 
                  VALUES (NULL, 'admin', ?, 'Administrator Global', 'admin', 1)";
        $stmt = $db->prepare($query);
        $stmt->execute([$hashed_password]);
        echo "✓ User admin berhasil dibuat<br>";
        echo "  Username: <strong>admin</strong><br>";
        echo "  Password: <strong>admin123</strong><br>";
    }

    // 3. User Manager untuk Cabang Utama
    echo "<h3>3. Setup User Manager Cabang Utama</h3>";
    $query = "SELECT id FROM users WHERE username = 'manager' AND tenant_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$tenant_id]);
    $manager = $stmt->fetch(PDO::FETCH_ASSOC);

    $manager_password = password_hash('manager123', PASSWORD_DEFAULT);
    
    if ($manager) {
        echo "✓ User manager sudah ada<br>";
    } else {
        $query = "INSERT INTO users (tenant_id, username, password, name, role, is_active) 
                  VALUES (?, 'manager', ?, 'Manager Cabang Utama', 'manager', 1)";
        $stmt = $db->prepare($query);
        $stmt->execute([$tenant_id, $manager_password]);
        echo "✓ User manager berhasil dibuat<br>";
        echo "  Username: <strong>manager</strong><br>";
        echo "  Password: <strong>manager123</strong><br>";
    }

    // 4. Categories
    echo "<h3>4. Setup Kategori</h3>";
    $default_categories = [
        ['Elektronik', 'Produk elektronik dan gadget'],
        ['Pakaian', 'Pakaian pria, wanita, dan anak'],
        ['Makanan & Minuman', 'Makanan dan minuman'],
        ['Aksesoris', 'Aksesoris dan perlengkapan'],
        ['Lainnya', 'Kategori lainnya']
    ];
    
    foreach ($default_categories as $cat) {
        $query = "SELECT id FROM categories WHERE name = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$cat[0], $tenant_id]);
        
        if (!$stmt->fetch()) {
            $query = "INSERT INTO categories (tenant_id, name, description) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([$tenant_id, $cat[0], $cat[1]]);
            echo "✓ Kategori '{$cat[0]}' dibuat<br>";
        }
    }

    // 5. Suppliers
    echo "<h3>5. Setup Supplier</h3>";
    $default_suppliers = [
        ['PT. Supplier A', 'Budi', '021-111111', 'Jakarta'],
        ['PT. Supplier B', 'Andi', '021-222222', 'Bandung']
    ];
    
    foreach ($default_suppliers as $sup) {
        $query = "SELECT id FROM suppliers WHERE name = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$sup[0], $tenant_id]);
        
        if (!$stmt->fetch()) {
            $query = "INSERT INTO suppliers (tenant_id, name, contact_person, phone, address) VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([$tenant_id, $sup[0], $sup[1], $sup[2], $sup[3]]);
            echo "✓ Supplier '{$sup[0]}' dibuat<br>";
        }
    }

    // 6. Sample Products
    echo "<h3>6. Setup Produk Sample</h3>";
    $query = "SELECT id FROM categories WHERE tenant_id = ? LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$tenant_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($category) {
        $sample_products = [
            ['Produk A', '1001', 50000, 40000, 100, 10],
            ['Produk B', '1002', 75000, 60000, 50, 5],
            ['Produk C', '1003', 100000, 80000, 75, 10]
        ];
        
        foreach ($sample_products as $prod) {
            $query = "SELECT id FROM products WHERE barcode = ? AND tenant_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$prod[1], $tenant_id]);
            
            if (!$stmt->fetch()) {
                $query = "INSERT INTO products (tenant_id, category_id, name, barcode, price, cost_price, stock, min_stock) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([$tenant_id, $category['id'], $prod[0], $prod[1], $prod[2], $prod[3], $prod[4], $prod[5]]);
                echo "✓ Produk '{$prod[0]}' dibuat<br>";
            }
        }
    }

    $db->commit();
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✓ Setup Berhasil!</h3>";
    echo "<p>Silakan login dengan kredensial berikut:</p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> username: admin, password: admin123</li>";
    echo "<li><strong>Manager:</strong> username: manager, password: manager123</li>";
    echo "</ul>";
    echo "<p><a href='modules/login/'>Login Sekarang</a></p>";

} catch (Exception $e) {
    $db->rollBack();
    echo "<h3 style='color: red;'>✗ Setup Gagal!</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>