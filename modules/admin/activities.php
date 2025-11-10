<?php
// modules/admin/activities.php - Monitor Aktivitas Semua Cabang

include_once '../../config/database.php';
include_once '../../includes/auth.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$tenant_filter = isset($_GET['tenant']) ? $_GET['tenant'] : '';
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$user_filter = isset($_GET['user']) ? $_GET['user'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build query for activities
$query = "SELECT al.*, u.username, u.name as user_name, t.name as tenant_name 
          FROM activity_logs al
          LEFT JOIN users u ON al.user_id = u.id
          LEFT JOIN tenants t ON al.tenant_id = t.id
          WHERE DATE(al.created_at) BETWEEN ? AND ?";

$params = [$start_date, $end_date];

if (!empty($tenant_filter)) {
    $query .= " AND al.tenant_id = ?";
    $params[] = $tenant_filter;
}

if (!empty($action_filter)) {
    $query .= " AND al.action = ?";
    $params[] = $action_filter;
}

if (!empty($user_filter)) {
    $query .= " AND al.user_id = ?";
    $params[] = $user_filter;
}

$query .= " ORDER BY al.created_at DESC LIMIT 500";

$stmt = $db->prepare($query);
$stmt->execute($params);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for the period
$query_stats = "SELECT 
                COUNT(*) as total_activities,
                COUNT(DISTINCT al.user_id) as unique_users,
                COUNT(DISTINCT al.tenant_id) as active_tenants,
                COUNT(DISTINCT al.action) as unique_actions
                FROM activity_logs al
                WHERE DATE(al.created_at) BETWEEN ? AND ?";

$params_stats = [$start_date, $end_date];

if (!empty($tenant_filter)) {
    $query_stats .= " AND al.tenant_id = ?";
    $params_stats[] = $tenant_filter;
}

if (!empty($action_filter)) {
    $query_stats .= " AND al.action = ?";
    $params_stats[] = $action_filter;
}

$stmt_stats = $db->prepare($query_stats);
$stmt_stats->execute($params_stats);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Get most active users
$query_active_users = "SELECT u.username, u.name, COUNT(al.id) as activity_count 
                       FROM activity_logs al
                       LEFT JOIN users u ON al.user_id = u.id
                       WHERE DATE(al.created_at) BETWEEN ? AND ?
                       GROUP BY al.user_id 
                       ORDER BY activity_count DESC 
                       LIMIT 10";
$stmt_active_users = $db->prepare($query_active_users);
$stmt_active_users->execute([$start_date, $end_date]);
$active_users = $stmt_active_users->fetchAll(PDO::FETCH_ASSOC);

// Get top actions
$query_top_actions = "SELECT action, COUNT(*) as count 
                      FROM activity_logs 
                      WHERE DATE(created_at) BETWEEN ? AND ?
                      GROUP BY action 
                      ORDER BY count DESC 
                      LIMIT 10";
$stmt_top_actions = $db->prepare($query_top_actions);
$stmt_top_actions->execute([$start_date, $end_date]);
$top_actions = $stmt_top_actions->fetchAll(PDO::FETCH_ASSOC);

// Get tenants for filter
$query_tenants = "SELECT id, name FROM tenants WHERE is_active = 1 ORDER BY name";
$stmt_tenants = $db->prepare($query_tenants);
$stmt_tenants->execute();
$tenants = $stmt_tenants->fetchAll(PDO::FETCH_ASSOC);

// Get users for filter
$query_users = "SELECT id, username, name FROM users WHERE role != 'admin' ORDER BY username";
$stmt_users = $db->prepare($query_users);
$stmt_users->execute();
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Get distinct actions
$query_actions = "SELECT DISTINCT action FROM activity_logs ORDER BY action";
$stmt_actions = $db->prepare($query_actions);
$stmt_actions->execute();
$actions = $stmt_actions->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "Log Aktivitas Sistem";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="fas fa-history me-2"></i>Log Aktivitas Sistem
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Aktivitas</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo number_format($stats['total_activities']); ?></div>
                <small class="text-muted">Periode terpilih</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stat-card border-left-info">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">User Aktif</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['unique_users']; ?></div>
                <small class="text-muted">User unik</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stat-card border-left-success">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Cabang Aktif</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['active_tenants']; ?></div>
                <small class="text-muted">Melakukan aktivitas</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stat-card border-left-warning">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Jenis Aksi</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['unique_actions']; ?></div>
                <small class="text-muted">Tipe aktivitas berbeda</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h6 class="card-title mb-0">
            <i class="fas fa-filter me-2"></i>Filter Aktivitas
        </h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-2">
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
                <label class="form-label">User</label>
                <select class="form-select" name="user">
                    <option value="">Semua User</option>
                    <?php foreach($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['username'] . ' - ' . $user['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Aksi</label>
                <select class="form-select" name="action">
                    <option value="">Semua Aksi</option>
                    <?php foreach($actions as $action): ?>
                        <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $action_filter == $action ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($action); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                    <a href="activities.php" class="btn btn-outline-secondary">
                        <i class="fas fa-refresh me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <!-- Activities Table -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-list me-2"></i>Detail Log Aktivitas
                    <span class="badge bg-primary ms-2"><?php echo number_format(count($activities)); ?> records</span>
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 600px;">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Cabang</th>
                                <th>Aksi</th>
                                <th>Deskripsi</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($activities) > 0): ?>
                                <?php foreach($activities as $activity): ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted" title="<?php echo $activity['created_at']; ?>">
                                                <?php echo date('d/m/Y H:i:s', strtotime($activity['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></strong>
                                                <?php if (!empty($activity['user_name'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($activity['user_name']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo htmlspecialchars($activity['tenant_name'] ?? 'System'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <code class="bg-light px-1 rounded"><?php echo htmlspecialchars($activity['action']); ?></code>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($activity['description']); ?></small>
                                        </td>
                                        <td>
                                            <small class="text-muted font-monospace"><?php echo $activity['ip_address']; ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="fas fa-history fa-3x mb-3"></i><br>
                                        Tidak ada aktivitas ditemukan untuk periode ini
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4 mb-4">
        <!-- Top Actions -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h6 class="card-title mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Top 10 Aksi Terbanyak
                </h6>
            </div>
            <div class="card-body">
                <?php if (count($top_actions) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($top_actions as $index => $action): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary me-2"><?php echo $index + 1; ?></span>
                                        <code class="small"><?php echo htmlspecialchars($action['action']); ?></code>
                                    </div>
                                    <span class="badge bg-secondary"><?php echo number_format($action['count']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                        Tidak ada data aksi
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Most Active Users -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h6 class="card-title mb-0">
                    <i class="fas fa-users me-2"></i>User Paling Aktif
                </h6>
            </div>
            <div class="card-body">
                <?php if (count($active_users) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($active_users as $index => $user): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-success me-2"><?php echo $index + 1; ?></span>
                                        <small>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <?php if (!empty($user['name'])): ?>
                                                <br><span class="text-muted"><?php echo htmlspecialchars($user['name']); ?></span>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-primary"><?php echo number_format($user['activity_count']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-users fa-2x mb-2"></i><br>
                        Tidak ada data user
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="dashboard.php" class="btn btn-outline-primary text-start">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard Utama
                    </a>
                    <a href="system_logs.php" class="btn btn-outline-warning text-start">
                        <i class="fas fa-server me-2"></i>Log Sistem
                    </a>
                    <a href="users.php" class="btn btn-outline-success text-start">
                        <i class="fas fa-users me-2"></i>Kelola User
                    </a>
                    <a href="tenants.php" class="btn btn-outline-info text-start">
                        <i class="fas fa-store me-2"></i>Kelola Cabang
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>