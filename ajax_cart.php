<?php
// ajax_cart.php - Handle cart AJAX requests
session_start();
require_once 'database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

$db     = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$uid    = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$sid    = $db->real_escape_string($_SESSION['session_id']);

function getCartCount($db, $uid, $sid) {
    if ($uid) {
        $r = $db->query("SELECT SUM(quantity) as t FROM cart WHERE user_id=$uid");
    } else {
        $r = $db->query("SELECT SUM(quantity) as t FROM cart WHERE session_id='$sid'");
    }
    return intval($r->fetch_assoc()['t'] ?? 0);
}

function getCartSubtotal($db, $uid, $sid) {
    if ($uid) {
        $r = $db->query("SELECT SUM(c.quantity * COALESCE(NULLIF(p.sale_price,0), p.price)) as t FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=$uid");
    } else {
        $r = $db->query("SELECT SUM(c.quantity * COALESCE(NULLIF(p.sale_price,0), p.price)) as t FROM cart c JOIN products p ON c.product_id=p.id WHERE c.session_id='$sid'");
    }
    return floatval($r->fetch_assoc()['t'] ?? 0);
}

function getCartSummary($db, $uid, $sid) {
    $subtotal = getCartSubtotal($db, $uid, $sid);
    $shipping = ($subtotal > 0 && $subtotal < 500) ? 100 : 0;
    $total    = $subtotal + $shipping;
    return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $total];
}

function getLineTotal($db, $cartId, $uid, $sid) {
    if ($uid) {
        $r = $db->query("SELECT c.quantity * COALESCE(NULLIF(p.sale_price,0), p.price) as lt FROM cart c JOIN products p ON c.product_id=p.id WHERE c.id=$cartId AND c.user_id=$uid LIMIT 1");
    } else {
        $r = $db->query("SELECT c.quantity * COALESCE(NULLIF(p.sale_price,0), p.price) as lt FROM cart c JOIN products p ON c.product_id=p.id WHERE c.id=$cartId AND c.session_id='$sid' LIMIT 1");
    }
    $row = $r ? $r->fetch_assoc() : null;
    return $row ? floatval($row['lt']) : 0;
}

switch ($action) {
    case 'add':
        $productId = intval($_POST['product_id'] ?? 0);
        $qty       = max(1, intval($_POST['quantity'] ?? 1));
        if (!$productId) { echo json_encode(['success'=>false,'message'=>'Invalid product.']); exit; }

        // Check product exists
        $pCheck = $db->query("SELECT id FROM products WHERE id=$productId LIMIT 1");
        if (!$pCheck->num_rows) { echo json_encode(['success'=>false,'message'=>'Product not found.']); exit; }

        if ($uid) {
            $exists = $db->query("SELECT id, quantity FROM cart WHERE user_id=$uid AND product_id=$productId LIMIT 1")->fetch_assoc();
            if ($exists) {
                $newQty = $exists['quantity'] + $qty;
                $db->query("UPDATE cart SET quantity=$newQty WHERE id={$exists['id']}");
            } else {
                $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($uid, $productId, $qty)");
            }
        } else {
            $exists = $db->query("SELECT id, quantity FROM cart WHERE session_id='$sid' AND product_id=$productId LIMIT 1")->fetch_assoc();
            if ($exists) {
                $newQty = $exists['quantity'] + $qty;
                $db->query("UPDATE cart SET quantity=$newQty WHERE id={$exists['id']}");
            } else {
                $db->query("INSERT INTO cart (session_id, product_id, quantity) VALUES ('$sid', $productId, $qty)");
            }
        }
        echo json_encode(['success'=>true,'cart_count'=>getCartCount($db,$uid,$sid),'message'=>'Added to cart!']);
        break;

    case 'update':
        $cartId = intval($_POST['cart_id'] ?? 0);
        $qty    = max(1, intval($_POST['quantity'] ?? 1));
        if ($uid) {
            $db->query("UPDATE cart SET quantity=$qty WHERE id=$cartId AND user_id=$uid");
        } else {
            $db->query("UPDATE cart SET quantity=$qty WHERE id=$cartId AND session_id='$sid'");
        }
        $summary   = getCartSummary($db, $uid, $sid);
        $lineTotal = getLineTotal($db, $cartId, $uid, $sid);
        echo json_encode(['success'=>true,'cart_count'=>getCartCount($db,$uid,$sid),'line_total'=>$lineTotal,'subtotal'=>$summary['subtotal'],'shipping'=>$summary['shipping'],'total'=>$summary['total']]);
        break;

    case 'remove':
        $cartId = intval($_POST['cart_id'] ?? 0);
        if ($uid) {
            $db->query("DELETE FROM cart WHERE id=$cartId AND user_id=$uid");
        } else {
            $db->query("DELETE FROM cart WHERE id=$cartId AND session_id='$sid'");
        }
        $summary = getCartSummary($db, $uid, $sid);
        echo json_encode(['success'=>true,'cart_count'=>getCartCount($db,$uid,$sid),'subtotal'=>$summary['subtotal'],'shipping'=>$summary['shipping'],'total'=>$summary['total']]);
        break;

    case 'clear':
        if ($uid) {
            $db->query("DELETE FROM cart WHERE user_id=$uid");
        } else {
            $db->query("DELETE FROM cart WHERE session_id='$sid'");
        }
        header('Location: cart.php'); exit;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action.']);
}
?>
