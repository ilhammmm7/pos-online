<?php
// modules/customers/create.php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

if ($_POST) {
    try {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        // Check if phone already exists
        if (!empty($phone)) {
            $check_query = "SELECT id FROM customers WHERE phone = ? AND tenant_id = ?";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([$phone, $_SESSION['tenant_id']]);
            if ($check_stmt->fetch()) {
                throw new Exception("Nomor telepon sudah terdaftar!");
            }
        }
        
        $query = "INSERT INTO customers (tenant_id, name, phone, email, address, is_active) 
                  VALUES (?, ?, ?, ?, ?, 1)";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['tenant_id'], $name, $phone, $email, $address]);
        
        $_SESSION['success'] = "Pelanggan berhasil ditambahkan!";
        header("Location: index.php");
        exit();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = "Tambah Pelanggan";
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tambah Pelanggan Baru</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nama Pelanggan *</label>
                        <input type="text" class="form-control" name="name" required 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nomor Telepon</label>
                            <input type="text" class="form-control" name="phone" 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Simpan Pelanggan
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>