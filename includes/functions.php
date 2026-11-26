<?php
/** Shared helper functions. */

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
function upload_url(string $folder, ?string $file): string
{
    if ($file && preg_match('#^https://#i', $file)) return $file;   // stored on Cloudinary
    return $file ? url("uploads/$folder/" . rawurlencode($file)) : asset('img/placeholder.svg');
}

function redirect(string $path): never
{
    if (!preg_match('#^(https?:)?//#', $path)) $path = url($path);
    header('Location: ' . $path);
    exit;
}
/** Only allow redirects to local paths (prevents open redirects). Returns path relative to app root. */
function safe_next(?string $next, string $default = ''): string
{
    if ($next && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
        return BASE_PATH !== '' && str_starts_with($next, BASE_PATH) ? substr($next, strlen(BASE_PATH)) : $next;
    }
    return $default;
}
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function old(string $k, $default = ''): string { return e($_POST[$k] ?? $default); }
function post(string $k, string $default = ''): string { $v = $_POST[$k] ?? $default; return is_string($v) ? trim($v) : $default; }
function get(string $k, string $default = ''): string { $v = $_GET[$k] ?? $default; return is_string($v) ? trim($v) : $default; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function render_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $cls = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'][$t] ?? 'info';
        echo '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">' . e($m)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
}

function money($n): string { return CURRENCY . ' ' . number_format((float)$n, 0); }
function dt($d, string $fmt = 'd M Y, H:i'): string { return $d ? date($fmt, strtotime($d)) : '-'; }

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'item';
}
function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    $slug = slugify($base); $i = 1; $try = $slug;
    while (val("SELECT id FROM `$table` WHERE slug = ? AND id <> ?", [$try, $ignoreId])) {
        $try = $slug . '-' . (++$i);
    }
    return $try;
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (rows('SELECT setting_key, setting_value FROM settings') as $r) $cache[$r['setting_key']] = $r['setting_value'];
    }
    return $cache[$key] ?? $default;
}
function save_setting(string $key, string $value): void
{
    q('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
}

function notify(?int $userId, string $title, string $message, string $link = ''): void
{
    if (!$userId) return;
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)', [$userId, $title, $message, $link]);
}
function notify_admins(string $title, string $message, string $link = ''): void
{
    foreach (rows("SELECT id FROM users WHERE role='admin' AND status='active'") as $a) notify((int)$a['id'], $title, $message, $link);
}
function unread_notifications(): int
{
    $u = current_user();
    return $u ? (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']]) : 0;
}

function kenya_counties(): array
{
    return ['Baringo','Bomet','Bungoma','Busia','Elgeyo-Marakwet','Embu','Garissa','Homa Bay','Isiolo','Kajiado','Kakamega','Kericho','Kiambu','Kilifi','Kirinyaga','Kisii','Kisumu','Kitui','Kwale','Laikipia','Lamu','Machakos','Makueni','Mandera','Marsabit','Meru','Migori','Mombasa',"Murang'a",'Nairobi','Nakuru','Nandi','Narok','Nyamira','Nyandarua','Nyeri','Samburu','Siaya','Taita-Taveta','Tana River','Tharaka-Nithi','Trans Nzoia','Turkana','Uasin Gishu','Vihiga','Wajir','West Pokot'];
}
function county_options(string $selected = ''): string
{
    $h = '<option value="">Select county</option>';
    foreach (kenya_counties() as $c) $h .= '<option' . ($c === $selected ? ' selected' : '') . '>' . e($c) . '</option>';
    return $h;
}
function creative_types(): array
{
    return ['fashion' => 'Fashion & Clothing', 'painting' => 'Paintings & Artwork', 'wood_carving' => 'Wood Carving',
            'beadwork' => 'Beadwork & Jewellery', 'music' => 'Music & Digital Art', 'other' => 'Other Crafts'];
}

function status_badge(string $s): string
{
    $map = [
        'pending' => 'warning text-dark', 'approved' => 'success', 'active' => 'success', 'rejected' => 'danger',
        'suspended' => 'dark', 'accepted' => 'info text-dark', 'processing' => 'primary', 'ready' => 'info text-dark',
        'dispatched' => 'primary', 'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'secondary',
        'confirmed' => 'success', 'failed' => 'danger',
    ];
    $label = ucwords(str_replace('_', ' ', $s));
    if ($s === 'ready') $label = 'Ready for Dispatch';
    return '<span class="badge bg-' . ($map[$s] ?? 'secondary') . '">' . e($label) . '</span>';
}

function validate_email(string $s): bool { return (bool)filter_var($s, FILTER_VALIDATE_EMAIL) && strlen($s) <= 150; }
function validate_phone(string $s): bool { return (bool)preg_match('/^\+?[0-9 ()\-]{9,18}$/', $s); }
function strong_password(string $p): ?string
{
    if (strlen($p) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/[0-9]/', $p)) return 'Password must contain letters and numbers.';
    return null;
}

/** Flatten $_FILES['x'] (single or multiple) into a list of file arrays. */
function normalize_files(string $field): array
{
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field]; $out = [];
    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $n) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    } elseif ($f['error'] !== UPLOAD_ERR_NO_FILE) {
        $out[] = $f;
    }
    return $out;
}

