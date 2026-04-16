<?php
require_once 'config.php';
requireLogin();
verifyCsrf();

$user      = auth();
$action    = $_POST['action']     ?? '';
$listingId = (int)($_POST['listing_id'] ?? 0);
$qty       = max(1, (int)($_POST['quantity'] ?? 1));

if (!$listingId) { header('Location: index.php'); exit; }

// Check listing exists and is active
$stmt = db()->prepare("SELECT id, status FROM listings WHERE id = ?");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing || $listing['status'] !== 'active') {
    flash('This listing is no longer available.', 'error');
    header('Location: index.php'); exit;
}

if ($action === 'add') {
    // Insert or update quantity
    $check = db()->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND listing_id = ?");
    $check->execute([$user['id'], $listingId]);
    $existing = $check->fetch();

    if ($existing) {
        $newQty = $existing['quantity'] + $qty;
        db()->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $existing['id']]);
    } else {
        db()->prepare("INSERT INTO cart (user_id, listing_id, quantity) VALUES (?,?,?)")
            ->execute([$user['id'], $listingId, $qty]);
    }
    flash('Added to cart! 🛒');

} elseif ($action === 'update') {
    if ($qty < 1) {
        db()->prepare("DELETE FROM cart WHERE user_id = ? AND listing_id = ?")
            ->execute([$user['id'], $listingId]);
    } else {
        db()->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND listing_id = ?")
            ->execute([$qty, $user['id'], $listingId]);
    }

} elseif ($action === 'remove') {
    db()->prepare("DELETE FROM cart WHERE user_id = ? AND listing_id = ?")
        ->execute([$user['id'], $listingId]);
    flash('Removed from cart.');
}

$redirect = $_POST['redirect'] ?? 'cart.php';
header("Location: $redirect"); exit;
