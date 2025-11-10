<?php
// includes/header.php - VERSI DIPERBAIKI
ob_start(); // Tambahkan di paling atas file

// Cek session status
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem POS XYZ - <?php echo $_SESSION['tenant_name'] ?? 'Multi-Cabang'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #343a40 0%, #2c3034 100%);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: #dee2e6;
            border-radius: 8px;
            margin: 2px 8px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover {
            background-color: #495057;
            color: #fff;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background-color: #007bff;
            color: white;
        }
        .tenant-badge {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 0.9rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .admin-badge {
            background: linear-gradient(45deg, #dc3545, #c82333);
            color: white;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 0.9rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .navbar-custom {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .border-left-primary { border-left: 0.25rem solid #4e73df !important; }
        .border-left-success { border-left: 0.25rem solid #1cc88a !important; }
        .border-left-warning { border-left: 0.25rem solid #f6c23e !important; }
        .border-left-danger { border-left: 0.25rem solid #e74a3b !important; }
        .border-left-info { border-left: 0.25rem solid #36b9cc !important; }
        .border-left-secondary { border-left: 0.25rem solid #858796 !important; }
        .text-xs { font-size: 0.7rem; }
    </style>
</head>
<body>
    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <div class="admin-badge d-inline-block mb-2">
                                <i class="fas fa-crown me-1"></i>
                                ADMIN SYSTEM
                            </div>
                            <h5 class="text-white">POS XYZ</h5>
                            <small class="text-white-50">Administrator Panel</small>
                        <?php else: ?>
                            <div class="tenant-badge d-inline-block mb-2">
                                <i class="fas fa-store me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['tenant_name'] ?? 'Cabang'); ?>
                            </div>
                            <h5 class="text-white">POS XYZ</h5>
                            <small class="text-white-50"><?php echo htmlspecialchars($_SESSION['tenant_name'] ?? 'Cabang'); ?> System</small>
                        <?php endif; ?>
                    </div>
                    
                    <ul class="nav flex-column">
                        <!-- Dashboard Link -->
                        <li class="nav-item">
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="../admin/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                                </a>
                            <?php else: ?>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="../dashboard/">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                </a>
                            <?php endif; ?>
                        </li>

                        <!-- Menu untuk Cabang (Non-Admin) -->
                        <?php if ($_SESSION['role'] !== 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="../transactions/">
                                    <i class="fas fa-cash-register me-2"></i>Transaksi
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../products/">
                                    <i class="fas fa-box me-2"></i>Produk
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../categories/">
                                    <i class="fas fa-tags me-2"></i>Kategori
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../suppliers/">
                                    <i class="fas fa-truck me-2"></i>Supplier
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../returns/">
                                    <i class="fas fa-undo me-2"></i>Retur
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../reports/">
                                    <i class="fas fa-chart-bar me-2"></i>Laporan
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Menu untuk Admin -->
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item mt-3">
                            <hr class="text-white-50">
                            <small class="text-white-50 ms-3">MANAJEMEN SISTEM</small>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'tenants.php' ? 'active' : ''; ?>" href="../admin/tenants.php">
                                <i class="fas fa-store me-2"></i>Kelola Cabang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="../admin/users.php">
                                <i class="fas fa-users me-2"></i>Kelola User
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/system_settings.php">
                                <i class="fas fa-cog me-2"></i>Pengaturan Sistem
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <hr class="text-white-50">
                            <small class="text-white-50 ms-3">MONITORING</small>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../reports/global.php">
                                <i class="fas fa-chart-bar me-2"></i>Laporan Global
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/activities.php">
                                <i class="fas fa-history me-2"></i>Aktivitas Sistem
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Menu Logout -->
                        <li class="nav-item mt-3">
                            <hr class="text-white-50">
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="../login/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top Navigation -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white mt-3 rounded-3 navbar-custom">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center">
                            <button class="btn btn-outline-secondary d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
                                <i class="fas fa-bars"></i>
                            </button>
                            <span class="navbar-brand mb-0 h1 ms-3">
                                <?php echo $pageTitle ?? 'Dashboard'; ?>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <span class="badge bg-danger ms-2">ADMIN</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <span class="me-3 text-muted">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['name']); ?>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <span class="badge bg-danger ms-1">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-primary ms-1"><?php echo htmlspecialchars($_SESSION['tenant_name']); ?></span>
                                <?php endif; ?>
                            </span>
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-cog"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profil</a></li>
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-bell me-2"></i>Notifikasi</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="../login/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </nav>
    <?php endif; ?>
