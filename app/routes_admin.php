<?php
declare(strict_types=1);

function admin_render(string $view, array $data = []): void
{
    $data['admin'] = $data['admin'] ?? current_admin();
    $data['unread'] = (int)db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    render('admin/' . $view, $data, 'admin/layout');
}

/* ---------- Auth ---------- */

function admin_setup(): void
{
    if (admin_exists()) redirect('/admin/login');
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pw = (string)($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid email.';
        elseif (strlen($pw) < 10) $error = 'Password must be at least 10 characters.';
        elseif ($pw !== ($_POST['password_confirm'] ?? '')) $error = 'Passwords do not match.';
        else {
            create_admin($name, $email, $pw);
            attempt_login($email, $pw);
            flash('Admin account created. Welcome!');
            redirect('/admin');
        }
    }
    render('admin/setup', ['title' => 'Set up admin', 'error' => $error], 'admin/auth_layout');
}

function admin_login(): void
{
    if (!admin_exists()) redirect('/admin/setup');
    if (current_admin()) redirect('/admin');
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (too_many_attempts()) {
            $error = 'Too many failed attempts. Try again in ' . LOGIN_WINDOW_MIN . ' minutes.';
        } elseif (attempt_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            redirect('/admin');
        } else {
            $error = 'Wrong email or password.';
        }
    }
    render('admin/login', ['title' => 'Admin login', 'error' => $error], 'admin/auth_layout');
}

function admin_logout(): void
{
    csrf_check();
    logout();
    redirect('/admin/login');
}

/* ---------- Dashboard ---------- */

