<?php
$roles = tags_to_array(setting('hero_roles'));
$stats = setting_rows('stats', 2);
$services = setting_rows('services', 3);
$process = setting_rows('process', 3);
$testimonials = setting_rows('testimonials', 3);
$clients = setting_rows('clients', 2);
$clientLogo = [];
foreach ($clients as [$n, $u]) $clientLogo[strtolower($n)] = $u;
$aiTools = tags_to_array(setting('ai_tools'));
$terms = array_filter(array_map('trim', preg_split('/\r?\n/', setting('terms'))));
$resumePdf = setting('resume_url');
$photo = setting('photo_url');
$experience = array_values(array_filter($timeline, fn($t) => $t['type'] === 'experience'));
$education = array_values(array_filter($timeline, fn($t) => $t['type'] === 'education'));
$n = 0;
$num = function () use (&$n) { return str_pad((string)++$n, 2, '0', STR_PAD_LEFT); };
$icons = [
    'ads'    => '<path d="M3 11l18-8-8 18-2-8-8-2z"/>',
    'server' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
    'chart'  => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    'cart'   => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L21 8H6"/>',
];
// Split headline so the last two words get the hand-drawn underline.
$words = preg_split('/\s+/', trim(setting('hero_title')));
$tail = implode(' ', array_splice($words, -2));
$head = implode(' ', $words);
?>
<!-- HERO -->
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="grid-lines"></span></div>
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow reveal"><span class="dot" aria-hidden="true"></span> Available for new projects</p>
      <h1 id="hero-title" class="reveal"><?= e($head) ?> <span class="hl"><?= e($tail) ?><svg viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true"><path d="M3 15 C 60 4, 140 4, 297 11"/></svg></span></h1>
      <p class="typed-line reveal" aria-live="off"><span class="mono muted">~/role $</span> <span class="typed" data-words='<?= e(json_encode($roles, JSON_UNESCAPED_UNICODE)) ?>'><?= e($roles[0] ?? '') ?></span><span class="caret" aria-hidden="true"></span></p>
      <p class="lead reveal"><?= e(setting('hero_intro')) ?></p>
      <div class="hero-cta reveal">
        <a class="btn btn-primary magnetic" href="#contact">Get a free ad audit <span aria-hidden="true">→</span></a>
        <?php if ($resumePdf): ?>
          <a class="btn btn-ghost" href="<?= e($resumePdf) ?>" download><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> Download resume</a>
        <?php else: ?>
          <a class="btn btn-ghost" href="/resume" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> Resume · PDF</a>
        <?php endif; ?>
      </div>
      <div class="trust reveal">
        <div class="avatars">
          <?php foreach (array_slice($clients, 0, 4) as [$cn, $cu]): ?><span title="<?= e($cn) ?>"><img src="<?= e($cu) ?>" alt="<?= e($cn) ?>" width="44" height="44" loading="lazy"></span><?php endforeach; ?>
          <span class="more" aria-hidden="true">20+</span>
        </div>
        <div class="trust-text">
          <p class="trust-rating"><strong>4.9</strong> <span class="stars" aria-label="Rated 4.9 out of 5">★★★★★</span></p>
          <p>Trusted by 20+ brands · $1M+ ad spend</p>
        </div>
      </div>
    </div>

    <div class="hero-visual reveal" aria-hidden="true">
      <div class="photo-frame">
        <span class="ring"></span>
        <?php if ($photo): ?><img src="<?= e($photo) ?>" alt="" width="520" height="620" fetchpriority="high"><?php else: ?><span class="photo-fallback"><?= e(mb_substr(setting('hero_name'), 0, 1)) ?></span><?php endif; ?>
      </div>
      <div class="float-card fc-1"><span class="fc-ico">✓</span><div><b>Purchase deduplicated</b><small class="mono">browser + server · EMQ 8+</small></div></div>
      <div class="float-card fc-2"><small>ROAS delivered</small><b class="mono">3–10x</b></div>
      <div class="float-card fc-3 platforms"><span>Meta</span><span>TikTok</span><span>Google</span></div>
    </div>
  </div>

  <?php if ($stats): ?>
  <div class="container">
    <ul class="stats">
      <?php foreach ($stats as [$val, $label]):
        preg_match('/^(\D*)([\d.]+)(.*)$/u', $val, $m); ?>
        <li class="reveal"><strong<?= $m && !str_contains($val, '–') ? ' data-count="' . e($m[2]) . '" data-prefix="' . e($m[1]) . '" data-suffix="' . e($m[3]) . '"' : '' ?>><?= e($val) ?></strong><span><?= e($label) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>

<!-- CLIENT MARQUEE -->
<?php if ($clients): ?>
<section class="logos" aria-label="Brands I've worked with">
  <p class="logos-title">Trusted by growing brands</p>
  <div class="marquee">
    <div class="marquee-track">
      <?php for ($k = 0; $k < 2; $k++): foreach ($clients as [$cn, $cu]): ?>
        <span class="logo-item"<?= $k ? ' aria-hidden="true"' : '' ?>><img src="<?= e($cu) ?>" alt="<?= $k ? '' : e($cn) ?>" loading="lazy"></span>
      <?php endforeach; endfor; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ABOUT -->
