<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Date filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT t.*, u.name as cashier_name 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE t.tenant_id = ? 
          AND DATE(t.transaction_date) BETWEEN ? AND ?";

$params = [$_SESSION['tenant_id'], $start_date, $end_date];

if (!empty($search)) {
    $query .= " AND (t.transaction_code LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY t.transaction_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$query_summary = "SELECT 
                  COUNT(*) as total_transactions,
                  COALESCE(SUM(total_amount), 0) as total_sales,
                  COALESCE(SUM(cash_paid), 0) as total_cash
                  FROM transactions 
                  WHERE tenant_id = ? 
                  AND DATE(transaction_date) BETWEEN ? AND ?";
                  
$stmt_summary = $db->prepare($query_summary);
$stmt_summary->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Riwayat Transaksi</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-cash-register me-1"></i>Transaksi Baru
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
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
    
    <div class="col-md-4">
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
    
    <div class="col-md-4">
        <div class="card text-white bg-info">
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
            <div class="col-md-4">
                <label for="search" class="form-label">Cari Kode Transaksi / Kasir</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Kode transaksi atau nama kasir..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Kasir</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Kembali</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transactions) > 0): ?>
                        <?php foreach($transactions as $transaction): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $transaction['transaction_code']; ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($transaction['cashier_name']); ?></td>
                                <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($transaction['cash_paid'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?php echo $transaction['id']; ?>" class="btn btn-outline-primary" target="_blank">
                                            <i class="fas fa-print"></i> Struk
                                        </a>
                                        <a href="detail.php?id=<?php echo $transaction['id']; ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-receipt fa-3x mb-3"></i><br>
                                Tidak ada transaksi ditemukan.
                                <br>
                                <a href="create.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-cash-register me-1"></i>Buat Transaksi Pertama
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>