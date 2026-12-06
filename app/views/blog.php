<section class="section page-top">
  <div class="container">
    <div class="section-head">
      <p class="kicker">Blog</p>
      <h1>Notes on ads, tracking &amp; e-commerce</h1>
    </div>
    <form class="filters" method="get" action="/blog" role="search">
      <label class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <span class="sr-only">Search articles</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search articles…">
        <?php if ($cat): ?><input type="hidden" name="category" value="<?= e($cat) ?>"><?php endif; ?>
      </label>
      <div class="tag-filter">
        <a class="chip<?= $cat === '' ? ' active' : '' ?>" href="/blog<?= $q ? '?q=' . e(rawurlencode($q)) : '' ?>">All</a>
        <?php foreach ($cats as $c => $n): ?>
          <a class="chip<?= $cat === $c ? ' active' : '' ?>" href="/blog?category=<?= e(rawurlencode($c)) ?><?= $q ? '&q=' . e(rawurlencode($q)) : '' ?>"><?= e($c) ?> <small><?= (int)$n ?></small></a>
        <?php endforeach; ?>
      </div>
    </form>
    <?php if ($posts): ?>
      <div class="post-grid">
        <?php foreach ($posts as $p) view('partials/post_card', ['p' => $p]); ?>
      </div>
    <?php else: ?>
      <div class="empty card"><p>No articles match your search.</p><a class="btn btn-ghost" href="/blog">Clear filters</a></div>
    <?php endif; ?>
  </div>
</section>
