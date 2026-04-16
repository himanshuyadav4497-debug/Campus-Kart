<?php
require_once 'config.php';
requireLogin();
$user = auth();

$stmt = db()->prepare("
    SELECT l.*, c.name AS cat_name, u.name AS seller_name, f.id AS fav_id
    FROM favorites f
    JOIN listings l     ON l.id = f.listing_id
    JOIN categories c   ON c.id = l.category_id
    JOIN users u        ON u.id = l.user_id
    WHERE f.user_id = ? AND l.status != 'removed'
    ORDER BY f.created_at DESC
");
$stmt->execute([$user['id']]);
$favorites = $stmt->fetchAll();

$pageTitle = 'My Favorites';
include 'php/header.php';
$flash = getFlash();
?>

<div class="container page-wrap">

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>">
            <?php echo htmlspecialchars($flash['msg']); ?>
        </div>
    <?php endif; ?>

    <div class="page-header">
        <h1>❤️ My Favorites</h1>
        <p><?php echo count($favorites); ?> saved item<?php echo count($favorites) !== 1 ? 's' : ''; ?></p>
    </div>

    <?php if (empty($favorites)): ?>
        <div class="empty-state">
            <div class="empty-icon">❤️</div>
            <h3>No favorites yet</h3>
            <p>Tap the heart icon on any listing to save it here.</p>
            <a href="index.php" class="btn btn-primary" style="margin-top:20px">Browse Listings</a>
        </div>
    <?php else: ?>
        <div class="listings-grid">
            <?php foreach ($favorites as $item): ?>
                <div class="card listing-card" style="position:relative;">

                    <!-- Unfavorite button -->
                    <form method="POST" action="fav_action.php" style="position:absolute;top:10px;left:10px;z-index:2;">
                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                        <input type="hidden" name="listing_id" value="<?php echo $item['id']; ?>">
                        <input type="hidden" name="redirect" value="favorites.php">
                        <button type="submit" class="fav-btn fav-active" title="Remove from favorites">❤️</button>
                    </form>

                    <a href="listing.php?id=<?php echo $item['id']; ?>" style="display:contents;">
                        <div class="img-wrap">
                            <?php if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                     alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <?php else: ?>
                                <div class="img-placeholder">📦</div>
                            <?php endif; ?>
                            <?php if ($item['status'] === 'sold'): ?>
                                <span class="badge-sold">Sold</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="card-cat"><?php echo htmlspecialchars($item['cat_name']); ?></div>
                            <div class="card-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="card-price">₹<?php echo number_format($item['price'], 2); ?></div>
                            <div class="card-meta">
                                by <?php echo htmlspecialchars($item['seller_name']); ?> ·
                                <?php echo date('d M', strtotime($item['created_at'])); ?>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'php/footer.php'; ?>
