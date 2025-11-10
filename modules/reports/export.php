<?php
include_once '../../config/database.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_type = $_GET['report_type'] ?? 'daily';

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_penjualan_' . date('Y-m-d') . '.xls"');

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

// Report Data based on type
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
} else {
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
}

$stmt_report = $db->prepare($query_report);
$stmt_report->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$report_data = $stmt_report->fetchAll(PDO::FETCH_ASSOC);

// Best Selling Products
$query_products = "SELECT 
                  p.name as product_name,
                  SUM(td.quantity) as total_sold,
                  SUM(td.subtotal) as total_revenue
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

// Start Excel output
echo "<table border='1'>";
echo "<tr><th colspan='6' style='background-color: #f8f9fa; font-size: 16px;'>LAPORAN PENJUALAN</th></tr>";
echo "<tr><th colspan='6'>Periode: " . date('d/m/Y', strtotime($start_date)) . " - " . date('d/m/Y', strtotime($end_date)) . "</th></tr>";
echo "<tr><th colspan='6'>&nbsp;</th></tr>";

// Summary Section
echo "<tr><th colspan='6' style='background-color: #e9ecef;'>RINGKASAN</th></tr>";
echo "<tr>
        <th>Total Transaksi</th>
        <th>Total Penjualan</th>
        <th>Rata-rata Transaksi</th>
        <th>Total Uang Masuk</th>
        <th colspan='2'>Periode Laporan</th>
      </tr>";
echo "<tr>
        <td>" . $summary['total_transactions'] . "</td>
        <td>Rp " . number_format($summary['total_sales'], 0, ',', '.') . "</td>
        <td>Rp " . number_format($summary['avg_transaction'], 0, ',', '.') . "</td>
        <td>Rp " . number_format($summary['total_cash'], 0, ',', '.') . "</td>
        <td colspan='2'>" . ($report_type == 'daily' ? 'Harian' : 'Mingguan') . "</td>
      </tr>";
echo "<tr><td colspan='6'>&nbsp;</td></tr>";

// Report Data Section
echo "<tr><th colspan='6' style='background-color: #e9ecef;'>DATA PENJUALAN " . ($report_type == 'daily' ? 'HARIAN' : 'MINGGUAN') . "</th></tr>";

if ($report_type == 'daily') {
    echo "<tr>
            <th>Tanggal</th>
            <th>Jumlah Transaksi</th>
            <th>Total Penjualan</th>
            <th>Total Uang Masuk</th>
            <th>Rata-rata per Transaksi</th>
            <th>Hari</th>
          </tr>";
    
    foreach($report_data as $row) {
        $avg = $row['transaction_count'] > 0 ? $row['daily_sales'] / $row['transaction_count'] : 0;
        echo "<tr>
                <td>" . date('d/m/Y', strtotime($row['date'])) . "</td>
                <td>" . $row['transaction_count'] . "</td>
                <td>Rp " . number_format($row['daily_sales'], 0, ',', '.') . "</td>
                <td>Rp " . number_format($row['daily_cash'], 0, ',', '.') . "</td>
                <td>Rp " . number_format($avg, 0, ',', '.') . "</td>
                <td>" . date('l', strtotime($row['date'])) . "</td>
              </tr>";
    }
} else {
    echo "<tr>
            <th>Minggu</th>
            <th>Tahun</th>
            <th>Jumlah Transaksi</th>
            <th>Total Penjualan</th>
            <th>Total Uang Masuk</th>
            <th>Rata-rata per Transaksi</th>
          </tr>";
    
    foreach($report_data as $row) {
        $avg = $row['transaction_count'] > 0 ? $row['weekly_sales'] / $row['transaction_count'] : 0;
        echo "<tr>
                <td>" . $row['week_label'] . "</td>
                <td>" . $row['year'] . "</td>
                <td>" . $row['transaction_count'] . "</td>
                <td>Rp " . number_format($row['weekly_sales'], 0, ',', '.') . "</td>
                <td>Rp " . number_format($row['weekly_cash'], 0, ',', '.') . "</td>
                <td>Rp " . number_format($avg, 0, ',', '.') . "</td>
              </tr>";
    }
}

echo "<tr><td colspan='6'>&nbsp;</td></tr>";

// Best Selling Products Section
echo "<tr><th colspan='6' style='background-color: #e9ecef;'>10 PRODUK TERLARIS</th></tr>";
echo "<tr>
        <th>No</th>
        <th>Nama Produk</th>
        <th>Terjual (Unit)</th>
        <th>Total Pendapatan</th>
        <th>Rata-rata per Item</th>
        <th>% dari Total</th>
      </tr>";

$total_revenue_all = 0;
foreach($best_products as $product) {
    $total_revenue_all += $product['total_revenue'];
}

foreach($best_products as $index => $product) {
    $avg_price = $product['total_sold'] > 0 ? $product['total_revenue'] / $product['total_sold'] : 0;
    $percentage = $total_revenue_all > 0 ? ($product['total_revenue'] / $total_revenue_all) * 100 : 0;
    
    echo "<tr>
            <td>" . ($index + 1) . "</td>
            <td>" . $product['product_name'] . "</td>
            <td>" . $product['total_sold'] . "</td>
            <td>Rp " . number_format($product['total_revenue'], 0, ',', '.') . "</td>
            <td>Rp " . number_format($avg_price, 0, ',', '.') . "</td>
            <td>" . number_format($percentage, 2) . "%</td>
          </tr>";
}

echo "</table>";
exit;
?>