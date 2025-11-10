<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Handle delete supplier
if (isset($_GET['delete_id'])) {
    // Check if supplier is used by any products
    $check_query = "SELECT COUNT(*) as product_count FROM products WHERE supplier_id = ? AND tenant_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']]);
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['product_count'] > 0) {
        $_SESSION['error'] = "Supplier tidak dapat dihapus karena masih digunakan oleh produk!";
    } else {
        $query = "DELETE FROM suppliers WHERE id = ? AND tenant_id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']])) {
            $_SESSION['success'] = "Supplier berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Supplier gagal dihapus!";
        }
    }
    header("Location: index.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT * FROM suppliers WHERE tenant_id = ? AND (name LIKE ? OR contact_person LIKE ? OR phone LIKE ?) ORDER BY name";
$params = [$_SESSION['tenant_id'], "%$search%", "%$search%", "%$search%"];

$stmt = $db->prepare($query);
$stmt->execute($params);
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product count for each supplier
$supplier_stats = [];
foreach ($suppliers as $supplier) {
    $query_count = "SELECT COUNT(*) as product_count FROM products WHERE supplier_id = ? AND tenant_id = ?";
    $stmt_count = $db->prepare($query_count);
    $stmt_count->execute([$supplier['id'], $_SESSION['tenant_id']]);
    $count = $stmt_count->fetch(PDO::FETCH_ASSOC);
    $supplier_stats[$supplier['id']] = $count['product_count'];
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Supplier</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Tambah Supplier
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

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <input type="text" class="form-control" name="search" placeholder="Cari supplier, kontak, atau telepon..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="fas fa-search me-1"></i>Cari
                </button>
            </div>
            <div class="col-md-2">
                <a href="index.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-refresh me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <?php foreach($suppliers as $supplier): ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100 supplier-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0"><?php echo htmlspecialchars($supplier['name']); ?></h6>
                <span class="badge bg-primary"><?php echo $supplier_stats[$supplier['id']]; ?> Produk</span>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Kontak Person:</small>
                    <p class="mb-1"><?php echo htmlspecialchars($supplier['contact_person'] ?? '-'); ?></p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Telepon:</small>
                    <p class="mb-1">
                        <?php if (!empty($supplier['phone'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>" class="text-decoration-none">
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($supplier['phone']); ?>
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Alamat:</small>
                    <p class="mb-1 text-small"><?php echo !empty($supplier['address']) ? nl2br(htmlspecialchars($supplier['address'])) : '-'; ?></p>
                </div>
                
                <div class="mt-3">
                    <small class="text-muted">Ditambahkan:</small>
                    <p class="mb-0"><?php echo date('d/m/Y', strtotime($supplier['created_at'])); ?></p>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <div class="btn-group w-100">
                    <a href="edit.php?id=<?php echo $supplier['id']; ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-edit me-1"></i>Edit
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $supplier['id']; ?>">
                        <i class="fas fa-trash me-1"></i>Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div class="modal fade" id="deleteModal<?php echo $supplier['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Konfirmasi Hapus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menghapus supplier <strong>"<?php echo htmlspecialchars($supplier['name']); ?>"</strong>?</p>
                        
                        <?php if ($supplier_stats[$supplier['id']] > 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Supplier ini digunakan oleh <strong><?php echo $supplier_stats[$supplier['id']]; ?> produk</strong>.
                            Penghapusan tidak diperbolehkan selama masih ada produk yang menggunakan supplier ini.
                        </div>
                        <?php else: ?>
                        <p class="text-danger">Data yang dihapus tidak dapat dikembalikan!</p>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <?php if ($supplier_stats[$supplier['id']] == 0): ?>
                        <a href="index.php?delete_id=<?php echo $supplier['id']; ?>" class="btn btn-danger">Hapus</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (count($suppliers) == 0): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-truck fa-4x mb-3"></i>
                <h5>Belum ada supplier</h5>
                <p>Mulai dengan menambahkan supplier pertama Anda</p>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Tambah Supplier Pertama
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.supplier-card {
    transition: transform 0.2s;
}
.supplier-card:hover {
    transform: translateY(-2px);
}
.text-small {
    font-size: 0.875em;
}
</style>

<?php include_once '../../includes/footer.php'; ?>