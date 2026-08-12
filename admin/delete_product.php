<?php
// admin/delete_product.php
session_start();
require_once '../database.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php'); exit;
}
$db = getDB();
$id = intval($_GET['id'] ?? 0);
if ($id) {
    $db->query("DELETE FROM cart WHERE product_id=$id");
    $db->query("DELETE FROM wishlist WHERE product_id=$id");
    $db->query("DELETE FROM products WHERE id=$id");
}
header('Location: add_product.php?deleted=1');
exit;
?>
