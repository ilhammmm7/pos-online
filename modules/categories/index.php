<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Handle delete category
if (isset($_GET['delete_id'])) {
    // Check if category is used by any products
    $check_query = "SELECT COUNT(*) as product_count FROM products WHERE category_id = ? AND tenant_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']]);
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['product_count'] > 0) {
        $_SESSION['error'] = "Kategori tidak dapat dihapus karena masih digunakan oleh produk!";
    } else {
        $query = "DELETE FROM categories WHERE id = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']])) {
            $_SESSION['success'] = "Kategori berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Kategori gagal dihapus!";
        }
    }
    header("Location: index.php");
    exit();
}

// Get all categories
$query = "SELECT * FROM categories WHERE tenant_id = ? ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product count for each category
$category_stats = [];
foreach ($categories as $category) {
    $query_count = "SELECT COUNT(*) as product_count FROM products WHERE category_id = ? AND tenant_id = ?";
    $stmt_count = $db->prepare($query_count);
    $stmt_count->execute([$category['id'], $_SESSION['tenant_id']]);
    $count = $stmt_count->fetch(PDO::FETCH_ASSOC);
    $category_stats[$category['id']] = $count['product_count'];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Kategori</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Tambah Kategori
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <?php foreach($categories as $category): ?>
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                <p class="card-text text-muted">
                    <?php echo !empty($category['description']) ? htmlspecialchars($category['description']) : 'Tidak ada deskripsi'; ?>
                </p>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-primary">
                        <?php echo $category_stats[$category['id']]; ?> Produk
                    </span>
                    <small class="text-muted">
                        <?php echo date('d/m/Y', strtotime($category['created_at'])); ?>
                    </small>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <div class="btn-group w-100">
                    <a href="edit.php?id=<?php echo $category['id']; ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-edit me-1"></i>Edit
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $category['id']; ?>">
                        <i class="fas fa-trash me-1"></i>Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div class="modal fade" id="deleteModal<?php echo $category['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Konfirmasi Hapus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menghapus kategori <strong>"<?php echo htmlspecialchars($category['name']); ?>"</strong>?</p>
                        
                        <?php if ($category_stats[$category['id']] > 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Kategori ini digunakan oleh <strong><?php echo $category_stats[$category['id']]; ?> produk</strong>.
                            Penghapusan tidak diperbolehkan selama masih ada produk yang menggunakan kategori ini.
                        </div>
                        <?php else: ?>
                        <p class="text-danger">Data yang dihapus tidak dapat dikembalikan!</p>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <?php if ($category_stats[$category['id']] == 0): ?>
                        <a href="index.php?delete_id=<?php echo $category['id']; ?>" class="btn btn-danger">Hapus</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (count($categories) == 0): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-tags fa-4x mb-3"></i>
                <h5>Belum ada kategori</h5>
                <p>Mulai dengan membuat kategori pertama Anda</p>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Tambah Kategori Pertama
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include_once '../../includes/footer.php'; ?>