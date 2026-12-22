<?php
/**
 * MAZOOQ Tea — India Post External Integration Client
 * Implements CEPT / India Post APIs per External Integrations Approach Document:
 *  - Session Access Token API (/beextcustomer/v1/access/login)
 *  - Pin Code Search API (/beextcustomer/v1/pincode-search)
 *  - Tariff APIs (Speed Post, Business Parcel, 24h SP Doc, 24h SPP Parspl, 48h SP Doc)
 *  - Bulk Booking API (/beextcustomer/process-articles/{customerId})
 *  - Address Label Generation API (/beextcustomer/v1/label/create/domestic)
 *  - Bulk/Individual Tracking API (/beextcustomer/v1/tracking/bulk)
 */

require_once __DIR__ . '/functions.php';

class IndiaPostClient
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private string $bulkCustomerId;

    public function __construct()
    {
        $this->ensureSchema();
        $env = $this->setting('indiapost_env', 'sandbox');
        $defaultBase = $env === 'production' ? 'https://api.cept.gov.in' : 'https://test.cept.gov.in';
        $this->baseUrl = rtrim($this->setting('indiapost_base_url', $defaultBase) ?: $defaultBase, '/');
        $this->username = $this->setting('indiapost_username', '');
        $this->password = $this->setting('indiapost_password', '');
        $this->bulkCustomerId = $this->setting('indiapost_bulk_customer_id', '3000064781');
    }

    public function setting(string $key, string $default = ''): string
    {
        try {
            $stmt = db()->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public function saveSetting(string $key, string $value): void
    {
        db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$key, $value]);
    }

    public function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            db()->exec("CREATE TABLE IF NOT EXISTS `indiapost_shipments` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `order_id` INT NOT NULL,
              `order_number` VARCHAR(30) NOT NULL,
              `barcode_no` VARCHAR(20) NOT NULL UNIQUE,
              `article_type` VARCHAR(40) NOT NULL DEFAULT 'SP_INLAND_PARCEL',
              `contract_id` VARCHAR(20) NULL,
              `bulk_customer_id` VARCHAR(20) NULL,
              `pickup_or_dropoff` ENUM('PICKUP','DROPOFF') NOT NULL DEFAULT 'DROPOFF',
              `office_id` VARCHAR(12) NULL,
              `delivery_office_name` VARCHAR(120) NULL,
              `batch_id` VARCHAR(100) NULL,
              `mail_booking_dom_id` VARCHAR(60) NULL,
              `correlation_id` VARCHAR(120) NULL,
              `calculated_tariff` DECIMAL(10,2) NULL,
              `booking_status` ENUM('booked','failed','cancelled','delivered','rts') NOT NULL DEFAULT 'booked',
              `last_event_code` VARCHAR(60) NULL,
              `last_event_desc` VARCHAR(255) NULL,
              `last_event_office` VARCHAR(120) NULL,
              `last_event_at` DATETIME NULL,
              `del_status` VARCHAR(60) NULL,
              `tracking_history_json` LONGTEXT NULL,
              `raw_response` LONGTEXT NULL,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              INDEX `idx_ip_order` (`order_id`),
              INDEX `idx_ip_ordnum` (`order_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            db()->exec("CREATE TABLE IF NOT EXISTS `indiapost_webhook_logs` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `article_number` VARCHAR(30) NULL,
              `event_code` VARCHAR(60) NULL,
              `event_description` VARCHAR(255) NULL,
              `event_office_name` VARCHAR(120) NULL,
              `source_ip` VARCHAR(45) NULL,
              `payload_json` LONGTEXT NOT NULL,
              `processed` TINYINT(1) NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              INDEX `idx_ipw_art` (`article_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            // Ignore if DB not initialized
        }
    }

    /**
     * 1.1.1 Access Token API — POST /beextcustomer/v1/access/login
     * Token is active for 15 minutes; cached in settings table.
     */
    public function authenticate(bool $forceRefresh = false): array
    {
        $cachedToken = $this->setting('indiapost_access_token', '');
        $expiresAt = (int)$this->setting('indiapost_token_expires_at', '0');

        if (!$forceRefresh && $cachedToken !== '' && $expiresAt > (time() + 45)) {
            return ['ok' => true, 'access_token' => $cachedToken, 'cached' => true, 'expires_at' => $expiresAt];
        }

        if ($this->username === '' || $this->password === '') {
            return ['ok' => false, 'error' => 'India Post API username and password are not configured in Admin → India Post.'];
        }

        $resp = $this->httpRequest('POST', $this->baseUrl . '/beextcustomer/v1/access/login', [
            'username' => $this->username,
            'password' => $this->password,
        ], null, false);

        if (!$resp['ok']) {
            return ['ok' => false, 'error' => $resp['error'] ?? 'Authentication request failed', 'http_code' => $resp['http_code'] ?? 0];
        }

        $json = $resp['json'] ?? [];
        $token = $json['data']['access_token'] ?? ($json['access_token'] ?? '');
        if (empty($json['success']) || $token === '') {
            return [
                'ok' => false,
                'error' => $json['message'] ?? 'India Post login failed. Check credentials.',
                'raw' => $resp['body'],
            ];
        }

        $expiresIn = (int)($json['data']['expires_in'] ?? 900);
        if ($expiresIn <= 0) $expiresIn = 900;
        $newExpiresAt = time() + $expiresIn;

        $this->saveSetting('indiapost_access_token', $token);
        $this->saveSetting('indiapost_token_expires_at', (string)$newExpiresAt);

        return ['ok' => true, 'access_token' => $token, 'cached' => false, 'expires_at' => $newExpiresAt];
    }

    /**
     * 1.2 Pin Code Search API — GET /beextcustomer/v1/pincode-search?pincode=570001&office-type=post
     */
    public function pincodeSearch(string $pincode): array
    {
        $pin = preg_replace('/\D/', '', $pincode);
        if (strlen($pin) !== 6) {
            return ['ok' => false, 'error' => 'Pincode must be a valid 6-digit number.'];
        }

        $url = $this->baseUrl . '/beextcustomer/v1/pincode-search?' . http_build_query([
            'pincode' => $pin,
            'office-type' => 'post',
        ]);
        $resp = $this->authedRequest('GET', $url);
        if (!$resp['ok']) {
            return $resp;
        }

        $offices = is_array($resp['json']) ? $resp['json'] : [];
        // Per Approach Doc: delivery_office_flag == true AND office_type_code != "BPO"
        $eligible = array_values(array_filter($offices, function ($o) {
            return !empty($o['delivery_office_flag']) && strtoupper((string)($o['office_type_code'] ?? '')) !== 'BPO';
        }));

        return [
            'ok' => true,
            'pincode' => $pin,
            'offices' => $offices,
            'eligible_offices' => $eligible,
        ];
    }

    /**
     * 1.3 Tariff APIs (Speed Post, Business Parcel, 24_SPEEDPOST_DOC, 24_SPP_PARSPL, 48_SPEEDPOST_DOC)
     */
    public function calculateTariff(array $params): array
    {
        $productCode = strtoupper(trim((string)($params['product_code'] ?? 'SP')));
        $weight = max(1, (int)round((float)($params['weight'] ?? 500))); // integer grams only
        $srcPin = preg_replace('/\D/', '', (string)($params['source_pincode'] ?? $this->setting('indiapost_sender_pincode', '786001')));
        $dstPin = preg_replace('/\D/', '', (string)($params['destination_pincode'] ?? ''));
        $length = max(0, (float)($params['length'] ?? 20));
        $width = max(0, (float)($params['width'] ?? 15));
        $height = max(0, (float)($params['height'] ?? 10));
        $ins = max(0, (int)($params['ins'] ?? 0));
        $pod = strtoupper((string)($params['pod'] ?? 'NO')) === 'YES' ? 'YES' : 'NO';

        if (strlen($srcPin) !== 6 || strlen($dstPin) !== 6) {
            return ['ok' => false, 'error' => 'Source and destination pincodes must be 6 digits.'];
        }

        switch ($productCode) {
            case 'BP':
            case 'BUSINESS_PARCEL':
                $url = $this->baseUrl . '/beextcustomer/v1/business-parcel-tariff/calculate?' . http_build_query([
                    'product-code' => 'BP',
                    'weight' => $weight,
                    'source-pincode' => $srcPin,
                    'destination-pincode' => $dstPin,
                    'length' => $length ?: 14,
                    'width' => $width ?: 9,
                    'height' => $height ?: 1,
                    'ins' => $ins,
                ]);
                break;

            case '24_SPEEDPOST_DOC':
            case '48_SPEEDPOST_DOC':
                $srcOff = preg_replace('/\D/', '', (string)($params['source_office_id'] ?? $this->setting('indiapost_sender_office_id', '')));
                $dstOff = preg_replace('/\D/', '', (string)($params['destination_office_id'] ?? ''));
                $url = $this->baseUrl . '/beextcustomer/v1/ddd-ndd-tariff/calculate?' . http_build_query([
                    'product-code' => $productCode,
                    'weight' => $weight,
                    'source-pincode' => $srcPin,
                    'destination-pincode' => $dstPin,
                    'source-office-id' => $srcOff,
                    'destination-office-id' => $dstOff,
                    'ins' => $ins,
                    'REG' => !empty($params['reg']) ? 'TRUE' : 'FALSE',
                    'OTP' => !empty($params['otp']) ? 'TRUE' : 'FALSE',
                    'ACK' => !empty($params['ack']) ? 'TRUE' : 'FALSE',
                ]);
                break;

            case '24_SPP_PARSPL':
                $srcOff = preg_replace('/\D/', '', (string)($params['source_office_id'] ?? $this->setting('indiapost_sender_office_id', '')));
                $dstOff = preg_replace('/\D/', '', (string)($params['destination_office_id'] ?? ''));
                $codVal = max(0, (int)($params['cod_value'] ?? 0));
                $url = $this->baseUrl . '/beextcustomer/v1/parspl-tariff/calculate?' . http_build_query([
                    'product-code' => '24_SPP_PARSPL',
                    'weight' => $weight,
                    'length' => max(14, $length),
                    'width' => max(9, $width),
                    'height' => max(1, $height),
                    'source-pincode' => $srcPin,
                    'destination-pincode' => $dstPin,
                    'source-office-id' => $srcOff,
                    'destination-office-id' => $dstOff,
                    'ins' => $ins,
                    'REG' => 'FALSE',
                    'OTP' => 'TRUE',
                    'ACK' => 'FALSE',
                    'COD' => $codVal > 0 ? 'COD' : '',
                    'CODVALUE' => $codVal,
                ]);
                break;

            case 'SP':
            default:
                $url = $this->baseUrl . '/beextcustomer/v1/speed-post/tariffs?' . http_build_query([
                    'product-code' => 'SP',
                    'weight' => $weight,
                    'source-pincode' => $srcPin,
                    'destination-pincode' => $dstPin,
                    'length' => $length ?: ($weight <= 500 ? 20 : 14),
                    'width' => $width ?: ($weight <= 500 ? 15 : 9),
                    'height' => $height ?: ($weight <= 500 ? 2 : 5),
                    'INS' => $ins,
                    'POD' => $pod,
                ]);
                break;
        }

        $resp = $this->authedRequest('GET', $url);
        if (!$resp['ok']) {
            return $resp;
        }
        return ['ok' => true, 'tariff' => $resp['json']];
    }

    /**
     * Generates the next 13-char AWB / Barcode from Admin configured sequence.
     * Supports UPU S10 check-digit calculation when prefix is 2 chars (e.g. CX)
     * and suffix is 2 chars (e.g. IN) with an 8-digit sequence.
     */
    public function generateNextBarcode(): string
    {
        $prefix = strtoupper(trim($this->setting('indiapost_awb_prefix', 'CX')));
        $suffix = strtoupper(trim($this->setting('indiapost_awb_suffix', 'IN')));
        $seqStr = preg_replace('/\D/', '', trim($this->setting('indiapost_awb_next_seq', '46513450')));
        $endSeq = (int)preg_replace('/\D/', '', trim($this->setting('indiapost_awb_end_seq', '46519449')));

        $padLen = (strlen($prefix) === 2 && strlen($suffix) === 2) ? 8 : max(3, strlen($seqStr));
        $seq = (int)$seqStr;
        if ($endSeq > 0 && $seq > $endSeq) {
            throw new RuntimeException("Allotted India Post barcode range exhausted ($seq > $endSeq). Please request new barcodes.");
        }

        $numStr = str_pad((string)$seq, $padLen, '0', STR_PAD_LEFT);
        if (strlen($prefix) === 2 && strlen($suffix) === 2 && strlen($numStr) === 8) {
            $checkDigit = $this->computeS10CheckDigit($numStr);
            $barcode = $prefix . $numStr . $checkDigit . $suffix;
        } else {
            $barcode = $prefix . $numStr . $suffix;
        }

        $nextSeq = str_pad((string)($seq + 1), $padLen, '0', STR_PAD_LEFT);
        $this->saveSetting('indiapost_awb_next_seq', $nextSeq);
        return $barcode;
    }

    private function computeS10CheckDigit(string $eightDigits): string
    {
        $weights = [8, 6, 4, 2, 3, 5, 9, 7];
        $sum = 0;
        for ($i = 0; $i < 8; $i++) {
            $sum += ((int)$eightDigits[$i]) * $weights[$i];
        }
        $rem = $sum % 11;
        $c = 11 - $rem;
        if ($c === 10) return '0';
        if ($c === 11) return '5';
        return (string)$c;
    }

    public function getContractIdForArticleType(string $articleType): string
    {
        return match (strtoupper($articleType)) {
            'BUSINESS_PARCEL', 'BP' => $this->setting('indiapost_contract_id_bp', '41367422'),
            '24_SPEEDPOST_DOC' => $this->setting('indiapost_contract_id_24sp', '41469430'),
            '24_SPP_PARSPL' => $this->setting('indiapost_contract_id_24parspl', '41918281'),
            '48_SPEEDPOST_DOC' => $this->setting('indiapost_contract_id_48sp', '41471113'),
            default => $this->setting('indiapost_contract_id_sp', '41585456'),
        };
    }

    /**
     * 1.4 Bulk Booking API — POST /beextcustomer/process-articles/{customerId}
     */
    public function bookOrder(array $order, array $options = []): array
    {
        $weight = max(1, min(35000, (int)($options['weight_grams'] ?? $order['total_weight_grams'] ?? 500)));
        $articleType = strtoupper(trim((string)($options['article_type'] ?? '')));
        if ($articleType === '') {
            $articleType = $weight <= 500 ? 'SP_INLAND_DOC' : 'SP_INLAND_PARCEL';
        }

        $isDoc = in_array($articleType, ['SP_INLAND_DOC', '24_SPEEDPOST_DOC', '48_SPEEDPOST_DOC'], true);
        $shape = $isDoc ? 'DOC' : 'NROL';
        $length = (float)($options['length'] ?? ($isDoc ? 25 : 20));
        $breadth = (float)($options['breadth'] ?? ($isDoc ? 18 : 15));
        $height = (float)($options['height'] ?? ($isDoc ? 2 : 10));

        $barcode = strtoupper(trim((string)($options['barcode_no'] ?? '')));
        if ($barcode === '') {
            $barcode = $this->generateNextBarcode();
        }

        $pickupOrDropoff = strtoupper(trim((string)($options['pickup_or_dropoff'] ?? $this->setting('indiapost_pickup_or_dropoff', 'DROPOFF'))));
        if (!in_array($pickupOrDropoff, ['PICKUP', 'DROPOFF'], true)) {
            $pickupOrDropoff = 'DROPOFF';
        }

        $senderPin = preg_replace('/\D/', '', $this->setting('indiapost_sender_pincode', '786001'));
        $receiverPin = preg_replace('/\D/', '', (string)($order['shipping_pincode'] ?? ''));
        if (strlen($receiverPin) !== 6) {
            return ['ok' => false, 'error' => "Order #{$order['order_number']} has invalid 6-digit receiver pincode."];
        }

        $officeId = preg_replace('/\D/', '', (string)($options['office_id'] ?? $this->setting('indiapost_sender_office_id', '')));
        if (strlen($officeId) !== 8) {
            // Auto-lookup eligible office ID from sender pincode
            $pinRes = $this->pincodeSearch($senderPin);
            if (!empty($pinRes['eligible_offices'][0]['office_id'])) {
                $officeId = (string)$pinRes['eligible_offices'][0]['office_id'];
                $this->saveSetting('indiapost_sender_office_id', $officeId);
                $this->saveSetting('indiapost_sender_office_name', (string)($pinRes['eligible_offices'][0]['office_name'] ?? ''));
            } elseif (!empty($pinRes['offices'][0]['office_id'])) {
                $officeId = (string)$pinRes['offices'][0]['office_id'];
            }
        }
        if (strlen($officeId) !== 8) {
            return ['ok' => false, 'error' => '8-digit Origin Post Office ID is required. Please look up your pincode in Admin → India Post.'];
        }

        $storeName = $this->setting('store_name', 'MAZOOQ Tea');
        $storeAddress = $this->setting('store_address', 'Dibrugarh, Assam - 786001');
        $storePhone = $this->normalizeMobile($this->setting('store_phone', '9876543210'));
        $storeEmail = $this->setting('store_email', 'support@mazooq.in');
        $receiverPhone = $this->normalizeMobile((string)($order['customer_phone'] ?? ''));

        if (strlen($receiverPhone) !== 10) {
            return ['ok' => false, 'error' => 'Receiver mobile number must be 10 digits starting with 6, 7, 8, or 9.'];
        }

        [$sLine1, $sLine2, $sLine3] = $this->splitAddressLines($storeAddress);
        [$rLine1, $rLine2, $rLine3] = $this->splitAddressLines((string)($order['shipping_address'] ?? 'Address'));

        $isCod = strtolower((string)($order['payment_method'] ?? '')) === 'cod' && strtolower((string)($order['payment_status'] ?? '')) !== 'paid';
        $codVal = $isCod ? round((float)$order['total_amount'], 2) : 0;
        $contractId = $this->getContractIdForArticleType($articleType);

        $isPickup = ($pickupOrDropoff === 'PICKUP');
        $pickupSlot = (string)($options['pickup_schedule_slot'] ?? '10:00-13:00');
        $pickupDate = (string)($options['pickup_schedule_date'] ?? date('m/d/Y h:i:s A', strtotime('+1 day 10:30:00')));

        $article = [
            'bulk_customer_id' => $this->bulkCustomerId,
            'contract_id' => $contractId,
            'barcode_no' => $barcode,
            'pickup_or_dropoff' => strtolower($pickupOrDropoff),
            'pickup_dropoff_office_id' => (int)$officeId,
            'article_type' => $articleType,
            'physical_weight' => $weight,
            'shape_of_article' => $shape,
            'length' => $length,
            'breadth_diameter' => $breadth,
            'height' => $height,
            'priority_flag' => 'FALSE',
            'delivery_instruction' => '',
            'delivery_slot' => '',
            'instruction_rts' => 'RTS',
            'sender_name' => $this->clampText($storeName, 3, 80, 'MAZOOQ Tea'),
            'sender_company' => $this->clampText($storeName, 3, 80, 'MAZOOQ Tea'),
            'sender_add_line_1' => $sLine1,
            'sender_add_line_2' => $sLine2,
            'sender_add_line_3' => $sLine3,
            'sender_city' => $this->clampText($this->setting('indiapost_sender_city', 'Dibrugarh'), 3, 80, 'Dibrugarh'),
            'sender_state' => $this->clampText($this->setting('indiapost_sender_state', 'Assam'), 3, 80, 'Assam'),
            'sender_pincode' => $senderPin,
            'sender_emailid' => $storeEmail,
            'sender_alt_contact' => '',
            'sender_kyc' => '',
            'sender_tax_reference' => $this->setting('store_gstin', ''),
            'receiver_name' => $this->clampText((string)$order['customer_name'], 3, 80, 'Customer'),
            'receiver_company' => $this->clampText((string)$order['customer_name'], 3, 80, 'Customer'),
            'receiver_add_line_1' => $rLine1,
            'receiver_add_line_2' => $rLine2,
            'receiver_add_line_3' => $rLine3,
            'receiver_city' => $this->clampText((string)($order['shipping_city'] ?? 'City'), 3, 80, 'City'),
            'receiver_state' => $this->clampText((string)($order['shipping_state'] ?? 'State'), 3, 80, 'State'),
            'receiver_pincode' => $receiverPin,
            'receiver_emailid' => (string)($order['customer_email'] ?? ''),
            'receiver_alt_contact' => '',
            'receiver_kyc' => '',
            'receiver_tax_reference' => '',
            'alt_address_flag' => 'FALSE',
            'pickup_address_flag' => $isPickup ? 'TRUE' : 'FALSE',
            'drop_off_pincode' => $isPickup ? '' : $senderPin,
            'sender_mobile_no' => $storePhone,
            'receiver_mobile_no' => $receiverPhone,
            'prepayment_code' => '',
            'value_of_prepayment' => 0,
            'codr_cod' => $isCod ? 'COD' : '',
            'value_for_codr_cod' => $isCod ? $codVal : '',
            'insurance_type' => '',
            'value_of_insurance' => 0,
            'ack' => 'FALSE',
            'reg' => 'FALSE',
            'otp' => ($articleType === '24_SPP_PARSPL') ? 'TRUE' : 'FALSE',
            'bulk_reference' => (string)$order['order_number'],
            'pickup_address_id' => $isPickup ? $officeId : '',
            'pickup_addressee_name' => $isPickup ? $this->clampText($storeName, 3, 80, 'MAZOOQ Tea') : '',
            'pickup_company_name' => $isPickup ? $this->clampText($storeName, 3, 80, 'MAZOOQ Tea') : '',
            'pickup_address_line1' => $isPickup ? $sLine1 : '',
            'pickup_address_line2' => $isPickup ? $sLine2 : '',
            'pickup_address_line3' => $isPickup ? $sLine3 : '',
            'pickup_city' => $isPickup ? $this->clampText($this->setting('indiapost_sender_city', 'Dibrugarh'), 3, 80, 'Dibrugarh') : '',
            'pickup_state' => $isPickup ? $this->clampText($this->setting('indiapost_sender_state', 'Assam'), 3, 80, 'Assam') : '',
            'pickup_pincode' => $isPickup ? $senderPin : '',
            'pickup_email_id' => $isPickup ? $storeEmail : '',
            'pickup_alt_contact_no' => '0',
            'pickup_mobile_no' => $isPickup ? $storePhone : '0',
            'pickup_schedule_slot' => $isPickup ? $pickupSlot : '',
            'pickup_schedule_date' => $isPickup ? $pickupDate : '',
            'alt_addressee_name' => '',
            'alt_company_name' => '',
            'alt_address_line1' => '',
            'alt_address_line2' => '',
            'alt_address_line3' => '',
            'alt_city' => '',
            'alt_state' => '',
            'alt_pincode' => '',
            'alt_email_id' => '',
            'alt_contact_no' => '0',
            'alt_alternate_mobile_no' => '',
        ];

        $url = $this->baseUrl . '/beextcustomer/process-articles/' . urlencode($this->bulkCustomerId);
        $resp = $this->authedRequest('POST', $url, ['articles' => [$article]]);
        if (!$resp['ok']) {
            return $resp;
        }

        $json = $resp['json'] ?? [];
        $valid = $json['valid_articles'] ?? [];
        $errors = $json['error_articles'] ?? [];

        if (empty($valid)) {
            $errMsg = 'India Post rejected booking.';
            if (!empty($errors[0]['errors']) && is_array($errors[0]['errors'])) {
                $errMsg = implode('; ', $errors[0]['errors']);
            } elseif (!empty($json['message'])) {
                $errMsg = (string)$json['message'];
            }
            return ['ok' => false, 'error' => $errMsg, 'response' => $json];
        }

        $v0 = $valid[0];
        $calcTariff = isset($v0['calculated_tariff']) ? (float)$v0['calculated_tariff'] : null;

        // Save into indiapost_shipments
        $stmt = db()->prepare("INSERT INTO indiapost_shipments
            (order_id, order_number, barcode_no, article_type, contract_id, bulk_customer_id, pickup_or_dropoff, office_id, delivery_office_name, batch_id, mail_booking_dom_id, correlation_id, calculated_tariff, booking_status, last_event_code, last_event_desc, last_event_at, raw_response)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'booked', 'BOOKED', 'Article Booked via India Post API', NOW(), ?)
            ON DUPLICATE KEY UPDATE batch_id = VALUES(batch_id), mail_booking_dom_id = VALUES(mail_booking_dom_id), calculated_tariff = VALUES(calculated_tariff), booking_status = 'booked', raw_response = VALUES(raw_response)");
        $stmt->execute([
            (int)$order['id'],
            (string)$order['order_number'],
            $barcode,
            $articleType,
            $contractId,
            $this->bulkCustomerId,
            $pickupOrDropoff,
            $officeId,
            $this->setting('indiapost_sender_office_name', ''),
            (string)($json['batch_id'] ?? ''),
            (string)($json['mail_booking_dom_id'] ?? ''),
            (string)($json['correlation_id'] ?? ''),
            $calcTariff,
            json_encode($json),
        ]);

        // Sync order with Courier & AWB without breaking existing workflow
        $nextStatus = in_array($order['order_status'], ['pending', 'processing'], true) ? 'ready_to_ship' : $order['order_status'];
        update_order_status_with_sync((int)$order['id'], $nextStatus, 'India Post', $barcode, 'India Post API');
        db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, ?, ?)")
            ->execute([
                (int)$order['id'],
                $nextStatus,
                "Booked with India Post ($articleType) • AWB: $barcode" . ($calcTariff !== null ? " • Tariff: ₹$calcTariff" : ""),
                $_SESSION['admin_name'] ?? 'Admin',
            ]);

        if (!empty($order['customer_id'])) {
            add_customer_notification(
                (int)$order['customer_id'],
                'order_status',
                "Shipment Booked (#{$order['order_number']})",
                "Your order has been booked with India Post. AWB: $barcode",
                "track-order.php?order={$order['order_number']}"
            );
        }

        return [
            'ok' => true,
            'barcode_no' => $barcode,
            'article_type' => $articleType,
            'batch_id' => $json['batch_id'] ?? '',
            'calculated_tariff' => $calcTariff,
            'response' => $json,
        ];
    }

    /**
     * 1.5 Address Label Generation API — POST /beextcustomer/v1/label/create/domestic
     */
    public function generateLabel(array $order, array $shipment, string $size = 'A6'): array
    {
        $size = in_array(strtoupper($size), ['A6', 'A7'], true) ? strtoupper($size) : 'A6';
        $articleType = (string)($shipment['article_type'] ?? 'SP_INLAND_PARCEL');
        $serviceType = (strpos($articleType, 'BP') !== false || strpos($articleType, 'BUSINESS') !== false) ? 'BP' : 'SP';
        $weight = max(1, (int)($order['total_weight_grams'] ?? 500));

        $senderPin = preg_replace('/\D/', '', $this->setting('indiapost_sender_pincode', '786001'));
        $storeName = $this->setting('store_name', 'MAZOOQ Tea');
        $storeAddress = $this->setting('store_address', 'Dibrugarh, Assam - 786001');
        $storePhone = $this->normalizeMobile($this->setting('store_phone', '9876543210'));

        [$s1, $s2, $s3] = $this->splitAddressLines($storeAddress);
        [$r1, $r2, $r3] = $this->splitAddressLines((string)($order['shipping_address'] ?? ''));

        $payload = [[
            'customer_id' => (int)$this->bulkCustomerId,
            'delivery_office_name' => (string)($shipment['delivery_office_name'] ?: ($order['shipping_city'] . ' PO')),
            'destination_pin' => (string)$order['shipping_pincode'],
            'booking_datetime' => date('d-m-Y H:i:s', strtotime($shipment['created_at'] ?? 'now')),
            'channel_type' => 'E',
            'user_type' => 'R',
            'user_id' => (int)$this->bulkCustomerId,
            'barcode_no' => (string)$shipment['barcode_no'],
            'service_type' => $serviceType,
            'booking_type' => 'COMMERCIAL',
            'article_length' => '20',
            'article_breadth' => '15',
            'article_height' => '10',
            'charged_weight' => $weight,
            'physical_weight' => $weight,
            'volumetric_weight' => $weight,
            'insurance_flag' => false,
            'insurance_value' => 0,
            'recipient_name' => (string)$order['customer_name'],
            'recipient_mobile' => $this->normalizeMobile((string)$order['customer_phone']),
            'recipient_addressl1' => $r1,
            'recipient_addressl2' => $r2,
            'recipient_addressl3' => $r3,
            'recipient_city' => (string)$order['shipping_city'],
            'recipient_pin' => (string)$order['shipping_pincode'],
            'recipient_state' => (string)$order['shipping_state'],
            'sender_name' => $storeName,
            'sender_mobile' => $storePhone,
            'sender_addressl1' => $s1,
            'sender_addressl2' => $s2,
            'sender_addressl3' => $s3,
            'sender_city' => 'Dibrugarh',
            'sender_pin' => $senderPin,
            'sender_state' => 'Assam',
            'transmission_mode' => 'S',
            'payment_mode' => 'CO',
            'routing_data' => $senderPin . ' - ' . (string)$order['shipping_pincode'],
            'booking_office_name' => $this->setting('indiapost_sender_office_name', 'Dibrugarh HO'),
            'booking_office_pin' => $senderPin,
            'size' => $size,
            'total_amount' => (float)($shipment['calculated_tariff'] ?: $order['shipping_charge'] ?: 0),
            'payment_status' => 'PC',
            'value_added_services' => 'ND',
            'identifier' => 'Domestic',
            'bkg_ref_id' => (string)($shipment['mail_booking_dom_id'] ?: $order['order_number']),
            'priority' => false,
            'registered_flag' => false,
        ]];

        $url = $this->baseUrl . '/beextcustomer/v1/label/create/domestic';
        $resp = $this->authedRequest('POST', $url, $payload, true);
        if (!$resp['ok']) {
            return $resp;
        }

        $body = $resp['body'] ?? '';
        if (str_starts_with($body, '%PDF')) {
            return ['ok' => true, 'pdf' => $body];
        }
        $json = json_decode($body, true);
        if (!empty($json['pdf']) || !empty($json['data'])) {
            $b64 = $json['pdf'] ?? $json['data'];
            $decoded = is_string($b64) ? base64_decode($b64, true) : false;
            if ($decoded && str_starts_with($decoded, '%PDF')) {
                return ['ok' => true, 'pdf' => $decoded];
            }
        }
        return ['ok' => false, 'error' => $json['message'] ?? 'Label API did not return a PDF.', 'raw' => substr($body, 0, 500)];
    }

    /**
     * 1.6 Bulk/Individual Tracking API — POST /beextcustomer/v1/tracking/bulk
     */
    public function trackBulk(array $barcodes): array
    {
        $barcodes = array_values(array_unique(array_filter(array_map('trim', $barcodes))));
        if (empty($barcodes)) {
            return ['ok' => false, 'error' => 'No barcodes provided for tracking.'];
        }

        $updated = 0;
        $results = [];

        foreach (array_chunk($barcodes, 500) as $chunk) {
            $url = $this->baseUrl . '/beextcustomer/v1/tracking/bulk';
            $resp = $this->authedRequest('POST', $url, ['bulk' => $chunk]);
            if (!$resp['ok']) {
                return $resp;
            }
            $items = $resp['json']['data'] ?? [];
            foreach ($items as $item) {
                $bDetails = $item['booking_details'] ?? [];
                $tDetails = $item['tracking_details'] ?? [];
                $delStatus = $item['del_status']['del_status'] ?? '';
                $artNo = trim((string)($bDetails['article_number'] ?? ''));
                if ($artNo === '') continue;

                $latest = $tDetails[0] ?? null;
                $lastEvent = $latest['event'] ?? ($delStatus ?: 'Booked');
                $lastOffice = $latest['office'] ?? ($bDetails['booked_at'] ?? '');
                $lastDate = !empty($latest['date']) ? date('Y-m-d H:i:s', strtotime($latest['date'])) : date('Y-m-d H:i:s');
                $isRts = !empty($latest['rts']);

                $bookingStatus = 'booked';
                if ($isRts) {
                    $bookingStatus = 'rts';
                } elseif (stripos($delStatus, 'delivered') !== false && stripos($delStatus, 'not delivered') === false) {
                    $bookingStatus = 'delivered';
                } elseif (stripos($lastEvent, 'delivered') !== false && stripos($lastEvent, 'intimation') === false) {
                    $bookingStatus = 'delivered';
                }

                db()->prepare("UPDATE indiapost_shipments SET last_event_desc=?, last_event_office=?, last_event_at=?, del_status=?, booking_status=?, tracking_history_json=? WHERE barcode_no=?")
                    ->execute([
                        $lastEvent,
                        $lastOffice,
                        $lastDate,
                        $delStatus,
                        $bookingStatus,
                        json_encode($item),
                        $artNo,
                    ]);

                $this->syncOrderFromEvent($artNo, $lastEvent, $lastOffice, $delStatus, $isRts);
                $updated++;
                $results[] = $item;
            }
        }

        return ['ok' => true, 'updated' => $updated, 'data' => $results];
    }

    public function syncOrderFromEvent(string $barcode, string $eventDesc, string $office = '', string $delStatus = '', bool $isRts = false): void
    {
        $stmt = db()->prepare("SELECT id, order_number, order_status, customer_id FROM orders WHERE tracking_number = ? LIMIT 1");
        $stmt->execute([$barcode]);
        $order = $stmt->fetch();
        if (!$order) return;

        $mapped = $this->mapEventToOrderStatus($eventDesc, $delStatus, $isRts);
        if ($mapped !== null && $mapped !== $order['order_status']) {
            update_order_status_with_sync((int)$order['id'], $mapped, 'India Post', $barcode, 'India Post Sync');
            db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, ?, 'India Post')")
                ->execute([(int)$order['id'], $mapped, trim("$eventDesc" . ($office ? " at $office" : ''))]);

            if (!empty($order['customer_id'])) {
                $nice = ucwords(str_replace('_', ' ', $mapped));
                add_customer_notification(
                    (int)$order['customer_id'],
                    'order_status',
                    "Order #{$order['order_number']} — $nice",
                    trim("$eventDesc" . ($office ? " ($office)" : '')) . " • AWB: $barcode",
                    "track-order.php?order={$order['order_number']}"
                );
            }
        }
    }

    public function mapEventToOrderStatus(string $eventDesc, string $delStatus = '', bool $isRts = false): ?string
    {
        if ($isRts) return 'returned';
        $e = strtolower($eventDesc . ' ' . $delStatus);
        if (str_contains($e, 'item delivered') || (str_contains($e, 'delivered') && !str_contains($e, 'not delivered') && !str_contains($e, 'intimation'))) {
            return 'delivered';
        }
        if (str_contains($e, 'dispatched') || str_contains($e, 'bag') || str_contains($e, 'transit') || str_contains($e, 'out for delivery') || str_contains($e, 'received at destination') || str_contains($e, 'item booked')) {
            return 'shipped';
        }
        return null;
    }

    private function authedRequest(string $method, string $url, ?array $payload = null, bool $rawBody = false): array
    {
        $auth = $this->authenticate(false);
        if (!$auth['ok']) {
            return $auth;
        }
        $resp = $this->httpRequest($method, $url, $payload, $auth['access_token'], $rawBody);
        if (($resp['http_code'] ?? 0) === 401) {
            // Token expired; force refresh once and retry
            $auth = $this->authenticate(true);
            if (!$auth['ok']) return $auth;
            $resp = $this->httpRequest($method, $url, $payload, $auth['access_token'], $rawBody);
        }
        return $resp;
    }

    private function httpRequest(string $method, string $url, ?array $payload = null, ?string $bearerToken = null, bool $rawBody = false): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'PHP cURL extension is not enabled.'];
        }
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($bearerToken) {
            $headers[] = 'Authorization: Bearer ' . $bearerToken;
        }
        if ($method === 'POST') {
            $jsonBody = json_encode($payload ?? []);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return ['ok' => false, 'error' => "Connection error ($errno): $err", 'http_code' => $httpCode];
        }

        if ($rawBody && $httpCode >= 200 && $httpCode < 300) {
            return ['ok' => true, 'http_code' => $httpCode, 'body' => (string)$body];
        }

        $decoded = json_decode((string)$body, true);
        if ($httpCode >= 400) {
            $msg = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? "HTTP $httpCode") : "HTTP $httpCode";
            return ['ok' => false, 'error' => $msg, 'http_code' => $httpCode, 'body' => (string)$body, 'json' => $decoded];
        }

        return ['ok' => true, 'http_code' => $httpCode, 'body' => (string)$body, 'json' => $decoded];
    }

    private function normalizeMobile(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }
        return $digits;
    }

    private function splitAddressLines(string $address): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $address));
        if ($clean === '') $clean = 'Address';
        $clean = substr($clean, 0, 240);
        $l1 = substr($clean, 0, 80);
        $l2 = strlen($clean) > 80 ? substr($clean, 80, 80) : '';
        $l3 = strlen($clean) > 160 ? substr($clean, 160, 80) : '';
        if (strlen($l1) < 3) $l1 = str_pad($l1, 3, '.');
        return [$l1, $l2, $l3];
    }

    private function clampText(string $text, int $min, int $max, string $fallback): string
    {
        $t = trim(preg_replace('/\s+/', ' ', $text));
        if (strlen($t) < $min) $t = $fallback;
        return substr($t, 0, $max);
    }
}
