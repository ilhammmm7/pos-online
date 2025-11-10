<?php
// modules/admin/dashboard.php - DIPERBAIKI dengan Laporan Global

include_once '../../config/database.php';
include_once '../../includes/auth.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();
$pageTitle = "Admin Dashboard";

// Get global statistics
$query_stats = "SELECT 
                COUNT(DISTINCT t.id) as total_tenants,
                SUM(CASE WHEN t.is_active THEN 1 ELSE 0 END) as active_tenants,
                (SELECT COUNT(*) FROM tenant_registrations WHERE status = 'pending') as pending_registrations,
                (SELECT COUNT(*) FROM users WHERE role != 'admin') as total_users,
                (SELECT COUNT(*) FROM transactions WHERE DATE(transaction_date) = CURDATE()) as today_transactions,
                (SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE DATE(transaction_date) = CURDATE()) as today_sales,
                (SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE MONTH(transaction_date) = MONTH(CURDATE()) AND YEAR(transaction_date) = YEAR(CURDATE())) as month_sales
                FROM tenants t";
$stmt_stats = $db->prepare($query_stats);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Get pending registrations
$query_reg = "SELECT * FROM tenant_registrations WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5";
$stmt_reg = $db->prepare($query_reg);
$stmt_reg->execute();
$pending_regs = $stmt_reg->fetchAll(PDO::FETCH_ASSOC);

// Get recent activities (last 10)
$query_activities = "SELECT al.*, u.username, t.name as tenant_name 
                     FROM activity_logs al
                     LEFT JOIN users u ON al.user_id = u.id
                     LEFT JOIN tenants t ON al.tenant_id = t.id
                     ORDER BY al.created_at DESC LIMIT 10";
$stmt_activities = $db->prepare($query_activities);
$stmt_activities->execute();
$activities = $stmt_activities->fetchAll(PDO::FETCH_ASSOC);

// Get sales per tenant (top 5)
$query_tenant_sales = "SELECT t.name as tenant_name, 
                       COUNT(tr.id) as transaction_count,
                       COALESCE(SUM(tr.total_amount), 0) as total_sales
                       FROM tenants t
                       LEFT JOIN transactions tr ON t.id = tr.tenant_id 
                       WHERE t.is_active = 1
                       AND MONTH(tr.transaction_date) = MONTH(CURDATE())
                       AND YEAR(tr.transaction_date) = YEAR(CURDATE())
                       GROUP BY t.id
                       ORDER BY total_sales DESC
                       LIMIT 5";
$stmt_tenant_sales = $db->prepare($query_tenant_sales);
$stmt_tenant_sales->execute();
$tenant_sales = $stmt_tenant_sales->fetchAll(PDO::FETCH_ASSOC);

include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"></i>Admin Dashboard</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <span class="btn btn-outline-secondary">
            <i class="fas fa-calendar me-1"></i><?php echo date('d F Y'); ?>
        </span>
    </div>
</div>

