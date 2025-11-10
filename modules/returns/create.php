<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get recent transactions for dropdown
$query_transactions = "SELECT t.id, t.transaction_code, t.transaction_date, u.name as cashier_name
                      FROM transactions t
                      LEFT JOIN users u ON t.user_id = u.id
                      WHERE t.tenant_id = ?
                      ORDER BY t.transaction_date DESC
                      LIMIT 50";
$stmt_transactions = $db->prepare($query_transactions);
$stmt_transactions->execute([$_SESSION['tenant_id']]);
$transactions = $stmt_transactions->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_POST) {
    try {
        $transaction_id = $_POST['transaction_id'];
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $reason = $_POST['reason'];
        $notes = $_POST['notes'];
        $refund_amount = $_POST['refund_amount'];

        // Validate transaction exists and belongs to tenant
        $query_check = "SELECT * FROM transactions WHERE id = ? AND tenant_id = ?";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->execute([$transaction_id, $_SESSION['tenant_id']]);
        $transaction = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if (!$transaction) {
            throw new Exception("Transaksi tidak valid!");
        }

        // Validate product exists in the transaction
        $query_detail = "SELECT td.*, p.name as product_name, p.price 
                        FROM transaction_details td
                        LEFT JOIN products p ON td.product_id = p.id
                        WHERE td.transaction_id = ? AND td.product_id = ?";
        $stmt_detail = $db->prepare($query_detail);
        $stmt_detail->execute([$transaction_id, $product_id]);
        $transaction_detail = $stmt_detail->fetch(PDO::FETCH_ASSOC);

        if (!$transaction_detail) {
            throw new Exception("Produk tidak ditemukan dalam transaksi ini!");
        }

        // Check if quantity is valid
        if ($quantity > $transaction_detail['quantity']) {
            throw new Exception("Jumlah retur tidak boleh melebihi jumlah pembelian!");
        }

        // Insert return record
        $query = "INSERT INTO returns 
                  (tenant_id, transaction_id, product_id, quantity, reason, notes, refund_amount, processed_by, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $_SESSION['tenant_id'],
            $transaction_id,
            $product_id,
            $quantity,
            $reason,
            $notes,
            $refund_amount,
            $_SESSION['user_id']
        ]);

        $_SESSION['success'] = "Retur berhasil diajukan! Menunggu persetujuan.";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// AJAX endpoint to get transaction details
if (isset($_GET['transaction_id'])) {
    $transaction_id = $_GET['transaction_id'];
    
    // Validate transaction belongs to tenant
    $query_check = "SELECT * FROM transactions WHERE id = ? AND tenant_id = ?";
    $stmt_check = $db->prepare($query_check);
    $stmt_check->execute([$transaction_id, $_SESSION['tenant_id']]);
    
    if ($stmt_check->fetch()) {
        // Get transaction products
        $query_products = "SELECT td.product_id, p.name, p.price, td.quantity as purchased_qty
                          FROM transaction_details td
                          LEFT JOIN products p ON td.product_id = p.id
                          WHERE td.transaction_id = ?";
        $stmt_products = $db->prepare($query_products);
        $stmt_products->execute([$transaction_id]);
        $products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($products);
    } else {
        echo json_encode([]);
    }
    exit;
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Input Retur Barang</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" id="returnForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="transaction_id" class="form-label">Pilih Transaksi *</label>
                            <select class="form-select" id="transaction_id" name="transaction_id" required>
                                <option value="">Pilih Transaksi...</option>
                                <?php foreach($transactions as $transaction): ?>
                                    <option value="<?php echo $transaction['id']; ?>" 
                                            data-date="<?php echo $transaction['transaction_date']; ?>"
                                            data-cashier="<?php echo htmlspecialchars($transaction['cashier_name']); ?>">
                                        <?php echo $transaction['transaction_code']; ?> - 
                                        <?php echo date('d/m/Y H:i', strtotime($transaction['transaction_date'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text" id="transaction_info"></div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="product_id" class="form-label">Pilih Produk *</label>
                            <select class="form-select" id="product_id" name="product_id" required disabled>
                                <option value="">Pilih transaksi terlebih dahulu</option>
                            </select>
                            <div class="form-text" id="product_info"></div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="quantity" class="form-label">Jumlah Retur *</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" required min="1">
                            <div class="form-text">Maksimal: <span id="max_quantity">0</span> unit</div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="refund_amount" class="form-label">Nominal Pengembalian *</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="refund_amount" name="refund_amount" required min="0" step="100">
                            </div>
                            <div class="form-text">Harga satuan: Rp <span id="unit_price">0</span></div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="total_refund" class="form-label">Total Pengembalian</label>
                            <input type="text" class="form-control" id="total_refund" readonly value="Rp 0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label">Alasan Retur *</label>
                        <select class="form-select" id="reason" name="reason" required>
                            <option value="">Pilih Alasan...</option>
                            <option value="Barang cacat">Barang cacat</option>
                            <option value="Tidak sesuai pesanan">Tidak sesuai pesanan</option>
                            <option value="Barang rusak">Barang rusak</option>
                            <option value="Pengiriman terlambat">Pengiriman terlambat</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Catatan Tambahan</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Keterangan tambahan tentang retur..."></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary" id="submit_btn" disabled>
                            <i class="fas fa-paper-plane me-1"></i>Ajukan Retur
                        </button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-info-circle me-1"></i>Informasi Retur</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-primary">Proses Retur:</h6>
                    <ol class="small text-muted">
                        <li>Pilih transaksi asal produk</li>
                        <li>Pilih produk yang akan diretur</li>
                        <li>Masukkan jumlah retur (tidak boleh melebihi jumlah pembelian)</li>
                        <li>Tentukan nominal pengembalian</li>
                        <li>Pilih alasan retur</li>
                        <li>Retur akan berstatus <strong>Pending</strong> sampai disetujui</li>
                    </ol>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-primary">Alasan Retur yang Umum:</h6>
                    <ul class="small text-muted">
                        <li><strong>Barang cacat</strong> - Produk memiliki cacat fisik</li>
                        <li><strong>Tidak sesuai pesanan</strong> - Produk berbeda dengan yang dipesan</li>
                        <li><strong>Barang rusak</strong> - Produk rusak saat diterima</li>
                        <li><strong>Pengiriman terlambat</strong> - Melebihi waktu yang dijanjikan</li>
                        <li><strong>Lainnya</strong> - Alasan khusus lainnya</li>
                    </ul>
                </div>
                
                <div class="alert alert-warning">
                    <small>
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <strong>Perhatian:</strong> Pastikan data retur sesuai dengan transaksi asal.
                        Setelah diajukan, retur perlu disetujui terlebih dahulu sebelum diproses.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const transactionSelect = document.getElementById('transaction_id');
    const productSelect = document.getElementById('product_id');
    const quantityInput = document.getElementById('quantity');
    const refundAmountInput = document.getElementById('refund_amount');
    const totalRefundInput = document.getElementById('total_refund');
    const unitPriceSpan = document.getElementById('unit_price');
    const maxQuantitySpan = document.getElementById('max_quantity');
    const transactionInfo = document.getElementById('transaction_info');
    const productInfo = document.getElementById('product_info');
    const submitBtn = document.getElementById('submit_btn');

    let currentUnitPrice = 0;
    let currentMaxQuantity = 0;

    transactionSelect.addEventListener('change', function() {
        const transactionId = this.value;
        
        if (!transactionId) {
            productSelect.innerHTML = '<option value="">Pilih transaksi terlebih dahulu</option>';
            productSelect.disabled = true;
            resetForm();
            return;
        }

        // Show transaction info
        const selectedOption = this.options[this.selectedIndex];
        const transactionDate = selectedOption.getAttribute('data-date');
        const cashierName = selectedOption.getAttribute('data-cashier');
        transactionInfo.innerHTML = `Tanggal: ${new Date(transactionDate).toLocaleDateString('id-ID')} | Kasir: ${cashierName}`;

        // Fetch products from selected transaction
        fetch(`create.php?transaction_id=${transactionId}`)
            .then(response => response.json())
            .then(products => {
                productSelect.innerHTML = '<option value="">Pilih Produk...</option>';
                products.forEach(product => {
                    const option = document.createElement('option');
                    option.value = product.product_id;
                    option.textContent = `${product.name} - Rp ${product.price.toLocaleString('id-ID')} (Beli: ${product.purchased_qty} unit)`;
                    option.setAttribute('data-price', product.price);
                    option.setAttribute('data-max', product.purchased_qty);
                    productSelect.appendChild(option);
                });
                
                productSelect.disabled = false;
                updateSubmitButton();
            })
            .catch(error => {
                console.error('Error:', error);
                productSelect.innerHTML = '<option value="">Error loading products</option>';
            });
    });

    productSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        
        if (selectedOption && selectedOption.value) {
            currentUnitPrice = parseFloat(selectedOption.getAttribute('data-price'));
            currentMaxQuantity = parseInt(selectedOption.getAttribute('data-max'));
            
            unitPriceSpan.textContent = currentUnitPrice.toLocaleString('id-ID');
            maxQuantitySpan.textContent = currentMaxQuantity;
            quantityInput.max = currentMaxQuantity;
            quantityInput.value = '1';
            
            // Set default refund amount to unit price
            refundAmountInput.value = currentUnitPrice;
            
            productInfo.innerHTML = `Stok tersedia: ${currentMaxQuantity} unit`;
            
            calculateTotalRefund();
        } else {
            resetProductInfo();
        }
        
        updateSubmitButton();
    });

    quantityInput.addEventListener('input', function() {
        if (this.value > currentMaxQuantity) {
            this.value = currentMaxQuantity;
        }
        calculateTotalRefund();
        updateSubmitButton();
    });

    refundAmountInput.addEventListener('input', calculateTotalRefund);

    function calculateTotalRefund() {
        const quantity = parseInt(quantityInput.value) || 0;
        const refundAmount = parseFloat(refundAmountInput.value) || 0;
        const totalRefund = quantity * refundAmount;
        
        totalRefundInput.value = `Rp ${totalRefund.toLocaleString('id-ID')}`;
    }

    function resetForm() {
        productSelect.innerHTML = '<option value="">Pilih transaksi terlebih dahulu</option>';
        productSelect.disabled = true;
        resetProductInfo();
        transactionInfo.innerHTML = '';
        updateSubmitButton();
    }

    function resetProductInfo() {
        currentUnitPrice = 0;
        currentMaxQuantity = 0;
        unitPriceSpan.textContent = '0';
        maxQuantitySpan.textContent = '0';
        quantityInput.value = '';
        refundAmountInput.value = '0';
        totalRefundInput.value = 'Rp 0';
        productInfo.innerHTML = '';
        quantityInput.max = 0;
    }

    function updateSubmitButton() {
        const isTransactionSelected = transactionSelect.value !== '';
        const isProductSelected = productSelect.value !== '';
        const quantity = parseInt(quantityInput.value) || 0;
        const refundAmount = parseFloat(refundAmountInput.value) || 0;
        const reason = document.getElementById('reason').value;
        
        submitBtn.disabled = !(
            isTransactionSelected && 
            isProductSelected && 
            quantity > 0 && 
            quantity <= currentMaxQuantity &&
            refundAmount > 0 &&
            reason !== ''
        );
    }

    // Initial setup
    document.getElementById('reason').addEventListener('change', updateSubmitButton);
});
</script>

<?php include_once '../../includes/footer.php'; ?>