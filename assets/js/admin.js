/* Admin dashboard helpers: sidebar, confirm dialogs, markdown live preview, uploads, inbox. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name="csrf"]')?.content || '';

  /* Sidebar on mobile */
  const sb = $('#sidebar'), sbBtn = $('.sidebar-toggle'), sbBack = $('.sidebar-backdrop');
  if (sb && sbBtn) {
    const set = (open) => { sb.classList.toggle('open', open); sbBack.hidden = !open; sbBtn.setAttribute('aria-expanded', String(open)); };
    sbBtn.addEventListener('click', () => set(!sb.classList.contains('open')));
    sbBack.addEventListener('click', () => set(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
  }

  /* Confirm before destructive actions (custom dialog, no blocking window.confirm) */
  const dlg = document.createElement('dialog');
  dlg.className = 'modal';
  dlg.innerHTML = '<div class="modal-inner"><h2 style="font-size:1.2rem">Are you sure?</h2><p class="muted" data-msg></p><div class="form-actions"><button type="button" class="btn btn-ghost" data-no>Cancel</button><button type="button" class="btn btn-danger" data-yes>Delete</button></div></div>';
  document.body.appendChild(dlg);
  let pending = null;
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
    if (f.dataset.confirmed) return;
    e.preventDefault(); pending = f;
    $('[data-msg]', dlg).textContent = f.dataset.confirm;
    dlg.showModal(); $('[data-no]', dlg).focus();
  }));
  $('[data-no]', dlg).addEventListener('click', () => dlg.close());
  $('[data-yes]', dlg).addEventListener('click', () => { if (pending) { pending.dataset.confirmed = '1'; pending.submit(); } dlg.close(); });

  /* Client-side table filter */
  $$('[data-filter-table]').forEach((inp) => {
    const rows = $$('tbody tr', $(inp.dataset.filterTable));
    inp.addEventListener('input', () => {
      const q = inp.value.toLowerCase();
      rows.forEach((r) => { r.hidden = q && !r.textContent.toLowerCase().includes(q); });
    });
  });

  /* Image previews for file inputs */
  $$('input[type=file][data-preview]').forEach((inp) => inp.addEventListener('change', () => {
    const box = $(`[data-preview-for="${inp.dataset.preview}"]`); const f = inp.files[0];
    if (box && f) box.innerHTML = `<img src="${URL.createObjectURL(f)}" alt="">`;
  }));

  /* Markdown editor with live preview */
  const input = $('#md-input'), preview = $('#md-preview'), stats = $('#editor-stats');
  if (input && preview) {
    let timer, last = null;
    const refresh = async () => {
      if (input.value === last) return; last = input.value;
      const body = new FormData(); body.append('content', input.value); body.append('_csrf', csrf);
      try {
        const r = await fetch('/admin/api/preview', { method: 'POST', body });
        const d = await r.json();
        preview.innerHTML = d.html || '<p class="muted">Nothing to preview yet.</p>';
        stats.textContent = `${d.words} words · ${d.reading_time} min read`;
        if (window.hljs) $$('pre code', preview).forEach((el) => window.hljs.highlightElement(el));
      } catch (e) { stats.textContent = 'Preview unavailable'; }
    };
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 250); });
    window.addEventListener('load', refresh);
    setTimeout(refresh, 50);

    $$('[data-mode]').forEach((b) => b.addEventListener('click', () => {
      $$('[data-mode]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      $('.editor-panes').dataset.mode = b.dataset.mode;
      refresh();
    }));

    const insert = (tpl) => {
      const [before, after = ''] = tpl.replace(/\\n/g, '\n').split('|');
      const s = input.selectionStart, e = input.selectionEnd, sel = input.value.slice(s, e);
      input.setRangeText(before + sel + after, s, e, 'end');
      if (!sel) input.selectionStart = input.selectionEnd = s + before.length;
      input.focus(); input.dispatchEvent(new Event('input'));
    };
    $$('[data-md]').forEach((b) => b.addEventListener('click', () => insert(b.dataset.md)));
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Tab') { e.preventDefault(); insert('  |'); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') { e.preventDefault(); insert('**|**'); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); $('#post-form').requestSubmit(); }
    });

    const up = $('#md-image');
    up?.addEventListener('change', async () => {
      const f = up.files[0]; if (!f) return;
      const body = new FormData(); body.append('file', f); body.append('_csrf', csrf);
      stats.textContent = 'Uploading image…';
      const r = await fetch('/admin/api/upload', { method: 'POST', body });
      const d = await r.json();
      if (d.url) insert(`![${f.name.replace(/\.[^.]+$/, '')}](${d.url})|`); else stats.textContent = d.error || 'Upload failed';
      up.value = '';
    });
  }

  /* Inbox: opening an unread message marks it read */
  $$('.msg.unread details').forEach((det) => det.addEventListener('toggle', () => {
    const li = det.closest('.msg'); if (!det.open || !li.classList.contains('unread')) return;
    const body = new FormData(); body.append('_csrf', csrf); body.append('read', '1');
    fetch(`/admin/messages/${li.dataset.id}/toggle`, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch' } })
      .then((r) => { if (r.ok) {
        li.classList.remove('unread');
        const badge = $('.sidebar .badge');
        if (badge) { const n = parseInt(badge.textContent, 10) - 1; n > 0 ? (badge.textContent = n) : badge.remove(); }
        const btn = $('input[name=read]', li); if (btn) { btn.value = '0'; btn.nextElementSibling.textContent = 'Mark as unread'; }
      } });
  }));
})();
