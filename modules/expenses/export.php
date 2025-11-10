<?php
// modules/expenses/export.php
include_once '../../config/database.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$category = $_GET['category'] ?? '';

// Set headers for Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="pengeluaran_' . date('Y-m-d') . '.xls"');

// Build query
$query = "SELECT e.*, u.name as user_name 
          FROM expenses e
          LEFT JOIN users u ON e.user_id = u.id
          WHERE e.tenant_id = ?
          AND e.expense_date BETWEEN ? AND ?";

$params = [$_SESSION['tenant_id'], $start_date, $end_date];

if (!empty($category)) {
    $query .= " AND e.category = ?";
    $params[] = $category;
}

$query .= " ORDER BY e.expense_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$total_amount = 0;
foreach($expenses as $expense) {
    $total_amount += $expense['amount'];
}

// Output Excel
echo "<table border='1'>";
echo "<tr><th colspan='7' style='background-color: #f8f9fa; font-size: 16px;'>LAPORAN PENGELUARAN</th></tr>";
echo "<tr><th colspan='7'>Periode: " . date('d/m/Y', strtotime($start_date)) . " - " . date('d/m/Y', strtotime($end_date)) . "</th></tr>";
echo "<tr><th colspan='7'>&nbsp;</th></tr>";

// Summary
echo "<tr><th colspan='7' style='background-color: #e9ecef;'>RINGKASAN</th></tr>";
echo "<tr>
        <th>Total Transaksi</th>
        <th>Total Pengeluaran</th>
        <th colspan='5'>Kategori Filter</th>
      </tr>";
echo "<tr>
        <td>" . count($expenses) . "</td>
        <td>Rp " . number_format($total_amount, 0, ',', '.') . "</td>
        <td colspan='5'>" . ($category ? $category : 'Semua Kategori') . "</td>
      </tr>";
echo "<tr><td colspan='7'>&nbsp;</td></tr>";

// Data
echo "<tr><th colspan='7' style='background-color: #e9ecef;'>DATA PENGELUARAN</th></tr>";
echo "<tr>
        <th>Tanggal</th>
        <th>Kategori</th>
        <th>Deskripsi</th>
        <th>Jumlah</th>
        <th>Metode</th>
        <th>No. Bukti</th>
        <th>Dicatat Oleh</th>
      </tr>";

foreach($expenses as $expense) {
    $method_text = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'transfer' => 'Transfer',
        'other' => 'Lainnya'
    ];
    
    echo "<tr>
            <td>" . date('d/m/Y', strtotime($expense['expense_date'])) . "</td>
            <td>" . htmlspecialchars($expense['category']) . "</td>
            <td>" . htmlspecialchars($expense['description']) . "</td>
            <td>Rp " . number_format($expense['amount'], 0, ',', '.') . "</td>
            <td>" . $method_text[$expense['payment_method']] . "</td>
            <td>" . htmlspecialchars($expense['receipt_number'] ?? '-') . "</td>
            <td>" . htmlspecialchars($expense['user_name']) . "</td>
          </tr>";
}

echo "</table>";
exit;
?>