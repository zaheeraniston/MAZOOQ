<?php
$adminTitle = 'Categories — MAZOOQ Business';
$adminHeading = 'Product Categories Management';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['save_category'])) {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $order = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));

        $imgPath = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'], true)) {
                $fname = 'cat_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../assets/uploads/products/' . $fname);
                $imgPath = 'assets/uploads/products/' . $fname;
            }
        }

        if ($id > 0) {
            if ($imgPath) {
                db()->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, image = ?, sort_order = ?, is_active = ? WHERE id = ?")
                    ->execute([$name, $slug, $desc, $imgPath, $order, $active, $id]);
            } else {
                db()->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?")
                    ->execute([$name, $slug, $desc, $order, $active, $id]);
            }
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'category_edit', "Updated category #$id ($name)");
            set_flash('success', "Category '$name' updated.");
        } else {
            db()->prepare("INSERT INTO categories (name, slug, description, image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$name, $slug, $desc, $imgPath ?: 'assets/images/pack-ctc.jpg', $order, $active]);
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'category_create', "Created category '$name'");
            set_flash('success', "Category '$name' created.");
        }
        redirect(BASE_URL . '/admin/categories.php');
    }

    if (isset($_POST['delete_category'])) {
        $id = (int)($_POST['id'] ?? 0);
        $cnt = (int)db()->query("SELECT COUNT(*) FROM products WHERE category_id = $id")->fetchColumn();
        if ($cnt > 0) {
            set_flash('error', "Cannot delete category: $cnt product(s) are still assigned to it. Reassign or delete those products first.");
        } else {
            db()->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'category_delete', "Deleted category #$id");
            set_flash('success', 'Category permanently deleted.');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}

$categories = db()->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS prod_count FROM categories c ORDER BY c.sort_order ASC")->fetchAll();
$editCat = null;
if (!empty($_GET['edit'])) {
    foreach ($categories as $c) if ((int)$c['id'] === (int)$_GET['edit']) $editCat = $c;
}
?>

<div style="display:grid; grid-template-columns:1.3fr 0.7fr; gap:20px; align-items:start;">
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px;">Tea Categories (<?= count($categories) ?>)</h3>
    <table class="mz-table">
      <thead><tr><th>Order</th><th>Category</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><?= (int)$c['sort_order'] ?></td>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <img src="<?= BASE_URL ?>/<?= e($c['image'] ?: 'assets/images/pack-ctc.jpg') ?>" width="40" height="40" style="border-radius:8px; object-fit:cover;">
                <div><strong><?= e($c['name']) ?></strong><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= e($c['description']) ?></span></div>
              </div>
            </td>
            <td><?= (int)$c['prod_count'] ?></td>
            <td><span class="badge <?= $c['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= $c['is_active'] ? 'Active' : 'Hidden' ?></span></td>
            <td>
              <div style="display:flex; gap:6px;">
                <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" onsubmit="return confirm('Delete this category?');">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                  <input type="hidden" name="delete_category" value="1">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm" style="color:#991B1B; border-color:#FECACA;">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <h3 style="margin:0; font-size:20px;"><?= $editCat ? 'Edit Category' : 'Add New Category' ?></h3>
      <?php if ($editCat): ?><a href="<?= BASE_URL ?>/admin/categories.php" style="font-size:12px; color:var(--mz-green); font-weight:700;">+ New</a><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="save_category" value="1">
      <input type="hidden" name="id" value="<?= (int)($editCat['id'] ?? 0) ?>">
      <div class="form-group"><label class="form-label">Category Name *</label><input type="text" name="name" required class="form-control" value="<?= e($editCat['name'] ?? '') ?>" placeholder="e.g. Green Tea"></div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"><?= e($editCat['description'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">Category Image (optional)</label><input type="file" name="image" accept="image/*" class="form-control"></div>
      <div class="form-group"><label class="form-label">Display Order</label><input type="number" name="sort_order" class="form-control" value="<?= (int)($editCat['sort_order'] ?? 10) ?>"></div>
      <div class="form-group"><label><input type="checkbox" name="is_active" <?= (!isset($editCat) || $editCat['is_active']) ? 'checked' : '' ?>> Active on Storefront</label></div>
      <button type="submit" class="btn btn-primary btn-block btn-sm"><?= $editCat ? 'Update Category' : 'Create Category' ?></button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
