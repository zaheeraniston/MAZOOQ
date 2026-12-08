<?php
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/xml; charset=utf-8');
$base = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL;
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['/', '/shop.php', '/category.php', '/about.php', '/contact.php', '/track-order.php', '/policies.php'] as $p) {
    echo "  <url><loc>" . htmlspecialchars($base . $p) . "</loc><changefreq>weekly</changefreq></url>\n";
}
foreach (db()->query("SELECT slug FROM products WHERE is_active = 1 AND status = 'published'")->fetchAll() as $pr) {
    echo "  <url><loc>" . htmlspecialchars($base . '/product.php?slug=' . $pr['slug']) . "</loc><changefreq>weekly</changefreq></url>\n";
}
echo "</urlset>";
