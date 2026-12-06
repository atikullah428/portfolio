<div class="toolbar">
  <input type="search" class="table-search" placeholder="Filter projects…" data-filter-table="#projects-table" aria-label="Filter projects">
  <a class="btn btn-primary" href="/admin/projects/new">+ New project</a>
</div>
<div class="card table-wrap">
  <table id="projects-table">
    <thead><tr><th>Project</th><th>Tags</th><th class="num">Views</th><th>Featured</th><th class="actions-col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Project"><div class="row-title">
          <?php if ($r['image_url']): ?><img src="<?= e($r['image_url']) ?>" alt=""><?php endif; ?>
          <div><strong><?= e($r['title']) ?></strong><small class="muted">/projects/<?= e($r['slug']) ?></small></div></div></td>
        <td data-label="Tags"><ul class="tags small"><?php foreach (tags_to_array($r['tags']) as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?></ul></td>
        <td data-label="Views" class="num mono"><?= number_format((int)$r['views']) ?></td>
        <td data-label="Featured"><?= $r['featured'] ? '★' : '–' ?></td>
        <td data-label="Actions" class="actions-col">
          <a class="btn btn-sm btn-ghost" href="/projects/<?= e($r['slug']) ?>" target="_blank">View</a>
          <a class="btn btn-sm btn-ghost" href="/admin/projects/<?= (int)$r['id'] ?>/edit">Edit</a>
          <form method="post" action="/admin/projects/<?= (int)$r['id'] ?>/delete" data-confirm="Delete “<?= e($r['title']) ?>”? This can't be undone."><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted center">No projects yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