/**
 * Securely store an uploaded image: checks upload error, size, extension,
 * real MIME type and that the file really is an image. Returns [filename|null, error|null].
 */
function save_image(array $file, string $folder): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (code ' . $file['error'] . '). The file may be too large.'];
    if ($file['size'] > MAX_UPLOAD_BYTES) return [null, 'Each image must be smaller than 3 MB.'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    if (!isset($allowed[$ext])) return [null, 'Only JPG, PNG, WEBP or GIF images are allowed.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== $allowed[$ext] || @getimagesize($file['tmp_name']) === false) return [null, 'The file is not a valid image.'];
    // Cloudinary (free image hosting): store only the returned link. Falls back to local disk on any problem.
    if ($url = cloudinary_upload($file['tmp_name'], $folder)) return [$url, null];
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'Could not save the uploaded file.'];
    return [$name, null];
}
/** Unsigned upload to Cloudinary. Needs only CLOUDINARY_CLOUD_NAME + CLOUDINARY_UPLOAD_PRESET (no secret). Returns the https URL or null. */
function cloudinary_upload(string $tmp, string $folder): ?string
{
    if (CLOUDINARY_CLOUD_NAME === '' || CLOUDINARY_UPLOAD_PRESET === '' || !function_exists('curl_init')) return null;
    $ch = curl_init('https://api.cloudinary.com/v1_1/' . rawurlencode(CLOUDINARY_CLOUD_NAME) . '/image/upload');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_POSTFIELDS => ['file' => new CURLFile($tmp), 'upload_preset' => CLOUDINARY_UPLOAD_PRESET, 'folder' => 'sana-eshop/' . $folder],
    ]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = $res ? json_decode((string)$res, true) : null;
    if ($code === 200 && !empty($j['secure_url']) && str_starts_with($j['secure_url'], 'https://res.cloudinary.com/')) return $j['secure_url'];
    error_log('Cloudinary upload failed: ' . $code . ' ' . ($j['error']['message'] ?? 'no response'));
    return null;
}
function delete_upload(string $folder, ?string $file): void
{
    if ($file && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp|gif)$/', $file)) @unlink(UPLOAD_PATH . "/$folder/$file");
}

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}
function pager(array $pg): string
{
    if ($pg['pages'] <= 1) return '';
    $q = $_GET; $h = '<nav class="mt-4"><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $q['page'] = $i;
        $h .= '<li class="page-item ' . ($i === $pg['page'] ? 'active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}

function stars(float $rating, bool $withNum = false): string
{
    $h = '<span class="stars" title="' . $rating . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $h .= $rating >= $i ? '<i class="fa-solid fa-star"></i>' : ($rating >= $i - 0.5 ? '<i class="fa-solid fa-star-half-stroke"></i>' : '<i class="fa-regular fa-star"></i>');
    }
    return $h . '</span>' . ($withNum ? ' <small class="text-muted">' . number_format($rating, 1) . '</small>' : '');
}

function abort(int $code, string $msg = ''): never
{
    http_response_code($code);
    $title = $code === 404 ? 'Page not found' : ($code === 403 ? 'Access denied' : 'Error');
    $pageTitle = $title;
    include __DIR__ . '/header.php';
    echo '<div class="container py-5 text-center"><h1 class="display-4 fw-bold">' . $code . '</h1><p class="lead">' . e($msg ?: $title) . '</p><a class="btn btn-brand" href="' . url('index.php') . '">Back to home</a></div>';
    include __DIR__ . '/footer.php';
    exit;
}

// Common SQL fragments for product listings.
const PRODUCT_COLS = "p.*, c.name AS category_name, c.slug AS category_slug, s.name AS shop_name, s.slug AS shop_slug,
    (SELECT filename FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order, pi.id LIMIT 1) AS image,
    (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count";
const PRODUCT_FROM = "FROM products p JOIN seller_shops s ON s.id = p.shop_id LEFT JOIN categories c ON c.id = p.category_id";
const PUBLIC_WHERE = "p.status = 'approved' AND p.is_available = 1 AND s.status = 'active'";
