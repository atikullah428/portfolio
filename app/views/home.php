<?php
$roles = tags_to_array(setting('hero_roles'));
$stats = array_filter(array_map(fn($l) => array_map('trim', explode('|', $l, 2)), preg_split('/\r?\n/', setting('stats'))), fn($r) => count($r) === 2 && $r[0] !== '');
$resumePdf = setting('resume_url');
$hasEducation = (bool)array_filter($timeline, fn($t) => $t['type'] === 'education');
?>
<!-- HERO -->
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-glow" aria-hidden="true"></div>
  <div class="container hero-inner">
    <div class="hero-copy reveal">
      <p class="eyebrow"><span class="dot" aria-hidden="true"></span> Available for new projects · <?= e(setting('location')) ?></p>
      <h1 id="hero-title">Hi, I'm <?= e(setting('hero_name')) ?>.<br>
        <span class="typed-wrap">I'm a <span class="typed" data-words='<?= e(json_encode($roles, JSON_UNESCAPED_UNICODE)) ?>'><?= e($roles[0] ?? '') ?></span><span class="caret" aria-hidden="true"></span></span>
      </h1>
      <p class="hero-sub"><?= e(setting('hero_title')) ?></p>
      <p class="lead"><?= e(setting('hero_intro')) ?></p>
      <div class="hero-cta">
        <a class="btn btn-primary" href="#projects">See my work</a>
        <?php if ($resumePdf): ?>
          <a class="btn btn-ghost" href="<?= e($resumePdf) ?>" download>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> Download resume</a>
          <a class="btn btn-link" href="/resume" target="_blank" rel="noopener">Printable version</a>
        <?php else: ?>
          <a class="btn btn-ghost" href="/resume" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> Resume (print / PDF)</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-card reveal" aria-hidden="true">
      <div class="terminal">
        <div class="terminal-bar"><span></span><span></span><span></span><em>tracking.log</em></div>
        <pre><code><span class="t-mute">$</span> check purchase --source=browser,server
<span class="t-ok">✓</span> Browser  Purchase   event_id=ord_1048
<span class="t-ok">✓</span> Server   Purchase   event_id=ord_1048
<span class="t-acc">→</span> Deduplicated · EMQ <b>8+</b>/10
<span class="t-mute">$</span> report --today
<span class="t-ok">✓</span> Daily report sent to Google Sheets</code></pre>
      </div>
    </div>
  </div>
  <?php if ($stats): ?>
  <div class="container">
    <ul class="stats reveal">
      <?php foreach ($stats as [$num, $label]): ?>
        <li><strong><?= e($num) ?></strong><span><?= e($label) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>

<!-- ABOUT -->
<section class="section" id="about" aria-labelledby="about-title">
  <div class="container about-grid">
    <div class="reveal">
      <p class="kicker">About</p>
      <h2 id="about-title">Ads, tracking and the store, handled by one person.</h2>
    </div>
    <div class="prose reveal"><?= markdown(setting('about')) ?>
      <ul class="contact-chips">
        <li><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
        <?php if ($wa = setting('whatsapp')): ?><li><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $wa)) ?>" target="_blank" rel="noopener">WhatsApp</a></li><?php endif; ?>
      </ul>
    </div>
  </div>
</section>

<!-- SKILLS -->
<section class="section section-alt" id="skills" aria-labelledby="skills-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker">Skills</p>
      <h2 id="skills-title">What I work with</h2>
    </div>
    <div class="skills-grid">
      <?php foreach ($skills as $cat => $list): ?>
        <div class="card skill-card reveal">
          <h3><?= e($cat) ?></h3>
          <ul>
            <?php foreach ($list as $s): ?>
              <li>
                <div class="skill-row"><span><?= e($s['name']) ?></span><span class="mono"><?= (int)$s['proficiency'] ?>%</span></div>
                <div class="bar" role="progressbar" aria-label="<?= e($s['name']) ?>" aria-valuenow="<?= (int)$s['proficiency'] ?>" aria-valuemin="0" aria-valuemax="100"><span style="--w: <?= (int)$s['proficiency'] ?>%"></span></div>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TIMELINE -->
