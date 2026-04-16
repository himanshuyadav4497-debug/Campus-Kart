<?php
require_once 'config.php';
requireLogin();
$user = auth();

// ── Stats ─────────────────────────────────────────────────────
$stats = db()->prepare("
  SELECT
    COUNT(*) AS total,
    SUM(status='active') AS active,
    SUM(status='sold')   AS sold
  FROM listings WHERE user_id = ?
");
$stats->execute([$user['id']]);
$st = $stats->fetch();

// ── Listings ──────────────────────────────────────────────────
$rows = db()->prepare("
  SELECT l.*, c.name AS cat_name
  FROM listings l
  JOIN categories c ON c.id = l.category_id
  WHERE l.user_id = ? AND l.status != 'removed'
  ORDER BY l.created_at DESC
");
$rows->execute([$user['id']]);
$listings = $rows->fetchAll();

$pageTitle = 'My Listings';
include 'php/header.php';
$flash = getFlash();
?>

<div class="container page-wrap">

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>">
      <?= $flash['type'] === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($flash['msg']) ?>
    </div>
  <?php endif; ?>

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;flex-wrap:wrap;gap:12px">
    <div>
      <h1>My Dashboard</h1>
      <p>Hello, <?= htmlspecialchars($user['name']) ?>! Manage your listings here.</p>
    </div>
    <a href="post.php" class="btn btn-primary">+ Post New Listing</a>
  </div>

  <!-- Stats -->
  <div class="dash-stats">
    <div class="stat-card">
      <div class="stat-num"><?= $st['total'] ?></div>
      <div class="stat-label">Total Listings</div>
    </div>
    <div class="stat-card">
      <div class="stat-num" style="color:var(--green)"><?= $st['active'] ?></div>
      <div class="stat-label">Active</div>
    </div>
    <div class="stat-card">
      <div class="stat-num" style="color:var(--red)"><?= $st['sold'] ?></div>
      <div class="stat-label">Sold</div>
    </div>
  </div>

  <!-- Listings Table -->
  <?php if (empty($listings)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <h3>No listings yet</h3>
      <p>Post your first item and start selling!</p>
      <a href="post.php" class="btn btn-primary" style="margin-top:20px">+ Post a Listing</a>
    </div>
  <?php else: ?>
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>Status</th>
              <th>Posted</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $l): ?>
              <tr>
                <td>
                  <a href="listing.php?id=<?= $l['id'] ?>" style="color:var(--text);font-weight:500">
                    <?= htmlspecialchars($l['title']) ?>
                  </a>
                </td>
                <td><span style="color:var(--text3)"><?= htmlspecialchars($l['cat_name']) ?></span></td>
                <td style="color:var(--green);font-weight:600;font-family:var(--font-d)">₹<?= number_format($l['price'],2) ?></td>
                <td><span class="pill pill-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                <td style="color:var(--text3);font-size:.83rem"><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                  <div class="td-actions">
                    <a href="post.php?edit=<?= $l['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                    <?php if ($l['status'] === 'active'): ?>
                      <form method="POST" action="listing.php?id=<?= $l['id'] ?>" onsubmit="return confirm('Mark as sold?')" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="mark_sold">
                        <button class="btn btn-success btn-sm">Sold</button>
                      </form>
                    <?php endif; ?>
                    <span style="font-size:.75rem;color:var(--text3)" title="Contact admin to delete">🔒 Admin only</span>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include 'php/footer.php'; ?>
