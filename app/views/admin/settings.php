<?php $v = fn($k) => e($s[$k] ?? ''); ?>
<form class="settings" method="post" action="/admin/settings" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Brand</h2>
    <div class="brand-grid">
      <?php foreach (['logo_url' => ['logo', 'Logo (next to your name)'], 'favicon_url' => ['favicon', 'Favicon'], 'photo_url' => ['photo', 'Profile photo']] as $k => [$f, $label]): ?>
        <label><?= $label ?>
          <span class="logo-chip"><?php if (!empty($s[$k])): ?><img src="<?= $v($k) ?>" alt=""><?php else: ?><small class="muted">none</small><?php endif; ?></span>
          <input type="file" name="<?= $f ?>" accept="image/png,image/jpeg,image/webp,image/x-icon"></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <h2>Hero &amp; about</h2>
    <label>Tagline <small>(small line above your name)</small><input name="tagline" value="<?= $v('tagline') ?>"></label>
    <div class="field-row">
      <label>Site name<input name="site_name" value="<?= $v('site_name') ?>"></label>
      <label>Your name<input name="hero_name" value="<?= $v('hero_name') ?>"></label>
    </div>
    <label>Headline<input name="hero_title" value="<?= $v('hero_title') ?>"></label>
    <label>Typing roles <small>(comma separated, typed one after another in the hero)</small><input name="hero_roles" value="<?= $v('hero_roles') ?>"></label>
    <label>Intro paragraph<textarea name="hero_intro" rows="3"><?= $v('hero_intro') ?></textarea></label>
    <label>About <small>(Markdown)</small><textarea name="about" rows="7" class="mono"><?= $v('about') ?></textarea></label>
    <label>Stats <small>(one per line: <code>number|label</code>)</small><textarea name="stats" rows="4" class="mono"><?= $v('stats') ?></textarea></label>
  </section>
  <section class="card">
    <h2>Homepage sections</h2>
    <p class="muted">One item per line, fields separated by <code>|</code>.</p>
    <label>Services <small>(title|description|icon: ads, server, chart, cart)</small><textarea name="services" rows="5" class="mono"><?= $v('services') ?></textarea></label>
    <label>Process steps <small>(title|description|deliverable)</small><textarea name="process" rows="5" class="mono"><?= $v('process') ?></textarea></label>
    <label>Testimonials <small>(name|role|quote)</small><textarea name="testimonials" rows="6" class="mono"><?= $v('testimonials') ?></textarea></label>
    <label>Client logos <small>(name|image URL)</small><textarea name="clients" rows="6" class="mono"><?= $v('clients') ?></textarea></label>
    <label>AI tools <small>(comma separated)</small><input name="ai_tools" value="<?= $v('ai_tools') ?>"></label>
    <label>Working terms <small>(one per line)</small><textarea name="terms" rows="4"><?= $v('terms') ?></textarea></label>
  </section>
  <section class="card">
    <h2>Contact &amp; social</h2>
    <div class="field-row">
      <label>Email<input type="email" name="email" value="<?= $v('email') ?>"></label>
      <label>WhatsApp<input name="whatsapp" value="<?= $v('whatsapp') ?>"></label>
    </div>
    <label>Location<input name="location" value="<?= $v('location') ?>"></label>
    <div class="field-row">
      <label>LinkedIn URL<input type="url" name="linkedin" value="<?= $v('linkedin') ?>"></label>
      <label>Facebook URL<input type="url" name="facebook" value="<?= $v('facebook') ?>"></label>
    </div>
    <label>Main website<input type="url" name="website" value="<?= $v('website') ?>"></label>
  </section>
  <section class="card">
    <h2>Resume</h2>
    <?php if (!empty($s['resume_url'])): ?>
      <p>Current PDF: <a href="<?= $v('resume_url') ?>" target="_blank">open</a></p>
      <label class="check"><input type="checkbox" name="remove_resume" value="1"> Remove uploaded PDF (falls back to the printable /resume page)</label>
    <?php else: ?>
      <p class="muted">No PDF uploaded. The “Resume” button opens the auto-generated <a href="/resume" target="_blank">printable resume</a>.</p>
    <?php endif; ?>
    <label>Upload resume PDF <small>(max 8 MB)</small><input type="file" name="resume" accept="application/pdf"></label>
  </section>
  <section class="card">
    <h2>GitHub integration</h2>
    <label>GitHub username<input name="github_username" value="<?= $v('github_username') ?>"></label>
    <label>Personal access token <small>(optional, read-only scope; used for the official contribution graph and higher rate limits)</small>
      <input type="password" name="github_token" autocomplete="off" placeholder="<?= !empty($s['github_token']) ? '•••••••• saved. Type to replace' : 'ghp_…' ?>"></label>
    <?php if (!empty($s['github_token'])): ?><label class="check"><input type="checkbox" name="clear_github_token" value="1"> Remove saved token</label><?php endif; ?>
  </section>
  <div class="form-actions sticky-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>

<form class="card settings" method="post" action="/admin/password">
  <h2>Change password</h2>
  <?= csrf_field() ?>
  <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
  <div class="field-row">
    <label>New password<input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
    <label>Confirm new password<input type="password" name="new_password_confirm" required minlength="10" autocomplete="new-password"></label>
  </div>
  <div class="form-actions"><button class="btn btn-ghost" type="submit">Change password</button></div>
</form>