<section class="section" id="experience" aria-labelledby="exp-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker">Journey</p>
      <h2 id="exp-title">Experience<?= $hasEducation ? ' &amp; Education' : '' ?></h2>
      <?php if ($hasEducation): ?>
      <div class="segmented" role="tablist" aria-label="Filter timeline">
        <button role="tab" aria-selected="true" data-tl="all">All</button>
        <button role="tab" aria-selected="false" data-tl="experience">Experience</button>
        <button role="tab" aria-selected="false" data-tl="education">Education</button>
      </div>
      <?php endif; ?>
    </div>
    <ol class="timeline">
      <?php foreach ($timeline as $i => $t): $open = $i === 0; ?>
        <li class="tl-item reveal" data-type="<?= e($t['type']) ?>">
          <span class="tl-dot" aria-hidden="true"><?= $t['type'] === 'education' ? '🎓' : '💼' ?></span>
          <article class="card tl-card">
            <header>
              <p class="tl-date mono"><?= e(fmt_date($t['start_date'])) ?> – <?= $t['end_date'] ? e(fmt_date($t['end_date'])) : 'Present' ?></p>
              <h3><?= e($t['title']) ?></h3>
              <p class="tl-org"><?= e($t['organization']) ?><?= $t['location'] ? ' · ' . e($t['location']) : '' ?></p>
            </header>
            <p><?= e($t['summary']) ?></p>
            <?php if (trim($t['details']) !== ''): ?>
              <button class="tl-toggle" type="button" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="tl-<?= (int)$t['id'] ?>">
                <span><?= $open ? 'Hide details' : 'Show details' ?></span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
              </button>
              <div class="tl-details<?= $open ? ' open' : '' ?>" id="tl-<?= (int)$t['id'] ?>"><div class="prose"><?= markdown($t['details']) ?></div></div>
            <?php endif; ?>
          </article>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- PROJECTS -->
<section class="section section-alt" id="projects" aria-labelledby="projects-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker">Work</p>
      <h2 id="projects-title">Projects &amp; case studies</h2>
    </div>
    <div class="filters reveal">
      <label class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <span class="sr-only">Search projects</span>
        <input type="search" id="project-search" placeholder="Search projects…" autocomplete="off">
      </label>
      <div class="tag-filter" id="tag-filter" role="group" aria-label="Filter by tags"></div>
      <p class="filter-meta" id="filter-meta" aria-live="polite"></p>
    </div>
    <div class="project-grid" id="project-grid" aria-busy="true">
      <?php for ($i = 0; $i < 3; $i++): ?><div class="card skeleton"></div><?php endfor; ?>
    </div>
  </div>
</section>

<!-- GITHUB -->
<?php if (setting('github_username')): ?>
<section class="section" id="github" aria-labelledby="gh-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker">Open source</p>
      <h2 id="gh-title">On GitHub</h2>
      <a class="btn btn-link" href="https://github.com/<?= e(setting('github_username')) ?>" target="_blank" rel="noopener">@<?= e(setting('github_username')) ?> →</a>
    </div>
    <div class="card gh-graph reveal">
      <div class="gh-graph-head"><strong id="gh-total">…</strong> <span>contributions in the last year</span></div>
      <div class="gh-scroll"><div class="gh-cal" id="gh-cal" aria-label="GitHub contribution graph"></div></div>
      <div class="gh-legend" aria-hidden="true">Less <i class="l0"></i><i class="l1"></i><i class="l2"></i><i class="l3"></i><i class="l4"></i> More</div>
    </div>
    <div class="repo-grid" id="gh-repos"></div>
  </div>
</section>
<?php endif; ?>

<!-- BLOG -->
<?php if ($posts): ?>
<section class="section section-alt" id="blog" aria-labelledby="blog-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker">Writing</p>
      <h2 id="blog-title">Latest articles</h2>
      <a class="btn btn-link" href="/blog">All articles →</a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $p) view('partials/post_card', ['p' => $p]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CONTACT -->
<section class="section" id="contact" aria-labelledby="contact-title">
  <div class="container contact-grid">
    <div class="reveal">
      <p class="kicker">Contact</p>
      <h2 id="contact-title">Let's grow your sales.</h2>
      <p class="lead">Tell me about your store, your ad budget and what's not working. I reply within 24 hours.</p>
      <ul class="contact-list">
        <li><span>Email</span><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
        <?php if ($wa = setting('whatsapp')): ?><li><span>WhatsApp</span><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $wa)) ?>" target="_blank" rel="noopener"><?= e($wa) ?></a></li><?php endif; ?>
        <li><span>Location</span><?= e(setting('location')) ?></li>
      </ul>
    </div>
    <form class="card contact-form reveal" id="contact-form" novalidate>
      <div class="field-row">
        <label>Name<input name="name" required maxlength="100" autocomplete="name"></label>
        <label>Email<input name="email" type="email" required autocomplete="email"></label>
      </div>
      <label>Subject <small>(optional)</small><input name="subject" maxlength="150"></label>
      <label>Message<textarea name="message" rows="5" required minlength="10" maxlength="5000"></textarea></label>
      <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
      <button class="btn btn-primary" type="submit">Send message</button>
      <p class="form-status" role="status" aria-live="polite"></p>
    </form>
  </div>
</section>

<!-- PROJECT MODAL -->
<dialog class="modal" id="project-modal" aria-labelledby="modal-title">
  <div class="modal-inner">
    <button class="icon-btn modal-close" type="button" aria-label="Close">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <div id="modal-body"></div>
  </div>
</dialog>