function admin_dashboard(): void
{
    $admin = require_admin();
    $pdo = db();
    $stats = [
        'views_total' => (int)$pdo->query('SELECT COUNT(*) FROM page_views')->fetchColumn(),
        'views_today' => (int)$pdo->query("SELECT COUNT(*) FROM page_views WHERE created_at >= '" . date('Y-m-d') . "'")->fetchColumn(),
        'visitors_30' => (int)$pdo->query("SELECT COUNT(DISTINCT ip_hash) FROM page_views WHERE created_at >= '" . date('Y-m-d', strtotime('-30 days')) . "'")->fetchColumn(),
        'projects' => (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
        'posts' => (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
        'unread' => (int)$pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(),
        'messages' => (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
    ];
    $topProject = $pdo->query('SELECT title, slug, views FROM projects ORDER BY views DESC LIMIT 1')->fetch();
    $topPost = $pdo->query('SELECT title, slug, views FROM posts ORDER BY views DESC LIMIT 1')->fetch();
    $daily = [];
    for ($i = 13; $i >= 0; $i--) $daily[date('Y-m-d', strtotime("-$i days"))] = 0;
    $st = $pdo->prepare('SELECT substr(created_at, 1, 10) d, COUNT(*) c FROM page_views WHERE created_at >= ? GROUP BY d');
    $st->execute([array_key_first($daily)]);
    foreach ($st as $r) if (isset($daily[$r['d']])) $daily[$r['d']] = (int)$r['c'];
    $topPages = $pdo->query('SELECT path, COUNT(*) c FROM page_views GROUP BY path ORDER BY c DESC LIMIT 6')->fetchAll();
    $recent = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC LIMIT 5')->fetchAll();
    admin_render('dashboard', compact('admin', 'stats', 'topProject', 'topPost', 'daily', 'topPages', 'recent') + ['title' => 'Dashboard']);
}

/* ---------- Projects ---------- */

function admin_projects(): void
{
    require_admin();
    $rows = db()->query('SELECT * FROM projects ORDER BY sort_order, id DESC')->fetchAll();
    admin_render('projects', ['title' => 'Projects', 'rows' => $rows]);
}

function admin_project_form(?string $id = null): void
{
    require_admin();
    $p = ['id' => '', 'title' => '', 'slug' => '', 'summary' => '', 'description' => '', 'architecture' => '', 'challenges' => '',
        'tags' => '', 'image_url' => '', 'live_url' => '', 'github_url' => '', 'featured' => 0, 'sort_order' => 0];
    if ($id) {
        $st = db()->prepare('SELECT * FROM projects WHERE id = ?');
        $st->execute([$id]);
        $p = $st->fetch() ?: page_404();
    }
    admin_render('project_form', ['title' => $id ? 'Edit project' : 'New project', 'p' => $p]);
}

function unique_slug(string $table, string $slug, int $exceptId = 0): string
{
    $base = $slug;
    $n = 2;
    $st = db()->prepare("SELECT COUNT(*) FROM $table WHERE slug = ? AND id != ?");
    while (true) {
        $st->execute([$slug, $exceptId]);
        if ((int)$st->fetchColumn() === 0) return $slug;
        $slug = $base . '-' . $n++;
    }
}

function clean_url(?string $u): ?string
{
    $u = trim((string)$u);
    if ($u === '') return null;
    if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : null;
}

function admin_project_save(): void
{
    require_admin();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    if ($title === '') { flash('Title is required.', 'err'); redirect($id ? "/admin/projects/$id/edit" : '/admin/projects/new'); }
    $slug = unique_slug('projects', slugify(trim($_POST['slug'] ?? '') ?: $title), $id);

    $image = trim($_POST['image_url_existing'] ?? '') ?: null;
    try {
        $up = store_upload($_FILES['image'] ?? []);
        if ($up) { delete_local_upload($image); $image = $up; }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect($id ? "/admin/projects/$id/edit" : '/admin/projects/new');
    }
    if (!empty($_POST['remove_image'])) { delete_local_upload($image); $image = null; }

    $tags = implode(', ', tags_to_array($_POST['tags'] ?? ''));
    $vals = [$title, $slug, trim($_POST['summary'] ?? ''), $_POST['description'] ?? '', $_POST['architecture'] ?? '', $_POST['challenges'] ?? '',
        $tags, $image, clean_url($_POST['live_url'] ?? ''), clean_url($_POST['github_url'] ?? ''), empty($_POST['featured']) ? 0 : 1,
        (int)($_POST['sort_order'] ?? 0), date('Y-m-d H:i:s')];
    if ($id) {
        $vals[] = $id;
        db()->prepare('UPDATE projects SET title=?, slug=?, summary=?, description=?, architecture=?, challenges=?, tags=?, image_url=?, live_url=?, github_url=?, featured=?, sort_order=?, updated_at=? WHERE id=?')->execute($vals);
        flash('Project updated.');
    } else {
        $vals[] = date('Y-m-d H:i:s');
        db()->prepare('INSERT INTO projects (title, slug, summary, description, architecture, challenges, tags, image_url, live_url, github_url, featured, sort_order, updated_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);
        flash('Project created.');
    }
    redirect('/admin/projects');
}

function admin_project_delete(string $id): void
{
    require_admin();
    csrf_check();
    $st = db()->prepare('SELECT image_url FROM projects WHERE id = ?');
    $st->execute([$id]);
    delete_local_upload($st->fetchColumn() ?: null);
    db()->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
    flash('Project deleted.');
    redirect('/admin/projects');
}

/* ---------- Posts ---------- */

function admin_posts(): void
{
    require_admin();
    $rows = db()->query('SELECT * FROM posts ORDER BY COALESCE(published_at, created_at) DESC')->fetchAll();
    admin_render('posts', ['title' => 'Blog posts', 'rows' => $rows]);
}

function admin_post_form(?string $id = null): void
{
    require_admin();
    $p = ['id' => '', 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'cover_url' => '', 'categories' => '', 'published' => 1, 'views' => 0];
    if ($id) {
        $st = db()->prepare('SELECT * FROM posts WHERE id = ?');
        $st->execute([$id]);
        $p = $st->fetch() ?: page_404();
    }
    admin_render('post_form', ['title' => $id ? 'Edit post' : 'New post', 'p' => $p]);
}

function admin_post_save(): void
{
    require_admin();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = (string)($_POST['content'] ?? '');
    if ($title === '' || trim($content) === '') { flash('Title and content are required.', 'err'); redirect($id ? "/admin/posts/$id/edit" : '/admin/posts/new'); }
    $slug = unique_slug('posts', slugify(trim($_POST['slug'] ?? '') ?: $title), $id);
    $cover = trim($_POST['cover_url_existing'] ?? '') ?: null;
    try {
        $up = store_upload($_FILES['cover'] ?? []);
        if ($up) { delete_local_upload($cover); $cover = $up; }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect($id ? "/admin/posts/$id/edit" : '/admin/posts/new');
    }
    if (!empty($_POST['remove_cover'])) { delete_local_upload($cover); $cover = null; }
    $published = empty($_POST['published']) ? 0 : 1;
    $excerpt = trim($_POST['excerpt'] ?? '');
    if ($excerpt === '') $excerpt = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(markdown($content)))), 0, 180);
    $cats = implode(', ', tags_to_array($_POST['categories'] ?? ''));
    $now = date('Y-m-d H:i:s');

    if ($id) {
        $cur = db()->prepare('SELECT published_at FROM posts WHERE id = ?');
        $cur->execute([$id]);
        $pubAt = $cur->fetchColumn() ?: ($published ? $now : null);
        db()->prepare('UPDATE posts SET title=?, slug=?, excerpt=?, content=?, cover_url=?, categories=?, reading_time=?, published=?, published_at=?, updated_at=? WHERE id=?')
            ->execute([$title, $slug, $excerpt, $content, $cover, $cats, reading_time($content), $published, $pubAt, $now, $id]);
        flash('Post updated.');
    } else {
        db()->prepare('INSERT INTO posts (title, slug, excerpt, content, cover_url, categories, reading_time, published, published_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$title, $slug, $excerpt, $content, $cover, $cats, reading_time($content), $published, $published ? $now : null, $now, $now]);
        flash('Post created.');
    }
    redirect('/admin/posts');
}

function admin_post_delete(string $id): void
{
    require_admin();
    csrf_check();
    $st = db()->prepare('SELECT cover_url FROM posts WHERE id = ?');
    $st->execute([$id]);
    delete_local_upload($st->fetchColumn() ?: null);
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
    flash('Post deleted.');
    redirect('/admin/posts');
}

/* ---------- Skills ---------- */

function admin_skills(): void
{
    require_admin();
    $rows = db()->query('SELECT * FROM skills ORDER BY category, sort_order, id')->fetchAll();
    $cats = db()->query('SELECT DISTINCT category FROM skills ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
    $edit = null;
    if (!empty($_GET['edit'])) {
        $st = db()->prepare('SELECT * FROM skills WHERE id = ?');
        $st->execute([(int)$_GET['edit']]);
        $edit = $st->fetch() ?: null;
    }
    admin_render('skills', ['title' => 'Skills', 'rows' => $rows, 'cats' => $cats, 'edit' => $edit]);
}

function admin_skill_save(): void
{
    require_admin();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $cat = trim($_POST['category'] ?? '') ?: 'General';
    $prof = max(0, min(100, (int)($_POST['proficiency'] ?? 50)));
    $order = (int)($_POST['sort_order'] ?? 0);
    if ($name === '') { flash('Skill name is required.', 'err'); redirect('/admin/skills'); }
    if ($id) {
        db()->prepare('UPDATE skills SET name=?, category=?, proficiency=?, sort_order=? WHERE id=?')->execute([$name, $cat, $prof, $order, $id]);
        flash('Skill updated.');
    } else {
        db()->prepare('INSERT INTO skills (name, category, proficiency, sort_order) VALUES (?,?,?,?)')->execute([$name, $cat, $prof, $order]);
        flash('Skill added.');
    }
    redirect('/admin/skills');
}

function admin_skill_delete(string $id): void
{
    require_admin();
    csrf_check();
    db()->prepare('DELETE FROM skills WHERE id = ?')->execute([$id]);
    flash('Skill deleted.');
    redirect('/admin/skills');
}

/* ---------- Timeline ---------- */

function admin_timeline(): void
{
    require_admin();
    $rows = db()->query("SELECT * FROM timeline ORDER BY type DESC, sort_order, start_date DESC")->fetchAll();
    $edit = null;
    if (!empty($_GET['edit'])) {
        $st = db()->prepare('SELECT * FROM timeline WHERE id = ?');
        $st->execute([(int)$_GET['edit']]);
        $edit = $st->fetch() ?: null;
    }
    admin_render('timeline', ['title' => 'Experience & Education', 'rows' => $rows, 'edit' => $edit]);
}

function admin_timeline_save(): void
{
    require_admin();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $type = ($_POST['type'] ?? '') === 'education' ? 'education' : 'experience';
    $title = trim($_POST['title'] ?? '');
    $org = trim($_POST['organization'] ?? '');
    $start = $_POST['start_date'] ?? '';
    $end = !empty($_POST['current']) ? null : (($_POST['end_date'] ?? '') ?: null);
    if ($title === '' || $org === '' || !strtotime($start . '-01')) { flash('Title, organization and start date are required.', 'err'); redirect('/admin/timeline'); }
    $start = date('Y-m-01', strtotime($start . '-01'));
    if ($end) $end = date('Y-m-01', strtotime($end . '-01'));
    $logo = trim($_POST['logo_url_existing'] ?? '') ?: null;
    try {
        $upl = store_upload($_FILES['logo'] ?? [], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'], 2097152);
        if ($upl) $logo = $upl;
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect('/admin/timeline' . ($id ? '?edit=' . $id : ''));
    }
    if (!empty($_POST['remove_logo'])) $logo = null;
    $vals = [$type, $title, $org, trim($_POST['location'] ?? ''), $start, $end, trim($_POST['summary'] ?? ''), $_POST['details'] ?? '', (int)($_POST['sort_order'] ?? 0), $logo];
    if ($id) {
        $vals[] = $id;
        db()->prepare('UPDATE timeline SET type=?, title=?, organization=?, location=?, start_date=?, end_date=?, summary=?, details=?, sort_order=?, logo_url=? WHERE id=?')->execute($vals);
        flash('Entry updated.');
    } else {
        db()->prepare('INSERT INTO timeline (type, title, organization, location, start_date, end_date, summary, details, sort_order, logo_url) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute($vals);
        flash('Entry added.');
    }
    redirect('/admin/timeline');
}

function admin_timeline_delete(string $id): void
{
    require_admin();
    csrf_check();
    db()->prepare('DELETE FROM timeline WHERE id = ?')->execute([$id]);
    flash('Entry deleted.');
    redirect('/admin/timeline');
}

/* ---------- Messages ---------- */

function admin_messages(): void
{
    require_admin();
    $filter = $_GET['filter'] ?? 'all';
    $sql = 'SELECT * FROM messages' . ($filter === 'unread' ? ' WHERE is_read = 0' : '') . ' ORDER BY created_at DESC';
    $rows = db()->query($sql)->fetchAll();
    admin_render('messages', ['title' => 'Messages', 'rows' => $rows, 'filter' => $filter]);
}

function admin_message_toggle(string $id): void
{
    require_admin();
    csrf_check();
    $read = isset($_POST['read']) ? (int)(bool)$_POST['read'] : 1;
    db()->prepare('UPDATE messages SET is_read = ? WHERE id = ?')->execute([$read, $id]);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) json_out(['ok' => true]);
    redirect('/admin/messages');
}

function admin_message_delete(string $id): void
{
    require_admin();
    csrf_check();
    db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    flash('Message deleted.');
    redirect('/admin/messages');
}

/* ---------- Settings ---------- */

const EDITABLE_SETTINGS = ['site_name', 'tagline', 'hero_name', 'hero_title', 'hero_roles', 'hero_intro', 'about', 'location', 'email', 'whatsapp',
    'linkedin', 'facebook', 'website', 'github_username', 'stats', 'services', 'process', 'testimonials', 'clients', 'ai_tools', 'terms'];
const IMAGE_SETTINGS = ['logo_url' => 'logo', 'favicon_url' => 'favicon', 'photo_url' => 'photo'];

function admin_settings(): void
{
    require_admin();
    $s = [];
    foreach (db()->query('SELECT key, value FROM settings') as $r) $s[$r['key']] = $r['value'];
    admin_render('settings', ['title' => 'Settings', 's' => $s]);
}

function admin_settings_save(): void
{
    require_admin();
    csrf_check();
    $st = db()->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
    foreach (EDITABLE_SETTINGS as $k) {
        if (isset($_POST[$k])) $st->execute([$k, trim((string)$_POST[$k])]);
    }
    // Token is write-only: only replaced when a new value is typed, or cleared on request.
    if (!empty($_POST['clear_github_token'])) $st->execute(['github_token', '']);
    elseif (trim($_POST['github_token'] ?? '') !== '') $st->execute(['github_token', trim($_POST['github_token'])]);

    foreach (IMAGE_SETTINGS as $key => $field) {
        try {
            $img = store_upload($_FILES[$field] ?? [], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'], 3145728);
            if ($img) $st->execute([$key, $img]);
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'err');
            redirect('/admin/settings');
        }
    }
    try {
        $pdf = store_upload($_FILES['resume'] ?? [], ['application/pdf' => 'pdf'], 8388608);
        if ($pdf) {
            delete_local_upload(setting('resume_url'));
            $st->execute(['resume_url', $pdf]);
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect('/admin/settings');
    }
    if (!empty($_POST['remove_resume'])) { delete_local_upload(setting('resume_url')); $st->execute(['resume_url', '']); }
    array_map('unlink', glob(STORAGE . '/cache/gh_*.json') ?: []);
    flash('Settings saved.');
    redirect('/admin/settings');
}

function admin_password_save(): void
{
    $admin = require_admin();
    csrf_check();
    $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $st->execute([$admin['id']]);
    $cur = (string)$st->fetchColumn();
    $new = (string)($_POST['new_password'] ?? '');
    if (!password_verify((string)($_POST['current_password'] ?? ''), $cur)) flash('Current password is wrong.', 'err');
    elseif (strlen($new) < 10) flash('New password must be at least 10 characters.', 'err');
    elseif ($new !== ($_POST['new_password_confirm'] ?? '')) flash('New passwords do not match.', 'err');
    else {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        session_regenerate_id(true);
        flash('Password changed.');
    }
    redirect('/admin/settings');
}

/* ---------- Admin AJAX ---------- */

function admin_api_preview(): void
{
    require_admin();
    csrf_check();
    $md = (string)($_POST['content'] ?? '');
    json_out(['html' => markdown($md), 'reading_time' => reading_time($md), 'words' => count(preg_split('/\s+/u', trim($md), -1, PREG_SPLIT_NO_EMPTY))]);
}

function admin_api_upload(): void
{
    require_admin();
    csrf_check();
    try {
        $url = store_upload($_FILES['file'] ?? []);
        if (!$url) json_out(['error' => 'No file received.'], 422);
        json_out(['url' => $url]);
    } catch (RuntimeException $ex) {
        json_out(['error' => $ex->getMessage()], 422);
    }
}