<section class="section" id="about" aria-labelledby="about-title">
  <div class="container about-grid">
    <div class="reveal">
      <p class="kicker"><span><?= $num() ?></span> About</p>
      <h2 id="about-title">Ads, tracking and the store, <em>handled by one person.</em></h2>
      <div class="sticker" aria-hidden="true">No hand-offs.<br>No lost data.</div>
    </div>
    <div class="reveal">
      <div class="prose about-text"><?= markdown(setting('about')) ?></div>
      <?php if ($aiTools): ?>
        <div class="ai-box">
          <p class="mini-label">Human strategy, AI-accelerated</p>
          <ul class="chips"><?php foreach ($aiTools as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <?php if ($terms): ?>
        <ul class="ticks"><?php foreach ($terms as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- SERVICES -->
<?php if ($services): ?>
<section class="section section-alt" id="services" aria-labelledby="services-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Services</p>
      <h2 id="services-title">What I do for your brand</h2>
      <p class="head-note">Four things, done properly, so your ad money turns into sales you can measure.</p>
    </div>
    <div class="bento">
      <?php foreach ($services as $i => [$st, $sd, $si]): ?>
        <article class="card service spot reveal">
          <div class="service-top">
            <span class="service-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$si] ?? $icons['ads'] ?></svg></span>
            <span class="mono service-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          </div>
          <h3><?= e($st) ?></h3>
          <p><?= e($sd) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- EXPERIENCE TIMELINE -->
<section class="section" id="experience" aria-labelledby="exp-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Journey</p>
      <h2 id="exp-title">Professional experience</h2>
    </div>
    <ol class="timeline">
      <?php foreach ($experience as $i => $t): $open = $i === 0; ?>
        <li class="tl-item reveal" data-type="<?= e($t['type']) ?>">
          <span class="tl-dot" aria-hidden="true"></span>
          <article class="card tl-card spot">
            <header class="tl-head">
              <?php if (!empty($t['logo_url'])): ?>
                <span class="tl-logo"><img src="<?= e($t['logo_url']) ?>" alt="" loading="lazy"></span>
              <?php else: ?>
                <span class="tl-logo tl-logo-txt" aria-hidden="true"><?= $t['type'] === 'education' ? '🎓' : e(mb_substr($t['organization'], 0, 1)) ?></span>
              <?php endif; ?>
              <div>
                <p class="tl-date mono"><?= e(fmt_date($t['start_date'])) ?> — <?= $t['end_date'] ? e(fmt_date($t['end_date'])) : '<span class="now">Present</span>' ?></p>
                <h3><?= e($t['title']) ?></h3>
                <p class="tl-org"><?= e($t['organization']) ?><?= $t['location'] ? ' · ' . e($t['location']) : '' ?></p>
              </div>
            </header>
            <p class="tl-sum"><?= e($t['summary']) ?></p>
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

<!-- EDUCATION -->
<?php if ($education): ?>
<section class="section section-alt" id="education" aria-labelledby="edu-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Education</p>
      <h2 id="edu-title">Academic background</h2>
      <p class="head-note">Engineering first, marketing on top. The technical side is why I can build the tracking myself.</p>
    </div>
    <ol class="edu">
      <?php foreach ($education as $t): $current = !$t['end_date']; ?>
        <li class="reveal">
          <article class="card edu-card spot<?= $current ? ' is-current' : '' ?>">
            <div class="edu-top">
              <span class="edu-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></span>
              <?php if ($current): ?><span class="badge-live">● Ongoing</span><?php endif; ?>
            </div>
            <p class="edu-years mono"><?= e(date('Y', strtotime($t['start_date']))) ?> — <?= $current ? 'now' : e(date('Y', strtotime($t['end_date']))) ?></p>
            <h3><?= e($t['title']) ?></h3>
            <p class="edu-inst"><?= e($t['organization']) ?></p>
            <?php if ($t['location']): ?><p class="edu-loc"><?= e($t['location']) ?></p><?php endif; ?>
            <?php if ($t['summary']): ?><p class="edu-grade"><?= e($t['summary']) ?></p><?php endif; ?>
            <?php if (trim($t['details']) !== ''): ?>
              <button class="tl-toggle" type="button" aria-expanded="false" aria-controls="tl-<?= (int)$t['id'] ?>">
                <span>Show details</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
              </button>
              <div class="tl-details" id="tl-<?= (int)$t['id'] ?>"><div class="prose">
                <p class="mono muted" style="font-size:.82rem"><?= e(fmt_date($t['start_date'])) ?> – <?= $current ? 'Present' : e(fmt_date($t['end_date'])) ?></p>
                <?= markdown($t['details']) ?></div></div>
            <?php endif; ?>
          </article>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<!-- PROJECTS -->
<section class="section section-alt" id="projects" aria-labelledby="projects-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Selected work</p>
      <h2 id="projects-title">Real brands. Measurable results.</h2>
    </div>
    <div class="filters reveal">
      <label class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <span class="sr-only">Search projects</span>
        <input type="search" id="project-search" placeholder="Search projects, e.g. CAPI, WooCommerce…" autocomplete="off">
      </label>
      <div class="tag-filter" id="tag-filter" role="group" aria-label="Filter by tags"></div>
      <p class="filter-meta" id="filter-meta" aria-live="polite"></p>
    </div>
    <div class="project-grid" id="project-grid" aria-busy="true">
      <?php for ($i = 0; $i < 3; $i++): ?><div class="card skeleton"></div><?php endfor; ?>
    </div>
  </div>
</section>

<!-- PROCESS -->
<?php if ($process): ?>
<section class="section process-section" id="process" aria-labelledby="process-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> How it works</p>
      <h2 id="process-title">From wasted ad spend to profitable scale.</h2>
    </div>
    <ol class="process">
      <?php foreach ($process as $i => [$pt, $pd, $pdel]): ?>
        <li class="reveal" style="--i: <?= $i ?>">
          <span class="step mono"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($pt) ?></h3>
          <p><?= e($pd) ?></p>
          <?php if ($pdel): ?><span class="deliverable">→ <?= e($pdel) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<!-- TESTIMONIALS -->
<?php if ($testimonials): ?>
<section class="section section-dark" id="testimonials" aria-labelledby="t-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Client stories</p>
      <h2 id="t-title">What clients say</h2>
    </div>
    <div class="quotes">
      <?php foreach ($testimonials as $i => [$tn, $tr, $tq]):
        $company = trim((string)preg_replace('/^.*?,\s*/', '', $tr));
        $tl = $clientLogo[strtolower($company)] ?? null; ?>
        <figure class="quote reveal<?= $i === 0 ? ' quote-lg' : '' ?>">
          <span class="qmark" aria-hidden="true">“</span>
          <blockquote><p><?= e($tq) ?></p></blockquote>
          <figcaption>
            <span class="q-avatar" aria-hidden="true"><?= e(mb_substr($tn, 0, 1)) ?></span>
            <span><b><?= e($tn) ?></b><small><?= e($tr) ?></small></span>
            <?php if ($tl): ?><span class="q-logo"><img src="<?= e($tl) ?>" alt="" loading="lazy"></span><?php endif; ?>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- SKILLS -->
<section class="section" id="skills" aria-labelledby="skills-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Skills</p>
      <h2 id="skills-title">The toolkit</h2>
    </div>
    <div class="skills-grid">
      <?php foreach ($skills as $cat => $list): ?>
        <div class="card skill-card spot reveal">
          <h3><?= e($cat) ?> <small class="mono"><?= count($list) ?></small></h3>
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

<!-- GITHUB -->
<?php if (setting('github_username')): ?>
<section class="section section-alt" id="github" aria-labelledby="gh-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Open source</p>
      <h2 id="gh-title">Building in public on GitHub</h2>
      <a class="btn btn-link" href="https://github.com/<?= e(setting('github_username')) ?>" target="_blank" rel="noopener">@<?= e(setting('github_username')) ?> ↗</a>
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
<section class="section" id="blog" aria-labelledby="blog-title">
  <div class="container">
    <div class="section-head reveal">
      <p class="kicker"><span><?= $num() ?></span> Writing</p>
      <h2 id="blog-title">Notes from the ad account</h2>
      <a class="btn btn-link" href="/blog">All articles →</a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $p) view('partials/post_card', ['p' => $p]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CONTACT -->
<section class="section section-alt" id="contact" aria-labelledby="contact-title">
  <div class="container contact-grid">
    <div class="reveal">
      <p class="kicker"><span><?= $num() ?></span> Contact</p>
      <h2 id="contact-title">Let's turn your ad spend into <em>measurable growth.</em></h2>
      <p class="lead">Tell me about your store, your monthly ad budget and what's not working. The first ad account audit is free.</p>
      <ul class="contact-list">
        <li><span>Email</span><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
        <?php if ($wa = setting('whatsapp')): ?><li><span>WhatsApp</span><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $wa)) ?>" target="_blank" rel="noopener"><?= e($wa) ?></a></li><?php endif; ?>
        <li><span>Based in</span><?= e(setting('location')) ?> · works worldwide</li>
      </ul>
    </div>
    <form class="card contact-form reveal" id="contact-form" novalidate>
      <div class="field-row">
        <label>Name<input name="name" required maxlength="100" autocomplete="name"></label>
        <label>Email<input name="email" type="email" required autocomplete="email"></label>
      </div>
      <label>Subject <small>(optional)</small><input name="subject" maxlength="150" placeholder="e.g. Meta CAPI setup for my WooCommerce store"></label>
      <label>Message<textarea name="message" rows="5" required minlength="10" maxlength="5000"></textarea></label>
      <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
      <button class="btn btn-primary magnetic" type="submit">Send message <span aria-hidden="true">→</span></button>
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
