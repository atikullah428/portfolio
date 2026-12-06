<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MIN   = 15;
const SESSION_IDLE_SEC   = 7200;

function admin_exists(): bool
{
    return (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) return null;
    if (time() - ($_SESSION['last_seen'] ?? 0) > SESSION_IDLE_SEC) {
        logout();
        return null;
    }
    $_SESSION['last_seen'] = time();
    $st = db()->prepare('SELECT id, name, email FROM admins WHERE id = ?');
    $st->execute([$_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/api')) json_out(['error' => 'Unauthorized'], 401);
        redirect('/admin/login');
    }
    return $a;
}

function too_many_attempts(): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MIN * 60);
    db()->prepare('DELETE FROM login_attempts WHERE created_at < ?')->execute([$since]);
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?');
    $st->execute([client_ip(), $since]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function attempt_login(string $email, string $password): bool
{
    $st = db()->prepare('SELECT * FROM admins WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $admin = $st->fetch();
    // Always run a hash check so response time doesn't reveal whether the email exists.
    $hash = $admin['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuuJ8nB4tN2r6g5Vh1yE0x8mQ4zZ5r7w6K';
    $ok = password_verify($password, $hash) && $admin;
    if (!$ok) {
        db()->prepare('INSERT INTO login_attempts (ip, created_at) VALUES (?, ?)')->execute([client_ip(), date('Y-m-d H:i:s')]);
        return false;
    }
    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['last_seen'] = time();
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
    return true;
}

function create_admin(string $name, string $email, string $password): void
{
    db()->prepare('INSERT INTO admins (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)')
        ->execute([trim($name), strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
