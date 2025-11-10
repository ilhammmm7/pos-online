<?php
// Start output buffering at the very beginning
ob_start();

include_once '../../config/database.php';
include_once '../../includes/header.php';
include_once '../../includes/auth.php';

checkAuth();

$database = new Database();
$db = $database->getConnection();

if ($_POST) {
    try {
        $db->beginTransaction();

        // Validate cart data
        $cart_data = json_decode($_POST['cart_data'], true);
        if (empty($cart_data)) {
            throw new Exception("Keranjang belanja kosong!");
        }

        $total_amount = $_POST['total_amount'];
        $cash_paid = $_POST['cash_paid'];
        $change_amount = $cash_paid - $total_amount;

        if ($change_amount < 0) {
            throw new Exception("Uang yang dibayarkan kurang!");
        }

        // Generate transaction code
        $transaction_code = 'TRX-' . date('Ymd') . '-' . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);

        // Insert transaction
        $query = "INSERT INTO transactions 
                  (tenant_id, user_id, transaction_code, total_amount, cash_paid, change_amount) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $_SESSION['tenant_id'],
            $_SESSION['user_id'],
            $transaction_code,
            $total_amount,
            $cash_paid,
            $change_amount
        ]);

        $transaction_id = $db->lastInsertId();

        // Insert transaction details and update stock
        foreach ($cart_data as $item) {
            // Check product stock
            $query_check = "SELECT stock, name FROM products WHERE id = ? AND tenant_id = ?";
            $stmt_check = $db->prepare($query_check);
            $stmt_check->execute([$item['productId'], $_SESSION['tenant_id']]);
            $product = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception("Produk tidak ditemukan!");
            }

            if ($product['stock'] < $item['quantity']) {
                throw new Exception("Stok produk '{$product['name']}' tidak cukup!");
            }

            // Insert transaction detail
            $query_detail = "INSERT INTO transaction_details 
                            (transaction_id, product_id, quantity, price, subtotal) 
                            VALUES (?, ?, ?, ?, ?)";
            
            $subtotal = $item['price'] * $item['quantity'];
            
            $stmt_detail = $db->prepare($query_detail);
            $stmt_detail->execute([
                $transaction_id,
                $item['productId'],
                $item['quantity'],
                $item['price'],
                $subtotal
            ]);

            // Update product stock
            $query_update = "UPDATE products SET stock = stock - ? WHERE id = ? AND tenant_id = ?";
            $stmt_update = $db->prepare($query_update);
            $stmt_update->execute([$item['quantity'], $item['productId'], $_SESSION['tenant_id']]);
        }

        $db->commit();

        // Clear output buffer before redirect
        ob_end_clean();
        
        $_SESSION['success'] = "Transaksi berhasil diproses!";
        header("Location: detail.php?id=" . $transaction_id . "&print=true");
        exit();

    } catch (Exception $e) {
        $db->rollBack();
        ob_end_clean();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: create.php");
        exit();
    }
} else {
    ob_end_clean();
    $_SESSION['error'] = "Invalid request!";
    header("Location: create.php");
    exit();
}
?>