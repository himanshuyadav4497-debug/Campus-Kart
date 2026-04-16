<?php
require_once 'config.php';
$pageTitle = 'Browse';

// ── Filters ──────────────────────────────────────────────────
$q    = trim($_GET['q']   ?? '');
$cat  = (int)($_GET['cat'] ?? 0);
$sort = $_GET['sort'] ?? 'newest';
$minP = (float)($_GET['min'] ?? 0);
$maxP = (float)($_GET['max'] ?? 0);

// ── Build query ───────────────────────────────────────────────
$where  = ["l.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[]    = "(l.title LIKE :q OR l.description LIKE :q2)";
    $params[':q']  = "%$q%";
    $params[':q2'] = "%$q%";
}
if ($cat > 0) {
    $where[] = "l.category_id = :cat";
    $params[':cat'] = $cat;
}
if ($minP > 0) {
    $where[] = "l.price >= :minP";
    $params[':minP'] = $minP;
}
if ($maxP > 0) {
    $where[] = "l.price <= :maxP";
    $params[':maxP'] = $maxP;
}

$orderBy = match($sort) {
    'oldest'    => 'l.created_at ASC',
    'price_asc' => 'l.price ASC',
    'price_desc'=> 'l.price DESC',
    default     => 'l.created_at DESC',
};

$whereSQL = implode(' AND ', $where);
$sql = "SELECT l.*, c.name AS cat_name, u.name AS seller_name
        FROM listings l
        JOIN categories c ON c.id = l.category_id
        JOIN users u       ON u.id = l.user_id
        WHERE $whereSQL
        ORDER BY $orderBy";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

// Categories for filter dropdown
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include 'php/header.php';

// Load favorites for current user
$favIds = [];
if (auth()) {
    $favStmt = db()->prepare("SELECT listing_id FROM favorites WHERE user_id=?");
    $favStmt->execute([auth()['id']]);
    $favIds = array_column($favStmt->fetchAll(), 'listing_id');
}
$flash = getFlash();
?>

<?php if (!$q && !$cat): ?>
<section class="hero">
  <div class="container">
    <h1>Your campus <em>kart</em>.</h1>
    <p>Buy and sell second-hand books, electronics, clothes and more — connect directly with fellow students.</p>
    <div class="hero-actions">
      <?php if (auth()): ?>
        <a href="post.php" class="btn btn-primary">+ Post a Listing</a>
      <?php else: ?>
        <a href="register.php" class="btn btn-primary">Get Started</a>
        <a href="login.php"    class="btn btn-outline">Login</a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="container page-wrap">

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>">
      <?= $flash['type'] === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($flash['msg']) ?>
    </div>
  <?php endif; ?>

  <!-- Filter Bar -->
  <form method="GET" class="filter-bar">
    <?php if ($q): ?>
      <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
    <?php endif; ?>

    <select name="cat">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <input type="number" name="min" placeholder="Min ₹" value="<?= $minP ?: '' ?>" min="0" style="width:100px">
    <input type="number" name="max" placeholder="Max ₹" value="<?= $maxP ?: '' ?>" min="0" style="width:100px">

    <select name="sort">
      <option value="newest"     <?= $sort==='newest'     ? 'selected':'' ?>>Newest First</option>
      <option value="oldest"     <?= $sort==='oldest'     ? 'selected':'' ?>>Oldest First</option>
      <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected':'' ?>>Price: Low → High</option>
      <option value="price_desc" <?= $sort==='price_desc' ? 'selected':'' ?>>Price: High → Low</option>
    </select>

    <button class="btn btn-outline btn-sm" type="submit">Apply</button>
    <?php if ($q || $cat || $minP || $maxP): ?>
      <a href="index.php" class="btn btn-outline btn-sm">✕ Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($q || $cat): ?>
    <p style="margin-bottom:20px; color:var(--text3); font-size:.9rem;">
      <?= count($listings) ?> result<?= count($listings) !== 1 ? 's' : '' ?>
      <?= $q ? 'for <strong style="color:var(--text)">"'.htmlspecialchars($q).'"</strong>' : '' ?>
      <?= $cat ? 'in <strong style="color:var(--text)">'.htmlspecialchars($categories[array_search($cat, array_column($categories,'id'))]['name'] ?? '').'</strong>' : '' ?>
    </p>
  <?php endif; ?>

  <!-- Listings Grid -->
  <?php if (empty($listings)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <h3>No listings found</h3>
      <p>Try adjusting your filters or be the first to post something!</p>
      <?php if (auth()): ?>
        <a href="post.php" class="btn btn-primary" style="margin-top:20px">+ Post a Listing</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="listings-grid">
      <?php foreach ($listings as $item): ?>
        <a href="listing.php?id=<?= $item['id'] ?>" class="card listing-card">
          <div class="img-wrap">
            <?php if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])): ?>
              <img src="<?= UPLOAD_URL . htmlspecialchars($item['image']) ?>"
                   alt="<?= htmlspecialchars($item['title']) ?>">
            <?php else: ?>
              <div class="img-placeholder">📦</div>
            <?php endif; ?>
            <?php if ($item['status'] === 'sold'): ?>
              <span class="badge-sold">Sold</span>
            <?php endif; ?>
            <?php if (auth() && auth()['id'] != $item['user_id']): ?>
              <form method="POST" action="fav_action.php"
                    style="position:absolute;top:8px;left:8px;z-index:2;"
                    onsubmit="this.querySelector('button').style.transform='scale(1.3)'">
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="listing_id" value="<?php echo $item['id']; ?>">
                <input type="hidden" name="redirect" value="index.php">
                <button type="submit" class="fav-btn <?php echo in_array($item['id'], $favIds) ? 'fav-active' : ''; ?>"
                        title="<?php echo in_array($item['id'], $favIds) ? 'Remove favorite' : 'Add to favorites'; ?>">
                  <?php echo in_array($item['id'], $favIds) ? '❤️' : '🤍'; ?>
                </button>
              </form>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <div class="card-cat"><?= htmlspecialchars($item['cat_name']) ?></div>
            <div class="card-title"><?= htmlspecialchars($item['title']) ?></div>
            <div class="card-price">₹<?= number_format($item['price'], 2) ?></div>
            <div class="card-meta">
              <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              <?= htmlspecialchars($item['seller_name']) ?> •
              <?= date('d M', strtotime($item['created_at'])) ?>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php include 'php/footer.php'; ?>
