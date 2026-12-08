<?php
/**
 * MAZOOQ Tea - Shared Business Logic & Helpers
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/icons.php';

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function inr(float $amount, int $decimals = 2): string {
    $formatted = number_format($amount, $decimals, '.', ',');
    return '₹' . $formatted;
}

function inr_clean(float $amount): string {
    $decimals = (abs($amount - round($amount)) < 0.005) ? 0 : 2;
    return inr($amount, $decimals);
}

function redirect(string $url): void {
    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: ' . $url);
    } else {
        echo '<script>window.location.href=' . json_encode($url) . ';</script><noscript><meta http-equiv="refresh" content="0;url=' . e($url) . '"></noscript>';
    }
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid security token. Please refresh and try again.');
    }
}

function capture_referral_from_request(): void {
    if (!empty($_GET['ref'])) {
        $code = strtoupper(trim((string)$_GET['ref']));
        $stmt = db()->prepare("SELECT id, referral_code, name FROM salesmen WHERE referral_code = ? AND kyc_status = 'approved' AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $salesman = $stmt->fetch();
        if ($salesman) {
            $_SESSION['referral_code'] = $salesman['referral_code'];
            $_SESSION['referral_salesman_id'] = (int)$salesman['id'];
            setcookie('mazooq_ref', $salesman['referral_code'], time() + (30 * 86400), '/');
        }
    } elseif (empty($_SESSION['referral_code']) && !empty($_COOKIE['mazooq_ref'])) {
        $code = strtoupper(trim((string)$_COOKIE['mazooq_ref']));
        $stmt = db()->prepare("SELECT id, referral_code FROM salesmen WHERE referral_code = ? AND kyc_status = 'approved' AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $salesman = $stmt->fetch();
        if ($salesman) {
            $_SESSION['referral_code'] = $salesman['referral_code'];
            $_SESSION['referral_salesman_id'] = (int)$salesman['id'];
        }
    }
}

function get_active_referral_code(): string {
    if (!empty($_SESSION['referral_code'])) {
        return (string)$_SESSION['referral_code'];
    }
    if (!empty($_SESSION['customer_id'])) {
        $stmt = db()->prepare("SELECT referral_code_used FROM customers WHERE id = ?");
        $stmt->execute([$_SESSION['customer_id']]);
        $row = $stmt->fetch();
        if (!empty($row['referral_code_used'])) {
            return (string)$row['referral_code_used'];
        }
    }
    return '';
}

function resolve_salesman_by_code(string $code, string $customerPhone = '', string $customerEmail = ''): ?array {
    $code = strtoupper(trim($code));
    if ($code === '') return null;
    $stmt = db()->prepare("SELECT * FROM salesmen WHERE referral_code = ? AND kyc_status = 'approved' AND is_active = 1 LIMIT 1");
    $stmt->execute([$code]);
    $s = $stmt->fetch();
    if (!$s) return null;
    // Prevent self-referral
    if ($customerPhone !== '' && preg_replace('/\D/', '', $s['phone']) === preg_replace('/\D/', '', $customerPhone)) {
        return null;
    }
    if ($customerEmail !== '' && !empty($s['email']) && strcasecmp($s['email'], $customerEmail) === 0) {
        return null;
    }
    return $s;
}

function get_shipping_states(): array {
    return db()->query("SELECT * FROM shipping_rates WHERE is_active = 1 ORDER BY (state_name = 'Other States'), state_name ASC")->fetchAll();
}

function calculate_shipping(string $state, int $totalWeightGrams, float $subtotal): float {
    $freeAbove = (float)get_setting('free_shipping_above', '999');
    if ($subtotal >= $freeAbove && $subtotal > 0) {
        return 0.00;
    }
    if ($totalWeightGrams <= 0) return 0.00;
    $stmt = db()->prepare("SELECT * FROM shipping_rates WHERE state_name = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$state]);
    $rate = $stmt->fetch();
    if (!$rate) {
        $rate = db()->query("SELECT * FROM shipping_rates WHERE state_name = 'Other States' LIMIT 1")->fetch();
    }
    $base = (float)($rate['base_rate'] ?? 60);
    $perKg = (float)($rate['per_kg_rate'] ?? 40);
    $extraKgs = max(0, (int)ceil($totalWeightGrams / 1000) - 1);
    return round($base + ($extraKgs * $perKg), 2);
}

/**
 * Prices in MAZOOQ Store are GST-inclusive.
 * Splits inclusive amount into taxable base + CGST/SGST (intrastate) or IGST (interstate).
 */
