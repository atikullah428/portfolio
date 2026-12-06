<article class="card post-card reveal">
  <?php if (!empty($p['cover_url'])): ?>
    <a href="/blog/<?= e($p['slug']) ?>" class="post-cover" tabindex="-1" aria-hidden="true"><img src="<?= e($p['cover_url']) ?>" alt="" loading="lazy"></a>
  <?php endif; ?>
  <div class="post-body">
    <ul class="tags">
      <?php foreach (tags_to_array($p['categories']) as $c): ?><li><a href="/blog?category=<?= e(rawurlencode($c)) ?>"><?= e($c) ?></a></li><?php endforeach; ?>
    </ul>
    <h3><a href="/blog/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></h3>
    <p><?= e($p['excerpt']) ?></p>
    <p class="meta mono"><?= e(fmt_date($p['published_at'], 'M j, Y')) ?> · <?= (int)$p['reading_time'] ?> min read · <?= number_format((int)$p['views']) ?> views</p>
  </div>
</article>
