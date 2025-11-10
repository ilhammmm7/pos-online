<?php
// modules/customers/index.php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Handle delete
if (isset($_GET['delete_id'])) {
    $query = "DELETE FROM customers WHERE id = ? AND tenant_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']]);
    $_SESSION['success'] = "Pelanggan berhasil dihapus!";
    header("Location: index.php");
    exit();
}

// Search and filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_active = isset($_GET['active']) ? $_GET['active'] : '';

$query = "SELECT c.*, 
          COUNT(DISTINCT t.id) as transaction_count,
          COALESCE(SUM(t.total_amount), 0) as total_spent
          FROM customers c
          LEFT JOIN transactions t ON c.id = t.customer_id AND t.tenant_id = c.tenant_id
          WHERE c.tenant_id = ?
          AND (c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";

$params = [$_SESSION['tenant_id'], "%$search%", "%$search%", "%$search%"];

if ($filter_active !== '') {
    $query .= " AND c.is_active = ?";
    $params[] = $filter_active;
}

$query .= " GROUP BY c.id ORDER BY c.total_purchases DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_customers,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_customers,
                COALESCE(SUM(total_purchases), 0) as total_revenue,
                COALESCE(SUM(loyalty_points), 0) as total_points
                FROM customers
                WHERE tenant_id = ?";
$stmt_stats = $db->prepare($stats_query);
$stmt_stats->execute([$_SESSION['tenant_id']]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
?>

<div class="animate__animated animate__fadeIn">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Manajemen Pelanggan</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pelanggan</li>
                </ol>
            </nav>
        </div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-user-plus me-2"></i>Tambah Pelanggan
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show animate__animated animate__bounceIn" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Total Pelanggan</h6>
                    <h2 class="mb-0"><?php echo number_format($stats['total_customers']); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Pelanggan Aktif</h6>
                    <h2 class="mb-0"><?php echo number_format($stats['active_customers']); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Total Revenue</h6>
                    <h2 class="mb-0">Rp <?php echo number_format($stats['total_revenue'], 0, ',', '.'); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Loyalty Points</h6>
                    <h2 class="mb-0"><?php echo number_format($stats['total_points']); ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Cari nama, telepon, email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="active">
                        <option value="">Semua Status</option>
                        <option value="1" <?php echo $filter_active === '1' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="0" <?php echo $filter_active === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="index.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Customers List -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Total Pembelian</th>
                            <th>Transaksi</th>
                            <th>Loyalty Points</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) > 0): ?>
                            <?php foreach($customers as $customer): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3" style="width: 45px; height: 45px;">
                                                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($customer['name']); ?></div>
                                                <small class="text-muted">
                                                    Bergabung: <?php echo date('d M Y', strtotime($customer['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($customer['phone']): ?>
                                            <div><i class="fas fa-phone me-2 text-muted"></i><?php echo htmlspecialchars($customer['phone']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($customer['email']): ?>
                                            <div><i class="fas fa-envelope me-2 text-muted"></i><?php echo htmlspecialchars($customer['email']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($customer['total_purchases'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $customer['transaction_count']; ?> transaksi</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-star me-1"></i><?php echo $customer['loyalty_points']; ?> poin
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($customer['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="view.php?id=<?php echo $customer['id']; ?>" class="btn btn-outline-info" title="Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit.php?id=<?php echo $customer['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $customer['id']; ?>" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>

                                        <!-- Delete Modal -->
                                        <div class="modal fade" id="deleteModal<?php echo $customer['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Apakah Anda yakin ingin menghapus pelanggan <strong>"<?php echo htmlspecialchars($customer['name']); ?>"</strong>?</p>
                                                        <div class="alert alert-warning">
                                                            <small>
                                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                                Pelanggan ini memiliki <?php echo $customer['transaction_count']; ?> transaksi.
                                                                Data transaksi akan tetap tersimpan tetapi tidak terhubung dengan pelanggan.
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <a href="index.php?delete_id=<?php echo $customer['id']; ?>" class="btn btn-danger">Hapus</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">Belum ada pelanggan</h5>
                                    <p class="text-muted">Mulai tambahkan pelanggan untuk tracking yang lebih baik</p>
                                    <a href="create.php" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-2"></i>Tambah Pelanggan Pertama
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>