function calculate_gst_from_inclusive(float $inclusiveAmount, float $gstPct, string $shippingState): array {
    $storeState = strtolower(trim(get_setting('store_state', 'Assam')));
    $isIntra = (strtolower(trim($shippingState)) === $storeState);
    $taxable = round($inclusiveAmount / (1 + ($gstPct / 100)), 2);
    $totalGst = round($inclusiveAmount - $taxable, 2);
    if ($isIntra) {
        $cgst = round($totalGst / 2, 2);
        $sgst = round($totalGst - $cgst, 2);
        $igst = 0.00;
    } else {
        $cgst = 0.00;
        $sgst = 0.00;
        $igst = $totalGst;
    }
    return [
        'taxable' => $taxable,
        'cgst' => $cgst,
        'sgst' => $sgst,
        'igst' => $igst,
        'total_gst' => $totalGst,
        'is_intrastate' => $isIntra,
    ];
}

function get_cart_details(string $shippingState = 'Assam'): array {
    $cart = $_SESSION['cart'] ?? [];
    if (empty($cart)) {
        return [
            'items' => [],
            'count' => 0,
            'subtotal' => 0.00,
            'total_weight_grams' => 0,
            'taxable_amount' => 0.00,
            'cgst_amount' => 0.00,
            'sgst_amount' => 0.00,
            'igst_amount' => 0.00,
            'total_gst' => 0.00,
            'shipping_charge' => 0.00,
            'total_amount' => 0.00,
        ];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT v.*, p.id AS product_id, p.name AS product_name, p.slug, p.image, p.hsn_code, p.gst_pct 
            FROM product_variants v 
            JOIN products p ON p.id = v.product_id 
            WHERE v.id IN ($placeholders) AND p.is_active = 1";
    $stmt = db()->prepare($sql);
    $stmt->execute($ids);
    $variants = $stmt->fetchAll();

    $items = [];
    $count = 0;
    $subtotal = 0.00;
    $totalWeight = 0;
    $taxableTotal = 0.00;
    $cgstTotal = 0.00;
    $sgstTotal = 0.00;
    $igstTotal = 0.00;
    $gstTotal = 0.00;

    foreach ($variants as $v) {
        $vid = (int)$v['id'];
        $qty = max(1, min((int)($cart[$vid] ?? 1), max(1, (int)$v['stock_qty'])));
        $lineTotal = round((float)$v['price'] * $qty, 2);
        $gstSplit = calculate_gst_from_inclusive($lineTotal, (float)$v['gst_pct'], $shippingState);

        $items[] = [
            'variant_id' => $vid,
            'product_id' => (int)$v['product_id'],
            'product_name' => $v['product_name'],
            'slug' => $v['slug'],
            'image' => $v['image'],
            'weight_label' => $v['weight_label'],
            'weight_grams' => (int)$v['weight_grams'],
            'sku' => $v['sku'],
            'hsn_code' => $v['hsn_code'],
            'gst_pct' => (float)$v['gst_pct'],
            'unit_price' => (float)$v['price'],
            'stock_qty' => (int)$v['stock_qty'],
            'qty' => $qty,
            'line_total' => $lineTotal,
            'gst_amount' => $gstSplit['total_gst'],
        ];
        $count += $qty;
        $subtotal += $lineTotal;
        $totalWeight += ((int)$v['weight_grams'] * $qty);
        $taxableTotal += $gstSplit['taxable'];
        $cgstTotal += $gstSplit['cgst'];
        $sgstTotal += $gstSplit['sgst'];
        $igstTotal += $gstSplit['igst'];
        $gstTotal += $gstSplit['total_gst'];
    }

    $shipping = calculate_shipping($shippingState, $totalWeight, $subtotal);
    $total = round($subtotal + $shipping, 2);

    return [
        'items' => $items,
        'count' => $count,
        'subtotal' => round($subtotal, 2),
        'total_weight_grams' => $totalWeight,
        'taxable_amount' => round($taxableTotal, 2),
        'cgst_amount' => round($cgstTotal, 2),
        'sgst_amount' => round($sgstTotal, 2),
        'igst_amount' => round($igstTotal, 2),
        'total_gst' => round($gstTotal, 2),
        'shipping_charge' => $shipping,
        'total_amount' => $total,
    ];
}

/**
 * Update Order Status & Sync Stock / Commissions atomically
 */
function update_order_status_with_sync(int $orderId, string $newStatus, ?string $courierName = null, ?string $trackingNumber = null, string $actor = 'Admin'): bool {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            $pdo->rollBack();
            return false;
        }

        $oldStatus = $order['order_status'];
        $shippedAt = $order['shipped_at'];
        $deliveredAt = $order['delivered_at'];
        $paymentStatus = $order['payment_status'];

        if ($newStatus === 'shipped' && empty($shippedAt)) {
            $shippedAt = date('Y-m-d H:i:s');
        }
        if ($newStatus === 'delivered') {
            if (empty($deliveredAt)) $deliveredAt = date('Y-m-d H:i:s');
            if ($order['payment_method'] === 'cod') {
                $paymentStatus = 'paid';
            }
        }
        if ($newStatus === 'returned' && $order['payment_status'] === 'paid') {
            $paymentStatus = 'refunded';
        }

        $upd = $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = ?, courier_name = COALESCE(?, courier_name), tracking_number = COALESCE(?, tracking_number), shipped_at = ?, delivered_at = ? WHERE id = ?");
        $upd->execute([$newStatus, $paymentStatus, $courierName, $trackingNumber, $shippedAt, $deliveredAt, $orderId]);

        // Release commission when delivered
        if ($newStatus === 'delivered' && $oldStatus !== 'delivered') {
            $cStmt = $pdo->prepare("SELECT * FROM commissions WHERE order_id = ? AND status = 'pending' FOR UPDATE");
            $cStmt->execute([$orderId]);
            $comm = $cStmt->fetch();
            if ($comm) {
                $sid = (int)$comm['salesman_id'];
                $amt = (float)$comm['commission_amount'];
                $ordAmt = (float)$comm['order_amount'];

                $pdo->prepare("UPDATE commissions SET status = 'approved', note = 'Released on delivery', released_at = NOW() WHERE id = ?")->execute([$comm['id']]);
                $pdo->prepare("UPDATE salesmen SET pending_balance = GREATEST(0, pending_balance - ?), wallet_balance = wallet_balance + ?, total_sales = total_sales + ? WHERE id = ?")->execute([$amt, $amt, $ordAmt, $sid]);

                $sBal = (float)$pdo->query("SELECT wallet_balance FROM salesmen WHERE id = $sid")->fetchColumn();
                $pdo->prepare("INSERT INTO wallet_transactions (salesman_id, type, amount, balance_after, reference_type, reference_id, description) VALUES (?, 'credit', ?, ?, 'commission', ?, ?)")
                    ->execute([$sid, $amt, $sBal, $comm['id'], 'Commission for Order #' . $order['order_number']]);
            }
        }

        // Reverse commission & restore stock on cancellation/return
        if (in_array($newStatus, ['cancelled', 'returned'], true) && !in_array($oldStatus, ['cancelled', 'returned'], true)) {
            $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            foreach ($itemsStmt->fetchAll() as $it) {
                if (!empty($it['variant_id'])) {
                    $vid = (int)$it['variant_id'];
                    $qty = (int)$it['qty'];
                    $pdo->prepare("UPDATE product_variants SET stock_qty = stock_qty + ? WHERE id = ?")->execute([$qty, $vid]);
                    $bal = (int)$pdo->query("SELECT stock_qty FROM product_variants WHERE id = $vid")->fetchColumn();
                    $pdo->prepare("INSERT INTO inventory_transactions (variant_id, type, qty_change, balance_after, reference_type, reference_id, note, created_by) VALUES (?, 'order_restore', ?, ?, 'order', ?, ?, ?)")
                        ->execute([$vid, $qty, $bal, $orderId, 'Restored on Order #' . $order['order_number'] . ' (' . $newStatus . ')', $actor]);
                }
            }

            $cStmt = $pdo->prepare("SELECT * FROM commissions WHERE order_id = ? AND status != 'reversed' FOR UPDATE");
            $cStmt->execute([$orderId]);
            $comm = $cStmt->fetch();
            if ($comm) {
                $sid = (int)$comm['salesman_id'];
                $amt = (float)$comm['commission_amount'];
                if ($comm['status'] === 'pending') {
                    $pdo->prepare("UPDATE salesmen SET pending_balance = GREATEST(0, pending_balance - ?) WHERE id = ?")->execute([$amt, $sid]);
                } elseif ($comm['status'] === 'approved') {
                    $pdo->prepare("UPDATE salesmen SET wallet_balance = GREATEST(0, wallet_balance - ?), total_sales = GREATEST(0, total_sales - ?) WHERE id = ?")->execute([$amt, (float)$comm['order_amount'], $sid]);
                    $sBal = (float)$pdo->query("SELECT wallet_balance FROM salesmen WHERE id = $sid")->fetchColumn();
                    $pdo->prepare("INSERT INTO wallet_transactions (salesman_id, type, amount, balance_after, reference_type, reference_id, description) VALUES (?, 'reversal', ?, ?, 'order', ?, ?)")
                        ->execute([$sid, $amt, $sBal, $orderId, 'Commission reversed for Order #' . $order['order_number']]);
                }
                $pdo->prepare("UPDATE commissions SET status = 'reversed', note = ? WHERE id = ?")
                    ->execute(['Reversed due to order ' . $newStatus, $comm['id']]);
            }
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

function get_monthly_top_salesman(): ?array {
    $sql = "SELECT s.id, s.name, s.salesman_code, s.referral_code,
                   COALESCE(SUM(o.subtotal), 0) AS month_sales,
                   COUNT(o.id) AS month_orders
            FROM salesmen s
            LEFT JOIN orders o ON o.salesman_id = s.id 
                AND o.order_status NOT IN ('cancelled','returned')
                AND MONTH(o.created_at) = MONTH(CURRENT_DATE())
                AND YEAR(o.created_at) = YEAR(CURRENT_DATE())
            WHERE s.kyc_status = 'approved' AND s.is_active = 1
            GROUP BY s.id
            ORDER BY month_sales DESC, s.total_sales DESC
            LIMIT 1";
    $row = db()->query($sql)->fetch();
    return $row ?: null;
}

function status_badge_class(string $status): string {
    return match ($status) {
        'pending' => 'badge-amber',
        'processing', 'ready_to_ship' => 'badge-blue',
        'shipped' => 'badge-purple',
        'delivered', 'approved', 'paid' => 'badge-green',
        'cancelled', 'returned', 'rejected', 'failed', 'reversed' => 'badge-red',
        default => 'badge-gray',
    };
}

// ============================================================
// PRD v2 HELPERS: Audit Logs, Notifications, Rate Limit, Wishlist, Coupons, CMS
// ============================================================

function log_audit(string $actorType, ?int $actorId, string $actorName, string $action, string $details = ''): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        db()->prepare("INSERT INTO audit_logs (actor_type, actor_id, actor_name, action, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$actorType, $actorId, $actorName, $action, $details, $ip]);
    } catch (Throwable $e) {}
}

function add_notification(string $type, string $title, string $message, string $link = ''): void {
    try {
        db()->prepare("INSERT INTO notifications (type, title, message, link) VALUES (?, ?, ?, ?)")
            ->execute([$type, $title, $message, $link]);
    } catch (Throwable $e) {}
}

function check_login_rate_limit(string $identifier): ?string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = db()->prepare("SELECT attempts, locked_until FROM login_attempts WHERE identifier = ? AND ip_address = ? LIMIT 1");
    $stmt->execute([$identifier, $ip]);
    $row = $stmt->fetch();
    if ($row && !empty($row['locked_until']) && strtotime($row['locked_until']) > time()) {
        $mins = max(1, (int)ceil((strtotime($row['locked_until']) - time()) / 60));
        return "Too many failed attempts. Please try again in $mins minute(s).";
    }
    return null;
}

