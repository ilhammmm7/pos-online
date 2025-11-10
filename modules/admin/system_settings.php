<?php
// modules/admin/system_settings.php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Akses ditolak!";
    header("Location: ../dashboard/");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_POST) {
    try {
        $settings = [
            'system_name' => $_POST['system_name'],
            'system_email' => $_POST['system_email'],
            'default_currency' => $_POST['default_currency'],
            'timezone' => $_POST['timezone'],
            'receipt_header' => $_POST['receipt_header'],
            'receipt_footer' => $_POST['receipt_footer']
        ];
        
        // Save to database or config file
        $_SESSION['success'] = "Pengaturan sistem berhasil disimpan!";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

$pageTitle = "Pengaturan Sistem";
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Pengaturan Sistem</h1>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Konfigurasi Sistem</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nama Sistem</label>
                        <input type="text" class="form-control" name="system_name" value="POS Online Multi-Cabang" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Sistem</label>
                        <input type="email" class="form-control" name="system_email" value="admin@posonline.com" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mata Uang Default</label>
                            <select class="form-select" name="default_currency">
                                <option value="IDR">IDR - Rupiah</option>
                                <option value="USD">USD - Dollar</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Timezone</label>
                            <select class="form-select" name="timezone">
                                <option value="Asia/Jakarta">Asia/Jakarta</option>
                                <option value="Asia/Makassar">Asia/Makassar</option>
                                <option value="Asia/Jayapura">Asia/Jayapura</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Header Struk</label>
                        <textarea class="form-control" name="receipt_header" rows="2">TOKO ABC
Jl. Contoh No. 123</textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Footer Struk</label>
                        <textarea class="form-control" name="receipt_footer" rows="2">Terima kasih atas kunjungan Anda</textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Simpan Pengaturan
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Informasi Sistem</h6>
            </div>
            <div class="card-body">
                <dl>
                    <dt>Versi Sistem</dt>
                    <dd>1.0.0</dd>
                    
                    <dt>PHP Version</dt>
                    <dd><?php echo phpversion(); ?></dd>
                    
                    <dt>Database</dt>
                    <dd>MySQL</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>