<form class="post-editor" method="post" action="/admin/posts/save" enctype="multipart/form-data" id="post-form">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
  <input type="hidden" name="cover_url_existing" value="<?= e((string)$p['cover_url']) ?>">
  <div class="card editor-meta">
    <label class="span-2">Title<input name="title" required value="<?= e($p['title']) ?>"></label>
    <label>Slug <small>(auto from title if empty)</small><input name="slug" value="<?= e($p['slug']) ?>"></label>
    <label>Categories <small>(comma separated)</small><input name="categories" value="<?= e($p['categories']) ?>" placeholder="Tracking, WooCommerce"></label>
    <label class="span-2">Excerpt <small>(auto-generated if empty)</small><textarea name="excerpt" rows="2" maxlength="300"><?= e($p['excerpt']) ?></textarea></label>
    <div>
      <p class="label">Cover image</p>
      <div class="img-preview small" data-preview-for="cover"><?php if ($p['cover_url']): ?><img src="<?= e($p['cover_url']) ?>" alt=""><?php endif; ?></div>
      <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="cover">
      <?php if ($p['cover_url']): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover</label><?php endif; ?>
    </div>
    <div class="editor-publish">
      <label class="check"><input type="checkbox" name="published" value="1" <?= $p['published'] ? 'checked' : '' ?>> Published</label>
      <div class="form-actions">
        <a class="btn btn-ghost" href="/admin/posts">Cancel</a>
        <button class="btn btn-primary" type="submit">Save post</button>
      </div>
    </div>
  </div>

  <div class="card editor">
    <div class="editor-bar">
      <div class="seg" role="tablist" aria-label="Editor view">
        <button type="button" data-mode="split" aria-pressed="true">Split</button>
        <button type="button" data-mode="write" aria-pressed="false">Write</button>
        <button type="button" data-mode="preview" aria-pressed="false">Preview</button>
      </div>
      <div class="md-tools" aria-label="Formatting">
        <button type="button" data-md="**|**" title="Bold"><b>B</b></button>
        <button type="button" data-md="*|*" title="Italic"><i>I</i></button>
        <button type="button" data-md="## |" title="Heading">H2</button>
        <button type="button" data-md="[|](https://)" title="Link">🔗</button>
        <button type="button" data-md="`|`" title="Inline code">&lt;/&gt;</button>
        <button type="button" data-md="```javascript\n|\n```" title="Code block">{ }</button>
        <button type="button" data-md="- |" title="List">•</button>
        <label class="upload-btn" title="Upload image into post">🖼<input type="file" accept="image/*" id="md-image" hidden></label>
      </div>
      <span class="editor-stats mono" id="editor-stats"></span>
    </div>
    <div class="editor-panes" data-mode="split">
      <textarea name="content" id="md-input" class="mono" spellcheck="true" placeholder="Write your post in Markdown…" required><?= e($p['content']) ?></textarea>
      <div class="prose article md-preview" id="md-preview" aria-live="polite"></div>
    </div>
  </div>
</form>
