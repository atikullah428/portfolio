<div class="split-admin">
  <form class="card" method="post" action="/admin/skills/save" id="skill-form">
    <h2><?= $edit ? 'Edit skill' : 'Add a skill' ?></h2>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Name<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Category<input name="category" list="skill-cats" required value="<?= e($edit['category'] ?? '') ?>" placeholder="e.g. Advertising"></label>
    <datalist id="skill-cats"><?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
    <label>Proficiency: <output class="mono" id="prof-out"><?= (int)($edit['proficiency'] ?? 70) ?></output>%
      <input type="range" name="proficiency" min="0" max="100" step="5" value="<?= (int)($edit['proficiency'] ?? 70) ?>" oninput="document.getElementById('prof-out').value=this.value"></label>
    <label>Sort order<input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></label>
    <div class="form-actions">
      <?php if ($edit): ?><a class="btn btn-ghost" href="/admin/skills">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit ? 'Update skill' : 'Add skill' ?></button>
    </div>
  </form>

  <div class="card table-wrap">
    <table>
      <thead><tr><th>Skill</th><th>Category</th><th>Level</th><th class="actions-col">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr<?= ($edit['id'] ?? 0) == $r['id'] ? ' class="editing"' : '' ?>>
          <td data-label="Skill"><strong><?= e($r['name']) ?></strong></td>
          <td data-label="Category"><?= e($r['category']) ?></td>
          <td data-label="Level"><div class="mini-bar"><span style="width: <?= (int)$r['proficiency'] ?>%"></span></div><small class="mono"><?= (int)$r['proficiency'] ?>%</small></td>
          <td data-label="Actions" class="actions-col">
            <a class="btn btn-sm btn-ghost" href="/admin/skills?edit=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="/admin/skills/<?= (int)$r['id'] ?>/delete" data-confirm="Delete skill “<?= e($r['name']) ?>”?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="4" class="muted center">No skills yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
