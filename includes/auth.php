<?php
// includes/auth.php - VERSI DIPERBAIKI

function checkAuth() {
    // Start session jika belum
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Cek apakah user sudah login
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Anda harus login terlebih dahulu!";
        header("Location: ../login/");
        exit();
    }
    
    // Verifikasi user masih aktif di database
    include_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    try {
        // Cek status user dan tenant
        $query = "SELECT u.is_active as user_active, t.is_active as tenant_active, 
                         u.role, t.name as tenant_name
                  FROM users u 
                  LEFT JOIN tenants t ON u.tenant_id = t.id 
                  WHERE u.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $user_status = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Jika user tidak ditemukan atau tidak aktif
        if (!$user_status || !$user_status['user_active']) {
            session_destroy();
            $_SESSION = array();
            $_SESSION['error'] = "Akun Anda telah dinonaktifkan. Silakan hubungi administrator.";
            header("Location: ../login/");
            exit();
        }
        
        // Jika bukan admin dan tenant tidak aktif
        if ($_SESSION['role'] !== 'admin' && !$user_status['tenant_active']) {
            session_destroy();
            $_SESSION = array();
            $_SESSION['error'] = "Cabang Anda telah dinonaktifkan. Silakan hubungi administrator.";
            header("Location: ../login/");
            exit();
        }
        
        // Update session data jika perlu
        if (!isset($_SESSION['tenant_name']) && $user_status['tenant_name']) {
            $_SESSION['tenant_name'] = $user_status['tenant_name'];
        }
        
    } catch (Exception $e) {
        error_log("Auth check error: " . $e->getMessage());
    }
}

function isAdmin() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    checkAuth();
    
    if (!isAdmin()) {
        $_SESSION['error'] = "Akses ditolak! Halaman ini hanya untuk administrator.";
        header("Location: ../dashboard/");
        exit();
    }
}

function logActivity($db, $action, $description = '', $tenant_id = null, $user_id = null) {
    try {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        $tenant_id = $tenant_id ?? $_SESSION['tenant_id'] ?? null;
        $user_id = $user_id ?? $_SESSION['user_id'] ?? null;
        
        $query = "INSERT INTO activity_logs 
                  (tenant_id, user_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $tenant_id,
            $user_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}
?>