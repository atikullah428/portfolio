<article class="section page-top" data-post-slug="<?= e($post['slug']) ?>">
  <div class="container narrow">
    <a class="back" href="/blog">← All articles</a>
    <ul class="tags">
      <?php foreach (tags_to_array($post['categories']) as $c): ?><li><a href="/blog?category=<?= e(rawurlencode($c)) ?>"><?= e($c) ?></a></li><?php endforeach; ?>
    </ul>
    <h1><?= e($post['title']) ?></h1>
    <p class="meta mono">
      <?= e(fmt_date($post['published_at'], 'F j, Y')) ?> ·
      <?= (int)$post['reading_time'] ?> min read ·
      <span id="view-count"><?= number_format((int)$post['views']) ?></span> views
    </p>
    <?php if ($post['cover_url']): ?><img class="hero-img" src="<?= e($post['cover_url']) ?>" alt=""><?php endif; ?>
    <div class="prose article"><?= markdown($post['content']) ?></div>

    <?php if ($related): ?>
      <aside class="related">
        <h2>Keep reading</h2>
        <div class="post-grid two">
          <?php foreach ($related as $r): ?>
            <a class="card related-card" href="/blog/<?= e($r['slug']) ?>">
              <strong><?= e($r['title']) ?></strong>
              <span><?= e($r['excerpt']) ?></span>
              <small class="mono"><?= (int)$r['reading_time'] ?> min read</small>
            </a>
          <?php endforeach; ?>
        </div>
      </aside>
    <?php endif; ?>
  </div>
</article>
