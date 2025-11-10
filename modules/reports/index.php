<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Default date range (current month)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'daily';

// Sales Summary
$query_summary = "SELECT 
                  COUNT(*) as total_transactions,
                  COALESCE(SUM(total_amount), 0) as total_sales,
                  COALESCE(AVG(total_amount), 0) as avg_transaction,
                  COALESCE(SUM(cash_paid), 0) as total_cash
                  FROM transactions 
                  WHERE tenant_id = ? 
                  AND DATE(transaction_date) BETWEEN ? AND ?";
                  
$stmt_summary = $db->prepare($query_summary);
$stmt_summary->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);

// Daily Sales Report
if ($report_type == 'daily') {
    $query_report = "SELECT 
                    DATE(transaction_date) as date,
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(total_amount), 0) as daily_sales,
                    COALESCE(SUM(cash_paid), 0) as daily_cash
                    FROM transactions 
                    WHERE tenant_id = ? 
                    AND DATE(transaction_date) BETWEEN ? AND ?
                    GROUP BY DATE(transaction_date)
                    ORDER BY date DESC";
    
    $stmt_report = $db->prepare($query_report);
    $stmt_report->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
    $report_data = $stmt_report->fetchAll(PDO::FETCH_ASSOC);
}

// Weekly Sales Report
if ($report_type == 'weekly') {
    $query_report = "SELECT 
                    YEAR(transaction_date) as year,
                    WEEK(transaction_date) as week,
                    CONCAT('Minggu ', WEEK(transaction_date)) as week_label,
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(total_amount), 0) as weekly_sales,
                    COALESCE(SUM(cash_paid), 0) as weekly_cash
                    FROM transactions 
                    WHERE tenant_id = ? 
                    AND DATE(transaction_date) BETWEEN ? AND ?
                    GROUP BY YEAR(transaction_date), WEEK(transaction_date)
                    ORDER BY year DESC, week DESC";
    
    $stmt_report = $db->prepare($query_report);
    $stmt_report->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
    $report_data = $stmt_report->fetchAll(PDO::FETCH_ASSOC);
}

// Best Selling Products
$query_products = "SELECT 
                  p.name as product_name,
                  SUM(td.quantity) as total_sold,
                  SUM(td.subtotal) as total_revenue,
                  COUNT(DISTINCT td.transaction_id) as transaction_count
                  FROM transaction_details td
                  LEFT JOIN transactions t ON td.transaction_id = t.id
                  LEFT JOIN products p ON td.product_id = p.id
                  WHERE t.tenant_id = ? 
                  AND DATE(t.transaction_date) BETWEEN ? AND ?
                  GROUP BY td.product_id
                  ORDER BY total_sold DESC
                  LIMIT 10";
                  
$stmt_products = $db->prepare($query_products);
$stmt_products->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$best_products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

