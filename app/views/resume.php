<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Resume | <?= e(setting('hero_name')) ?></title>
<meta name="robots" content="noindex">
<?php if ($f = setting('favicon_url')): ?><link rel="icon" href="<?= e($f) ?>"><?php endif; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
  :root { --ink:#16181d; --mute:#5b6270; --acc:#F06132; --line:#e5e7eb; }
  * { box-sizing: border-box; }
  body { margin:0; background:#f3f4f6; color:var(--ink); font:14px/1.55 Inter, system-ui, sans-serif; }
  .toolbar { position:sticky; top:0; display:flex; gap:8px; justify-content:center; flex-wrap:wrap; padding:12px; background:#111; }
  .toolbar a, .toolbar button { font:600 14px Inter, sans-serif; padding:9px 16px; border-radius:8px; border:0; cursor:pointer; text-decoration:none; background:#fff; color:#111; }
  .toolbar button { background:var(--acc); color:#fff; }
  .page { width:min(210mm, 100%); margin:24px auto; background:#fff; padding:40px 44px; box-shadow:0 10px 30px rgba(0,0,0,.08); }
  h1, h2 { font-family:"Space Grotesk", sans-serif; margin:0; }
  h1 { font-size:30px; letter-spacing:-.02em; }
  .role { color:var(--acc); font-weight:600; margin:2px 0 10px; }
  .contact { display:flex; flex-wrap:wrap; gap:4px 16px; color:var(--mute); font-size:13px; }
  .contact a { color:inherit; }
  h2 { font-size:13px; text-transform:uppercase; letter-spacing:.12em; color:var(--acc); border-bottom:1px solid var(--line); padding-bottom:6px; margin:24px 0 12px; }
  .item { margin-bottom:14px; break-inside:avoid; }
  .item-head { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; }
  .item-head strong { font-size:15px; }
  .date { color:var(--mute); font-size:12.5px; white-space:nowrap; }
  .org { color:var(--mute); }
  ul { margin:6px 0 0; padding-left:18px; }
  li { margin:2px 0; }
  .skills { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px 24px; }
  .skills b { display:block; font-size:13px; }
  p { margin:6px 0; }
  @media (max-width:600px) { .page { padding:24px 18px; margin:0; } }
  @media print {
    @page { size:A4; margin:14mm; }
    body { background:#fff; }
    .toolbar { display:none; }
    .page { box-shadow:none; margin:0; padding:0; width:auto; }
    a { text-decoration:none; }
  }
</style>
</head>
<body>
<div class="toolbar">
  <a href="/">← Back to site</a>
  <button type="button" onclick="window.print()">Download / Print PDF</button>
  <?php if ($pdf = setting('resume_url')): ?><a href="<?= e($pdf) ?>" download>Download original PDF</a><?php endif; ?>
</div>
<main class="page">
  <h1><?= e(setting('hero_name')) ?></h1>
  <p class="role"><?= e(implode(' · ', array_slice(tags_to_array(setting('hero_roles')), 0, 4))) ?></p>
  <div class="contact">
    <span><?= e(setting('location')) ?></span>
    <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
    <?php if ($w = setting('whatsapp')): ?><span><?= e($w) ?></span><?php endif; ?>
    <?php if ($w = setting('website')): ?><a href="<?= e($w) ?>"><?= e(preg_replace('#^https?://(www\.)?#', '', $w)) ?></a><?php endif; ?>
    <?php if ($w = setting('linkedin')): ?><a href="<?= e($w) ?>"><?= e(preg_replace('#^https?://(www\.)?#', '', $w)) ?></a><?php endif; ?>
    <?php if ($w = setting('github_username')): ?><a href="https://github.com/<?= e($w) ?>">github.com/<?= e($w) ?></a><?php endif; ?>
  </div>

  <h2>Summary</h2>
  <p><?= e(setting('hero_intro')) ?></p>

  <?php foreach (['experience' => 'Experience', 'education' => 'Education'] as $type => $label):
    $items = array_filter($timeline, fn($t) => $t['type'] === $type);
    if (!$items) continue; ?>
    <h2><?= $label ?></h2>
    <?php foreach ($items as $t): ?>
      <div class="item">
        <div class="item-head">
          <strong><?= e($t['title']) ?> <span class="org">· <?= e($t['organization']) ?></span></strong>
          <span class="date"><?= e(fmt_date($t['start_date'])) ?> – <?= $t['end_date'] ? e(fmt_date($t['end_date'])) : 'Present' ?></span>
        </div>
        <?= $t['details'] ? markdown($t['details']) : '<p>' . e($t['summary']) . '</p>' ?>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>

  <?php if ($projects): ?>
    <h2>Selected projects</h2>
    <?php foreach ($projects as $p): ?>
      <div class="item"><strong><?= e($p['title']) ?></strong><p><?= e($p['summary']) ?></p></div>
    <?php endforeach; ?>
  <?php endif; ?>

  <h2>Skills</h2>
  <div class="skills">
    <?php foreach ($skills as $cat => $names): ?>
      <div><b><?= e($cat) ?></b><?= e(implode(', ', $names)) ?></div>
    <?php endforeach; ?>
  </div>
</main>
</body>
</html>
