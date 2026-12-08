<?php
$adminTitle = 'Website Content CMS — MAZOOQ Business';
$adminHeading = 'Website Content Management (CMS)';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cms'])) {
    verify_csrf();
    $key = trim((string)$_POST['section_key']);
    db()->prepare("INSERT INTO website_content (section_key, title, subtitle, body, cta_text, cta_link) VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE title=VALUES(title), subtitle=VALUES(subtitle), body=VALUES(body), cta_text=VALUES(cta_text), cta_link=VALUES(cta_link)")
        ->execute([$key, $_POST['title'], $_POST['subtitle'] ?? '', $_POST['body'] ?? '', $_POST['cta_text'] ?? '', $_POST['cta_link'] ?? '']);
    set_flash('success', "Section '$key' updated on live storefront.");
    redirect(BASE_URL . '/admin/content.php');
}
$sections = db()->query("SELECT * FROM website_content ORDER BY section_key ASC")->fetchAll();
?>

<div style="display:grid; gap:18px; max-width:860px;">
  <?php foreach ($sections as $s): ?>
    <div class="card">
      <h3 style="margin:0 0 12px; font-size:20px; text-transform:capitalize;"><?= e(str_replace('_', ' ', $s['section_key'])) ?> Section</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="save_cms" value="1">
        <input type="hidden" name="section_key" value="<?= e($s['section_key']) ?>">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group"><label class="form-label">Heading / Title</label><input type="text" name="title" class="form-control" value="<?= e($s['title']) ?>"></div>
          <div class="form-group"><label class="form-label">Eyebrow / Subtitle</label><input type="text" name="subtitle" class="form-control" value="<?= e($s['subtitle']) ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Body Copy</label><textarea name="body" rows="2" class="form-control"><?= e($s['body']) ?></textarea></div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group"><label class="form-label">CTA Button Text</label><input type="text" name="cta_text" class="form-control" value="<?= e($s['cta_text']) ?>"></div>
          <div class="form-group"><label class="form-label">CTA Link</label><input type="text" name="cta_link" class="form-control" value="<?= e($s['cta_link']) ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Update Storefront Content</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
