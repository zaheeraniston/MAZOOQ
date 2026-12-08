<?php
$adminTitle = 'Products & Pricing — MAZOOQ Business';
$adminHeading = 'Products, Variants & SEO';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['save_product'])) {
        $pid = (int)($_POST['product_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $catId = (int)($_POST['category_id'] ?? 1);
        $shortDesc = trim((string)($_POST['short_desc'] ?? ''));
        $brewing = trim((string)($_POST['brewing_instructions'] ?? ''));
        $origin = trim((string)($_POST['origin'] ?? 'Upper Assam'));
        $gstPct = (float)($_POST['gst_pct'] ?? 5);
        $badge = trim((string)($_POST['badge'] ?? ''));
        $status = in_array($_POST['status'] ?? 'published', ['published','draft'], true) ? $_POST['status'] : 'published';
        $isBest = isset($_POST['is_bestseller']) ? 1 : 0;
        $isNew = isset($_POST['is_new_arrival']) ? 1 : 0;
        $metaTitle = trim((string)($_POST['meta_title'] ?? ''));
        $metaDesc = trim((string)($_POST['meta_description'] ?? ''));

        if ($pid > 0) {
            db()->prepare("UPDATE products SET category_id=?, name=?, short_desc=?, brewing_instructions=?, origin=?, gst_pct=?, badge=?, status=?, is_bestseller=?, is_new_arrival=?, meta_title=?, meta_description=? WHERE id=?")
                ->execute([$catId, $name, $shortDesc, $brewing, $origin, $gstPct, $badge ?: null, $status, $isBest, $isNew, $metaTitle ?: null, $metaDesc ?: null, $pid]);
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'product_edit', "Updated product #$pid ($name)");
            set_flash('success', "Product '$name' updated.");
            redirect(BASE_URL . '/admin/products.php');
        } else {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)) . '-' . rand(10, 99);
            $img = 'assets/images/pack-ctc.jpg';
            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp','svg'], true)) {
                    $fname = 'prod_' . time() . '_' . rand(100,999) . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../assets/uploads/products/' . $fname);
                    $img = 'assets/uploads/products/' . $fname;
                }
            }
            $pdo = db();
            $pdo->prepare("INSERT INTO products (category_id, name, slug, short_desc, description, brewing_instructions, origin, gst_pct, badge, image, status, is_bestseller, is_new_arrival, meta_title, meta_description, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)")
                ->execute([$catId, $name, $slug, $shortDesc, $shortDesc, $brewing, $origin, $gstPct, $badge ?: null, $img, $status, $isBest, $isNew, $metaTitle ?: null, $metaDesc ?: null]);
            $newPid = (int)$pdo->lastInsertId();
            $wLabel = trim((string)($_POST['weight_label'] ?? '250 g'));
            $wGrams = max(50, (int)($_POST['weight_grams'] ?? 250));
            $price = (float)($_POST['price'] ?? 150);
            $mrp = (float)($_POST['mrp'] ?? $price);
            $stock = (int)($_POST['stock_qty'] ?? 100);
            $sku = 'MZ-' . strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $name), 0, 4)) . '-' . $wGrams . '-' . rand(10,99);
            $pdo->prepare("INSERT INTO product_variants (product_id, weight_label, weight_grams, sku, price, mrp, stock_qty, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
                ->execute([$newPid, $wLabel, $wGrams, $sku, $price, $mrp, $stock]);
            set_flash('success', "Product '$name' created!");
            redirect(BASE_URL . '/admin/products.php');
        }
    }
    if (isset($_POST['toggle_archive'])) {
        $pid = (int)$_POST['product_id'];
        db()->prepare("UPDATE products SET is_active = NOT is_active WHERE id = ?")->execute([$pid]);
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'product_archive', "Toggled archive for product #$pid");
        set_flash('info', 'Product archive status updated.');
        redirect(BASE_URL . '/admin/products.php');
    }
    if (isset($_POST['delete_product'])) {
        $pid = (int)$_POST['product_id'];
        db()->prepare("DELETE FROM products WHERE id = ?")->execute([$pid]);
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'product_delete', "Deleted product #$pid");
        set_flash('success', 'Product permanently deleted.');
        redirect(BASE_URL . '/admin/products.php');
    }
    if (isset($_POST['edit_variant'])) {
        $vid = (int)$_POST['variant_id'];
        $pid = (int)$_POST['product_id'];
        $wLabel = trim((string)$_POST['weight_label']);
        $wGrams = max(50, (int)$_POST['weight_grams']);
        $price = (float)$_POST['price'];
        $mrp = (float)$_POST['mrp'];
        $stock = max(0, (int)$_POST['stock_qty']);
        db()->prepare("UPDATE product_variants SET weight_label=?, weight_grams=?, price=?, mrp=?, stock_qty=? WHERE id=?")
            ->execute([$wLabel, $wGrams, $price, $mrp, $stock, $vid]);
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'variant_edit', "Updated variant #$vid ($wLabel) -> ₹$price");
        set_flash('success', "Variant '$wLabel' updated.");
        redirect(BASE_URL . '/admin/products.php?edit=' . $pid);
    }
    if (isset($_POST['delete_variant'])) {
        $vid = (int)$_POST['variant_id'];
        $pid = (int)$_POST['product_id'];
        db()->prepare("DELETE FROM product_variants WHERE id = ?")->execute([$vid]);
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'variant_delete', "Deleted variant #$vid");
        set_flash('info', 'Variant deleted.');
        redirect(BASE_URL . '/admin/products.php?edit=' . $pid);
    }
    if (isset($_POST['add_variant'])) {
        $pid = (int)$_POST['product_id'];
        $wLabel = trim((string)$_POST['weight_label']);
        $wGrams = max(50, (int)$_POST['weight_grams']);
        $price = (float)$_POST['price'];
        $mrp = (float)$_POST['mrp'];
        $stock = (int)$_POST['stock_qty'];
        $sku = 'MZ-VAR-' . $pid . '-' . $wGrams . '-' . rand(10,99);
        db()->prepare("INSERT INTO product_variants (product_id, weight_label, weight_grams, sku, price, mrp, stock_qty, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, 0)")
            ->execute([$pid, $wLabel, $wGrams, $sku, $price, $mrp, $stock]);
        set_flash('success', 'New weight variant added.');
        redirect(BASE_URL . '/admin/products.php?edit=' . $pid);
    }
}

