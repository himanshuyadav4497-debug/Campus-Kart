<?php
require_once 'config.php';
requireLogin();
verifyCsrf();

$user      = auth();
$listingId = (int)($_POST['listing_id'] ?? 0);

if (!$listingId) { header('Location: index.php'); exit; }

// Toggle favorite
$check = db()->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
$check->execute([$user['id'], $listingId]);

if ($check->fetch()) {
    db()->prepare("DELETE FROM favorites WHERE user_id = ? AND listing_id = ?")
        ->execute([$user['id'], $listingId]);
    flash('Removed from favorites.');
} else {
    db()->prepare("INSERT INTO favorites (user_id, listing_id) VALUES (?,?)")
        ->execute([$user['id'], $listingId]);
    flash('Added to favorites! ❤️');
}

$redirect = $_POST['redirect'] ?? 'favorites.php';
header("Location: $redirect"); exit;
