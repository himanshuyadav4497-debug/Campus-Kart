<?php
require_once 'config.php';

$id   = (int)($_GET['id'] ?? 0);
$user = auth();

$stmt = db()->prepare("
    SELECT l.*, c.name AS cat_name, u.name AS seller_name,
           u.email AS seller_email, u.phone AS seller_phone,
           u.whatsapp AS seller_whatsapp, u.id AS seller_id
    FROM listings l
    JOIN categories c ON c.id = l.category_id
    JOIN users u       ON u.id = l.user_id
    WHERE l.id = ? AND l.status != 'removed'
");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) { flash('Listing not found.','error'); header('Location: index.php'); exit; }

// Check if in cart / favorited
$inCart   = false;
$cartQty  = 1;
$isFav    = false;
if ($user) {
    $cStmt = db()->prepare("SELECT quantity FROM cart WHERE user_id=? AND listing_id=?");
    $cStmt->execute([$user['id'], $id]);
    $cartRow = $cStmt->fetch();
    if ($cartRow) { $inCart = true; $cartQty = $cartRow['quantity']; }

    $fStmt = db()->prepare("SELECT id FROM favorites WHERE user_id=? AND listing_id=?");
    $fStmt->execute([$user['id'], $id]);
    $isFav = (bool)$fStmt->fetch();
}

// ── Handle mark as sold / delete ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_sold' && $user['id'] == $item['seller_id']) {
        db()->prepare("UPDATE listings SET status='sold' WHERE id=?")->execute([$id]);
        flash('Listing marked as sold.');
        header("Location: listing.php?id=$id"); exit;

    } elseif ($action === 'delete' && $user['role'] === 'admin') {
        db()->prepare("UPDATE listings SET status='removed' WHERE id=?")->execute([$id]);
        flash('Listing removed.');
        header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php')); exit;

    } elseif ($action === 'report' && $user['id'] != $item['seller_id']) {
        $reason = trim($_POST['reason'] ?? '');
        if ($reason) {
            $chk = db()->prepare("SELECT id FROM reports WHERE listing_id=? AND reporter_id=?");
            $chk->execute([$id, $user['id']]);
            if (!$chk->fetch()) {
                db()->prepare("INSERT INTO reports (listing_id,reporter_id,reason) VALUES (?,?,?)")
                    ->execute([$id, $user['id'], $reason]);
            }
        }
        flash('Thank you — the listing has been reported.');
        header("Location: listing.php?id=$id"); exit;
    }
}

$pageTitle = $item['title'];
include 'php/header.php';
$flash = getFlash();
?>

