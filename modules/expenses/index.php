<?php
// modules/expenses/index.php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Date filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Delete expense
if (isset($_GET['delete_id'])) {
    $query = "DELETE FROM expenses WHERE id = ? AND tenant_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['delete_id'], $_SESSION['tenant_id']]);
    $_SESSION['success'] = "Pengeluaran berhasil dihapus!";
    header("Location: index.php");
    exit();
}

// Get expenses
$query = "SELECT e.*, u.name as user_name 
          FROM expenses e
          LEFT JOIN users u ON e.user_id = u.id
          WHERE e.tenant_id = ?
          AND e.expense_date BETWEEN ? AND ?";

$params = [$_SESSION['tenant_id'], $start_date, $end_date];

if (!empty($category_filter)) {
    $query .= " AND e.category = ?";
    $params[] = $category_filter;
}

$query .= " ORDER BY e.expense_date DESC, e.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$cat_query = "SELECT DISTINCT category FROM expenses WHERE tenant_id = ? ORDER BY category";
$stmt_cat = $db->prepare($cat_query);
$stmt_cat->execute([$_SESSION['tenant_id']]);
$categories = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);

// Statistics
$stats_query = "SELECT 
                COUNT(*) as total_expenses,
                COALESCE(SUM(amount), 0) as total_amount,
                COALESCE(AVG(amount), 0) as avg_amount
                FROM expenses
                WHERE tenant_id = ?
                AND expense_date BETWEEN ? AND ?";
$stmt_stats = $db->prepare($stats_query);
$stmt_stats->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Category breakdown
$cat_breakdown_query = "SELECT 
                        category,
                        COUNT(*) as count,
                        COALESCE(SUM(amount), 0) as total
                        FROM expenses
                        WHERE tenant_id = ?
                        AND expense_date BETWEEN ? AND ?
                        GROUP BY category
                        ORDER BY total DESC";
$stmt_breakdown = $db->prepare($cat_breakdown_query);
$stmt_breakdown->execute([$_SESSION['tenant_id'], $start_date, $end_date]);
$category_breakdown = $stmt_breakdown->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="animate__animated animate__fadeIn">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Manajemen Pengeluaran</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pengeluaran</li>
                </ol>
            </nav>
        </div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Catat Pengeluaran
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show animate__animated animate__bounceIn">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Total Pengeluaran</h6>
                    <h2 class="mb-0">Rp <?php echo number_format($stats['total_amount'], 0, ',', '.'); ?></h2>
                    <small><?php echo $stats['total_expenses']; ?> transaksi</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Rata-rata per Transaksi</h6>
                    <h2 class="mb-0">Rp <?php echo number_format($stats['avg_amount'], 0, ',', '.'); ?></h2>
                    <small>Periode: <?php echo date('d M', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <div class="card-body">
                    <h6 class="mb-3">Kategori Terbanyak</h6>
                    <h2 class="mb-0"><?php echo count($category_breakdown); ?></h2>
                    <small><?php echo isset($category_breakdown[0]) ? htmlspecialchars($category_breakdown[0]['category']) : 'Belum ada'; ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="category">
                                <option value="">Semua Kategori</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter == $cat ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary me-2">Filter</button>
                            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                            <button type="button" class="btn btn-success float-end" onclick="exportToExcel()">
                                <i class="fas fa-file-excel me-2"></i>Export Excel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Expenses List -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Daftar Pengeluaran</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Kategori</th>
                                    <th>Deskripsi</th>
                                    <th>Jumlah</th>
                                    <th>Metode</th>
                                    <th>Dicatat Oleh</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($expenses) > 0): ?>
                                    <?php foreach($expenses as $expense): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($expense['expense_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($expense['category']); ?></span>
                                            </td>
                                            <td>
                                                <div><?php echo htmlspecialchars($expense['description']); ?></div>
                                                <?php if ($expense['receipt_number']): ?>
                                                    <small class="text-muted">No. <?php echo htmlspecialchars($expense['receipt_number']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong>Rp <?php echo number_format($expense['amount'], 0, ',', '.'); ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $method_badge = [
                                                    'cash' => 'bg-success',
                                                    'card' => 'bg-info',
                                                    'transfer' => 'bg-warning',
                                                    'other' => 'bg-secondary'
                                                ];
                                                $method_text = [
                                                    'cash' => 'Tunai',
                                                    'card' => 'Kartu',
                                                    'transfer' => 'Transfer',
                                                    'other' => 'Lainnya'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $method_badge[$expense['payment_method']]; ?>">
                                                    <?php echo $method_text[$expense['payment_method']]; ?>
                                                </span>
                                            </td>
                                            <td><small><?php echo htmlspecialchars($expense['user_name']); ?></small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit.php?id=<?php echo $expense['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $expense['id']; ?>" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>

                                                <!-- Delete Modal -->
                                                <div class="modal fade" id="deleteModal<?php echo $expense['id']; ?>">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Hapus pengeluaran ini?</p>
                                                                <div class="alert alert-warning">
                                                                    <strong>Kategori:</strong> <?php echo htmlspecialchars($expense['category']); ?><br>
                                                                    <strong>Jumlah:</strong> Rp <?php echo number_format($expense['amount'], 0, ',', '.'); ?><br>
                                                                    <strong>Deskripsi:</strong> <?php echo htmlspecialchars($expense['description']); ?>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                <a href="index.php?delete_id=<?php echo $expense['id']; ?>" class="btn btn-danger">Hapus</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fas fa-wallet fa-4x text-muted mb-3"></i>
                                            <h5 class="text-muted">Belum ada pengeluaran</h5>
                                            <p class="text-muted">Catat pengeluaran bisnis Anda untuk tracking yang lebih baik</p>
                                            <a href="create.php" class="btn btn-primary">
                                                <i class="fas fa-plus me-2"></i>Catat Pengeluaran Pertama
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Breakdown -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Breakdown Kategori</h5>
                </div>
                <div class="card-body">
                    <?php if (count($category_breakdown) > 0): ?>
                        <?php foreach($category_breakdown as $cat): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><?php echo htmlspecialchars($cat['category']); ?></span>
                                    <strong>Rp <?php echo number_format($cat['total'], 0, ',', '.'); ?></strong>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar" style="width: <?php echo ($cat['total'] / $stats['total_amount']) * 100; ?>%"></div>
                                </div>
                                <small class="text-muted"><?php echo $cat['count']; ?> transaksi • <?php echo number_format(($cat['total'] / $stats['total_amount']) * 100, 1); ?>%</small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-pie fa-3x mb-3"></i>
                            <p>Belum ada data breakdown</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Categories -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">Kategori Umum</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <?php
                        $common_categories = [
                            'Operasional' => 'cog',
                            'Gaji Karyawan' => 'users',
                            'Sewa Tempat' => 'building',
                            'Utilitas' => 'bolt',
                            'Pemasaran' => 'bullhorn',
                            'Perlengkapan' => 'boxes',
                            'Transportasi' => 'car',
                            'Lain-lain' => 'ellipsis-h'
                        ];
                        foreach($common_categories as $cat => $icon):
                        ?>
                            <a href="create.php?category=<?php echo urlencode($cat); ?>" class="btn btn-outline-primary btn-sm text-start">
                                <i class="fas fa-<?php echo $icon; ?> me-2"></i><?php echo $cat; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    const start_date = '<?php echo $start_date; ?>';
    const end_date = '<?php echo $end_date; ?>';
    const category = '<?php echo $category_filter; ?>';
    window.location.href = `export.php?start_date=${start_date}&end_date=${end_date}&category=${category}`;
}
</script>

<?php include_once '../../includes/footer.php'; ?>
