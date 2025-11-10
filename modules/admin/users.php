<?php
// modules/admin/users.php - Kelola Semua User

include_once '../../config/database.php';
include_once '../../includes/auth.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $action = $_GET['action'];
    
    try {
        switch ($action) {
            case 'activate':
                $query = "UPDATE users SET is_active = 1 WHERE id = ? AND role != 'admin'";
                $stmt = $db->prepare($query);
                $stmt->execute([$user_id]);
                
                logActivity($db, 'activate_user', "User ID $user_id diaktifkan");
                $_SESSION['success'] = "User berhasil diaktifkan!";
                break;
                
            case 'deactivate':
                $query = "UPDATE users SET is_active = 0 WHERE id = ? AND role != 'admin'";
                $stmt = $db->prepare($query);
                $stmt->execute([$user_id]);
                
                logActivity($db, 'deactivate_user', "User ID $user_id dinonaktifkan");
                $_SESSION['success'] = "User berhasil dinonaktifkan!";
                break;
                
            case 'delete':
                // Cek apakah user memiliki transaksi
                $query_check = "SELECT COUNT(*) as count FROM transactions WHERE user_id = ?";
                $stmt_check = $db->prepare($query_check);
                $stmt_check->execute([$user_id]);
                $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] > 0) {
                    $_SESSION['error'] = "User tidak dapat dihapus karena memiliki riwayat transaksi!";
                } else {
                    $query = "DELETE FROM users WHERE id = ? AND role != 'admin'";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$user_id]);
                    
                    logActivity($db, 'delete_user', "User ID $user_id dihapus");
                    $_SESSION['success'] = "User berhasil dihapus!";
                }
                break;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header("Location: users.php");
    exit();
}

// Get filter parameters
$tenant_filter = isset($_GET['tenant']) ? $_GET['tenant'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT u.*, t.name as tenant_name,
          (SELECT COUNT(*) FROM transactions WHERE user_id = u.id) as transaction_count
          FROM users u
          LEFT JOIN tenants t ON u.tenant_id = t.id
          WHERE u.role != 'admin'";

$params = [];

if (!empty($tenant_filter)) {
    $query .= " AND u.tenant_id = ?";
    $params[] = $tenant_filter;
}

if (!empty($role_filter)) {
    $query .= " AND u.role = ?";
    $params[] = $role_filter;
}

if ($status_filter !== '') {
    $query .= " AND u.is_active = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get tenants for filter
$query_tenants = "SELECT id, name FROM tenants WHERE is_active = 1 ORDER BY name";
$stmt_tenants = $db->prepare($query_tenants);
$stmt_tenants->execute();
$tenants = $stmt_tenants->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Kelola User";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen User Sistem</h1>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Dashboard
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Cabang</label>
                <select class="form-select" name="tenant">
                    <option value="">Semua Cabang</option>
                    <?php foreach($tenants as $tenant): ?>
                        <option value="<?php echo $tenant['id']; ?>" <?php echo $tenant_filter == $tenant['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tenant['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select class="form-select" name="role">
                    <option value="">Semua Role</option>
                    <option value="manager" <?php echo $role_filter == 'manager' ? 'selected' : ''; ?>>Manager</option>
                    <option value="cashier" <?php echo $role_filter == 'cashier' ? 'selected' : ''; ?>>Cashier</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">Semua Status</option>
                    <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Cari</label>
                <input type="text" class="form-control" name="search" placeholder="Username atau nama..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama</th>
                        <th>Cabang</th>
                        <th>Role</th>
                        <th>Transaksi</th>
                        <th>Last Login</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                    <br><small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo htmlspecialchars($user['tenant_name'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'manager'): ?>
                                        <span class="badge bg-primary">Manager</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Cashier</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $user['transaction_count']; ?> transaksi</td>
                                <td>
                                    <?php if ($user['last_login']): ?>
                                        <small><?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">Belum pernah login</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($user['is_active']): ?>
                                            <a href="?action=deactivate&id=<?php echo $user['id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               onclick="return confirm('Nonaktifkan user ini?')"
                                               title="Nonaktifkan">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=activate&id=<?php echo $user['id']; ?>" 
                                               class="btn btn-outline-success" 
                                               onclick="return confirm('Aktifkan user ini?')"
                                               title="Aktifkan">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['transaction_count'] == 0): ?>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteModal<?php echo $user['id']; ?>"
                                                    title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteModal<?php echo $user['id']; ?>">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Hapus user <strong><?php echo htmlspecialchars($user['username']); ?></strong>?</p>
                                                    <div class="alert alert-warning">
                                                        <small>Data yang dihapus tidak dapat dikembalikan!</small>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-danger">Hapus</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="fas fa-users fa-3x mb-3"></i><br>
                                Tidak ada user ditemukan
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>