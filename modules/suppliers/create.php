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
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];

        // Check if supplier name already exists
        $query_check = "SELECT id FROM suppliers WHERE name = ? AND tenant_id = ?";
        $stmt_check = $db->prepare($query_check);
        $stmt_check->execute([$name, $_SESSION['tenant_id']]);
        if ($stmt_check->fetch()) {
            throw new Exception("Nama supplier sudah digunakan!");
        }

        $query = "INSERT INTO suppliers (tenant_id, name, contact_person, phone, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['tenant_id'], $name, $contact_person, $phone, $address]);

        $_SESSION['success'] = "Supplier berhasil ditambahkan!";
        header("Location: index.php");
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tambah Supplier Baru</h1>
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
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Supplier *</label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                                   placeholder="Contoh: PT. Supplier Maju Jaya">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="contact_person" class="form-label">Kontak Person</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person"
                                   value="<?php echo isset($_POST['contact_person']) ? htmlspecialchars($_POST['contact_person']) : ''; ?>"
                                   placeholder="Nama penanggung jawab">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Nomor Telepon</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="text" class="form-control" id="phone" name="phone"
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                       placeholder="Contoh: 021-1234567">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="4" 
                                  placeholder="Alamat lengkap supplier"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Simpan Supplier
                        </button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0"><i class="fas fa-lightbulb me-1"></i>Tips Supplier</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-primary">Mengapa mengelola supplier?</h6>
                    <small class="text-muted">
                        Supplier yang terkelola dengan baik membantu dalam:
                    </small>
                    <ul class="small text-muted mt-1">
                        <li>Tracking sumber produk</li>
                        <li>Manajemen pembelian dan restock</li>
                        <li>Analisis kinerja pemasok</li>
                        <li>Komunikasi yang lebih baik</li>
                    </ul>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-primary">Informasi yang penting:</h6>
                    <ul class="small text-muted">
                        <li><strong>Nama Supplier:</strong> Nama resmi perusahaan</li>
                        <li><strong>Kontak Person:</strong> Orang yang bisa dihubungi</li>
                        <li><strong>Telepon:</strong> Nomor untuk komunikasi</li>
                        <li><strong>Alamat:</strong> Lokasi supplier</li>
                    </ul>
                </div>
                
                <div>
                    <h6 class="text-primary">Field wajib:</h6>
                    <ul class="small text-muted">
                        <li>Hanya <strong>Nama Supplier</strong> yang wajib diisi</li>
                        <li>Informasi kontak membantu komunikasi</li>
                        <li>Alamat penting untuk pengiriman</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>