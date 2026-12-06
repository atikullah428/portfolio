<form class="form-grid" method="post" action="/admin/projects/save" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
  <input type="hidden" name="image_url_existing" value="<?= e((string)$p['image_url']) ?>">
  <div class="card form-main">
    <label>Title<input name="title" required value="<?= e($p['title']) ?>"></label>
    <label>Slug <small>(leave empty to generate from title)</small><input name="slug" value="<?= e($p['slug']) ?>"></label>
    <label>Short summary<textarea name="summary" rows="2" maxlength="300"><?= e($p['summary']) ?></textarea></label>
    <div class="md-field">
      <label for="f-desc">Description <small>(Markdown)</small></label>
      <textarea id="f-desc" name="description" rows="8" class="mono"><?= e($p['description']) ?></textarea>
    </div>
    <div class="md-field">
      <label for="f-arch">Architecture notes <small>(Markdown)</small></label>
      <textarea id="f-arch" name="architecture" rows="8" class="mono"><?= e($p['architecture']) ?></textarea>
    </div>
    <div class="md-field">
      <label for="f-chal">Challenges faced <small>(Markdown)</small></label>
      <textarea id="f-chal" name="challenges" rows="6" class="mono"><?= e($p['challenges']) ?></textarea>
    </div>
  </div>
  <div class="form-side">
    <div class="card">
      <label>Tags <small>(comma separated)</small><input name="tags" value="<?= e($p['tags']) ?>" placeholder="PHP, Meta CAPI, WooCommerce"></label>
      <label>Live demo URL<input name="live_url" type="url" value="<?= e((string)$p['live_url']) ?>" placeholder="https://"></label>
      <label>GitHub repo URL<input name="github_url" type="url" value="<?= e((string)$p['github_url']) ?>" placeholder="https://github.com/…"></label>
      <label>Sort order<input name="sort_order" type="number" value="<?= (int)$p['sort_order'] ?>"></label>
      <label class="check"><input type="checkbox" name="featured" value="1" <?= $p['featured'] ? 'checked' : '' ?>> Featured (shown first, included in resume)</label>
    </div>
    <div class="card">
      <p class="label">Cover image</p>
      <div class="img-preview" data-preview-for="image"><?php if ($p['image_url']): ?><img src="<?= e($p['image_url']) ?>" alt=""><?php endif; ?></div>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="image">
      <small class="muted">JPG, PNG, WebP or GIF, up to 5 MB. Stored in /uploads.</small>
      <?php if ($p['image_url']): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
    </div>
    <div class="form-actions">
      <a class="btn btn-ghost" href="/admin/projects">Cancel</a>
      <button class="btn btn-primary" type="submit">Save project</button>
    </div>
  </div>
</form>
