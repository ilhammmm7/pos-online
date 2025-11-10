<?php
include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id']) || !isset($_GET['action'])) {
    $_SESSION['error'] = "Parameter tidak valid!";
    header("Location: index.php");
    exit();
}

$return_id = $_GET['id'];
$action = $_GET['action'];

// Get return data
$query = "SELECT r.*, p.name as product_name, t.transaction_code 
          FROM returns r
          LEFT JOIN products p ON r.product_id = p.id
          LEFT JOIN transactions t ON r.transaction_id = t.id
          WHERE r.id = ? AND r.tenant_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$return_id, $_SESSION['tenant_id']]);
$return_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$return_data) {
    $_SESSION['error'] = "Data retur tidak ditemukan!";
    header("Location: index.php");
    exit();
}

if ($return_data['status'] != 'pending') {
    $_SESSION['error'] = "Retur ini sudah diproses sebelumnya!";
    header("Location: index.php");
    exit();
}

try {
    $db->beginTransaction();

    if ($action == 'approve') {
        // Update return status to approved
        $query = "UPDATE returns SET status = 'approved', processed_by = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id'], $return_id]);

        // Update product stock
        $query_stock = "UPDATE products SET stock = stock + ? WHERE id = ? AND tenant_id = ?";
        $stmt_stock = $db->prepare($query_stock);
        $stmt_stock->execute([$return_data['quantity'], $return_data['product_id'], $_SESSION['tenant_id']]);

        $_SESSION['success'] = "Retur berhasil disetujui! Stok produk telah ditambahkan.";

    } elseif ($action == 'reject') {
        // Update return status to rejected
        $query = "UPDATE returns SET status = 'rejected', processed_by = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id'], $return_id]);

        $_SESSION['success'] = "Retur berhasil ditolak!";
    } else {
        throw new Exception("Aksi tidak valid!");
    }

    $db->commit();

} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

header("Location: index.php");
exit();
?>