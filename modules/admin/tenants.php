<?php
// modules/admin/tenants.php - REMOVED: Subscription features

include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

// Only admin can access this page
if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Akses ditolak! Halaman ini hanya untuk administrator.";
    header("Location: ../dashboard/");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle actions
if (isset($_GET['action'])) {
    $tenant_id = $_GET['id'];
    
    switch ($_GET['action']) {
        case 'activate':
            $query = "UPDATE tenants SET is_active = TRUE WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$tenant_id]);
            $_SESSION['success'] = "Cabang berhasil diaktifkan!";
            break;
            
        case 'deactivate':
            $query = "UPDATE tenants SET is_active = FALSE WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$tenant_id]);
            $_SESSION['success'] = "Cabang berhasil dinonaktifkan!";
            break;
            
        case 'delete':
            // Cek apakah ada transaksi
            $query_check = "SELECT COUNT(*) as count FROM transactions WHERE tenant_id = ?";
            $stmt_check = $db->prepare($query_check);
            $stmt_check->execute([$tenant_id]);
            $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus cabang yang sudah memiliki data transaksi!";
            } else {
                try {
                    $db->beginTransaction();
                    
                    // Hapus data yang terkait di urutan yang benar
                    $tables = [
                        'products',
                        'categories',
                        'users'
                    ];
                    
                    foreach ($tables as $table) {
                        $query = "DELETE FROM {$table} WHERE tenant_id = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$tenant_id]);
                    }
                    
                    // Setelah semua child records dihapus, baru hapus tenant
                    $query = "DELETE FROM tenants WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$tenant_id]);
                    
                    $db->commit();
                    $_SESSION['success'] = "Cabang berhasil dihapus beserta semua data terkait!";
                } catch (Exception $e) {
                    $db->rollBack();
                    $_SESSION['error'] = "Gagal menghapus cabang: " . $e->getMessage();
                }
            }
            break;
    }
    
    header("Location: tenants.php");
    exit();
}

