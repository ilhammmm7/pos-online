<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

// Redirect admin to admin dashboard
if ($_SESSION['role'] === 'admin') {
    header("Location: ../admin/dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get today's sales for this tenant
$query = "SELECT COUNT(*) as total_transactions, COALESCE(SUM(total_amount), 0) as total_sales 
          FROM transactions 
          WHERE DATE(transaction_date) = CURDATE() AND tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$today_sales = $stmt->fetch(PDO::FETCH_ASSOC);

// Get yesterday's sales for comparison
$query_yesterday = "SELECT COALESCE(SUM(total_amount), 0) as total_sales 
                   FROM transactions 
                   WHERE DATE(transaction_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) 
                   AND tenant_id = ?";
$stmt_yesterday = $db->prepare($query_yesterday);
$stmt_yesterday->execute([$_SESSION['tenant_id']]);
$yesterday_sales = $stmt_yesterday->fetch(PDO::FETCH_ASSOC);

// Calculate sales growth
$sales_growth = 0;
if ($yesterday_sales['total_sales'] > 0) {
    $sales_growth = (($today_sales['total_sales'] - $yesterday_sales['total_sales']) / $yesterday_sales['total_sales']) * 100;
}

// Get low stock products
$query = "SELECT COUNT(*) as low_stock FROM products WHERE stock <= min_stock AND tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$low_stock = $stmt->fetch(PDO::FETCH_ASSOC);

// Get out of stock products
$query_out_of_stock = "SELECT COUNT(*) as out_of_stock FROM products WHERE stock = 0 AND tenant_id = ?";
$stmt_out_of_stock = $db->prepare($query_out_of_stock);
$stmt_out_of_stock->execute([$_SESSION['tenant_id']]);
$out_of_stock = $stmt_out_of_stock->fetch(PDO::FETCH_ASSOC);

// Get total products
$query = "SELECT COUNT(*) as total_products FROM products WHERE tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$total_products = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent transactions
$query = "SELECT t.*, u.name as cashier_name 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE t.tenant_id = ? 
          ORDER BY t.transaction_date DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top selling products this month
$query_top_products = "SELECT 
                      p.name as product_name,
                      SUM(td.quantity) as total_sold,
                      SUM(td.subtotal) as total_revenue
                      FROM transaction_details td
                      LEFT JOIN transactions t ON td.transaction_id = t.id
                      LEFT JOIN products p ON td.product_id = p.id
                      WHERE t.tenant_id = ? 
                      AND MONTH(t.transaction_date) = MONTH(CURDATE())
                      AND YEAR(t.transaction_date) = YEAR(CURDATE())
                      GROUP BY td.product_id
                      ORDER BY total_sold DESC
                      LIMIT 5";

$stmt_top_products = $db->prepare($query_top_products);
$stmt_top_products->execute([$_SESSION['tenant_id']]);
$top_products = $stmt_top_products->fetchAll(PDO::FETCH_ASSOC);
?>

<?php
$pageTitle = "Dashboard Cabang";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Dashboard Cabang</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <span class="btn btn-outline-secondary">
                <i class="fas fa-calendar me-1"></i><?php echo date('d F Y'); ?>
            </span>
        </div>
    </div>
</div>

<!-- Summary Cards for Cabang -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Penjualan Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?php echo number_format($today_sales['total_sales'], 0, ',', '.'); ?>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-<?php echo $sales_growth >= 0 ? 'success' : 'danger'; ?>">
                                <i class="fas fa-<?php echo $sales_growth >= 0 ? 'arrow-up' : 'arrow-down'; ?> me-1"></i>
                                <?php echo number_format(abs($sales_growth), 1); ?>%
                            </span>
                            <small class="text-muted ms-1">vs kemarin</small>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-success">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Transaksi Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $today_sales['total_transactions']; ?>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Rata-rata: Rp 
                                <?php 
                                $avg_transaction = $today_sales['total_transactions'] > 0 ? 
                                    $today_sales['total_sales'] / $today_sales['total_transactions'] : 0;
                                echo number_format($avg_transaction, 0, ',', '.');
                                ?>
                            </small>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-receipt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-warning">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Stok Perhatian</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $low_stock['low_stock']; ?> produk
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">
                                <?php echo $out_of_stock['out_of_stock']; ?> habis • 
                                <?php echo $total_products['total_products']; ?> total
                            </small>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-info">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Produk Terlaris</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo count($top_products); ?> produk
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Bulan ini</small>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-star fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Transactions -->
    <div class="col-lg-8">
        <div class="card stat-card mb-4">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-receipt me-2"></i>Transaksi Terbaru
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Kasir</th>
                                <th>Total</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_transactions) > 0): ?>
                                <?php foreach($recent_transactions as $transaction): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $transaction['transaction_code']; ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($transaction['cashier_name']); ?></td>
                                    <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                                    <td><?php echo date('H:i', strtotime($transaction['transaction_date'])); ?></td>
                                    <td>
                                        <a href="../transactions/detail.php?id=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">
                                        <i class="fas fa-receipt fa-2x mb-2"></i><br>
                                        Belum ada transaksi hari ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-lg-4">
        <div class="card stat-card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-star me-2"></i>Produk Terlaris Bulan Ini
                </h6>
            </div>
            <div class="card-body">
                <?php if (count($top_products) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($top_products as $index => $product): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-primary me-3"><?php echo $index + 1; ?></span>
                                    <div>
                                        <div class="fw-bold small"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                        <small class="text-muted"><?php echo $product['total_sold']; ?> terjual</small>
                                    </div>
                                </div>
                                <span class="badge bg-success rounded-pill">
                                    Rp <?php echo number_format($product['total_revenue'], 0, ',', '.'); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-box-open fa-2x mb-2"></i><br>
                        Tidak ada data produk terlaris.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card stat-card mt-4">
            <div class="card-header">
                <h6 class="card-title mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <a href="../transactions/create.php" class="btn btn-outline-primary w-100 h-100 py-3">
                            <i class="fas fa-cash-register fa-2x mb-2"></i><br>
                            <small>Transaksi Baru</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="../products/create.php" class="btn btn-outline-success w-100 h-100 py-3">
                            <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
                            <small>Tambah Produk</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="../products/" class="btn btn-outline-warning w-100 h-100 py-3">
                            <i class="fas fa-boxes fa-2x mb-2"></i><br>
                            <small>Kelola Stok</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="../reports/" class="btn btn-outline-info w-100 h-100 py-3">
                            <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                            <small>Lihat Laporan</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>