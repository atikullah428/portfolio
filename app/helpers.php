<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP . '/views/' . $name . '.php';
}

function render(string $name, array $data = [], string $layout = 'layout'): void
{
    ob_start();
    view($name, $data);
    $content = ob_get_clean();
    view($layout, array_merge($data, ['content' => $content]));
}

function slugify(string $s): string
{
    $s = trim($s);
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $s = strtolower($ascii !== false && trim($ascii) !== '' ? $ascii : $s);
    $s = preg_replace('/[^a-z0-9\p{L}]+/u', '-', $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? mb_substr($s, 0, 80) : 'item-' . bin2hex(random_bytes(3));
}

function markdown(string $md): string
{
    static $pd = null;
    if ($pd === null) {
        $pd = new Parsedown();
        $pd->setSafeMode(true);
        $pd->setBreaksEnabled(false);
    }
    return $pd->text($md);
}

/** Estimated reading time in minutes (200 words/min, Bangla-aware). */
function reading_time(string $md): int
{
    // Prose at ~200 wpm; code blocks are read slower, so count each code line as ~10 words.
    preg_match_all('/```.*?```/s', $md, $blocks);
    $codeLines = 0;
    foreach ($blocks[0] as $b) $codeLines += substr_count($b, "\n");
    $text = preg_replace('/```.*?```/s', ' ', $md);
    $words = preg_split('/\s+/u', trim(strip_tags((string)$text)), -1, PREG_SPLIT_NO_EMPTY);
    return max(1, (int)ceil((count($words) + $codeLines * 10) / 200));
}

function tags_to_array(?string $csv): array
{
    if ($csv === null || trim($csv) === '') return [];
    $parts = array_map('trim', explode(',', $csv));
    return array_values(array_unique(array_filter($parts, fn($t) => $t !== '')));
}

function fmt_date(?string $d, string $fmt = 'M Y'): string
{
    if (!$d) return '';
    $ts = strtotime($d);
    return $ts ? date($fmt, $ts) : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expired. Please go back and try again.');
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function client_ip(): string
{
    return $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function is_bot(): bool
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless/', $ua);
}

/** Store an uploaded image locally after validating type and size. Returns public URL or null. */
function store_upload(array $file, array $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'], int $maxBytes = 5242880): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > $maxBytes) throw new RuntimeException('File is too large (max ' . round($maxBytes / 1048576) . ' MB).');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) throw new RuntimeException('Unsupported file type: ' . $mime);
    $dir = UPLOADS . '/' . date('Y/m');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the upload.');
    }
    return '/uploads/' . date('Y/m') . '/' . $name;
}

function delete_local_upload(?string $url): void
{
    if (!$url || !str_starts_with($url, '/uploads/')) return;
    $path = realpath(ROOT . $url);
    if ($path && str_starts_with($path, realpath(UPLOADS)) && is_file($path)) {
        @unlink($path);
    }
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT key, value FROM settings') as $r) {
            $cache[$r['key']] = $r['value'];
        }
    }
    return isset($cache[$key]) && $cache[$key] !== '' ? $cache[$key] : $default;
}

function track_view(string $path): void
{
    if (is_bot()) return;
    $st = db()->prepare('INSERT INTO page_views (path, ip_hash, created_at) VALUES (?, ?, ?)');
    $st->execute([mb_substr($path, 0, 255), hash('sha256', client_ip() . date('Y-m-d')), date('Y-m-d H:i:s')]);
}

/** Parse a multi-line "a|b|c" setting into rows of $cols fields. */
function setting_rows(string $key, int $cols): array
{
    $rows = [];
    foreach (preg_split('/\r?\n/', setting($key)) as $line) {
        if (trim($line) === '') continue;
        $parts = array_map('trim', explode('|', $line, $cols));
        $rows[] = array_pad($parts, $cols, '');
    }
    return $rows;
}
