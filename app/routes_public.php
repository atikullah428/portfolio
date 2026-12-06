<?php
declare(strict_types=1);

function project_to_array(array $p, bool $full = false): array
{
    $out = [
        'id' => (int)$p['id'], 'title' => $p['title'], 'slug' => $p['slug'], 'summary' => $p['summary'],
        'tags' => tags_to_array($p['tags']), 'image_url' => $p['image_url'], 'live_url' => $p['live_url'],
        'github_url' => $p['github_url'], 'featured' => (bool)$p['featured'], 'views' => (int)$p['views'],
        'url' => '/projects/' . $p['slug'],
    ];
    if ($full) {
        $out['description_html'] = markdown($p['description']);
        $out['architecture_html'] = markdown($p['architecture']);
        $out['challenges_html'] = markdown($p['challenges']);
    }
    return $out;
}

function find_project(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM projects WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

function page_home(): void
{
    track_view('/');
    $skills = db()->query('SELECT * FROM skills ORDER BY sort_order, id')->fetchAll();
    $grouped = [];
    foreach ($skills as $s) $grouped[$s['category']][] = $s;
    $timeline = db()->query("SELECT * FROM timeline ORDER BY COALESCE(end_date, '9999-12-31') DESC, start_date DESC")->fetchAll();
    $posts = db()->query('SELECT * FROM posts WHERE published = 1 ORDER BY published_at DESC LIMIT 3')->fetchAll();
    render('home', [
        'title' => setting('site_name', 'Portfolio') . ' | ' . setting('hero_title'),
        'skills' => $grouped, 'timeline' => $timeline, 'posts' => $posts, 'highlight' => true,
    ]);
}

function page_project(string $slug): void
{
    $p = find_project($slug);
    if (!$p) page_404();
    db()->prepare('UPDATE projects SET views = views + 1 WHERE id = ?')->execute([$p['id']]);
    track_view('/projects/' . $slug);
    render('project', ['title' => $p['title'] . ' | ' . setting('site_name'), 'p' => $p, 'description' => $p['summary'], 'highlight' => true]);
}

function page_blog(): void
{
    track_view('/blog');
    $cat = trim((string)($_GET['category'] ?? ''));
    $q = trim((string)($_GET['q'] ?? ''));
    $posts = db()->query('SELECT * FROM posts WHERE published = 1 ORDER BY published_at DESC')->fetchAll();
    $allCats = [];
    foreach ($posts as $p) foreach (tags_to_array($p['categories']) as $c) $allCats[$c] = ($allCats[$c] ?? 0) + 1;
    ksort($allCats);
    if ($cat !== '') $posts = array_filter($posts, fn($p) => in_array($cat, tags_to_array($p['categories']), true));
    if ($q !== '') $posts = array_filter($posts, fn($p) => mb_stripos($p['title'] . ' ' . $p['excerpt'] . ' ' . $p['content'], $q) !== false);
    render('blog', ['title' => 'Blog | ' . setting('site_name'), 'posts' => array_values($posts), 'cats' => $allCats, 'cat' => $cat, 'q' => $q]);
}

function page_post(string $slug): void
{
    $st = db()->prepare('SELECT * FROM posts WHERE slug = ? AND published = 1');
    $st->execute([$slug]);
    $post = $st->fetch();
    if (!$post) page_404();
    track_view('/blog/' . $slug);
    $related = db()->prepare('SELECT title, slug, excerpt, reading_time FROM posts WHERE published = 1 AND id != ? ORDER BY published_at DESC LIMIT 2');
    $related->execute([$post['id']]);
    render('post', ['title' => $post['title'] . ' | ' . setting('site_name'), 'post' => $post, 'related' => $related->fetchAll(), 'description' => $post['excerpt'], 'highlight' => true]);
}

function page_resume(): void
{
    track_view('/resume');
    $skills = db()->query('SELECT * FROM skills ORDER BY sort_order, id')->fetchAll();
    $grouped = [];
    foreach ($skills as $s) $grouped[$s['category']][] = $s['name'];
    $timeline = db()->query("SELECT * FROM timeline ORDER BY COALESCE(end_date, '9999-12-31') DESC, start_date DESC")->fetchAll();
    $projects = db()->query('SELECT title, summary, slug FROM projects WHERE featured = 1 ORDER BY sort_order, id LIMIT 4')->fetchAll();
    view('resume', ['skills' => $grouped, 'timeline' => $timeline, 'projects' => $projects]);
}

function page_404(): never
{
    http_response_code(404);
    render('404', ['title' => 'Page not found']);
    exit;
}

/* ---------- JSON API ---------- */

function api_projects(): void
{
    $rows = db()->query('SELECT * FROM projects ORDER BY featured DESC, sort_order, id DESC')->fetchAll();
    $items = array_map(fn($p) => project_to_array($p), $rows);
    $tags = [];
    foreach ($items as $i) foreach ($i['tags'] as $t) $tags[$t] = ($tags[$t] ?? 0) + 1;
    arsort($tags);
    json_out(['projects' => $items, 'tags' => array_keys($tags)]);
}

function api_project(string $slug): void
{
    $p = find_project($slug);
    if (!$p) json_out(['error' => 'Not found'], 404);
    db()->prepare('UPDATE projects SET views = views + 1 WHERE id = ?')->execute([$p['id']]);
    if (!is_bot()) track_view('/projects/' . $slug);
    json_out(project_to_array($p, true));
}

function api_post_view(string $slug): void
{
    $st = db()->prepare('SELECT id, views FROM posts WHERE slug = ? AND published = 1');
    $st->execute([$slug]);
    $post = $st->fetch();
    if (!$post) json_out(['error' => 'Not found'], 404);
    $cookie = 'pv_' . $post['id'];
    $views = (int)$post['views'];
    if (empty($_COOKIE[$cookie]) && !is_bot()) {
        db()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$post['id']]);
        $views++;
        setcookie($cookie, '1', ['expires' => time() + 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    }
    json_out(['views' => $views]);
}

function api_contact(): void
{
    $in = $_POST;
    if (empty($in) && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json')) {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    }
    if (!empty($in['website'])) json_out(['ok' => true]); // honeypot: silently accept bots

    $name = trim((string)($in['name'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));
    $subject = trim((string)($in['subject'] ?? ''));
    $body = trim((string)($in['message'] ?? ''));
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email.';
    if (mb_strlen($subject) > 150) $errors['subject'] = 'Subject is too long.';
    if (mb_strlen($body) < 10 || mb_strlen($body) > 5000) $errors['message'] = 'Message should be 10–5000 characters.';
    if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);

    $st = db()->prepare('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at >= ?');
    $st->execute([client_ip(), date('Y-m-d H:i:s', time() - 600)]);
    if ((int)$st->fetchColumn() >= 3) json_out(['ok' => false, 'errors' => ['message' => 'Too many messages. Please try again later.']], 429);

    db()->prepare('INSERT INTO messages (name, email, subject, body, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$name, $email, $subject, $body, client_ip(), date('Y-m-d H:i:s')]);
    json_out(['ok' => true]);
}

function api_github(): void
{
    $user = setting('github_username');
    if (!$user) json_out(['enabled' => false]);
    header('Cache-Control: public, max-age=600');
    json_out([
        'enabled' => true,
        'profile' => github_profile($user),
        'repos' => github_repos($user),
        'contributions' => github_contributions($user),
    ]);
}
