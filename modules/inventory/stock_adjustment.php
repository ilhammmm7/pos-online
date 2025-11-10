<?php
// modules/inventory/stock_adjustment.php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get products
$query = "SELECT p.*, c.name as category_name 
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          WHERE p.tenant_id = ?
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_POST) {
    try {
        $db->beginTransaction();
        
        $adjustments = json_decode($_POST['adjustments'], true);
        $notes = trim($_POST['notes']);
        
        if (empty($adjustments)) {
            throw new Exception("Tidak ada penyesuaian yang dilakukan!");
        }
        
        foreach ($adjustments as $adj) {
            $product_id = $adj['product_id'];
            $old_stock = $adj['old_stock'];
            $new_stock = $adj['new_stock'];
            $difference = $new_stock - $old_stock;
            
            // Update stock
            $query = "UPDATE products SET stock = ? WHERE id = ? AND tenant_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$new_stock, $product_id, $_SESSION['tenant_id']]);
            
            // Log adjustment (you can create stock_adjustments table)
        }
        
        $db->commit();
        $_SESSION['success'] = "Penyesuaian stok berhasil disimpan!";
        header("Location: index.php");
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

$pageTitle = "Penyesuaian Stok";
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Penyesuaian Stok Massal</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Daftar Produk</h5>
    </div>
    <div class="card-body">
        <form method="POST" id="adjustmentForm">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Stok Saat Ini</th>
                            <th>Stok Baru</th>
                            <th>Selisih</th>
                        </tr>
                    </thead>
                    <tbody id="product_list">
                        <?php foreach($products as $product): ?>
                            <tr data-product-id="<?php echo $product['id']; ?>" data-old-stock="<?php echo $product['stock']; ?>">
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                                <td><strong><?php echo $product['stock']; ?></strong></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm new-stock" 
                                           value="<?php echo $product['stock']; ?>" min="0" style="width: 100px;">
                                </td>
                                <td class="difference">0</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Catatan</label>
                <textarea class="form-control" name="notes" rows="2" placeholder="Alasan penyesuaian..."></textarea>
            </div>
            
            <input type="hidden" name="adjustments" id="adjustments_data">
            
            <button type="submit" class="btn btn-primary" id="submit_btn">
                <i class="fas fa-save me-1"></i>Simpan Penyesuaian
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const productRows = document.querySelectorAll('#product_list tr');
    
    productRows.forEach(row => {
        const newStockInput = row.querySelector('.new-stock');
        const oldStock = parseInt(row.getAttribute('data-old-stock'));
        const differenceCell = row.querySelector('.difference');
        
        newStockInput.addEventListener('input', function() {
            const newStock = parseInt(this.value) || 0;
            const diff = newStock - oldStock;
            
            differenceCell.textContent = (diff >= 0 ? '+' : '') + diff;
            differenceCell.className = 'difference';
            
            if (diff > 0) {
                differenceCell.classList.add('text-success');
            } else if (diff < 0) {
                differenceCell.classList.add('text-danger');
            }
        });
    });
    
    document.getElementById('adjustmentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const adjustments = [];
        
        productRows.forEach(row => {
            const productId = row.getAttribute('data-product-id');
            const oldStock = parseInt(row.getAttribute('data-old-stock'));
            const newStock = parseInt(row.querySelector('.new-stock').value) || 0;
            
            if (newStock !== oldStock) {
                adjustments.push({
                    product_id: productId,
                    old_stock: oldStock,
                    new_stock: newStock
                });
            }
        });
        
        if (adjustments.length === 0) {
            alert('Tidak ada perubahan stok yang dilakukan!');
            return;
        }
        
        if (!confirm(`Anda akan mengubah stok dari ${adjustments.length} produk. Lanjutkan?`)) {
            return;
        }
        
        document.getElementById('adjustments_data').value = JSON.stringify(adjustments);
        this.submit();
    });
});
</script>

<?php include_once '../../includes/footer.php'; ?>