// PERBAIKAN: Handle registration approvals - User bukan admin
if (isset($_GET['approve_reg'])) {
    $reg_id = $_GET['approve_reg'];
    
    try {
        $db->beginTransaction();
        
        // Get registration data
        $query = "SELECT * FROM tenant_registrations WHERE id = ? AND status = 'pending'";
        $stmt = $db->prepare($query);
        $stmt->execute([$reg_id]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$registration) {
            throw new Exception("Registrasi tidak ditemukan atau sudah diproses!");
        }
        
        // Create tenant TANPA subscription
        $query_tenant = "INSERT INTO tenants (name, email, phone, address, settings, is_active) 
                        VALUES (?, ?, ?, ?, ?, TRUE)";
        $stmt_tenant = $db->prepare($query_tenant);
        $tenant_settings = json_encode([
            'receipt_header' => $registration['company_name'],
            'receipt_footer' => 'Terima kasih atas kunjungan Anda',
            'tax_enabled' => false,
            'tax_rate' => 0,
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta'
        ]);
        $stmt_tenant->execute([
            $registration['company_name'],
            $registration['email'],
            $registration['phone'],
            $registration['address'],
            $tenant_settings
        ]);
        $tenant_id = $db->lastInsertId();
        
        // PERBAIKAN: Create user dengan role 'manager' bukan 'admin'
        $query_user = "INSERT INTO users (tenant_id, username, password, name, role, is_active) 
                      VALUES (?, ?, ?, ?, 'manager', TRUE)";
        $stmt_user = $db->prepare($query_user);
        $stmt_user->execute([
            $tenant_id,
            $registration['username'],
            $registration['password_hash'], // Use already hashed password
            $registration['owner_name']
        ]);
        $user_id = $db->lastInsertId();
        
        // Update registration status
        $query_update = "UPDATE tenant_registrations 
                        SET status = 'approved', 
                            approved_at = NOW(), 
                            approved_by = ?, 
                            notes = CONCAT('Disetujui oleh admin. Tenant ID: ', ?, ', User ID: ', ?)
                        WHERE id = ?";
        $stmt_update = $db->prepare($query_update);
        $stmt_update->execute([$_SESSION['user_id'], $tenant_id, $user_id, $reg_id]);
        
        // Create default categories for new tenant
        $default_categories = [
            ['Elektronik', 'Produk elektronik dan gadget'],
            ['Pakaian', 'Pakaian pria, wanita, dan anak'],
            ['Makanan', 'Makanan dan minuman'],
            ['Aksesoris', 'Aksesoris dan perlengkapan'],
            ['Lainnya', 'Kategori lainnya']
        ];
        
        $query_cat = "INSERT INTO categories (tenant_id, name, description) VALUES (?, ?, ?)";
        $stmt_cat = $db->prepare($query_cat);
        foreach ($default_categories as $cat) {
            $stmt_cat->execute([$tenant_id, $cat[0], $cat[1]]);
        }
        
        // Send welcome email (implement this later)
        // sendWelcomeEmail($registration['email'], $registration['username'], $tenant_id);
        
        $db->commit();
        $_SESSION['success'] = "Registrasi cabang berhasil disetujui! 
                               <br>Tenant ID: {$tenant_id}
                               <br>Username: {$registration['username']} (Role: Manager)";
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header("Location: tenants.php");
    exit();
}

// Handle registration rejection
if (isset($_GET['reject_reg'])) {
    $reg_id = $_GET['reject_reg'];
    $notes = $_POST['reject_notes'] ?? 'Ditolak oleh administrator';
    
    $query = "UPDATE tenant_registrations 
             SET status = 'rejected', 
                 approved_at = NOW(), 
                 approved_by = ?, 
                 notes = ? 
             WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $notes, $reg_id]);
    
    // Send rejection email (implement later)
    // sendRejectionEmail($reg_email, $notes);
    
    $_SESSION['success'] = "Registrasi cabang berhasil ditolak!";
    header("Location: tenants.php");
    exit();
}

// Get all tenants with additional info - REMOVED: subscription fields
$query_tenants = "SELECT t.*, 
                  (SELECT COUNT(*) FROM users WHERE tenant_id = t.id) as user_count,
                  (SELECT COUNT(*) FROM products WHERE tenant_id = t.id) as product_count,
                  (SELECT COUNT(*) FROM transactions WHERE tenant_id = t.id) as transaction_count
                  FROM tenants t 
                  ORDER BY t.created_at DESC";
$stmt_tenants = $db->prepare($query_tenants);
$stmt_tenants->execute();
$tenants = $stmt_tenants->fetchAll(PDO::FETCH_ASSOC);

// Get pending registrations
$query_registrations = "SELECT * FROM tenant_registrations WHERE status = 'pending' ORDER BY created_at DESC";
$stmt_registrations = $db->prepare($query_registrations);
$stmt_registrations->execute();
$pending_registrations = $stmt_registrations->fetchAll(PDO::FETCH_ASSOC);

// Get recently approved/rejected registrations
$query_recent = "SELECT * FROM tenant_registrations WHERE status != 'pending' ORDER BY approved_at DESC LIMIT 5";
$stmt_recent = $db->prepare($query_recent);
$stmt_recent->execute();
$recent_registrations = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);
?>

