<?php
// modules/register/index.php - PERBAIKAN: User registrasi tidak jadi admin
include_once '../../config/database.php';
include_once '../../includes/header.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_POST) {
    try {
        // Validate input
        $company_name = trim($_POST['company_name']);
        $owner_name = trim($_POST['owner_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Basic validation
        if (empty($company_name) || empty($owner_name) || empty($email) || empty($phone) || empty($address) || empty($username) || empty($password)) {
            throw new Exception("Semua field wajib diisi!");
        }

        if ($password !== $confirm_password) {
            throw new Exception("Konfirmasi password tidak sesuai!");
        }

        if (strlen($password) < 6) {
            throw new Exception("Password minimal 6 karakter!");
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format email tidak valid!");
        }

        // Check if email already exists in tenants or registrations
        $query_check_email = "SELECT id FROM tenant_registrations WHERE email = ? 
                             UNION 
                             SELECT id FROM tenants WHERE email = ?";
        $stmt_check_email = $db->prepare($query_check_email);
        $stmt_check_email->execute([$email, $email]);
        if ($stmt_check_email->fetch()) {
            throw new Exception("Email sudah terdaftar!");
        }

        // Check if username already exists
        $query_check_username = "SELECT id FROM users WHERE username = ?";
        $stmt_check_username = $db->prepare($query_check_username);
        $stmt_check_username->execute([$username]);
        if ($stmt_check_username->fetch()) {
            throw new Exception("Username sudah digunakan!");
        }

        // Validate username format
        if (strlen($username) < 3) {
            throw new Exception("Username minimal 3 karakter!");
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            throw new Exception("Username hanya boleh mengandung huruf, angka, dan underscore!");
        }

        // Generate verification code
        $verification_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert into registration table
        $query = "INSERT INTO tenant_registrations 
                  (company_name, owner_name, email, phone, address, username, password_hash, verification_code, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $company_name,
            $owner_name,
            $email,
            $phone,
            $address,
            $username,
            $hashed_password,
            $verification_code
        ]);

        $registration_id = $db->lastInsertId();

        // Send email notification (optional - implement later)
        // sendVerificationEmail($email, $verification_code);

        $success = "Pendaftaran berhasil! Akun Anda sedang menunggu persetujuan administrator. 
                   <br><strong>Kode verifikasi Anda: {$verification_code}</strong>
                   <br><small>Simpan kode ini untuk referensi.</small>";

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="container">
    <div class="row justify-content-center mt-4">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header text-center bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h4 class="mb-0"><i class="fas fa-store me-2"></i>Pendaftaran Cabang Baru</h4>
                    <small class="opacity-75">Daftarkan bisnis Anda untuk menggunakan sistem POS Online</small>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <hr>
                            <div class="mt-3">
                                <h6 class="alert-heading">Langkah Selanjutnya:</h6>
                                <ol class="mb-3">
                                    <li>Simpan kode verifikasi di atas</li>
                                    <li>Tim kami akan melakukan verifikasi (maks 1x24 jam)</li>
                                    <li>Anda akan menerima email konfirmasi setelah disetujui</li>
                                    <li>Setelah disetujui, login dengan username dan password yang didaftarkan</li>
                                </ol>
                                <div class="d-grid gap-2">
                                    <a href="../login/" class="btn btn-primary btn-lg">
                                        <i class="fas fa-sign-in-alt me-2"></i>Kembali ke Login
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                    <form method="POST" id="registrationForm">
                        <!-- Company Information -->
                        <div class="mb-4">
                            <h5 class="text-primary border-bottom pb-2">
                                <i class="fas fa-building me-2"></i>Informasi Perusahaan
                            </h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="company_name" class="form-label">Nama Perusahaan/Toko *</label>
                                    <input type="text" class="form-control" id="company_name" name="company_name" required 
                                           value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>"
                                           placeholder="Contoh: Toko ABC Jaya">
                                    <div class="form-text">Nama resmi toko/usaha Anda</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="owner_name" class="form-label">Nama Pemilik *</label>
                                    <input type="text" class="form-control" id="owner_name" name="owner_name" required
                                           value="<?php echo isset($_POST['owner_name']) ? htmlspecialchars($_POST['owner_name']) : ''; ?>"
                                           placeholder="Nama lengkap pemilik">
                                    <div class="form-text">Nama lengkap pemilik usaha</div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="mb-4">
                            <h5 class="text-primary border-bottom pb-2">
                                <i class="fas fa-address-book me-2"></i>Informasi Kontak
                            </h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" required
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                               placeholder="email@perusahaan.com">
                                    </div>
                                    <div class="form-text">Email aktif untuk notifikasi</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Telepon *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        <input type="text" class="form-control" id="phone" name="phone" required
                                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                               placeholder="Contoh: 021-1234567">
                                    </div>
                                    <div class="form-text">Nomor telepon yang dapat dihubungi</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Alamat Lengkap *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required
                                          placeholder="Alamat lengkap perusahaan/toko"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                                <div class="form-text">Alamat fisik lokasi usaha</div>
                            </div>
                        </div>

                        <!-- Account Information -->
                        <div class="mb-4">
                            <h5 class="text-primary border-bottom pb-2">
                                <i class="fas fa-user-lock me-2"></i>Informasi Akun
                            </h5>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="username" name="username" required
                                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                               placeholder="Username untuk login" pattern="[a-zA-Z0-9_]+" minlength="3">
                                    </div>
                                    <div class="form-text">Minimal 3 karakter, hanya huruf, angka, dan underscore</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required
                                               placeholder="Minimal 6 karakter" minlength="6">
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Minimal 6 karakter</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Konfirmasi Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required
                                               placeholder="Ketik ulang password" minlength="6">
                                        <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Informasi Penting:</h6>
                            <ul class="mb-0 small">
                                <li>Pendaftaran akan diverifikasi dalam 1x24 jam</li>
                                <li>Anda akan menerima notifikasi email setelah disetujui</li>
                                <li>Akun yang disetujui akan mendapat akses penuh ke sistem POS</li>
                                <li>Support teknis tersedia untuk membantu Anda</li>
                            </ul>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Daftar Sekarang
                            </button>
                            <a href="../login/" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Kembali ke Login
                            </a>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!isset($success)): ?>
            <div class="card mt-3 shadow-sm">
                <div class="card-body text-center">
                    <h6 class="card-title">Sudah Punya Akun?</h6>
                    <p class="card-text text-muted">Login untuk mengakses sistem POS Online</p>
                    <a href="../login/" class="btn btn-success">
                        <i class="fas fa-sign-in-alt me-2"></i>Login ke Sistem
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function() {
        const password = document.getElementById('password');
        const icon = this.querySelector('i');
        if (password.type === 'password') {
            password.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            password.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });

    document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
        const confirmPassword = document.getElementById('confirm_password');
        const icon = this.querySelector('i');
        if (confirmPassword.type === 'password') {
            confirmPassword.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            confirmPassword.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });

    // Form validation
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const username = document.getElementById('username').value;
        const email = document.getElementById('email').value;
        
        // Validate username
        if (username.length < 3) {
            e.preventDefault();
            alert('Username minimal 3 karakter!');
            return;
        }
        
        if (!/^[a-zA-Z0-9_]+$/.test(username)) {
            e.preventDefault();
            alert('Username hanya boleh mengandung huruf, angka, dan underscore!');
            return;
        }
        
        // Validate email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            e.preventDefault();
            alert('Format email tidak valid!');
            return;
        }
        
        // Validate password
        if (password.length < 6) {
            e.preventDefault();
            alert('Password minimal 6 karakter!');
            return;
        }
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Konfirmasi password tidak sesuai!');
            return;
        }
    });

    // Real-time password match indicator
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    confirmPassword.addEventListener('input', function() {
        if (this.value === '') {
            this.classList.remove('is-valid', 'is-invalid');
        } else if (this.value === password.value) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        }
    });
});
</script>

<style>
.card {
    border: none;
    border-radius: 15px;
}

.card-header {
    border-radius: 15px 15px 0 0 !important;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.shadow {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}

.shadow-sm {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
}
</style>

<?php include_once '../../includes/footer.php'; ?>