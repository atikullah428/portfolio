<article class="section page-top">
  <div class="container narrow">
    <a class="back" href="/#projects">← All projects</a>
    <ul class="tags"><?php foreach (tags_to_array($p['tags']) as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?></ul>
    <h1><?= e($p['title']) ?></h1>
    <p class="lead"><?= e($p['summary']) ?></p>
    <div class="actions">
      <?php if ($p['live_url']): ?><a class="btn btn-primary" href="<?= e($p['live_url']) ?>" target="_blank" rel="noopener">Live demo ↗</a><?php endif; ?>
      <?php if ($p['github_url']): ?><a class="btn btn-ghost" href="<?= e($p['github_url']) ?>" target="_blank" rel="noopener">GitHub repo ↗</a><?php endif; ?>
      <span class="meta mono"><?= number_format((int)$p['views']) ?> views</span>
    </div>
    <?php if ($p['image_url']): ?><img class="hero-img" src="<?= e($p['image_url']) ?>" alt="<?= e($p['title']) ?> screenshot"><?php endif; ?>
    <div class="prose">
      <?= markdown($p['description']) ?>
      <?php if (trim($p['architecture']) !== ''): ?><h2>Architecture</h2><?= markdown($p['architecture']) ?><?php endif; ?>
      <?php if (trim($p['challenges']) !== ''): ?><h2>Challenges</h2><?= markdown($p['challenges']) ?><?php endif; ?>
    </div>
  </div>
</article>
