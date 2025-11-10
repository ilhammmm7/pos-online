<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get products for dropdown
$query_products = "SELECT * FROM products WHERE tenant_id = ? AND stock > 0 ORDER BY name";
$stmt_products = $db->prepare($query_products);
$stmt_products->execute([$_SESSION['tenant_id']]);
$products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Transaksi Baru</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <!-- Left Column - Product Selection -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-boxes me-1"></i>Daftar Produk</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <select class="form-select" id="product_select">
                        <option value="">Pilih Produk...</option>
                        <?php foreach($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>" 
                                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-price="<?php echo $product['price']; ?>"
                                    data-stock="<?php echo $product['stock']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?> - 
                                Rp <?php echo number_format($product['price'], 0, ',', '.'); ?> 
                                (Stok: <?php echo $product['stock']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="quantity" class="form-label">Jumlah</label>
                    <input type="number" class="form-control" id="quantity" value="1" min="1">
                </div>
                <button type="button" class="btn btn-primary w-100" id="add_to_cart">
                    <i class="fas fa-cart-plus me-1"></i>Tambah ke Keranjang
                </button>
            </div>
        </div>

        <!-- Quick Product Buttons -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-bolt me-1"></i>Produk Cepat</h6>
            </div>
            <div class="card-body">
                <div class="row g-2" id="quick_products">
                    <?php 
                    // Show first 6 products as quick buttons
                    $quick_products = array_slice($products, 0, 6);
                    foreach($quick_products as $product): 
                    ?>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary w-100 quick-product" 
                                    data-id="<?php echo $product['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-price="<?php echo $product['price']; ?>"
                                    data-stock="<?php echo $product['stock']; ?>">
                                <small>
                                    <?php echo htmlspecialchars($product['name']); ?><br>
                                    <strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong>
                                </small>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - Cart and Payment -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-shopping-cart me-1"></i>Keranjang Belanja</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm" id="cart_table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th width="100">Harga</th>
                                <th width="100">Jumlah</th>
                                <th width="120">Subtotal</th>
                                <th width="60">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cart_items">
                            <!-- Cart items will be added here dynamically -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                <td colspan="2">
                                    <strong id="cart_total">Rp 0</strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (count($products) == 0): ?>
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Tidak ada produk yang tersedia untuk dijual. 
                    <a href="../products/create.php" class="alert-link">Tambah produk terlebih dahulu</a>.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment Section -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-money-bill-wave me-1"></i>Pembayaran</h6>
            </div>
            <div class="card-body">
                <form id="payment_form" action="process.php" method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="total_amount" class="form-label">Total Belanja</label>
                                <input type="text" class="form-control" id="total_amount" name="total_amount" readonly value="0">
                            </div>
                            <div class="mb-3">
                                <label for="cash_paid" class="form-label">Uang Diterima *</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" id="cash_paid" name="cash_paid" required min="0" step="100">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="change_amount" class="form-label">Kembalian</label>
                                <input type="text" class="form-control" id="change_amount" readonly value="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Quick Cash</label>
                                <div class="btn-group-vertical w-100" id="quick_cash_buttons">
                                    <button type="button" class="btn btn-outline-secondary quick-cash" data-amount="50000">Rp 50.000</button>
                                    <button type="button" class="btn btn-outline-secondary quick-cash" data-amount="100000">Rp 100.000</button>
                                    <button type="button" class="btn btn-outline-secondary quick-cash" data-amount="150000">Rp 150.000</button>
                                    <button type="button" class="btn btn-outline-secondary quick-cash" data-amount="200000">Rp 200.000</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden field to store cart data -->
                    <input type="hidden" id="cart_data" name="cart_data" value="">

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success btn-lg" id="process_payment" disabled>
                            <i class="fas fa-check-circle me-1"></i>Proses Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let cart = [];

document.addEventListener('DOMContentLoaded', function() {
    // Add product to cart from dropdown
    document.getElementById('add_to_cart').addEventListener('click', function() {
        const productSelect = document.getElementById('product_select');
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        
        if (!selectedOption.value) {
            alert('Pilih produk terlebih dahulu!');
            return;
        }

        const productId = selectedOption.value;
        const productName = selectedOption.getAttribute('data-name');
        const productPrice = parseInt(selectedOption.getAttribute('data-price'));
        const stock = parseInt(selectedOption.getAttribute('data-stock'));
        const quantity = parseInt(document.getElementById('quantity').value);

        if (quantity < 1) {
            alert('Jumlah harus minimal 1!');
            return;
        }

        if (quantity > stock) {
            alert(`Stok tidak cukup! Stok tersedia: ${stock}`);
            return;
        }

        addToCart(productId, productName, productPrice, quantity);
        updateCartDisplay();
    });

    // Quick product buttons
    document.querySelectorAll('.quick-product').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');
            const productPrice = parseInt(this.getAttribute('data-price'));
            const stock = parseInt(this.getAttribute('data-stock'));

            if (stock <= 0) {
                alert('Stok produk habis!');
                return;
            }

            addToCart(productId, productName, productPrice, 1);
            updateCartDisplay();
        });
    });

    // Quick cash buttons
    document.querySelectorAll('.quick-cash').forEach(button => {
        button.addEventListener('click', function() {
            const amount = parseInt(this.getAttribute('data-amount'));
            document.getElementById('cash_paid').value = amount;
            calculateChange();
        });
    });

    // Calculate change when cash paid changes
    document.getElementById('cash_paid').addEventListener('input', calculateChange);

    // Form submission
    document.getElementById('payment_form').addEventListener('submit', function(e) {
        if (cart.length === 0) {
            e.preventDefault();
            alert('Keranjang belanja kosong!');
            return;
        }

        if (parseInt(document.getElementById('cash_paid').value) < parseInt(document.getElementById('total_amount').value)) {
            e.preventDefault();
            alert('Uang yang dibayarkan kurang!');
            return;
        }

        // Store cart data in hidden field
        document.getElementById('cart_data').value = JSON.stringify(cart);
    });
});

