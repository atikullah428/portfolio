<div class="toolbar">
  <input type="search" class="table-search" placeholder="Filter posts…" data-filter-table="#posts-table" aria-label="Filter posts">
  <a class="btn btn-primary" href="/admin/posts/new">+ New post</a>
</div>
<div class="card table-wrap">
  <table id="posts-table">
    <thead><tr><th>Title</th><th>Categories</th><th>Status</th><th class="num">Read</th><th class="num">Views</th><th class="actions-col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Title"><strong><?= e($r['title']) ?></strong><small class="muted d-block"><?= e(fmt_date($r['published_at'] ?? $r['created_at'], 'M j, Y')) ?></small></td>
        <td data-label="Categories"><ul class="tags small"><?php foreach (tags_to_array($r['categories']) as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?></ul></td>
        <td data-label="Status"><span class="pill <?= $r['published'] ? 'pill-ok' : 'pill-mute' ?>"><?= $r['published'] ? 'Published' : 'Draft' ?></span></td>
        <td data-label="Read" class="num mono"><?= (int)$r['reading_time'] ?> min</td>
        <td data-label="Views" class="num mono"><?= number_format((int)$r['views']) ?></td>
        <td data-label="Actions" class="actions-col">
          <?php if ($r['published']): ?><a class="btn btn-sm btn-ghost" href="/blog/<?= e($r['slug']) ?>" target="_blank">View</a><?php endif; ?>
          <a class="btn btn-sm btn-ghost" href="/admin/posts/<?= (int)$r['id'] ?>/edit">Edit</a>
          <form method="post" action="/admin/posts/<?= (int)$r['id'] ?>/delete" data-confirm="Delete “<?= e($r['title']) ?>”? This can't be undone."><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted center">No posts yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
