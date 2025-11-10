<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Date filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Handle delete return
if (isset($_GET['delete_id'])) {
    $query = "DELETE FROM returns WHERE id = ? AND tenant_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']]);
    
    $_SESSION['success'] = "Data retur berhasil dihapus!";
    header("Location: index.php");
    exit();
}

// Build query
$query = "SELECT r.*, t.transaction_code, p.name as product_name, u.name as processed_by
          FROM returns r
          LEFT JOIN transactions t ON r.transaction_id = t.id
          LEFT JOIN products p ON r.product_id = p.id
          LEFT JOIN users u ON r.processed_by = u.id
          WHERE r.tenant_id = ? 
          AND DATE(r.return_date) BETWEEN ? AND ?";

$params = [$_SESSION['tenant_id'], $start_date, $end_date];

if (!empty($status_filter)) {
    $query .= " AND r.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY r.return_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$returns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$query_summary = "SELECT 
                  COUNT(*) as total_returns,
                  SUM(CASE WHEN status = 'approved' THEN quantity ELSE 0 END) as total_quantity,
                  SUM(CASE WHEN status = 'approved' THEN refund_amount ELSE 0 END) as total_refund
                  FROM returns 
                  WHERE tenant_id = ? 
                  AND DATE(return_date) BETWEEN ? AND ?";
                  
$stmt_summary = $db->prepare($query_summary);
$stmt_summary->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Retur Barang</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-undo me-1"></i>Input Retur Baru
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Retur</h5>
                        <h2 class="card-text"><?php echo $summary['total_returns']; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-undo fa-2x"></i>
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
                        <h5 class="card-title">Total Quantity</h5>
                        <h2 class="card-text"><?php echo $summary['total_quantity']; ?> unit</h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-boxes fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Total Pengembalian</h5>
                        <h2 class="card-text">Rp <?php echo number_format($summary['total_refund'], 0, ',', '.'); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-secondary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title">Rata-rata per Retur</h5>
                        <h2 class="card-text">
                            <?php 
                            $avg_refund = $summary['total_returns'] > 0 ? $summary['total_refund'] / $summary['total_returns'] : 0;
                            echo 'Rp ' . number_format($avg_refund, 0, ',', '.');
                            ?>
                        </h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calculator fa-2x"></i>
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
                <label for="status" class="form-label">Status Retur</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                    <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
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
                        <th>Tanggal Retur</th>
                        <th>Kode Transaksi</th>
                        <th>Produk</th>
                        <th>Quantity</th>
                        <th>Alasan</th>
                        <th>Pengembalian</th>
                        <th>Status</th>
                        <th>Ditangani Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($returns) > 0): ?>
                        <?php foreach($returns as $retur): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($retur['return_date'])); ?></td>
                                <td>
                                    <a href="../transactions/detail.php?id=<?php echo $retur['transaction_id']; ?>" target="_blank" class="text-decoration-none">
                                        <?php echo $retur['transaction_code']; ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($retur['product_name']); ?></td>
                                <td><?php echo $retur['quantity']; ?> unit</td>
                                <td>
                                    <small><?php echo htmlspecialchars($retur['reason']); ?></small>
                                    <?php if (!empty($retur['notes'])): ?>
                                        <br><small class="text-muted">Catatan: <?php echo htmlspecialchars($retur['notes']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>Rp <?php echo number_format($retur['refund_amount'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($retur['status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php elseif ($retur['status'] == 'approved'): ?>
                                        <span class="badge bg-success">Disetujui</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Ditolak</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($retur['processed_by'] ?? '-'); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($retur['status'] == 'pending'): ?>
                                            <a href="process.php?id=<?php echo $retur['id']; ?>&action=approve" class="btn btn-outline-success" title="Setujui">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="process.php?id=<?php echo $retur['id']; ?>&action=reject" class="btn btn-outline-danger" title="Tolak">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $retur['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteModal<?php echo $retur['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Apakah Anda yakin ingin menghapus data retur ini?</p>
                                                    <p class="text-danger">Data yang dihapus tidak dapat dikembalikan!</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <a href="index.php?delete_id=<?php echo $retur['id']; ?>" class="btn btn-danger">Hapus</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fas fa-undo fa-3x mb-3"></i><br>
                                Tidak ada data retur ditemukan.
                                <br>
                                <a href="create.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-undo me-1"></i>Input Retur Pertama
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