function record_login_failure(string $identifier): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    db()->prepare("INSERT INTO login_attempts (identifier, ip_address, attempts, locked_until) VALUES (?, ?, 1, NULL)
        ON DUPLICATE KEY UPDATE attempts = attempts + 1, locked_until = IF(attempts + 1 >= 5, DATE_ADD(NOW(), INTERVAL 10 MINUTE), NULL)")
        ->execute([$identifier, $ip]);
}

function clear_login_failures(string $identifier): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    db()->prepare("DELETE FROM login_attempts WHERE identifier = ? AND ip_address = ?")->execute([$identifier, $ip]);
}

function get_cms(string $key, array $defaults = []): array {
    static $cmsCache = null;
    if ($cmsCache === null) {
        $cmsCache = [];
        try {
            foreach (db()->query("SELECT * FROM website_content")->fetchAll() as $r) {
                $cmsCache[$r['section_key']] = $r;
            }
        } catch (Throwable $e) {}
    }
    return array_merge($defaults, $cmsCache[$key] ?? []);
}

function get_wishlist_ids(): array {
    $cid = $_SESSION['customer_id'] ?? null;
    $sid = session_id();
    if ($cid) {
        $stmt = db()->prepare("SELECT product_id FROM wishlists WHERE customer_id = ?");
        $stmt->execute([$cid]);
    } else {
        $stmt = db()->prepare("SELECT product_id FROM wishlists WHERE session_id = ?");
        $stmt->execute([$sid]);
    }
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function validate_coupon(string $code, float $subtotal): array {
    $code = strtoupper(trim($code));
    if ($code === '') return ['valid' => false, 'discount' => 0.0, 'error' => 'Enter a coupon code'];
    $stmt = db()->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$code]);
    $c = $stmt->fetch();
    if (!$c) return ['valid' => false, 'discount' => 0.0, 'error' => 'Invalid or inactive coupon code'];
    $today = date('Y-m-d');
    if (!empty($c['start_date']) && $today < $c['start_date']) return ['valid' => false, 'discount' => 0.0, 'error' => 'Coupon not active yet'];
    if (!empty($c['end_date']) && $today > $c['end_date']) return ['valid' => false, 'discount' => 0.0, 'error' => 'Coupon has expired'];
    if ((int)$c['used_count'] >= (int)$c['usage_limit']) return ['valid' => false, 'discount' => 0.0, 'error' => 'Coupon usage limit reached'];
    if ($subtotal < (float)$c['min_order_amount']) return ['valid' => false, 'discount' => 0.0, 'error' => 'Minimum order of ' . inr_clean((float)$c['min_order_amount']) . ' required'];

    $disc = ($c['discount_type'] === 'percent')
        ? round(($subtotal * (float)$c['discount_value']) / 100, 2)
        : (float)$c['discount_value'];
    $disc = min($disc, (float)$c['max_discount'], $subtotal);
    return ['valid' => true, 'discount' => $disc, 'coupon' => $c, 'error' => ''];
}

function add_customer_notification(int $customerId, string $type, string $title, string $message, string $link = ''): void {
    if ($customerId <= 0) return;
    try {
        db()->prepare("INSERT INTO customer_notifications (customer_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)")
            ->execute([$customerId, $type, $title, $message, $link]);
    } catch (Throwable $e) {}
}

function add_partner_notification(int $salesmanId, string $title, string $message, string $link = '', string $createdBy = 'Admin'): void {
    if ($salesmanId <= 0) return;
    try {
        db()->prepare("INSERT INTO partner_notifications (salesman_id, title, message, link, created_by) VALUES (?, ?, ?, ?, ?)")
            ->execute([$salesmanId, $title, $message, $link, $createdBy]);
    } catch (Throwable $e) {}
}
