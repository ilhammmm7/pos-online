<?php
// create_missing_tables.php
include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h3>Membuat Tabel yang Missing</h3>";

try {
    // Buat tabel tenant_registrations jika belum ada
    $sql = "
    CREATE TABLE IF NOT EXISTS tenant_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        company_name VARCHAR(255) NOT NULL,
        owner_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        address TEXT NOT NULL,
        username VARCHAR(100) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        verification_code VARCHAR(10) NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        approved_by INT NULL,
        approved_at TIMESTAMP NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $db->exec($sql);
    echo "<p style='color: green'>✓ Tabel tenant_registrations berhasil dibuat</p>";
    
    // Tampilkan data yang ada di tenant_registrations
    $stmt = $db->query("SELECT * FROM tenant_registrations");
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Data Registrasi yang Ada:</h4>";
    if (count($registrations) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Company Name</th><th>Owner</th><th>Email</th><th>Status</th><th>Created At</th></tr>";
        foreach ($registrations as $reg) {
            echo "<tr>";
            echo "<td>{$reg['id']}</td>";
            echo "<td>{$reg['company_name']}</td>";
            echo "<td>{$reg['owner_name']}</td>";
            echo "<td>{$reg['email']}</td>";
            echo "<td>{$reg['status']}</td>";
            echo "<td>{$reg['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Tidak ada data registrasi.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='modules/admin/tenants.php'>Pergi ke Halaman Kelola Cabang</a></p>";
?>