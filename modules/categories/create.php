<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_POST) {
    try {
        $name = $_POST['name'];
        $description = $_POST['description'];

        // Check if category name already exists
        $query_check = "SELECT id FROM categories WHERE name = ? AND tenant_id = ?";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->execute([$name, $_SESSION['tenant_id']]);
        if ($stmt_check->fetch()) {
            throw new Exception("Nama kategori sudah digunakan!");
        }

        $query = "INSERT INTO categories (tenant_id, name, description) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['tenant_id'], $name, $description]);

        $_SESSION['success'] = "Kategori berhasil ditambahkan!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tambah Kategori Baru</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Kategori *</label>
                        <input type="text" class="form-control" id="name" name="name" required 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                               placeholder="Contoh: Elektronik, Pakaian, Makanan">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="4" 
                                  placeholder="Deskripsi kategori (opsional)"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Simpan Kategori
                        </button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-lightbulb me-1"></i>Tips Kategori</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-primary">Mengapa menggunakan kategori?</h6>
                    <small class="text-muted">
                        Kategori membantu mengorganisir produk Anda dan memudahkan pencarian.
                    </small>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-primary">Contoh kategori yang baik:</h6>
                    <ul class="small text-muted">
                        <li>Elektronik</li>
                        <li>Pakaian Pria</li>
                        <li>Pakaian Wanita</li>
                        <li>Makanan Ringan</li>
                        <li>Minuman</li>
                        <li>Perlengkapan Rumah</li>
                    </ul>
                </div>
                
                <div>
                    <h6 class="text-primary">Tips:</h6>
                    <ul class="small text-muted">
                        <li>Gunakan nama yang jelas dan deskriptif</li>
                        <li>Hindari kategori yang terlalu spesifik</li>
                        <li>Buat hierarki yang logis</li>
                        <li>Field bertanda * wajib diisi</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>