<?php
$pageTitle = 'About MAZOOQ — Our Assam Tea Story';
require_once __DIR__ . '/includes/header.php';
$story = get_cms('brand_story', [
    'title' => 'From the heart of Assam to your everyday cup.',
    'subtitle' => 'Our Tea Heritage',
    'body' => 'Every batch of MAZOOQ Tea begins in the misty mornings of Upper Assam, where second-flush leaves are hand-selected, expertly withered, and sealed fresh to preserve their bold malty character.',
]);
?>

<section class="section" style="padding-top:34px;">
  <div class="container">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; align-items:center; margin-bottom:48px;">
      <div>
        <div class="section-eyebrow"><?= e($story['subtitle']) ?></div>
        <h1 class="section-title" style="margin-bottom:16px;"><?= e($story['title']) ?></h1>
        <p style="font-size:15.5px; color:var(--mz-muted); line-height:1.75; margin-bottom:18px;"><?= e($story['body']) ?></p>
        <p style="font-size:15px; color:var(--mz-text); line-height:1.75;">
          Built as a modern Food Private Limited brand, MAZOOQ connects heritage Assam tea gardens directly with Indian households, hotels, and a trusted nationwide Sales Partner network — delivering consistent aroma, strength, and a smile in every cup.
        </p>
      </div>
      <div style="border-radius:20px; overflow:hidden; box-shadow:var(--mz-shadow-lg);">
        <img src="<?= BASE_URL ?>/assets/images/brand-story-assam.jpg" alt="Assam Tea Gardens" style="width:100%; height:420px; object-fit:cover;">
      </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:20px;">
      <div class="card">
        <div class="trust-icon" style="margin-bottom:12px;"><?= mz_icon('leaf', 20) ?></div>
        <h3 style="margin:0 0 8px; font-size:22px;">Our Vision</h3>
        <p style="margin:0; font-size:14px; color:var(--mz-muted);">To be India's most trusted everyday Assam tea brand, known for uncompromised batch consistency and honest sourcing.</p>
      </div>
      <div class="card">
        <div class="trust-icon" style="margin-bottom:12px;"><?= mz_icon('cup', 20) ?></div>
        <h3 style="margin:0 0 8px; font-size:22px;">Our Philosophy</h3>
        <p style="margin:0; font-size:14px; color:var(--mz-muted);">Every cup of chai should carry rich colour, natural briskness, and zero artificial additives — sealed fresh in multi-layer pouches.</p>
      </div>
      <div class="card">
        <div class="trust-icon" style="margin-bottom:12px;"><?= mz_icon('users', 20) ?></div>
        <h3 style="margin:0 0 8px; font-size:22px;">Partner Empowerment</h3>
        <p style="margin:0; font-size:14px; color:var(--mz-muted);">Through the MAZOOQ Partner PWA, regional sales partners earn transparent commissions on verified orders.</p>
      </div>
    </div>
  </div>
</section>

<style>@media(max-width:820px){ .container > div[style*="grid-template-columns"] { grid-template-columns:1fr !important; } }</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