<!-- Global Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Cabang</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['total_tenants']; ?></div>
                <small class="text-muted"><?php echo $stats['active_tenants']; ?> aktif</small>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-warning">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Approval</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['pending_registrations']; ?></div>
                <small class="text-muted">Registrasi baru</small>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-info">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total User</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['total_users']; ?></div>
                <small class="text-muted">Semua cabang</small>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-secondary">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Transaksi Hari Ini</div>
                <div class="h5 mb-0 font-weight-bold"><?php echo $stats['today_transactions']; ?></div>
                <small class="text-muted">Global</small>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-success">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Penjualan Hari Ini</div>
                <div class="h5 mb-0 font-weight-bold">Rp <?php echo number_format($stats['today_sales'], 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card stat-card border-left-danger">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Penjualan Bulan Ini</div>
                <div class="h5 mb-0 font-weight-bold">Rp <?php echo number_format($stats['month_sales'], 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Pending Registrations -->
    <div class="col-lg-6 mb-4">
        <div class="card stat-card">
            <div class="card-header bg-warning text-dark">
                <h6 class="card-title mb-0">
                    <i class="fas fa-clock me-2"></i>Pendaftaran Menunggu Approval
                    <span class="badge bg-dark ms-2"><?php echo count($pending_regs); ?></span>
                </h6>
            </div>
            <div class="card-body">
                <?php if (count($pending_regs) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($pending_regs as $reg): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($reg['company_name']); ?></h6>
                                    <small><?php echo date('d/m/Y', strtotime($reg['created_at'])); ?></small>
                                </div>
                                <p class="mb-1 small"><?php echo htmlspecialchars($reg['owner_name']); ?></p>
                                <small class="text-muted"><?php echo htmlspecialchars($reg['email']); ?></small>
                                <div class="mt-2">
                                    <a href="tenants.php?approve_reg=<?php echo $reg['id']; ?>" 
                                       class="btn btn-success btn-sm" 
                                       onclick="return confirm('Setujui pendaftaran ini?')">
                                        <i class="fas fa-check me-1"></i>Setujui
                                    </a>
                                    <a href="tenants.php" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-list me-1"></i>Kelola
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-check-circle fa-2x mb-2"></i><br>
                        Tidak ada pendaftaran baru
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- System Activities -->
    <div class="col-lg-6 mb-4">
        <div class="card stat-card">
            <div class="card-header bg-info text-white">
                <h6 class="card-title mb-0">
                    <i class="fas fa-history me-2"></i>Aktivitas Sistem Terbaru
                </h6>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (count($activities) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($activities as $activity): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between">
                                    <small class="fw-bold"><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></small>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($activity['created_at'])); ?></small>
                                </div>
                                <p class="mb-1 small"><?php echo htmlspecialchars($activity['description']); ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-store me-1"></i><?php echo htmlspecialchars($activity['tenant_name'] ?? 'System'); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-history fa-2x mb-2"></i><br>
                        Tidak ada aktivitas terbaru
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top Performing Tenants -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card stat-card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-trophy me-2"></i>Top 5 Cabang Bulan Ini
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ranking</th>
                                <th>Nama Cabang</th>
                                <th>Transaksi</th>
                                <th>Total Penjualan</th>
                                <th>Rata-rata Transaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($tenant_sales) > 0): ?>
                                <?php foreach($tenant_sales as $index => $tenant): ?>
                                    <tr>
                                        <td>
                                            <?php if ($index == 0): ?>
                                                <i class="fas fa-trophy text-warning fa-lg"></i>
                                            <?php elseif ($index == 1): ?>
                                                <i class="fas fa-medal text-secondary fa-lg"></i>
                                            <?php elseif ($index == 2): ?>
                                                <i class="fas fa-medal text-danger fa-lg"></i>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo $index + 1; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($tenant['tenant_name']); ?></strong></td>
                                        <td><?php echo $tenant['transaction_count']; ?> transaksi</td>
                                        <td><strong>Rp <?php echo number_format($tenant['total_sales'], 0, ',', '.'); ?></strong></td>
                                        <td>
                                            Rp <?php 
                                            $avg = $tenant['transaction_count'] > 0 ? $tenant['total_sales'] / $tenant['transaction_count'] : 0;
                                            echo number_format($avg, 0, ',', '.'); 
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Belum ada data penjualan bulan ini
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card stat-card">
            <div class="card-header">
                <h6 class="card-title mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="tenants.php" class="btn btn-outline-primary w-100 h-100 py-3">
                            <i class="fas fa-store fa-2x mb-2 d-block"></i>
                            <span>Kelola Cabang</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="users.php" class="btn btn-outline-success w-100 h-100 py-3">
                            <i class="fas fa-users fa-2x mb-2 d-block"></i>
                            <span>Kelola User</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="activities.php" class="btn btn-outline-info w-100 h-100 py-3">
                            <i class="fas fa-chart-line fa-2x mb-2 d-block"></i>
                            <span>Laporan Global</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="system_logs.php" class="btn btn-outline-warning w-100 h-100 py-3">
                            <i class="fas fa-history fa-2x mb-2 d-block"></i>
                            <span>Log Sistem</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>