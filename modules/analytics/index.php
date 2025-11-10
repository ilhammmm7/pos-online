<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get analytics data
$current_month = date('Y-m');
$previous_month = date('Y-m', strtotime('-1 month'));

// Monthly sales comparison
$query = "SELECT 
          MONTH(transaction_date) as month,
          YEAR(transaction_date) as year,
          SUM(total_amount) as monthly_sales,
          COUNT(*) as transaction_count
          FROM transactions 
          WHERE tenant_id = ? 
          AND transaction_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
          GROUP BY YEAR(transaction_date), MONTH(transaction_date)
          ORDER BY year, month";

$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$monthly_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top products
$query_products = "SELECT 
                  p.name,
                  SUM(td.quantity) as total_sold,
                  SUM(td.subtotal) as total_revenue
                  FROM transaction_details td
                  JOIN transactions t ON td.transaction_id = t.id
                  JOIN products p ON td.product_id = p.id
                  WHERE t.tenant_id = ?
                  AND t.transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY p.id
                  ORDER BY total_sold DESC
                  LIMIT 10";

$stmt_products = $db->prepare($query_products);
$stmt_products->execute([$_SESSION['tenant_id']]);
$top_products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

// Customer analytics (assuming we have a customers table)
$query_customers = "SELECT 
                   COUNT(DISTINCT transaction_code) as unique_customers,
                   AVG(total_amount) as avg_transaction_value
                   FROM transactions 
                   WHERE tenant_id = ?
                   AND transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

$stmt_customers = $db->prepare($query_customers);
$stmt_customers->execute([$_SESSION['tenant_id']]);
$customer_stats = $stmt_customers->fetch(PDO::FETCH_ASSOC);
?>

<?php
$pageTitle = "Analytics & Insights";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Analytics & Insights</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary">Hari Ini</button>
            <button type="button" class="btn btn-sm btn-outline-secondary">Minggu Ini</button>
            <button type="button" class="btn btn-sm btn-outline-secondary">Bulan Ini</button>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Pendapatan Bulan Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?php 
                            $current_month_sales = array_filter($monthly_sales, fn($s) => 
                                date('Y-m', mktime(0,0,0,$s['month'],1,$s['year'])) === $current_month);
                            $current_sales = $current_month_sales ? array_values($current_month_sales)[0]['monthly_sales'] : 0;
                            echo number_format($current_sales, 0, ',', '.');
                            ?>
                        </div>
                        <div class="mt-2 text-xs">
                            <?php
                            $prev_month_sales = array_filter($monthly_sales, fn($s) => 
                                date('Y-m', mktime(0,0,0,$s['month'],1,$s['year'])) === $previous_month);
                            $prev_sales = $prev_month_sales ? array_values($prev_month_sales)[0]['monthly_sales'] : 0;
                            $growth = $prev_sales > 0 ? (($current_sales - $prev_sales) / $prev_sales) * 100 : 0;
                            ?>
                            <span class="text-<?php echo $growth >= 0 ? 'success' : 'danger'; ?>">
                                <i class="fas fa-<?php echo $growth >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                <?php echo number_format(abs($growth), 1); ?>%
                            </span>
                            vs bulan sebelumnya
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                            Transaksi Bulan Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $current_month_sales ? array_values($current_month_sales)[0]['transaction_count'] : 0; ?>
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
        <div class="card stat-card border-left-info">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Rata-rata Transaksi</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?php 
                            $avg_value = $customer_stats['avg_transaction_value'] ?? 0;
                            echo number_format($avg_value, 0, ',', '.');
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chart-line fa-2x text-gray-300"></i>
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
                            Pelanggan Unik</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $customer_stats['unique_customers'] ?? 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Sales Chart -->
    <div class="col-xl-8 col-lg-7">
        <div class="card stat-card mb-4">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-chart-area me-1"></i>
                    Trend Penjualan 6 Bulan Terakhir
                </h6>
            </div>
            <div class="card-body">
                <canvas id="salesTrendChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-xl-4 col-lg-5">
        <div class="card stat-card mb-4">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-star me-1"></i>
                    Produk Terlaris 30 Hari
                </h6>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php foreach($top_products as $index => $product): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div class="d-flex align-items-center">
                            <span class="badge bg-primary me-3"><?php echo $index + 1; ?></span>
                            <div>
                                <div class="fw-bold small"><?php echo htmlspecialchars($product['name']); ?></div>
                                <small class="text-muted"><?php echo $product['total_sold']; ?> terjual</small>
                            </div>
                        </div>
                        <span class="badge bg-success rounded-pill">
                            Rp <?php echo number_format($product['total_revenue'], 0, ',', '.'); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Analytics -->
<div class="row">
    <div class="col-lg-6">
        <div class="card stat-card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-chart-pie me-1"></i>
                    Kategori Penjualan
                </h6>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card stat-card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-clock me-1"></i>
                    Aktivitas Harian
                </h6>
            </div>
            <div class="card-body">
                <canvas id="hourlySalesChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sales Trend Chart
const salesCtx = document.getElementById('salesTrendChart').getContext('2d');
const salesChart = new Chart(salesCtx, {
    type: 'line',
    data: {
        labels: [
            <?php 
            $labels = [];
            foreach($monthly_sales as $sale) {
                $labels[] = "'" . date('M Y', mktime(0,0,0,$sale['month'],1,$sale['year'])) . "'";
            }
            echo implode(',', $labels);
            ?>
        ],
        datasets: [{
            label: 'Total Penjualan',
            data: [
                <?php 
                $data = [];
                foreach($monthly_sales as $sale) {
                    $data[] = $sale['monthly_sales'];
                }
                echo implode(',', $data);
                ?>
            ],
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1,
            fill: true,
            backgroundColor: 'rgba(75, 192, 192, 0.1)'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});

// Category Chart (dummy data - you would replace with actual data)
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
const categoryChart = new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: ['Elektronik', 'Pakaian', 'Makanan', 'Perlengkapan'],
        datasets: [{
            data: [30, 25, 20, 25],
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0'
            ]
        }]
    }
});

// Hourly Sales Chart (dummy data)
const hourlyCtx = document.getElementById('hourlySalesChart').getContext('2d');
const hourlyChart = new Chart(hourlyCtx, {
    type: 'bar',
    data: {
        labels: ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'],
        datasets: [{
            label: 'Penjualan per Jam',
            data: [1200000, 1800000, 2500000, 2200000, 1900000, 2100000, 1500000],
            backgroundColor: 'rgba(54, 162, 235, 0.8)'
        }]
    },
    options: {
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>  