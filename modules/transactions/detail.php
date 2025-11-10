<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get transaction data
$query = "SELECT t.*, u.name as cashier_name 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE t.id = ? AND t.tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_GET['id'], $_SESSION['tenant_id']]);
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: index.php");
    exit();
}

// Get transaction details
$query_details = "SELECT td.*, p.name as product_name 
                 FROM transaction_details td 
                 LEFT JOIN products p ON td.product_id = p.id 
                 WHERE td.transaction_id = ? 
                 ORDER BY td.id";
$stmt_details = $db->prepare($query_details);
$stmt_details->execute([$_GET['id']]);
$details = $stmt_details->fetchAll(PDO::FETCH_ASSOC);

// Auto print if requested
$auto_print = isset($_GET['print']) && $_GET['print'] == 'true';
?>

<?php if ($auto_print): ?>
<script>
window.onload = function() {
    window.print();
    setTimeout(function() {
        window.location.href = 'create.php';
    }, 1000);
}
</script>
<?php endif; ?>

<div class="container receipt-container">
    <div class="card">
        <div class="card-body">
            <!-- Receipt Header -->
            <div class="text-center mb-4">
                <h4 class="mb-0">TOKO XYZ</h4>
                <p class="text-muted mb-1">Jl. Kelapa dua No. 123, Tangerang</p>
                <p class="text-muted mb-0">Telp: 021-1234567</p>
            </div>

            <!-- Transaction Info -->
            <div class="row mb-3">
                <div class="col-6">
                    <small class="text-muted">Kode Transaksi:</small><br>
                    <strong><?php echo $transaction['transaction_code']; ?></strong>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted">Tanggal:</small><br>
                    <strong><?php echo date('d/m/Y H:i', strtotime($transaction['transaction_date'])); ?></strong>
                </div>
            </div>

            <div class="mb-3">
                <small class="text-muted">Kasir:</small><br>
                <strong><?php echo htmlspecialchars($transaction['cashier_name']); ?></strong>
            </div>

            <hr>

            <!-- Transaction Details -->
            <div class="table-responsive">
                <table class="table table-sm table-borderless">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Harga</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($details as $detail): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($detail['product_name']); ?></td>
                            <td class="text-end"><?php echo $detail['quantity']; ?></td>
                            <td class="text-end">Rp <?php echo number_format($detail['price'], 0, ',', '.'); ?></td>
                            <td class="text-end">Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <hr>

            <!-- Payment Summary -->
            <div class="row">
                <div class="col-8 text-end"><strong>Total:</strong></div>
                <div class="col-4 text-end"><strong>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></strong></div>
                
                <div class="col-8 text-end">Tunai:</div>
                <div class="col-4 text-end">Rp <?php echo number_format($transaction['cash_paid'], 0, ',', '.'); ?></div>
                
                <div class="col-8 text-end">Kembali:</div>
                <div class="col-4 text-end">Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></div>
            </div>

            <hr>

            <!-- Footer -->
            <div class="text-center mt-4">
                <p class="text-muted mb-1">Terima kasih atas kunjungan Anda</p>
                <p class="text-muted mb-0">Barang yang sudah dibeli tidak dapat ditukar/dikembalikan</p>
            </div>
        </div>
    </div>

    <!-- Action Buttons (Hidden when printing) -->
    <div class="row mt-3 no-print">
        <div class="col-6">
            <a href="index.php" class="btn btn-secondary w-100">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
        <div class="col-6">
            <button onclick="window.print()" class="btn btn-primary w-100">
                <i class="fas fa-print me-1"></i>Cetak Struk
            </button>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    .receipt-container {
        max-width: 80mm !important;
        margin: 0 auto;
    }
    body {
        font-size: 12px;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}

.receipt-container {
    max-width: 400px;
    margin: 0 auto;
}

.table-sm td, .table-sm th {
    padding: 0.25rem;
}
</style>

<?php include_once '../../includes/footer.php'; ?>