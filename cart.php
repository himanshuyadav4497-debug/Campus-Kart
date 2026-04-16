<?php
require_once 'config.php';
requireLogin();
$user = auth();

// Fetch cart items
$stmt = db()->prepare("
    SELECT c.id AS cart_id, c.quantity, c.listing_id,
           l.title, l.price, l.image, l.status,
           cat.name AS cat_name, u.name AS seller_name
    FROM cart c
    JOIN listings l   ON l.id = c.listing_id
    JOIN categories cat ON cat.id = l.category_id
    JOIN users u      ON u.id = l.user_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

// Calculate total
$total = 0;
foreach ($items as $item) {
    if ($item['status'] === 'active') {
        $total += $item['price'] * $item['quantity'];
    }
}

$pageTitle = 'My Cart';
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
        <h1>🛒 My Cart</h1>
        <p><?php echo count($items); ?> item<?php echo count($items) !== 1 ? 's' : ''; ?> in your cart</p>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty-state">
            <div class="empty-icon">🛒</div>
            <h3>Your cart is empty</h3>
            <p>Browse listings and add items you like!</p>
            <a href="index.php" class="btn btn-primary" style="margin-top:20px">Browse Listings</a>
        </div>
    <?php else: ?>
        <div style="display:grid; grid-template-columns:1fr 320px; gap:28px; align-items:start;">

            <!-- Cart Items -->
            <div style="display:flex; flex-direction:column; gap:16px;">
                <?php foreach ($items as $item): ?>
                    <div class="card" style="display:flex; gap:16px; padding:16px; align-items:center;">

                        <!-- Image -->
                        <a href="listing.php?id=<?php echo $item['listing_id']; ?>"
                           style="flex-shrink:0; width:90px; height:90px; border-radius:10px; overflow:hidden; background:var(--bg3); display:flex; align-items:center; justify-content:center;">
                            <?php if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                     style="width:100%;height:100%;object-fit:cover;" alt="">
                            <?php else: ?>
                                <span style="font-size:1.8rem;">📦</span>
                            <?php endif; ?>
                        </a>

                        <!-- Details -->
                        <div style="flex:1; min-width:0;">
                            <a href="listing.php?id=<?php echo $item['listing_id']; ?>"
                               style="font-family:var(--font-d); font-weight:600; color:var(--text); font-size:.95rem;">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </a>
                            <div style="font-size:.78rem; color:var(--text3); margin:3px 0;">
                                <?php echo htmlspecialchars($item['cat_name']); ?> · by <?php echo htmlspecialchars($item['seller_name']); ?>
                            </div>
                            <div style="font-family:var(--font-d); font-size:1.1rem; font-weight:700; color:var(--green);">
                                ₹<?php echo number_format($item['price'], 2); ?>
                            </div>
                            <?php if ($item['status'] !== 'active'): ?>
                                <span class="pill pill-sold" style="margin-top:4px;">No longer available</span>
                            <?php endif; ?>
                        </div>

                        <!-- Quantity + Remove -->
                        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:10px; flex-shrink:0;">

                            <?php if ($item['status'] === 'active'): ?>
                            <!-- Quantity control -->
                            <div class="qty-control">
                                <form method="POST" action="cart_action.php" style="display:contents;">
                                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="listing_id" value="<?php echo $item['listing_id']; ?>">
                                    <input type="hidden" name="redirect" value="cart.php">
                                    <button type="submit" name="quantity" value="<?php echo $item['quantity'] - 1; ?>"
                                            class="qty-btn">−</button>
                                    <span class="qty-num"><?php echo $item['quantity']; ?></span>
                                    <button type="submit" name="quantity" value="<?php echo $item['quantity'] + 1; ?>"
                                            class="qty-btn">+</button>
                                </form>
                            </div>
                            <?php endif; ?>

                            <!-- Remove -->
                            <form method="POST" action="cart_action.php">
                                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="listing_id" value="<?php echo $item['listing_id']; ?>">
                                <input type="hidden" name="redirect" value="cart.php">
                                <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                            </form>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Summary -->
            <div class="card" style="padding:24px; position:sticky; top:80px;">
                <h3 style="margin-bottom:20px; font-family:var(--font-d);">Order Summary</h3>

                <?php foreach ($items as $item): ?>
                    <?php if ($item['status'] === 'active'): ?>
                    <div style="display:flex; justify-content:space-between; font-size:.85rem; margin-bottom:10px; color:var(--text2);">
                        <span><?php echo htmlspecialchars(substr($item['title'], 0, 22)) . (strlen($item['title']) > 22 ? '…' : ''); ?> × <?php echo $item['quantity']; ?></span>
                        <span>₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <div style="border-top:1px solid var(--border); margin:16px 0; padding-top:16px; display:flex; justify-content:space-between;">
                    <span style="font-family:var(--font-d); font-weight:700;">Total</span>
                    <span style="font-family:var(--font-d); font-weight:800; font-size:1.3rem; color:var(--green);">
                        ₹<?php echo number_format($total, 2); ?>
                    </span>
                </div>

                <div class="alert alert-info" style="font-size:.8rem; margin-bottom:0;">
                    💡 Contact each seller directly using their contact details to arrange payment and pickup.
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php include 'php/footer.php'; ?>
