<?php
require_once 'config.php';
requireLogin();

$user    = auth();
$errors  = [];
$editing = false;
$listing = null;

$editId = (int)($_GET['edit'] ?? 0);
if ($editId) {
    $stmt = db()->prepare("SELECT * FROM listings WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $user['id']]);
    $listing = $stmt->fetch();
    if (!$listing) { flash('Listing not found.','error'); header('Location: dashboard.php'); exit; }
    $editing = true;
}

$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = trim($_POST['title']       ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price']    ?? 0);
    $catId = (int)($_POST['category']   ?? 0);

    if ($title === '') $errors[] = 'Title is required.';
    if ($desc  === '') $errors[] = 'Description is required.';
    if ($price <= 0)   $errors[] = 'Price must be greater than 0.';
    if ($catId === 0)  $errors[] = 'Please select a category.';

    // Auto-create uploads folder
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $imageName = $editing ? ($listing['image'] ?? null) : null;

    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed (code: ' . $file['error'] . '). Make sure the uploads/ folder exists inside campuskart/.';
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Image is too large. Maximum size is 5MB.';
        } else {
            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, ALLOWED_TYPES)) {
                $errors[] = 'Only JPG, PNG, or WebP images are allowed.';
            } else {
                $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $name = uniqid('img_', true) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
                    if ($editing && !empty($listing['image']) && file_exists(UPLOAD_DIR . $listing['image'])) {
                        unlink(UPLOAD_DIR . $listing['image']);
                    }
                    $imageName = $name;
                } else {
                    $errors[] = 'Could not save image. Manually create an "uploads" folder inside campuskart/ and try again.';
                }
            }
        }
    }

    if (empty($errors)) {
        if ($editing) {
            $upd = db()->prepare("UPDATE listings SET title=?,description=?,price=?,category_id=?,image=?,updated_at=NOW() WHERE id=? AND user_id=?");
            $upd->execute([$title, $desc, $price, $catId, $imageName, $editId, $user['id']]);
            flash('Listing updated successfully!');
            header("Location: listing.php?id=$editId"); exit;
        } else {
            $ins = db()->prepare("INSERT INTO listings (user_id,category_id,title,description,price,image) VALUES (?,?,?,?,?,?)");
            $ins->execute([$user['id'], $catId, $title, $desc, $price, $imageName]);
            $newId = db()->lastInsertId();
            flash('Your listing is live!');
            header("Location: listing.php?id=$newId"); exit;
        }
    }
}

$pageTitle = $editing ? 'Edit Listing' : 'Post a Listing';
include 'php/header.php';
?>

<div class="container page-wrap" style="max-width:680px">
  <div class="page-header">
    <h1><?= $editing ? 'Edit Listing' : 'Post a Listing' ?></h1>
    <p><?= $editing ? 'Update your listing details below.' : 'Fill in the details and let buyers find your product.' ?></p>
  </div>

  <?php foreach ($errors as $e): ?>
    <div class="alert alert-error">
      <?= htmlspecialchars($e) ?>
      <?php if (str_contains($e, 'uploads') || str_contains($e, 'folder')): ?>
        <div style="margin-top:8px;font-size:.82rem;opacity:.85">
          Go to <strong>C:\xampp\htdocs\campuskart\</strong> and create a new folder called <strong>uploads</strong> then try again.
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <div class="card" style="padding:32px">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label>Product Title <span>*</span></label>
        <input class="form-control" type="text" name="title" maxlength="150"
               value="<?= htmlspecialchars($_POST['title'] ?? $listing['title'] ?? '') ?>"
               placeholder="e.g. Engineering Maths Textbook" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Price (Rs.) <span>*</span></label>
          <input class="form-control" type="number" name="price" min="1" step="0.01"
                 value="<?= htmlspecialchars($_POST['price'] ?? $listing['price'] ?? '') ?>"
                 placeholder="250" required>
        </div>
        <div class="form-group">
          <label>Category <span>*</span></label>
          <select class="form-control" name="category" required>
            <option value="">Select category...</option>
            <?php foreach ($categories as $c): ?>
              <?php $sel = (($_POST['category'] ?? $listing['category_id'] ?? 0) == $c['id']) ? 'selected' : '' ?>
              <option value="<?= $c['id'] ?>" <?= $sel ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label>Description <span>*</span></label>
        <textarea class="form-control" name="description"
                  placeholder="Describe your product — condition, age, any defects..." required><?= htmlspecialchars($_POST['description'] ?? $listing['description'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Product Photo</label>
        <?php if ($editing && !empty($listing['image']) && file_exists(UPLOAD_DIR . $listing['image'])): ?>
          <div style="margin-bottom:10px">
            <img src="<?= UPLOAD_URL . $listing['image'] ?>" style="max-height:120px;border-radius:var(--radius-sm);">
            <div class="form-hint">Upload a new image to replace the current one.</div>
          </div>
        <?php endif; ?>
        <input class="form-control" type="file" name="image"
               accept="image/jpeg,image/png,image/webp" style="padding:8px">
        <div class="form-hint">JPG, PNG or WebP — max 5MB</div>
      </div>

      <div style="display:flex;gap:12px;margin-top:8px">
        <button class="btn btn-primary" type="submit">
          <?= $editing ? 'Save Changes' : 'Publish Listing' ?>
        </button>
        <a href="<?= $editing ? 'listing.php?id=' . $editId : 'dashboard.php' ?>" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include 'php/footer.php'; ?>
