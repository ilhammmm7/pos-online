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

// Handle form submission
if ($_POST) {
    try {
        $adjustment_type = $_POST['adjustment_type']; // 'add' or 'set'
        $quantity = $_POST['quantity'];
        $notes = $_POST['notes'];

        if ($adjustment_type == 'add') {
            $new_stock = $product['stock'] + $quantity;
        } else {
            $new_stock = $quantity;
        }

        if ($new_stock < 0) {
            throw new Exception("Stok tidak boleh kurang dari 0!");
        }

        $query = "UPDATE products SET stock = ? WHERE id = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$new_stock, $product['id'], $_SESSION['tenant_id']]);

        // Log stock adjustment (you can create a stock_logs table for this)
        // For now, we'll just show success message

        $_SESSION['success'] = "Stok berhasil diupdate! Stok baru: " . $new_stock . " unit";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Update Stok Produk</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="alert alert-info mb-4">
                    <h6 class="alert-heading">Info Produk</h6>
                    <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                    <small>Stok Saat Ini: <span class="badge bg-primary"><?php echo $product['stock']; ?> unit</span></small><br>
                    <small>Min Stok: <?php echo $product['min_stock']; ?> unit</small>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Tipe Penyesuaian</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="adjustment_type" id="add" value="add" checked>
                                <label class="form-check-label" for="add">Tambah/Kurangi Stok</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="adjustment_type" id="set" value="set">
                                <label class="form-check-label" for="set">Set Stok Manual</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="quantity" class="form-label">Jumlah</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" required min="0">
                        <div class="form-text">
                            <span id="quantityHelp">
                                Untuk tambah stok: masukkan angka positif<br>
                                Untuk kurangi stok: masukkan angka negatif (contoh: -5)
                            </span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Keterangan (Opsional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Contoh: Restock dari supplier, Koreksi stok, dll..."></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-save me-1"></i>Update Stok
                        </button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-history me-1"></i>Riwayat Stok</h6>
            </div>
            <div class="card-body">
                <div class="text-center text-muted py-4">
                    <i class="fas fa-clock fa-2x mb-3"></i><br>
                    Fitur riwayat stok akan datang<br>
                    <small>Dalam pengembangan</small>
                </div>
                <!-- 
                TODO: Implement stock history log
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>Stok Akhir</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>01/12/2023 10:30</td>
                                <td><span class="badge bg-success">Tambah</span></td>
                                <td>+50</td>
                                <td>150</td>
                                <td>Restock dari supplier</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                -->
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const adjustmentTypeRadios = document.querySelectorAll('input[name="adjustment_type"]');
    const quantityHelp = document.getElementById('quantityHelp');
    
    function updateQuantityHelp() {
        const selectedType = document.querySelector('input[name="adjustment_type"]:checked').value;
        
        if (selectedType === 'add') {
            quantityHelp.innerHTML = 'Untuk tambah stok: masukkan angka positif<br>Untuk kurangi stok: masukkan angka negatif (contoh: -5)';
        } else {
            quantityHelp.innerHTML = 'Masukkan jumlah stok yang diinginkan<br>Stok saat ini akan diganti dengan nilai ini';
        }
    }
    
    adjustmentTypeRadios.forEach(radio => {
        radio.addEventListener('change', updateQuantityHelp);
    });
    
    // Initial update
    updateQuantityHelp();
});
</script>

<?php include_once '../../includes/footer.php'; ?>