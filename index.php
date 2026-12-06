<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require APP . '/routes_public.php';
require APP . '/routes_admin.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';

$routes = [
    // Public pages
    ['GET',  '#^/$#',                         'page_home'],
    ['GET',  '#^/projects/([\w\-\p{L}]+)$#u', 'page_project'],
    ['GET',  '#^/blog$#',                     'page_blog'],
    ['GET',  '#^/blog/([\w\-\p{L}]+)$#u',     'page_post'],
    ['GET',  '#^/resume$#',                   'page_resume'],
    // Public JSON API
    ['GET',  '#^/api/projects$#',             'api_projects'],
    ['GET',  '#^/api/projects/([\w\-\p{L}]+)$#u', 'api_project'],
    ['POST', '#^/api/posts/([\w\-\p{L}]+)/view$#u', 'api_post_view'],
    ['POST', '#^/api/contact$#',              'api_contact'],
    ['GET',  '#^/api/github$#',               'api_github'],
    // Admin
    ['GET',  '#^/admin/setup$#',              'admin_setup'],
    ['POST', '#^/admin/setup$#',              'admin_setup'],
    ['GET',  '#^/admin/login$#',              'admin_login'],
    ['POST', '#^/admin/login$#',              'admin_login'],
    ['POST', '#^/admin/logout$#',             'admin_logout'],
    ['GET',  '#^/admin$#',                    'admin_dashboard'],
    ['GET',  '#^/admin/projects$#',           'admin_projects'],
    ['GET',  '#^/admin/projects/new$#',       'admin_project_form'],
    ['GET',  '#^/admin/projects/(\d+)/edit$#','admin_project_form'],
    ['POST', '#^/admin/projects/save$#',      'admin_project_save'],
    ['POST', '#^/admin/projects/(\d+)/delete$#', 'admin_project_delete'],
    ['GET',  '#^/admin/posts$#',              'admin_posts'],
    ['GET',  '#^/admin/posts/new$#',          'admin_post_form'],
    ['GET',  '#^/admin/posts/(\d+)/edit$#',   'admin_post_form'],
    ['POST', '#^/admin/posts/save$#',         'admin_post_save'],
    ['POST', '#^/admin/posts/(\d+)/delete$#', 'admin_post_delete'],
    ['GET',  '#^/admin/skills$#',             'admin_skills'],
    ['POST', '#^/admin/skills/save$#',        'admin_skill_save'],
    ['POST', '#^/admin/skills/(\d+)/delete$#','admin_skill_delete'],
    ['GET',  '#^/admin/timeline$#',           'admin_timeline'],
    ['POST', '#^/admin/timeline/save$#',      'admin_timeline_save'],
    ['POST', '#^/admin/timeline/(\d+)/delete$#', 'admin_timeline_delete'],
    ['GET',  '#^/admin/messages$#',           'admin_messages'],
    ['POST', '#^/admin/messages/(\d+)/toggle$#', 'admin_message_toggle'],
    ['POST', '#^/admin/messages/(\d+)/delete$#', 'admin_message_delete'],
    ['GET',  '#^/admin/settings$#',           'admin_settings'],
    ['POST', '#^/admin/settings$#',           'admin_settings_save'],
    ['POST', '#^/admin/password$#',           'admin_password_save'],
    ['POST', '#^/admin/api/preview$#',        'admin_api_preview'],
    ['POST', '#^/admin/api/upload$#',         'admin_api_upload'],
];

try {
    foreach ($routes as [$m, $re, $fn]) {
        if ($m === $method && preg_match($re, $path, $mm)) {
            array_shift($mm);
            $fn(...$mm);
            exit;
        }
    }
    page_404();
} catch (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    if (str_starts_with($path, '/api') || str_starts_with($path, '/admin/api')) {
        json_out(['error' => 'Server error'], 500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:system-ui;padding:40px"><h1>Something went wrong</h1><p>Please try again in a moment.</p>';
    if (getenv('APP_DEBUG')) echo '<pre>' . e((string)$ex) . '</pre>';
}
