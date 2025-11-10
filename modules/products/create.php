<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get categories and suppliers for dropdown
$query_categories = "SELECT * FROM categories WHERE tenant_id = ? ORDER BY name";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute([$_SESSION['tenant_id']]);
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

$query_suppliers = "SELECT * FROM suppliers WHERE tenant_id = ? ORDER BY name";
$stmt_suppliers = $db->prepare($query_suppliers);
$stmt_suppliers->execute([$_SESSION['tenant_id']]);
$suppliers = $stmt_suppliers->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_POST) {
    try {
        $name = $_POST['name'];
        $barcode = $_POST['barcode'];
        $category_id = $_POST['category_id'] ?: NULL;
        $supplier_id = $_POST['supplier_id'] ?: NULL;
        $price = $_POST['price'];
        $cost_price = $_POST['cost_price'];
        $stock = $_POST['stock'];
        $min_stock = $_POST['min_stock'];

        // Check if barcode already exists
        if (!empty($barcode)) {
            $query_check = "SELECT id FROM products WHERE barcode = ? AND tenant_id = ?";
            $stmt_check = $db->prepare($query_check);
            $stmt_check->execute([$barcode, $_SESSION['tenant_id']]);
            if ($stmt_check->fetch()) {
                throw new Exception("Barcode sudah digunakan oleh produk lain!");
            }
        }

        $query = "INSERT INTO products 
                  (tenant_id, name, barcode, category_id, supplier_id, price, cost_price, stock, min_stock) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $_SESSION['tenant_id'],
            $name,
            $barcode,
            $category_id,
            $supplier_id,
            $price,
            $cost_price,
            $stock,
            $min_stock
        ]);

        $_SESSION['success'] = "Produk berhasil ditambahkan!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tambah Produk Baru</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Produk *</label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="barcode" class="form-label">Barcode</label>
                            <input type="text" class="form-control" id="barcode" name="barcode"
                                   value="<?php echo isset($_POST['barcode']) ? htmlspecialchars($_POST['barcode']) : ''; ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Pilih Kategori</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="supplier_id" class="form-label">Supplier</label>
                            <select class="form-select" id="supplier_id" name="supplier_id">
                                <option value="">Pilih Supplier</option>
                                <?php foreach($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['id']; ?>"
                                        <?php echo (isset($_POST['supplier_id']) && $_POST['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supplier['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="price" class="form-label">Harga Jual *</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="price" name="price" min="0" step="100" required
                                       value="<?php echo isset($_POST['price']) ? $_POST['price'] : '0'; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="cost_price" class="form-label">Harga Beli</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="cost_price" name="cost_price" min="0" step="100"
                                       value="<?php echo isset($_POST['cost_price']) ? $_POST['cost_price'] : '0'; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <label for="stock" class="form-label">Stok Awal</label>
                            <input type="number" class="form-control" id="stock" name="stock" min="0" 
                                   value="<?php echo isset($_POST['stock']) ? $_POST['stock'] : '0'; ?>">
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <label for="min_stock" class="form-label">Min Stok</label>
                            <input type="number" class="form-control" id="min_stock" name="min_stock" min="0" 
                                   value="<?php echo isset($_POST['min_stock']) ? $_POST['min_stock'] : '0'; ?>">
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Simpan Produk
                        </button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-info-circle me-1"></i>Informasi</h6>
            </div>
            <div class="card-body">
                <small class="text-muted">
                    <p><strong>Tips:</strong></p>
                    <ul class="ps-3">
                        <li>Isi barcode untuk memudahkan scanning</li>
                        <li>Harga beli digunakan untuk menghitung profit</li>
                        <li>Min stok untuk peringatan stok menipis</li>
                        <li>Field bertanda * wajib diisi</li>
                    </ul>
                </small>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>