<?php
$pageTitle = "Kelola Cabang";
include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manajemen Cabang & Pendaftaran</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-tachometer-alt me-1"></i>Dashboard Admin
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Pending Registrations -->
<?php if (count($pending_registrations) > 0): ?>
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="card-title mb-0">
            <i class="fas fa-clock me-2"></i> Pendaftaran Menunggu Persetujuan
            <span class="badge bg-dark ms-2"><?php echo count($pending_registrations); ?></span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Perusahaan</th>
                        <th>Pemilik</th>
                        <th>Kontak</th>
                        <th>Username</th>
                        <th>Tanggal</th>
                        <th>Kode Verifikasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pending_registrations as $reg): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($reg['company_name']); ?></strong>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($reg['address'], 0, 50)); ?>...</small>
                            </td>
                            <td><?php echo htmlspecialchars($reg['owner_name']); ?></td>
                            <td>
                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($reg['email']); ?><br>
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($reg['phone']); ?>
                            </td>
                            <td><code><?php echo htmlspecialchars($reg['username']); ?></code></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($reg['created_at'])); ?></td>
                            <td>
                                <span class="badge bg-primary"><?php echo $reg['verification_code']; ?></span>
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <a href="tenants.php?approve_reg=<?php echo $reg['id']; ?>" 
                                       class="btn btn-success" 
                                       onclick="return confirm('Setujui pendaftaran cabang ini?\n\nUser akan dibuat dengan role MANAGER (bukan admin).')">
                                        <i class="fas fa-check me-1"></i>Setujui
                                    </a>
                                    <button type="button" class="btn btn-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#rejectModal<?php echo $reg['id']; ?>">
                                        <i class="fas fa-times me-1"></i>Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Reject Modal -->
                        <div class="modal fade" id="rejectModal<?php echo $reg['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="tenants.php?reject_reg=<?php echo $reg['id']; ?>">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title">Tolak Pendaftaran</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Tolak pendaftaran <strong><?php echo htmlspecialchars($reg['company_name']); ?></strong>?</p>
                                            <div class="mb-3">
                                                <label for="reject_notes" class="form-label">Alasan Penolakan *</label>
                                                <textarea class="form-control" id="reject_notes" name="reject_notes" rows="3" required 
                                                          placeholder="Berikan alasan penolakan yang jelas..."></textarea>
                                            </div>
                                            <div class="alert alert-warning">
                                                <small><i class="fas fa-exclamation-triangle me-1"></i>Pendaftar akan menerima notifikasi penolakan.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger">Tolak Pendaftaran</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Active Tenants -->
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">
            <i class="fas fa-store me-2"></i> Semua Cabang Terdaftar
            <span class="badge bg-light text-dark ms-2"><?php echo count($tenants); ?></span>
        </h5>
    </div>
    <div class="card-body">
        <?php if (count($tenants) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nama Cabang</th>
                            <th>Kontak</th>
                            <th>Users</th>
                            <th>Produk</th>
                            <th>Transaksi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tenants as $tenant): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($tenant['name']); ?></strong>
                                    <br><small class="text-muted">ID: <?php echo $tenant['id']; ?></small>
                                </td>
                                <td>
                                    <?php if ($tenant['email']): ?>
                                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($tenant['email']); ?><br>
                                    <?php endif; ?>
                                    <?php if ($tenant['phone']): ?>
                                        <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($tenant['phone']); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $tenant['user_count']; ?> users</span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $tenant['product_count']; ?> produk</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $tenant['transaction_count']; ?> transaksi</span>
                                </td>
                                <td>
                                    <?php if ($tenant['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($tenant['is_active']): ?>
                                            <a href="tenants.php?action=deactivate&id=<?php echo $tenant['id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Nonaktifkan" 
                                               onclick="return confirm('Nonaktifkan cabang ini?')">
                                                <i class="fas fa-pause"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="tenants.php?action=activate&id=<?php echo $tenant['id']; ?>" 
                                               class="btn btn-outline-success" 
                                               title="Aktifkan" 
                                               onclick="return confirm('Aktifkan cabang ini?')">
                                                <i class="fas fa-play"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $tenant['id']; ?>">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $tenant['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>

                                    <!-- Detail Modal -->
                                    <div class="modal fade" id="detailModal<?php echo $tenant['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-info text-white">
                                                    <h5 class="modal-title">Detail Cabang</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <dl class="row">
                                                        <dt class="col-sm-4">Nama Cabang:</dt>
                                                        <dd class="col-sm-8"><?php echo htmlspecialchars($tenant['name']); ?></dd>
                                                        
                                                        <dt class="col-sm-4">Email:</dt>
                                                        <dd class="col-sm-8"><?php echo htmlspecialchars($tenant['email'] ?? '-'); ?></dd>
                                                        
                                                        <dt class="col-sm-4">Telepon:</dt>
                                                        <dd class="col-sm-8"><?php echo htmlspecialchars($tenant['phone'] ?? '-'); ?></dd>
                                                        
                                                        <dt class="col-sm-4">Alamat:</dt>
                                                        <dd class="col-sm-8"><?php echo nl2br(htmlspecialchars($tenant['address'] ?? '-')); ?></dd>
                                                        
                                                        <dt class="col-sm-4">Jumlah Users:</dt>
                                                        <dd class="col-sm-8"><?php echo $tenant['user_count']; ?> users</dd>
                                                        
                                                        <dt class="col-sm-4">Jumlah Produk:</dt>
                                                        <dd class="col-sm-8"><?php echo $tenant['product_count']; ?> produk</dd>
                                                        
                                                        <dt class="col-sm-4">Jumlah Transaksi:</dt>
                                                        <dd class="col-sm-8"><?php echo $tenant['transaction_count']; ?> transaksi</dd>
                                                        
                                                        <dt class="col-sm-4">Tanggal Dibuat:</dt>
                                                        <dd class="col-sm-8"><?php echo date('d F Y H:i', strtotime($tenant['created_at'])); ?></dd>
                                                        
                                                        <dt class="col-sm-4">Status:</dt>
                                                        <dd class="col-sm-8">
                                                            <?php if ($tenant['is_active']): ?>
                                                                <span class="badge bg-success">Aktif</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Nonaktif</span>
                                                            <?php endif; ?>
                                                        </dd>
                                                    </dl>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteModal<?php echo $tenant['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Hapus cabang <strong>"<?php echo htmlspecialchars($tenant['name']); ?>"</strong>?</p>
                                                    <?php if ($tenant['transaction_count'] > 0): ?>
                                                        <div class="alert alert-danger">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                                            Cabang ini memiliki <strong><?php echo $tenant['transaction_count']; ?> transaksi</strong>.
                                                            Penghapusan tidak diperbolehkan!
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-warning">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                                            Semua data cabang ini akan dihapus permanen termasuk:
                                                            <ul class="mb-0">
                                                                <li><?php echo $tenant['user_count']; ?> users</li>
                                                                <li><?php echo $tenant['product_count']; ?> produk</li>
                                                            </ul>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <?php if ($tenant['transaction_count'] == 0): ?>
                                                        <a href="tenants.php?action=delete&id=<?php echo $tenant['id']; ?>" 
                                                           class="btn btn-danger" 
                                                           onclick="return confirm('Hapus cabang permanen? Tindakan ini tidak dapat dibatalkan!')">
                                                            Hapus Permanen
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-store fa-4x mb-3"></i>
                <h5>Belum ada cabang terdaftar</h5>
                <p>Cabang akan muncul setelah pendaftaran disetujui</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Registrations -->
<?php if (count($recent_registrations) > 0): ?>
<div class="card mt-4 shadow-sm">
    <div class="card-header bg-secondary text-white">
        <h6 class="card-title mb-0">
            <i class="fas fa-history me-2"></i>Riwayat Pendaftaran Terbaru
        </h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Perusahaan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Diproses</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_registrations as $reg): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reg['company_name']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($reg['created_at'])); ?></td>
                            <td>
                                <?php if ($reg['status'] == 'approved'): ?>
                                    <span class="badge bg-success">Disetujui</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($reg['approved_at'])); ?></td>
                            <td><small><?php echo htmlspecialchars($reg['notes'] ?? '-'); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include_once '../../includes/footer.php'; ?>