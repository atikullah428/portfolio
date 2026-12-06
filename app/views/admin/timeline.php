<?php $ym = fn($d) => $d ? substr($d, 0, 7) : ''; ?>
<div class="split-admin">
  <form class="card" method="post" action="/admin/timeline/save" enctype="multipart/form-data">
    <h2><?= $edit ? 'Edit entry' : 'Add an entry' ?></h2>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <input type="hidden" name="logo_url_existing" value="<?= e($edit['logo_url'] ?? '') ?>">
    <label>Type
      <select name="type">
        <option value="experience" <?= ($edit['type'] ?? '') !== 'education' ? 'selected' : '' ?>>Experience</option>
        <option value="education" <?= ($edit['type'] ?? '') === 'education' ? 'selected' : '' ?>>Education</option>
      </select></label>
    <label>Title / degree<input name="title" required value="<?= e($edit['title'] ?? '') ?>"></label>
    <label>Organization / institution<input name="organization" required value="<?= e($edit['organization'] ?? '') ?>"></label>
    <label>Location<input name="location" value="<?= e($edit['location'] ?? '') ?>"></label>
    <div class="field-row">
      <label>Start<input type="month" name="start_date" required value="<?= e($ym($edit['start_date'] ?? '')) ?>"></label>
      <label>End<input type="month" name="end_date" value="<?= e($ym($edit['end_date'] ?? '')) ?>"></label>
    </div>
    <label class="check"><input type="checkbox" name="current" value="1" <?= $edit && !$edit['end_date'] ? 'checked' : '' ?>> Currently here</label>
    <label>Summary<textarea name="summary" rows="2"><?= e($edit['summary'] ?? '') ?></textarea></label>
    <label>Details <small>(Markdown, shown when expanded)</small><textarea name="details" rows="6" class="mono"><?= e($edit['details'] ?? '') ?></textarea></label>
    <div class="field-row">
      <label>Display order <small>(1 = first)</small><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></label>
      <label>Logo <small>(optional)</small><input type="file" name="logo" accept="image/*"></label>
    </div>
    <?php if (!empty($edit['logo_url'])): ?><div class="logo-chip"><img src="<?= e($edit['logo_url']) ?>" alt=""></div><label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label><?php endif; ?>
    <div class="form-actions">
      <?php if ($edit): ?><a class="btn btn-ghost" href="/admin/timeline">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Add entry' ?></button>
    </div>
  </form>

  <div class="card table-wrap">
    <table>
      <thead><tr><th>#</th><th>Entry</th><th>Type</th><th>Dates</th><th class="actions-col">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr<?= ($edit['id'] ?? 0) == $r['id'] ? ' class="editing"' : '' ?>>
          <td data-label="#" class="mono"><?= (int)$r['sort_order'] ?></td>
          <td data-label="Entry"><strong><?= e($r['title']) ?></strong><small class="muted d-block"><?= e($r['organization']) ?></small></td>
          <td data-label="Type"><span class="pill <?= $r['type'] === 'education' ? 'pill-blue' : 'pill-ok' ?>"><?= e(ucfirst($r['type'])) ?></span></td>
          <td data-label="Dates" class="mono"><?= e(fmt_date($r['start_date'])) ?> – <?= $r['end_date'] ? e(fmt_date($r['end_date'])) : 'Present' ?></td>
          <td data-label="Actions" class="actions-col">
            <a class="btn btn-sm btn-ghost" href="/admin/timeline?edit=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="/admin/timeline/<?= (int)$r['id'] ?>/delete" data-confirm="Delete “<?= e($r['title']) ?>”?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