<div class="container page-wrap">

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>">
      <?= $flash['type'] === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($flash['msg']) ?>
    </div>
  <?php endif; ?>

  <!-- Breadcrumb -->
  <div style="font-size:.82rem;color:var(--text3);margin-bottom:24px">
    <a href="index.php" style="color:var(--text3)">Browse</a> ›
    <a href="index.php?cat=<?= $item['category_id'] ?>" style="color:var(--text3)"><?= htmlspecialchars($item['cat_name']) ?></a> ›
    <?= htmlspecialchars($item['title']) ?>
  </div>

  <div class="detail-grid">
    <!-- LEFT: Image & Details -->
    <div>
      <div class="detail-img">
        <?php if ($item['image'] && file_exists(UPLOAD_DIR.$item['image'])): ?>
          <img src="<?= UPLOAD_URL.htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>">
        <?php else: ?>
          <div class="no-img">📦</div>
        <?php endif; ?>
      </div>

      <div style="margin-top:28px">
        <span class="pill pill-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span>
        <div style="display:inline-block;margin-left:10px">
          <span style="background:var(--bg3);border:1px solid var(--border);border-radius:99px;padding:3px 12px;font-size:.75rem;color:var(--accent)">
            <?= htmlspecialchars($item['cat_name']) ?>
          </span>
        </div>

        <h1 style="margin:14px 0 8px"><?= htmlspecialchars($item['title']) ?></h1>

        <div class="seller-chip" style="margin-bottom:20px">
          <div class="seller-avatar"><?= strtoupper(substr($item['seller_name'],0,1)) ?></div>
          <?= htmlspecialchars($item['seller_name']) ?>
          <span style="color:var(--text3)">·</span>
          <span style="color:var(--text3);font-size:.78rem"><?= date('d M Y', strtotime($item['created_at'])) ?></span>
        </div>

        <div style="color:var(--text2);line-height:1.75;white-space:pre-wrap"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
      </div>
    </div>

    <!-- RIGHT: Sidebar -->
    <div>
      <div class="detail-sidebar">
        <div style="font-size:.8rem;color:var(--text3);text-transform:uppercase;letter-spacing:.06em">Price</div>
        <div class="price-tag">₹<?= number_format($item['price'], 2) ?></div>

        <?php if ($item['status'] === 'sold'): ?>
          <div class="alert alert-error" style="margin-bottom:16px">❌ This item has been sold</div>
        <?php endif; ?>

        <!-- Contact Details -->
        <?php if ($user && $item['status'] === 'active' && $user['id'] != $item['seller_id']): ?>

          <!-- ── Favorite Button ───────────────────── -->
          <form method="POST" action="fav_action.php" style="margin-bottom:10px;">
            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
            <input type="hidden" name="listing_id" value="<?php echo $item['id']; ?>">
            <input type="hidden" name="redirect" value="listing.php?id=<?php echo $item['id']; ?>">
            <button type="submit" class="btn <?php echo $isFav ? 'btn-fav-active' : 'btn-outline'; ?>" style="width:100%; margin-bottom:10px;">
              <?php echo $isFav ? '❤️ Saved to Favorites' : '🤍 Add to Favorites'; ?>
            </button>
          </form>

          <!-- ── Add to Cart ───────────────────────── -->
          <form method="POST" action="cart_action.php" style="margin-bottom:20px;">
            <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="listing_id" value="<?php echo $item['id']; ?>">
            <input type="hidden" name="redirect" value="listing.php?id=<?php echo $item['id']; ?>">
            <div style="display:flex; gap:10px; align-items:center; margin-bottom:10px;">
              <div class="qty-control" style="flex-shrink:0;">
                <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="99"
                       class="qty-num" style="width:40px; text-align:center; border:none; background:transparent; color:var(--text); font-weight:700; font-size:1rem;">
                <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
              </div>
              <button type="submit" class="btn btn-primary" style="flex:1;">
                🛒 <?php echo $inCart ? 'Add More to Cart' : 'Add to Cart'; ?>
              </button>
            </div>
          </form>

          <?php if ($inCart): ?>
            <a href="cart.php" class="btn btn-outline btn-sm" style="width:100%; text-align:center; margin-bottom:16px;">
              View Cart (<?php echo $cartQty; ?> in cart)
            </a>
          <?php endif; ?>

        <?php endif; ?>

        <?php if ($user && $item['status'] === 'active'): ?>
          <div class="contact-block">
            <div class="contact-title">📞 Contact Seller</div>

            <?php if ($item['seller_email']): ?>
              <a href="mailto:<?= htmlspecialchars($item['seller_email']) ?>" class="contact-item" style="color:var(--text)">
                <span class="ci-icon">✉️</span>
                <span><?= htmlspecialchars($item['seller_email']) ?></span>
              </a>
            <?php endif; ?>

            <?php if ($item['seller_phone']): ?>
              <a href="tel:<?= htmlspecialchars($item['seller_phone']) ?>" class="contact-item" style="color:var(--text)">
                <span class="ci-icon">📱</span>
                <span><?= htmlspecialchars($item['seller_phone']) ?></span>
              </a>
            <?php endif; ?>

            <?php if ($item['seller_whatsapp']): ?>
              <a href="https://wa.me/<?= preg_replace('/\D/','',$item['seller_whatsapp']) ?>"
                 target="_blank" class="contact-item" style="color:var(--text)">
                <span class="ci-icon">💬</span>
                <span>WhatsApp: <?= htmlspecialchars($item['seller_whatsapp']) ?></span>
              </a>
            <?php endif; ?>

            <?php if (!$item['seller_email'] && !$item['seller_phone'] && !$item['seller_whatsapp']): ?>
              <div class="alert alert-info">Seller hasn't added contact details yet.</div>
            <?php endif; ?>

            <div style="font-size:.78rem;color:var(--text3);margin-top:12px;line-height:1.5">
              💡 Reach out to the seller directly to arrange payment and pickup.
            </div>
          </div>

        <?php elseif (!$user): ?>
          <div class="login-prompt">
            🔒 <a href="login.php">Log in</a> to see the seller's contact details
          </div>
        <?php endif; ?>

        <!-- Seller Actions -->
        <?php if ($user && $user['id'] == $item['seller_id']): ?>
          <div style="border-top:1px solid var(--border);margin-top:22px;padding-top:18px">
            <div style="font-size:.8rem;color:var(--text3);margin-bottom:12px;text-transform:uppercase;letter-spacing:.05em">Your Listing</div>
            <div style="display:flex;flex-direction:column;gap:8px">
              <a href="post.php?edit=<?= $item['id'] ?>" class="btn btn-outline btn-sm">✏️ Edit Listing</a>
              <?php if ($item['status'] === 'active'): ?>
                <form method="POST" onsubmit="return confirm('Mark this as sold?')">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="action" value="mark_sold">
                  <button class="btn btn-success btn-sm" style="width:100%">✅ Mark as Sold</button>
                </form>
              <?php endif; ?>
              <div style="font-size:.78rem;color:var(--text3);padding:10px 12px;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius-sm);line-height:1.5">
                🔒 To delete this listing, please contact the <strong style="color:var(--text2)">Admin</strong>. Only admins can permanently remove listings.
              </div>
            </div>
          </div>

        <!-- Report (other users) -->
        <?php elseif ($user && $user['id'] != $item['seller_id']): ?>
          <div style="border-top:1px solid var(--border);margin-top:22px;padding-top:18px">
            <details>
              <summary style="cursor:pointer;font-size:.8rem;color:var(--text3)">⚑ Report this listing</summary>
              <form method="POST" style="margin-top:12px">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="report">
                <textarea class="form-control" name="reason" rows="2" placeholder="Reason for reporting…" style="margin-bottom:8px"></textarea>
                <button class="btn btn-danger btn-sm">Submit Report</button>
              </form>
            </details>
          </div>
        <?php endif; ?>

        <!-- Admin delete -->
        <?php if ($user && $user['role'] === 'admin' && $user['id'] != $item['seller_id']): ?>
          <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:16px">
            <form method="POST" onsubmit="return confirm('Remove this listing as admin?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="delete">
              <button class="btn btn-danger btn-sm" style="width:100%">🛡️ Admin: Remove</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
function changeQty(delta) {
  var input = document.getElementById('qtyInput');
  if (!input) return;
  var val = parseInt(input.value) + delta;
  if (val < 1) val = 1;
  if (val > 99) val = 99;
  input.value = val;
}
</script>
<?php include 'php/footer.php'; ?>
