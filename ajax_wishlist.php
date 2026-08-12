<?php
// ajax_wishlist.php
session_start();
require_once 'database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Please login to use wishlist.']);
    exit;
}

$db        = getDB();
$uid       = intval($_SESSION['user_id']);
$productId = intval($_POST['product_id'] ?? 0);
$action    = $_POST['action'] ?? 'toggle';

if (!$productId) { echo json_encode(['success'=>false,'message'=>'Invalid product.']); exit; }

$exists = $db->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$productId LIMIT 1")->fetch_assoc();
if ($exists) {
    $db->query("DELETE FROM wishlist WHERE user_id=$uid AND product_id=$productId");
    echo json_encode(['success'=>true,'in_wishlist'=>false,'message'=>'Removed from wishlist.']);
} else {
    $db->query("INSERT INTO wishlist (user_id, product_id) VALUES ($uid, $productId)");
    echo json_encode(['success'=>true,'in_wishlist'=>true,'message'=>'Added to wishlist!']);
}
?>
