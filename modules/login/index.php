<?php
// modules/login/index.php - VERSI DIPERBAIKI

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, redirect ke dashboard yang sesuai
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../dashboard/");
    }
    exit();
}

include_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();
$error = '';

// Handle form submission
if ($_POST) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    try {
        // Query user dengan tenant info
        $query = "SELECT u.*, t.name as tenant_name, t.is_active as tenant_active, t.settings
                  FROM users u 
                  LEFT JOIN tenants t ON u.tenant_id = t.id 
                  WHERE u.username = ?";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            
            // Cek status user
            if (!$user['is_active']) {
                throw new Exception("Akun Anda tidak aktif! Silakan hubungi administrator.");
            }
            
            // Cek status tenant (kecuali admin)
            if ($user['role'] !== 'admin') {
                if (!$user['tenant_active']) {
                    throw new Exception("Cabang ini tidak aktif! Silakan hubungi administrator.");
                }
            }
            
            // Update last login
            $query_update = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $stmt_update = $db->prepare($query_update);
            $stmt_update->execute([$user['id']]);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['tenant_id'] = $user['tenant_id'];
            $_SESSION['tenant_name'] = $user['tenant_name'];
            $_SESSION['tenant_settings'] = json_decode($user['settings'], true);
            $_SESSION['login_time'] = time();
            
            // Log activity
            include_once '../../includes/auth.php';
            logActivity($db, 'login', "User {$user['username']} logged in", $user['tenant_id'], $user['id']);
            
            // Redirect berdasarkan role
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../dashboard/");
            }
            exit();
            
        } else {
            throw new Exception("Username atau password salah!");
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Login error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - POS Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-store fa-3x text-primary mb-3"></i>
                            <h3>POS Online</h3>
                            <p class="text-muted">Sistem Point of Sale Multi-Cabang</p>
                        </div>
                        
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" required
                                           placeholder="Masukkan username" 
                                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required
                                           placeholder="Masukkan password">
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </button>
                            </div>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="text-center">
                            <p class="mb-2">Belum punya akun?</p>
                            <a href="../register/" class="btn btn-outline-success">
                                <i class="fas fa-store me-2"></i>Daftar Cabang Baru
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3 text-white">
                    <small>&copy; <?php echo date('Y'); ?> POS Online - Multi-Cabang System</small>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>