function addToCart(productId, productName, price, quantity) {
    // Check if product already in cart
    const existingItem = cart.find(item => item.productId === productId);
    
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {
        cart.push({
            productId: productId,
            productName: productName,
            price: price,
            quantity: quantity
        });
    }
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

function updateCartDisplay() {
    const cartItems = document.getElementById('cart_items');
    const cartTotal = document.getElementById('cart_total');
    const totalAmount = document.getElementById('total_amount');
    const processButton = document.getElementById('process_payment');

    cartItems.innerHTML = '';
    let total = 0;

    cart.forEach((item, index) => {
        const subtotal = item.price * item.quantity;
        total += subtotal;

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${item.productName}</td>
            <td>Rp ${item.price.toLocaleString('id-ID')}</td>
            <td>${item.quantity}</td>
            <td>Rp ${subtotal.toLocaleString('id-ID')}</td>
            <td>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        cartItems.appendChild(row);
    });

    cartTotal.textContent = `Rp ${total.toLocaleString('id-ID')}`;
    totalAmount.value = total;

    // Enable/disable process button
    processButton.disabled = cart.length === 0;

    // Recalculate change
    calculateChange();
}

function calculateChange() {
    const totalAmount = parseInt(document.getElementById('total_amount').value) || 0;
    const cashPaid = parseInt(document.getElementById('cash_paid').value) || 0;
    const changeAmount = document.getElementById('change_amount');

    const change = cashPaid - totalAmount;
    changeAmount.value = change >= 0 ? `Rp ${change.toLocaleString('id-ID')}` : 'Uang kurang!';
}
</script>

<style>
.quick-product {
    height: 60px;
    font-size: 0.8rem;
    white-space: normal;
}
</style>

<?php include_once '../../includes/footer.php'; ?>