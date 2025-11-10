<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get category data
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Kategori tidak ditemukan!";
    header("Location: index.php");
    exit();
}

$query = "SELECT * FROM categories WHERE id = ? AND tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_GET['id'], $_SESSION['tenant_id']]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    $_SESSION['error'] = "Kategori tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get product count for this category
$query_count = "SELECT COUNT(*) as product_count FROM products WHERE category_id = ? AND tenant_id = ?";
$stmt_count = $db->prepare($query_count);
$stmt_count->execute([$category['id'], $_SESSION['tenant_id']]);
$product_count = $stmt_count->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if ($_POST) {
    try {
        $name = $_POST['name'];
        $description = $_POST['description'];

        // Check if category name already exists (excluding current category)
        $query_check = "SELECT id FROM categories WHERE name = ? AND id != ? AND tenant_id = ?";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->execute([$name, $category['id'], $_SESSION['tenant_id']]);
        if ($stmt_check->fetch()) {
            throw new Exception("Nama kategori sudah digunakan!");
        }

        $query = "UPDATE categories SET name = ?, description = ? WHERE id = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$name, $description, $category['id'], $_SESSION['tenant_id']]);

        $_SESSION['success'] = "Kategori berhasil diperbarui!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Edit Kategori</h1>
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

                <form method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Kategori *</label>
                        <input type="text" class="form-control" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($category['name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update Kategori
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
                <h6 class="card-title mb-0"><i class="fas fa-info-circle me-1"></i>Informasi Kategori</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Dibuat:</small><br>
                    <strong><?php echo date('d/m/Y H:i', strtotime($category['created_at'])); ?></strong>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Jumlah Produk:</small><br>
                    <span class="badge bg-primary fs-6"><?php echo $product_count['product_count']; ?> produk</span>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Status:</small><br>
                    <?php if ($product_count['product_count'] > 0): ?>
                        <span class="badge bg-success">Aktif</span>
                        <small class="text-muted d-block mt-1">Kategori ini sedang digunakan</small>
                    <?php else: ?>
                        <span class="badge bg-secondary">Tidak digunakan</span>
                        <small class="text-muted d-block mt-1">Belum ada produk dalam kategori ini</small>
                    <?php endif; ?>
                </div>
                
                <?php if ($product_count['product_count'] > 0): ?>
                <div class="alert alert-info">
                    <small>
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Perhatian:</strong> Perubahan pada kategori ini akan mempengaruhi 
                        <?php echo $product_count['product_count']; ?> produk yang terkait.
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body text-center">
                <a href="index.php" class="btn btn-outline-primary w-100 mb-2">
                    <i class="fas fa-list me-1"></i>Lihat Semua Kategori
                </a>
                <?php if ($product_count['product_count'] == 0): ?>
                <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="fas fa-trash me-1"></i>Hapus Kategori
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
                <p>Apakah Anda yakin ingin menghapus kategori <strong>"<?php echo htmlspecialchars($category['name']); ?>"</strong>?</p>
                <p class="text-danger">Data yang dihapus tidak dapat dikembalikan!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a href="index.php?delete_id=<?php echo $category['id']; ?>" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include_once '../../includes/footer.php'; ?>