<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Admin') ?> | Admin</title>
<script>(function(){try{var t=localStorage.getItem('theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}catch(e){}})();</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<link rel="icon" href="<?= e(setting('favicon_url') ?: asset('img/favicon.svg')) ?>">
</head>
<body class="auth-body">
<main class="auth-wrap">
  <a class="brand" href="/"><?php if (setting('logo_url')): ?><img class="brand-logo" src="<?= e(setting('logo_url')) ?>" alt="" width="34" height="34"><?php else: ?><span class="brand-mark">A</span><?php endif; ?><span class="brand-text"><?= e(setting('site_name')) ?></span></a>
  <?= $content ?>
</main>
</body>
</html>