$categories = db()->query("SELECT * FROM categories ORDER BY sort_order ASC")->fetchAll();
$products = db()->query("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC")->fetchAll();
$allVars = db()->query("SELECT * FROM product_variants ORDER BY weight_grams ASC")->fetchAll();
$varsByProd = [];
foreach ($allVars as $v) $varsByProd[(int)$v['product_id']][] = $v;

$editProd = null;
if (!empty($_GET['edit'])) {
    foreach ($products as $p) if ((int)$p['id'] === (int)$_GET['edit']) $editProd = $p;
}
?>

<div style="display:grid; grid-template-columns:1.3fr 0.7fr; gap:20px; align-items:start;">
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px;">Product Catalogue (<?= count($products) ?>)</h3>
    <table class="mz-table">
      <thead><tr><th>Product</th><th>Status</th><th>Variants & Stock</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <img src="<?= BASE_URL ?>/<?= e($p['image']) ?>" width="44" height="44" style="border-radius:8px; object-fit:cover;">
                <div><strong><?= e($p['name']) ?></strong><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= e($p['cat_name']) ?> • GST <?= (float)$p['gst_pct'] ?>%</span></div>
              </div>
            </td>
            <td>
              <span class="badge <?= ($p['is_active'] && $p['status']==='published') ? 'badge-green' : 'badge-gray' ?>"><?= $p['is_active'] ? e($p['status']) : 'Archived' ?></span>
            </td>
            <td>
              <?php foreach ($varsByProd[(int)$p['id']] ?? [] as $v): ?>
                <div style="font-size:12px;"><strong><?= e($v['weight_label']) ?>:</strong> <?= inr_clean((float)$v['price']) ?> (<?= (int)$v['stock_qty'] ?>)</div>
              <?php endforeach; ?>
            </td>
            <td>
              <div style="display:flex; gap:5px; flex-wrap:wrap;">
                <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                  <input type="hidden" name="toggle_archive" value="1">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= $p['is_active'] ? 'Archive' : 'Restore' ?></button>
                </form>
                <form method="post" onsubmit="return confirm('Permanently delete this product and all its variants?');">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                  <input type="hidden" name="delete_product" value="1">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm" style="color:#991B1B; border-color:#FECACA;">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div style="display:flex; flex-direction:column; gap:18px;">
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0; font-size:19px;"><?= $editProd ? 'Edit Tea Product' : 'Add New Tea Product' ?></h3>
        <?php if ($editProd): ?><a href="<?= BASE_URL ?>/admin/products.php" style="font-size:12px; color:var(--mz-green);">+ New</a><?php endif; ?>
      </div>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="save_product" value="1">
        <input type="hidden" name="product_id" value="<?= (int)($editProd['id'] ?? 0) ?>">
        <div class="form-group"><label class="form-label">Product Name *</label><input type="text" name="name" required class="form-control" value="<?= e($editProd['name'] ?? '') ?>"></div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control">
              <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($editProd && (int)$editProd['category_id']===(int)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="published" <?= (!$editProd || $editProd['status']==='published') ? 'selected' : '' ?>>Published</option>
              <option value="draft" <?= ($editProd && $editProd['status']==='draft') ? 'selected' : '' ?>>Draft</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label class="form-label">Short Description</label><textarea name="short_desc" rows="2" required class="form-control"><?= e($editProd['short_desc'] ?? '') ?></textarea></div>
        <div class="form-group"><label class="form-label">Brewing Instructions</label><textarea name="brewing_instructions" rows="2" class="form-control"><?= e($editProd['brewing_instructions'] ?? '') ?></textarea></div>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
          <div class="form-group"><label class="form-label">Origin</label><input type="text" name="origin" class="form-control" value="<?= e($editProd['origin'] ?? 'Upper Assam') ?>"></div>
          <div class="form-group"><label class="form-label">GST %</label><input type="number" step="0.5" name="gst_pct" class="form-control" value="<?= e($editProd['gst_pct'] ?? '5') ?>"></div>
          <div class="form-group"><label class="form-label">Badge</label><input type="text" name="badge" class="form-control" value="<?= e($editProd['badge'] ?? '') ?>"></div>
        </div>
        <div style="display:flex; gap:14px; margin-bottom:12px; font-size:13px;">
          <label><input type="checkbox" name="is_bestseller" <?= !empty($editProd['is_bestseller']) ? 'checked' : '' ?>> Bestseller</label>
          <label><input type="checkbox" name="is_new_arrival" <?= !empty($editProd['is_new_arrival']) ? 'checked' : '' ?>> New Arrival</label>
        </div>
        <?php if (!$editProd): ?>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
            <div class="form-group"><label class="form-label">Initial Pack</label><input type="text" name="weight_label" class="form-control" value="250 g"></div>
            <div class="form-group"><label class="form-label">Grams</label><input type="number" name="weight_grams" class="form-control" value="250"></div>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
            <div class="form-group"><label class="form-label">Price ₹</label><input type="number" step="0.01" name="price" class="form-control" value="150"></div>
            <div class="form-group"><label class="form-label">MRP ₹</label><input type="number" step="0.01" name="mrp" class="form-control" value="180"></div>
            <div class="form-group"><label class="form-label">Stock</label><input type="number" name="stock_qty" class="form-control" value="100"></div>
          </div>
          <div class="form-group"><label class="form-label">Product Image</label><input type="file" name="image" class="form-control"></div>
        <?php endif; ?>
        <div class="form-group"><label class="form-label">SEO Meta Title</label><input type="text" name="meta_title" class="form-control" value="<?= e($editProd['meta_title'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">SEO Meta Description</label><input type="text" name="meta_description" class="form-control" value="<?= e($editProd['meta_description'] ?? '') ?>"></div>
        <button type="submit" class="btn btn-primary btn-block btn-sm"><?= $editProd ? 'Save Changes' : 'Create Product' ?></button>
      </form>
    </div>

    <?php if ($editProd): ?>
      <div class="card">
        <h3 style="margin:0 0 12px; font-size:18px;">Edit Weight Variants (<?= e($editProd['name']) ?>)</h3>
        <?php foreach ($varsByProd[(int)$editProd['id']] ?? [] as $ev): ?>
          <form method="post" style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:10px; padding:10px; margin-bottom:10px;">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="variant_id" value="<?= (int)$ev['id'] ?>">
            <input type="hidden" name="product_id" value="<?= (int)$editProd['id'] ?>">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; margin-bottom:6px;">
              <div><label class="form-label" style="font-size:11px;">Weight</label><input type="text" name="weight_label" value="<?= e($ev['weight_label']) ?>" class="form-control" style="padding:5px 8px; font-size:12.5px;" required></div>
              <div><label class="form-label" style="font-size:11px;">Grams</label><input type="number" name="weight_grams" value="<?= (int)$ev['weight_grams'] ?>" class="form-control" style="padding:5px 8px; font-size:12.5px;" required></div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:6px; margin-bottom:8px;">
              <div><label class="form-label" style="font-size:11px;">Price ₹</label><input type="number" step="0.01" name="price" value="<?= (float)$ev['price'] ?>" class="form-control" style="padding:5px 8px; font-size:12.5px;" required></div>
              <div><label class="form-label" style="font-size:11px;">MRP ₹</label><input type="number" step="0.01" name="mrp" value="<?= (float)$ev['mrp'] ?>" class="form-control" style="padding:5px 8px; font-size:12.5px;" required></div>
              <div><label class="form-label" style="font-size:11px;">Stock</label><input type="number" name="stock_qty" value="<?= (int)$ev['stock_qty'] ?>" class="form-control" style="padding:5px 8px; font-size:12.5px;" required></div>
            </div>
            <div style="display:flex; gap:6px;">
              <button type="submit" name="edit_variant" value="1" class="btn btn-primary btn-sm" style="flex:1;">Save Variant</button>
              <button type="submit" name="delete_variant" value="1" onclick="return confirm('Delete this variant?');" class="btn btn-outline btn-sm" style="color:#991B1B;">Delete</button>
            </div>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="card">
      <h3 style="margin:0 0 12px; font-size:18px;">Add Weight Variant</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="add_variant" value="1">
        <div class="form-group">
          <label class="form-label">Product</label>
          <select name="product_id" class="form-control"><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
          <div class="form-group"><label class="form-label">Weight</label><input type="text" name="weight_label" class="form-control" placeholder="5 kg" required></div>
          <div class="form-group"><label class="form-label">Grams</label><input type="number" name="weight_grams" class="form-control" value="5000" required></div>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
          <div class="form-group"><label class="form-label">Price ₹</label><input type="number" step="0.01" name="price" class="form-control" required></div>
          <div class="form-group"><label class="form-label">MRP ₹</label><input type="number" step="0.01" name="mrp" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Stock</label><input type="number" name="stock_qty" class="form-control" value="50" required></div>
        </div>
        <button type="submit" class="btn btn-outline btn-block btn-sm">Add Variant</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
