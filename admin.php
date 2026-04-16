<?php
require_once 'config.php';
requireAdmin();

$tab = $_GET['tab'] ?? 'listings';

// ── Actions ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'remove_listing') {
        $lid = (int)$_POST['listing_id'];
        db()->prepare("UPDATE listings SET status='removed' WHERE id=?")->execute([$lid]);
        flash('Listing removed.');
    } elseif ($action === 'deactivate_user') {
        $uid = (int)$_POST['user_id'];
        db()->prepare("UPDATE users SET is_active=0 WHERE id=? AND role!='admin'")->execute([$uid]);
        flash('User deactivated.');
    } elseif ($action === 'activate_user') {
        $uid = (int)$_POST['user_id'];
        db()->prepare("UPDATE users SET is_active=1 WHERE id=?")->execute([$uid]);
        flash('User activated.');
    } elseif ($action === 'dismiss_report') {
        $rid = (int)$_POST['report_id'];
        db()->prepare("DELETE FROM reports WHERE id=?")->execute([$rid]);
        flash('Report dismissed.');
    }
    header('Location: admin.php?tab='.$tab); exit;
}

// ── Data ──────────────────────────────────────────────────────
$listings = db()->query("
    SELECT l.*, c.name AS cat_name, u.name AS seller_name
    FROM listings l
    JOIN categories c ON c.id = l.category_id
    JOIN users u ON u.id = l.user_id
    WHERE l.status != 'removed'
    ORDER BY l.created_at DESC
")->fetchAll();

$users = db()->query("
    SELECT *, (SELECT COUNT(*) FROM listings WHERE user_id=users.id) AS listing_count
    FROM users ORDER BY created_at DESC
")->fetchAll();

$reports = db()->query("
    SELECT r.*, l.title AS listing_title, u.name AS reporter_name
    FROM reports r
    JOIN listings l ON l.id = r.listing_id
    JOIN users u ON u.id = r.reporter_id
    ORDER BY r.created_at DESC
")->fetchAll();

// Totals
$totals = db()->query("
    SELECT
      (SELECT COUNT(*) FROM users WHERE role='student') AS students,
      (SELECT COUNT(*) FROM listings WHERE status='active') AS active,
      (SELECT COUNT(*) FROM listings WHERE status='sold') AS sold,
      (SELECT COUNT(*) FROM reports) AS reports
")->fetch();

$pageTitle = 'Admin Panel';
include 'php/header.php';
$flash = getFlash();
?>

<div class="container page-wrap">

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
  <?php endif; ?>

  <div class="page-header">
    <h1>🛡️ Admin Panel</h1>
    <p>Manage users, listings, and reports.</p>
  </div>

  <!-- Stats -->
  <div class="dash-stats">
    <div class="stat-card"><div class="stat-num"><?= $totals['students'] ?></div><div class="stat-label">Students</div></div>
    <div class="stat-card"><div class="stat-num" style="color:var(--green)"><?= $totals['active'] ?></div><div class="stat-label">Active Listings</div></div>
    <div class="stat-card"><div class="stat-num" style="color:var(--text3)"><?= $totals['sold'] ?></div><div class="stat-label">Sold</div></div>
    <div class="stat-card"><div class="stat-num" style="color:var(--red)"><?= $totals['reports'] ?></div><div class="stat-label">Reports</div></div>
  </div>

  <!-- Tabs -->
  <div style="display:flex;gap:4px;border-bottom:1px solid var(--border);margin-bottom:28px">
    <?php foreach (['listings'=>'📦 Listings','users'=>'👥 Users','reports'=>'⚑ Reports'] as $t=>$label): ?>
      <a href="?tab=<?= $t ?>"
         style="padding:10px 20px;font-size:.88rem;font-weight:600;border-bottom:2px solid <?= $tab===$t ? 'var(--accent)' : 'transparent' ?>;color:<?= $tab===$t ? 'var(--accent)' : 'var(--text3)' ?>;transition:all .2s">
        <?= $label ?>
        <?php if ($t==='reports' && $totals['reports'] > 0): ?>
          <span style="background:var(--red);color:#fff;border-radius:99px;padding:1px 7px;font-size:.7rem;margin-left:4px"><?= $totals['reports'] ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- LISTINGS TAB -->
  <?php if ($tab === 'listings'): ?>
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Title</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($listings as $l): ?>
              <tr>
                <td><a href="listing.php?id=<?= $l['id'] ?>" style="color:var(--text)"><?= htmlspecialchars($l['title']) ?></a></td>
                <td style="color:var(--text3)"><?= htmlspecialchars($l['seller_name']) ?></td>
                <td style="color:var(--text3);font-size:.82rem"><?= htmlspecialchars($l['cat_name']) ?></td>
                <td style="color:var(--green);font-weight:600">₹<?= number_format($l['price'],2) ?></td>
                <td><span class="pill pill-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                <td style="color:var(--text3);font-size:.82rem"><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                  <form method="POST" onsubmit="return confirm('Remove this listing?')">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="remove_listing">
                    <input type="hidden" name="listing_id" value="<?= $l['id'] ?>">
                    <button class="btn btn-danger btn-sm">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <!-- USERS TAB -->
  <?php elseif ($tab === 'users'): ?>
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Listings</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td style="font-weight:500"><?= htmlspecialchars($u['name']) ?></td>
                <td style="color:var(--text3);font-size:.83rem"><?= htmlspecialchars($u['email']) ?></td>
                <td style="color:var(--text3);font-size:.83rem"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                <td><?= $u['listing_count'] ?></td>
                <td><span style="color:<?= $u['role']==='admin' ? 'var(--accent)':'var(--text3)' ?>;font-size:.8rem;font-weight:600;text-transform:uppercase"><?= $u['role'] ?></span></td>
                <td><span class="pill <?= $u['is_active'] ? 'pill-active' : 'pill-removed' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td style="color:var(--text3);font-size:.82rem"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <?php if ($u['role'] !== 'admin'): ?>
                    <form method="POST">
                      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                      <input type="hidden" name="action" value="<?= $u['is_active'] ? 'deactivate_user' : 'activate_user' ?>">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>">
                        <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <span style="color:var(--text3);font-size:.8rem">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <!-- REPORTS TAB -->
  <?php elseif ($tab === 'reports'): ?>
    <?php if (empty($reports)): ?>
      <div class="empty-state"><div class="empty-icon">✅</div><h3>No reports</h3><p>All clear — no listings have been reported.</p></div>
    <?php else: ?>
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Listing</th><th>Reported By</th><th>Reason</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($reports as $r): ?>
                <tr>
                  <td><a href="listing.php?id=<?= $r['listing_id'] ?>" style="color:var(--accent)"><?= htmlspecialchars($r['listing_title']) ?></a></td>
                  <td style="color:var(--text3)"><?= htmlspecialchars($r['reporter_name']) ?></td>
                  <td><?= htmlspecialchars($r['reason']) ?></td>
                  <td style="color:var(--text3);font-size:.82rem"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                  <td>
                    <div class="td-actions">
                      <form method="POST" onsubmit="return confirm('Remove the listing?')">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="remove_listing">
                        <input type="hidden" name="listing_id" value="<?= $r['listing_id'] ?>">
                        <button class="btn btn-danger btn-sm">Remove</button>
                      </form>
                      <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="dismiss_report">
                        <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                        <button class="btn btn-outline btn-sm">Dismiss</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php include 'php/footer.php'; ?>
