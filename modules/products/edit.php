<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get product data
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Produk tidak ditemukan!";
    header("Location: index.php");
    exit();
}

$query = "SELECT * FROM products WHERE id = ? AND tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_GET['id'], $_SESSION['tenant_id']]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['error'] = "Produk tidak ditemukan!";
    header("Location: index.php");
    exit();
}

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
        $min_stock = $_POST['min_stock'];

        // Check if barcode already exists (excluding current product)
        if (!empty($barcode)) {
            $query_check = "SELECT id FROM products WHERE barcode = ? AND id != ? AND tenant_id = ?";
            $stmt_check = $db->prepare($query_check);
            $stmt_check->execute([$barcode, $product['id'], $_SESSION['tenant_id']]);
            if ($stmt_check->fetch()) {
                throw new Exception("Barcode sudah digunakan oleh produk lain!");
            }
        }

        $query = "UPDATE products SET 
                  name = ?, barcode = ?, category_id = ?, supplier_id = ?, 
                  price = ?, cost_price = ?, min_stock = ? 
                  WHERE id = ? AND tenant_id = ?";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $name,
            $barcode,
            $category_id,
            $supplier_id,
            $price,
            $cost_price,
            $min_stock,
            $product['id'],
            $_SESSION['tenant_id']
        ]);

        $_SESSION['success'] = "Produk berhasil diperbarui!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Edit Produk</h1>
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
                                   value="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="barcode" class="form-label">Barcode</label>
                            <input type="text" class="form-control" id="barcode" name="barcode"
                                   value="<?php echo htmlspecialchars($product['barcode'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Pilih Kategori</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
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
                                        <?php echo ($product['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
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
                                       value="<?php echo $product['price']; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="cost_price" class="form-label">Harga Beli</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="cost_price" name="cost_price" min="0" step="100"
                                       value="<?php echo $product['cost_price']; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="min_stock" class="form-label">Min Stok</label>
                            <input type="number" class="form-control" id="min_stock" name="min_stock" min="0" 
                                   value="<?php echo $product['min_stock']; ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="alert alert-info">
                            <strong>Stok Saat Ini:</strong> <?php echo $product['stock']; ?> unit
                            <br><small class="text-muted">Untuk update stok, gunakan menu Update Stok</small>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update Produk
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
                <h6 class="card-title mb-0"><i class="fas fa-box me-1"></i>Info Produk</h6>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <small class="text-muted">Dibuat:</small><br>
                    <strong><?php echo date('d/m/Y H:i', strtotime($product['created_at'])); ?></strong>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Stok Saat Ini:</small><br>
                    <span class="badge <?php echo $product['stock'] <= $product['min_stock'] ? 'bg-warning' : 'bg-success'; ?> fs-6">
                        <?php echo $product['stock']; ?> unit
                    </span>
                </div>
                <div>
                    <small class="text-muted">Status:</small><br>
                    <?php if ($product['stock'] == 0): ?>
                        <span class="badge bg-danger">Stok Habis</span>
                    <?php elseif ($product['stock'] <= $product['min_stock']): ?>
                        <span class="badge bg-warning">Stok Menipis</span>
                    <?php else: ?>
                        <span class="badge bg-success">Stok Tersedia</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-body text-center">
                <a href="stock_update.php?id=<?php echo $product['id']; ?>" class="btn btn-warning w-100 mb-2">
                    <i class="fas fa-boxes me-1"></i>Update Stok
                </a>
                <a href="index.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-list me-1"></i>Daftar Produk
                </a>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>