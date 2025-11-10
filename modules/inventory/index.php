<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Get inventory with stock alerts
$query = "SELECT p.*, c.name as category_name, s.name as supplier_name,
          CASE 
            WHEN p.stock = 0 THEN 'out-of-stock'
            WHEN p.stock <= p.min_stock THEN 'low-stock'
            ELSE 'normal'
          END as stock_status
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN suppliers s ON p.supplier_id = s.id
          WHERE p.tenant_id = ?
          ORDER BY stock_status, p.name";

$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['tenant_id']]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$total_products = count($products);
$low_stock = array_filter($products, fn($p) => $p['stock_status'] === 'low-stock');
$out_of_stock = array_filter($products, fn($p) => $p['stock_status'] === 'out-of-stock');
?>

<?php
$pageTitle = "Manajemen Inventory";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Inventory</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="stock_adjustment.php" class="btn btn-warning me-2">
            <i class="fas fa-adjust me-1"></i>Penyesuaian Stok
        </a>
        <a href="../products/create.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Tambah Produk
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Produk</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_products; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-boxes fa-2x text-gray-300"></i>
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
                            Stok Menipis</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($low_stock); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-left-danger">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Stok Habis</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($out_of_stock); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-times-circle fa-2x text-gray-300"></i>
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
                            Nilai Inventory</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp <?php 
                            $total_value = array_sum(array_map(fn($p) => $p['stock'] * $p['cost_price'], $products));
                            echo number_format($total_value, 0, ',', '.');
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Table -->
<div class="card stat-card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-boxes me-2"></i>Daftar Inventory
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="inventoryTable">
                <thead class="table-dark">
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th>Stok</th>
                        <th>Min Stok</th>
                        <th>Harga Beli</th>
                        <th>Nilai Inventory</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $product): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                            <?php if($product['barcode']): ?>
                                <br><small class="text-muted"><?php echo $product['barcode']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($product['supplier_name'] ?? '-'); ?></td>
                        <td>
                            <span class="fw-bold"><?php echo $product['stock']; ?></span>
                        </td>
                        <td><?php echo $product['min_stock']; ?></td>
                        <td>Rp <?php echo number_format($product['cost_price'], 0, ',', '.'); ?></td>
                        <td>Rp <?php echo number_format($product['stock'] * $product['cost_price'], 0, ',', '.'); ?></td>
                        <td>
                            <?php if($product['stock_status'] === 'out-of-stock'): ?>
                                <span class="badge bg-danger"><i class="fas fa-times me-1"></i>Habis</span>
                            <?php elseif($product['stock_status'] === 'low-stock'): ?>
                                <span class="badge bg-warning"><i class="fas fa-exclamation me-1"></i>Menipis</span>
                            <?php else: ?>
                                <span class="badge bg-success"><i class="fas fa-check me-1"></i>Aman</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="../products/stock_update.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../products/edit.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-cog"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stock Alert Section -->
<?php if(count($low_stock) > 0 || count($out_of_stock) > 0): ?>
<div class="row mt-4">
    <?php if(count($out_of_stock) > 0): ?>
    <div class="col-md-6">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h6 class="card-title mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>Stok Habis
                </h6>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach($out_of_stock as $product): ?>
                    <div class="list-group-item list-group-item-danger">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <small>Stok: 0</small>
                        </div>
                        <p class="mb-1 text-muted">Segera lakukan restock</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if(count($low_stock) > 0): ?>
    <div class="col-md-6">
        <div class="card border-warning">
            <div class="card-header bg-warning text-white">
                <h6 class="card-title mb-0">
                    <i class="fas fa-exclamation-circle me-2"></i>Stok Menipis
                </h6>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach($low_stock as $product): ?>
                    <div class="list-group-item list-group-item-warning">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <small>Stok: <?php echo $product['stock']; ?></small>
                        </div>
                        <p class="mb-1 text-muted">Minimal stok: <?php echo $product['min_stock']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#inventoryTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
        }
    });
});
</script>

<?php include_once '../../includes/footer.php'; ?>