// Sales by Category
$query_categories = "SELECT 
                    c.name as category_name,
                    SUM(td.quantity) as total_sold,
                    SUM(td.subtotal) as total_revenue
                    FROM transaction_details td
                    LEFT JOIN transactions t ON td.transaction_id = t.id
                    LEFT JOIN products p ON td.product_id = p.id
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE t.tenant_id = ? 
                    AND DATE(t.transaction_date) BETWEEN ? AND ?
                    AND p.category_id IS NOT NULL
                    GROUP BY p.category_id
                    ORDER BY total_revenue DESC";
                    
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$sales_categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Laporan Penjualan</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button class="btn btn-success me-2" onclick="exportToExcel()">
            <i class="fas fa-file-excel me-1"></i>Export Excel
        </button>
        <button class="btn btn-danger" onclick="window.print()">
            <i class="fas fa-print me-1"></i>Print
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Transaksi</h5>
                        <h2 class="card-text"><?php echo $summary['total_transactions']; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-receipt fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Penjualan</h5>
                        <h2 class="card-text">Rp <?php echo number_format($summary['total_sales'], 0, ',', '.'); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-chart-line fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Rata-rata Transaksi</h5>
                        <h2 class="card-text">Rp <?php echo number_format($summary['avg_transaction'], 0, ',', '.'); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calculator fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Uang Masuk</h5>
                        <h2 class="card-text">Rp <?php echo number_format($summary['total_cash'], 0, ',', '.'); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="start_date" class="form-label">Dari Tanggal</label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label">Sampai Tanggal</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-3">
                <label for="report_type" class="form-label">Jenis Laporan</label>
                <select class="form-select" id="report_type" name="report_type">
                    <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Harian</option>
                    <option value="weekly" <?php echo $report_type == 'weekly' ? 'selected' : ''; ?>>Mingguan</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filter Laporan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <!-- Sales Report -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar me-1"></i>
                    Laporan Penjualan <?php echo $report_type == 'daily' ? 'Harian' : 'Mingguan'; ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <?php if ($report_type == 'daily'): ?>
                                    <th>Tanggal</th>
                                <?php else: ?>
                                    <th>Minggu</th>
                                <?php endif; ?>
                                <th>Jumlah Transaksi</th>
                                <th>Total Penjualan</th>
                                <th>Total Uang Masuk</th>
                                <th>Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($report_data) > 0): ?>
                                <?php foreach($report_data as $row): ?>
                                    <tr>
                                        <?php if ($report_type == 'daily'): ?>
                                            <td><?php echo date('d/m/Y', strtotime($row['date'])); ?></td>
                                        <?php else: ?>
                                            <td><?php echo $row['week_label'] . ' ' . $row['year']; ?></td>
                                        <?php endif; ?>
                                        <td><?php echo $row['transaction_count']; ?></td>
                                        <td>Rp <?php echo number_format($report_type == 'daily' ? $row['daily_sales'] : $row['weekly_sales'], 0, ',', '.'); ?></td>
                                        <td>Rp <?php echo number_format($report_type == 'daily' ? $row['daily_cash'] : $row['weekly_cash'], 0, ',', '.'); ?></td>
                                        <td>
                                            Rp <?php 
                                            $avg = ($report_type == 'daily' ? $row['daily_sales'] : $row['weekly_sales']) / $row['transaction_count'];
                                            echo number_format($avg, 0, ',', '.'); 
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-chart-bar fa-3x mb-3"></i><br>
                                        Tidak ada data penjualan dalam periode yang dipilih.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar - Charts and Stats -->
    <div class="col-md-4">
        <!-- Best Selling Products -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-star me-1"></i>10 Produk Terlaris</h6>
            </div>
            <div class="card-body">
                <?php if (count($best_products) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($best_products as $index => $product): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <span class="badge bg-primary me-2"><?php echo $index + 1; ?></span>
                                    <small><?php echo htmlspecialchars($product['product_name']); ?></small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold"><?php echo $product['total_sold']; ?> unit</div>
                                    <small class="text-muted">Rp <?php echo number_format($product['total_revenue'], 0, ',', '.'); ?></small>
                                </div>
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

        <!-- Sales by Category -->
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-tags me-1"></i>Penjualan per Kategori</h6>
            </div>
            <div class="card-body">
                <?php if (count($sales_categories) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($sales_categories as $category): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?php echo htmlspecialchars($category['category_name']); ?></span>
                                <div class="text-end">
                                    <div class="fw-bold"><?php echo $category['total_sold']; ?> unit</div>
                                    <small class="text-muted">Rp <?php echo number_format($category['total_revenue'], 0, ',', '.'); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-tags fa-2x mb-2"></i><br>
                        Tidak ada data kategori.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Sales Chart -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-chart-line me-1"></i>Grafik Penjualan</h5>
    </div>
    <div class="card-body">
        <div style="height: 300px;">
            <canvas id="salesChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function exportToExcel() {
    // Get current filter parameters
    const start_date = document.getElementById('start_date').value;
    const end_date = document.getElementById('end_date').value;
    const report_type = document.getElementById('report_type').value;
    
    // Redirect to export script
    window.location.href = `export.php?start_date=${start_date}&end_date=${end_date}&report_type=${report_type}`;
}

// Prepare chart data
const chartData = {
    labels: [
        <?php 
        if ($report_type == 'daily' && count($report_data) > 0) {
            $labels = [];
            foreach(array_reverse($report_data) as $row) {
                $labels[] = "'" . date('d/m', strtotime($row['date'])) . "'";
            }
            echo implode(',', $labels);
        } elseif ($report_type == 'weekly' && count($report_data) > 0) {
            $labels = [];
            foreach(array_reverse($report_data) as $row) {
                $labels[] = "'" . $row['week_label'] . "'";
            }
            echo implode(',', $labels);
        }
        ?>
    ],
    datasets: [{
        label: 'Total Penjualan',
        data: [
            <?php 
            if (count($report_data) > 0) {
                $data = [];
                foreach(array_reverse($report_data) as $row) {
                    $data[] = $report_type == 'daily' ? $row['daily_sales'] : $row['weekly_sales'];
                }
                echo implode(',', $data);
            }
            ?>
        ],
        backgroundColor: 'rgba(54, 162, 235, 0.2)',
        borderColor: 'rgba(54, 162, 235, 1)',
        borderWidth: 2,
        tension: 0.4
    }]
};

// Create chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: chartData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<style>
@media print {
    .btn-toolbar, .card-header .btn {
        display: none !important;
    }
    .card {
        border: 1px solid #000 !important;
    }
}
</style>

<?php include_once '../../includes/footer.php'; ?>