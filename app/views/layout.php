<?php
$siteName = setting('site_name', 'Portfolio');
$desc = $description ?? setting('hero_intro');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$nav = [['/#about', 'About'], ['/#services', 'Services'], ['/#experience', 'Experience'], ['/#education', 'Education'], ['/#projects', 'Work'], ['/blog', 'Blog'], ['/#contact', 'Contact']];
$logo = setting('logo_url');
$favicon = setting('favicon_url');
$brandMark = $logo ? '<img class="brand-logo" src="' . e($logo) . '" alt="" width="36" height="36">' : '<span class="brand-mark" aria-hidden="true">' . e(mb_substr($siteName, 0, 1)) . '</span>';
$resume = setting('resume_url') ?: '/resume';
?><!doctype html>
<html lang="en" class="no-js" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? $siteName) ?></title>
<meta name="description" content="<?= e(mb_substr((string)$desc, 0, 160)) ?>">
<meta property="og:title" content="<?= e($title ?? $siteName) ?>">
<meta property="og:description" content="<?= e(mb_substr((string)$desc, 0, 160)) ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#F06132">
<?php if ($favicon): ?><link rel="icon" href="<?= e($favicon) ?>"><link rel="apple-touch-icon" href="<?= e($favicon) ?>"><?php else: ?><link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml"><?php endif; ?>
<?php if (setting('photo_url')): ?><meta property="og:image" content="<?= e(setting('photo_url')) ?>"><?php endif; ?>
<script>
/* Theme: saved choice wins, otherwise follow the OS. Runs before paint to avoid a flash. */
(function(){document.documentElement.classList.remove('no-js');try{var t=localStorage.getItem('theme');if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)}catch(e){}})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?php if (!empty($highlight)): ?>
<link rel="stylesheet" id="hljs-light" href="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/styles/github.min.css">
<link rel="stylesheet" id="hljs-dark" href="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/styles/github-dark.min.css" disabled>
<?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"><span></span></div>

<header class="site-header" id="top">
  <nav class="nav container" aria-label="Main">
    <a class="brand" href="/" aria-label="<?= e($siteName) ?> home">
      <?= $brandMark ?><span class="brand-text"><?= e($siteName) ?></span>
    </a>
    <ul class="nav-links">
      <?php foreach ($nav as [$href, $label]): ?>
        <li><a href="<?= e($href) ?>"<?= ($href === '/blog' && str_starts_with((string)$path, '/blog')) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="nav-actions">
      <button class="icon-btn theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle theme">
        <svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
      </button>
      <a class="btn btn-primary btn-sm hide-mobile" href="/#contact">Hire me</a>
      <button class="icon-btn menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="drawer">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </nav>
</header>

<div class="drawer-backdrop" hidden></div>
<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-label="Menu" hidden>
  <div class="drawer-head">
    <span class="brand"><?= $brandMark ?><span class="brand-text"><?= e($siteName) ?></span></span>
    <button class="icon-btn drawer-close" type="button" aria-label="Close menu">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <ul>
    <?php foreach ($nav as [$href, $label]): ?>
      <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <a class="btn btn-primary btn-block" href="<?= e($resume) ?>" <?= setting('resume_url') ? 'download' : '' ?>>Download resume</a>
</aside>

<main id="main">
<?= $content ?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-cta">
      <p class="kicker">Ready when you are</p>
      <h2>Scale your ads profitably, <em>at no cost to start.</em></h2>
      <a class="btn btn-primary magnetic" href="/#contact">Claim a free ad audit →</a>
    </div>
    <div class="footer-inner">
      <a class="brand" href="/"><?= $brandMark ?><span class="brand-text"><?= e($siteName) ?></span></a>
      <ul class="socials">
        <?php if ($u = setting('github_username')): ?><li><a href="https://github.com/<?= e($u) ?>" rel="noopener" target="_blank">GitHub</a></li><?php endif; ?>
        <?php if ($u = setting('linkedin')): ?><li><a href="<?= e($u) ?>" rel="noopener" target="_blank">LinkedIn</a></li><?php endif; ?>
        <?php if ($u = setting('facebook')): ?><li><a href="<?= e($u) ?>" rel="noopener" target="_blank">Facebook</a></li><?php endif; ?>
        <?php if ($u = setting('website')): ?><li><a href="<?= e($u) ?>" rel="noopener" target="_blank">atikullah.net</a></li><?php endif; ?>
      </ul>
      <p class="copy">© <?= date('Y') ?> <?= e(setting('hero_name', $siteName)) ?> · Dhaka, Bangladesh · <a href="#top">Back to top ↑</a></p>
    </div>
  </div>
</footer>

<?php if (!empty($highlight)): ?>
<script src="https://cdn.jsdelivr.net/npm/@highlightjs/cdn-assets@11.10.0/highlight.min.js"></script>
<?php endif; ?>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
