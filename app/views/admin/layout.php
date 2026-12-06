<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$items = [
    ['/admin', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
    ['/admin/projects', 'Projects', 'M3 7h18v13H3zM8 7V4h8v3'],
    ['/admin/posts', 'Blog posts', 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5'],
    ['/admin/skills', 'Skills', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
    ['/admin/timeline', 'Timeline', 'M12 2v20M5 6h7M12 12h7M5 18h7'],
    ['/admin/messages', 'Messages', 'M3 5h18v14H3zM3 5l9 7 9-7'],
    ['/admin/settings', 'Settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z'],
];
$flash = flash();
?><!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? 'Admin') ?> | Admin</title>
<script>(function(){try{var t=localStorage.getItem('theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}catch(e){}})();</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<link rel="stylesheet" id="hljs-light" href="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/styles/github.min.css">
<link rel="stylesheet" id="hljs-dark" href="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/styles/github-dark.min.css" disabled>
<link rel="icon" href="<?= e(setting('favicon_url') ?: asset('img/favicon.svg')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#admin-main">Skip to content</a>
<div class="admin-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="/admin"><?php if (setting('logo_url')): ?><img class="brand-logo" src="<?= e(setting('logo_url')) ?>" alt="" width="34" height="34"><?php else: ?><span class="brand-mark">A</span><?php endif; ?><span class="brand-text">Admin</span></a>
    <nav aria-label="Admin">
      <ul>
        <?php foreach ($items as [$href, $label, $icon]):
          $active = $href === '/admin' ? $path === '/admin' : str_starts_with((string)$path, $href); ?>
          <li><a href="<?= $href ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icon ?>"/></svg><?= e($label) ?>
            <?php if ($href === '/admin/messages' && $unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="sidebar-foot">
      <a href="/" target="_blank" rel="noopener">View site ↗</a>
      <form method="post" action="/admin/logout"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form>
    </div>
  </aside>
  <div class="sidebar-backdrop" hidden></div>
  <div class="admin-main" id="admin-main">
    <header class="admin-top">
      <button class="icon-btn sidebar-toggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
      <h1><?= e($title ?? '') ?></h1>
      <div class="admin-top-actions">
        <span class="muted hide-mobile">Hi, <?= e($admin['name'] ?? '') ?></span>
        <button class="icon-btn theme-toggle" type="button" aria-label="Toggle dark mode">
          <svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          <svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        </button>
      </div>
    </header>
    <div class="admin-content">
      <?php if ($flash): ?><p class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></p><?php endif; ?>
      <?= $content ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/highlight.min.js" defer></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
