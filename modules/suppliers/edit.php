<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get supplier data
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Supplier tidak ditemukan!";
    header("Location: index.php");
    exit();
}

$query = "SELECT * FROM suppliers WHERE id = ? AND tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_GET['id'], $_SESSION['tenant_id']]);
$supplier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$supplier) {
    $_SESSION['error'] = "Supplier tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get product count for this supplier
$query_count = "SELECT COUNT(*) as product_count FROM products WHERE supplier_id = ? AND tenant_id = ?";
$stmt_count = $db->prepare($query_count);
$stmt_count->execute([$supplier['id'], $_SESSION['tenant_id']]);
$product_count = $stmt_count->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if ($_POST) {
    try {
        $name = $_POST['name'];
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];

        // Check if supplier name already exists (excluding current supplier)
        $query_check = "SELECT id FROM suppliers WHERE name = ? AND id != ? AND tenant_id = ?";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->execute([$name, $supplier['id'], $_SESSION['tenant_id']]);
        if ($stmt_check->fetch()) {
            throw new Exception("Nama supplier sudah digunakan!");
        }

        $query = "UPDATE suppliers SET name = ?, contact_person = ?, phone = ?, address = ? WHERE id = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$name, $contact_person, $phone, $address, $supplier['id'], $_SESSION['tenant_id']]);

        $_SESSION['success'] = "Supplier berhasil diperbarui!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Edit Supplier</h1>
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
                            <label for="name" class="form-label">Nama Supplier *</label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   value="<?php echo htmlspecialchars($supplier['name']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="contact_person" class="form-label">Kontak Person</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person"
                                   value="<?php echo htmlspecialchars($supplier['contact_person'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Nomor Telepon</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="text" class="form-control" id="phone" name="phone"
                                       value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="4"><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update Supplier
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
                <h6 class="card-title mb-0"><i class="fas fa-info-circle me-1"></i>Informasi Supplier</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Dibuat:</small><br>
                    <strong><?php echo date('d/m/Y H:i', strtotime($supplier['created_at'])); ?></strong>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Jumlah Produk:</small><br>
                    <span class="badge bg-primary fs-6"><?php echo $product_count['product_count']; ?> produk</span>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Status:</small><br>
                    <?php if ($product_count['product_count'] > 0): ?>
                        <span class="badge bg-success">Aktif</span>
                        <small class="text-muted d-block mt-1">Supplier ini sedang digunakan</small>
                    <?php else: ?>
                        <span class="badge bg-secondary">Tidak digunakan</span>
                        <small class="text-muted d-block mt-1">Belum ada produk dari supplier ini</small>
                    <?php endif; ?>
                </div>
                
                <?php if ($product_count['product_count'] > 0): ?>
                <div class="alert alert-info">
                    <small>
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Perhatian:</strong> Perubahan pada supplier ini akan mempengaruhi 
                        <?php echo $product_count['product_count']; ?> produk yang terkait.
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body text-center">
                <a href="index.php" class="btn btn-outline-primary w-100 mb-2">
                    <i class="fas fa-list me-1"></i>Lihat Semua Supplier
                </a>
                <?php if ($product_count['product_count'] == 0): ?>
                <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="fas fa-trash me-1"></i>Hapus Supplier
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<?php if ($product_count['product_count'] == 0): ?>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus supplier <strong>"<?php echo htmlspecialchars($supplier['name']); ?>"</strong>?</p>
                <p class="text-danger">Data yang dihapus tidak dapat dikembalikan!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a href="index.php?delete_id=<?php echo $supplier['id']; ?>" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include_once '../../includes/footer.php'; ?>