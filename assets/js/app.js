/* Portfolio front-end: theme, nav drawer, typing, reveal, timeline, projects, GitHub, contact, blog views. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Theme ---------- */
  const root = document.documentElement;
  const syncHljs = () => {
    const dark = root.getAttribute('data-theme') === 'dark';
    const l = $('#hljs-light'), d = $('#hljs-dark');
    if (l && d) { l.disabled = dark; d.disabled = !dark; }
  };
  const setTheme = (t, persist) => {
    root.setAttribute('data-theme', t);
    if (persist) { try { localStorage.setItem('theme', t); } catch (e) {} }
    syncHljs();
  };
  syncHljs();
  $$('.theme-toggle').forEach((b) => b.addEventListener('click', () => {
    setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', true);
  }));
  // Follow OS changes until the visitor picks a theme themselves.
  matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', (e) => {
    let saved = null; try { saved = localStorage.getItem('theme'); } catch (_) {}
    if (!saved) setTheme(e.matches ? 'dark' : 'light', false);
  });

  /* ---------- Sticky header shadow ---------- */
  const header = $('.site-header');
  if (header) {
    const onScroll = () => header.classList.toggle('scrolled', scrollY > 8);
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Mobile drawer (accessible) ---------- */
  const drawer = $('#drawer'), backdrop = $('.drawer-backdrop'), menuBtn = $('.menu-toggle');
  if (drawer && menuBtn) {
    let lastFocus = null;
    const focusables = () => $$('a, button', drawer);
    const open = () => {
      lastFocus = document.activeElement;
      drawer.hidden = false; backdrop.hidden = false;
      requestAnimationFrame(() => { drawer.classList.add('open'); backdrop.classList.add('open'); });
      menuBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      focusables()[0]?.focus();
    };
    const close = () => {
      drawer.classList.remove('open'); backdrop.classList.remove('open');
      menuBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      setTimeout(() => { drawer.hidden = true; backdrop.hidden = true; }, 300);
      lastFocus?.focus();
    };
    menuBtn.addEventListener('click', open);
    $('.drawer-close', drawer).addEventListener('click', close);
    backdrop.addEventListener('click', close);
    $$('a', drawer).forEach((a) => a.addEventListener('click', close));
    drawer.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
      if (e.key === 'Tab') {
        const f = focusables(), first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    matchMedia('(min-width: 901px)').addEventListener?.('change', (e) => { if (e.matches && !drawer.hidden) close(); });
  }

  /* ---------- Typing effect ---------- */
  const typed = $('.typed');
  if (typed) {
    let words = [];
    try { words = JSON.parse(typed.dataset.words || '[]'); } catch (e) {}
    if (words.length > 1 && !reduceMotion) {
      let w = 0, i = words[0].length, deleting = true;
      const tick = () => {
        const word = words[w];
        typed.textContent = word.slice(0, i);
        let delay = deleting ? 35 : 75;
        if (!deleting && i === word.length) { deleting = true; delay = 1800; }
        else if (deleting && i === 0) { deleting = false; w = (w + 1) % words.length; delay = 350; }
        i += deleting ? -1 : 1;
        if (!deleting && i > words[w].length) i = words[w].length;
        setTimeout(tick, delay);
      };
      setTimeout(tick, 1800);
    }
  }

  /* ---------- Reveal on scroll ---------- */
  const io = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
    entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('in-view'); io.unobserve(en.target); } });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }) : null;
  const observe = (els) => els.forEach((el) => io ? io.observe(el) : el.classList.add('in-view'));
  observe($$('.reveal'));

  /* ---------- Scroll progress bar ---------- */
  const prog = $('.scroll-progress');
  if (prog) {
    let ticking = false;
    const upd = () => {
      const h = document.documentElement.scrollHeight - innerHeight;
      prog.style.setProperty('--p', h > 0 ? (scrollY / h).toFixed(4) : 0);
      ticking = false;
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(upd); } }, { passive: true });
    upd();
  }

  /* ---------- Count-up stats ---------- */
  const countUp = (el) => {
    const end = parseFloat(el.dataset.count), pre = el.dataset.prefix || '', suf = el.dataset.suffix || '';
    if (isNaN(end) || reduceMotion) return;
    const dec = (el.dataset.count.split('.')[1] || '').length, t0 = performance.now(), dur = 1400;
    const step = (t) => {
      const k = Math.min(1, (t - t0) / dur), v = end * (1 - Math.pow(1 - k, 3));
      el.textContent = pre + v.toFixed(dec) + suf;
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if ('IntersectionObserver' in window) {
    const so = new IntersectionObserver((en) => en.forEach((x) => { if (x.isIntersecting) { countUp(x.target); so.unobserve(x.target); } }), { threshold: .6 });
    $$('[data-count]').forEach((el) => so.observe(el));
  }

  /* ---------- Cursor spotlight on cards + magnetic buttons (fine pointers only) ---------- */
  if (matchMedia('(hover: hover) and (pointer: fine)').matches && !reduceMotion) {
    document.addEventListener('pointermove', (e) => {
      const c = e.target.closest?.('.spot'); if (!c) return;
      const r = c.getBoundingClientRect();
      c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      c.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });
    $$('.magnetic').forEach((b) => {
      b.addEventListener('pointermove', (e) => {
        const r = b.getBoundingClientRect();
        b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * .18}px, ${(e.clientY - r.top - r.height / 2) * .3}px)`;
      });
      b.addEventListener('pointerleave', () => { b.style.transform = ''; });
    });
  }

  /* ---------- Timeline: expand + filter ---------- */
  $$('.tl-toggle').forEach((btn) => btn.addEventListener('click', () => {
    const panel = document.getElementById(btn.getAttribute('aria-controls'));
    const open = btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(open));
    panel.classList.toggle('open', open);
    btn.querySelector('span').textContent = open ? 'Hide details' : 'Show details';
  }));
  $$('[data-tl]').forEach((b) => b.addEventListener('click', () => {
    $$('[data-tl]').forEach((x) => x.setAttribute('aria-selected', String(x === b)));
    $$('.tl-item').forEach((li) => { li.hidden = b.dataset.tl !== 'all' && li.dataset.type !== b.dataset.tl; });
  }));

  /* ---------- Projects: fetch, search, multi-tag filter, modal ---------- */
  const grid = $('#project-grid');
  if (grid) {
    const search = $('#project-search'), tagBox = $('#tag-filter'), meta = $('#filter-meta');
    const modal = $('#project-modal'), modalBody = $('#modal-body');
    const state = { projects: [], tags: [], selected: new Set(), q: '' };

    const card = (p) => `
      <button type="button" class="card project-card spot reveal" data-slug="${esc(p.slug)}" aria-haspopup="dialog">
        ${p.featured ? '<span class="featured-badge">FEATURED</span>' : ''}
        <div class="project-thumb">${p.image_url ? `<img src="${esc(p.image_url)}" alt="" loading="lazy">` : `<span class="initial">${esc(p.title.charAt(0))}</span>`}</div>
        <div class="project-body">
          <ul class="tags">${p.tags.slice(0, 4).map((t) => `<li><span>${esc(t)}</span></li>`).join('')}</ul>
          <h3>${esc(p.title)}</h3>
          <p>${esc(p.summary)}</p>
          <div class="project-foot"><span class="mono">${p.views.toLocaleString()} views</span><span class="more">View details →</span></div>
        </div>
      </button>`;

    const renderTags = () => {
      tagBox.innerHTML = state.tags.map((t) =>
        `<button type="button" class="chip" aria-pressed="${state.selected.has(t)}" data-tag="${esc(t)}">${esc(t)}</button>`).join('') +
        (state.selected.size ? '<button type="button" class="chip clear" data-clear>Clear filters ×</button>' : '');
    };

    const render = () => {
      const q = state.q.toLowerCase();
      const list = state.projects.filter((p) => {
        const hay = (p.title + ' ' + p.summary + ' ' + p.tags.join(' ')).toLowerCase();
        return (!q || hay.includes(q)) && [...state.selected].every((t) => p.tags.includes(t));
      });
      grid.setAttribute('aria-busy', 'false');
      grid.innerHTML = list.length ? list.map(card).join('')
        : `<div class="card empty" style="grid-column:1/-1"><p>No projects match these filters.</p><button type="button" class="btn btn-ghost" data-clear>Reset</button></div>`;
      meta.textContent = `Showing ${list.length} of ${state.projects.length} projects` +
        (state.selected.size ? ` tagged ${[...state.selected].join(' + ')}` : '') + (state.q ? ` matching “${state.q}”` : '');
      observe($$('.reveal', grid));
    };

    const reset = () => { state.selected.clear(); state.q = ''; search.value = ''; renderTags(); render(); };

    tagBox.addEventListener('click', (e) => {
      const b = e.target.closest('button'); if (!b) return;
      if (b.hasAttribute('data-clear')) return reset();
      const t = b.dataset.tag;
      state.selected.has(t) ? state.selected.delete(t) : state.selected.add(t);
      renderTags(); render();
    });
    let deb;
    search.addEventListener('input', () => { clearTimeout(deb); deb = setTimeout(() => { state.q = search.value.trim(); render(); }, 150); });
    grid.addEventListener('click', (e) => {
      if (e.target.closest('[data-clear]')) return reset();
      const c = e.target.closest('.project-card'); if (c) openProject(c.dataset.slug);
    });

    const openProject = async (slug) => {
      modalBody.innerHTML = '<p class="muted">Loading…</p>';
      if (typeof modal.showModal === 'function') modal.showModal(); else return (location.href = '/projects/' + slug);
      history.replaceState(null, '', '#project=' + slug);
      try {
        const r = await fetch('/api/projects/' + encodeURIComponent(slug));
        if (!r.ok) throw new Error();
        const p = await r.json();
        modalBody.innerHTML = `
          <ul class="tags">${p.tags.map((t) => `<li><span>${esc(t)}</span></li>`).join('')}</ul>
          <h2 id="modal-title">${esc(p.title)}</h2>
          <p class="lead">${esc(p.summary)}</p>
          <div class="actions">
            ${p.live_url ? `<a class="btn btn-primary btn-sm" href="${esc(p.live_url)}" target="_blank" rel="noopener">Live demo ↗</a>` : ''}
            ${p.github_url ? `<a class="btn btn-ghost btn-sm" href="${esc(p.github_url)}" target="_blank" rel="noopener">GitHub ↗</a>` : ''}
            <a class="btn btn-link btn-sm" href="${esc(p.url)}">Open full page</a>
          </div>
          ${p.image_url ? `<img class="hero-img" src="${esc(p.image_url)}" alt="${esc(p.title)} screenshot">` : ''}
          <div class="prose">${p.description_html}
            ${p.architecture_html.trim() ? `<h2 class="sub">Architecture</h2>${p.architecture_html}` : ''}
            ${p.challenges_html.trim() ? `<h2 class="sub">Challenges</h2>${p.challenges_html}` : ''}
          </div>`;
        highlight(modalBody);
        const local = state.projects.find((x) => x.slug === slug); if (local) local.views = p.views + 1;
      } catch (e) {
        modalBody.innerHTML = '<p>Could not load this project. <a href="/projects/' + esc(slug) + '">Open the page instead</a>.</p>';
      }
    };
    const closeModal = () => { modal.close(); history.replaceState(null, '', location.pathname + location.search); };
    $('.modal-close', modal).addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    modal.addEventListener('close', () => { if (location.hash.startsWith('#project=')) history.replaceState(null, '', location.pathname); });

    fetch('/api/projects').then((r) => r.json()).then((d) => {
      state.projects = d.projects; state.tags = d.tags;
      renderTags(); render();
      const m = location.hash.match(/^#project=(.+)$/); if (m) openProject(decodeURIComponent(m[1]));
    }).catch(() => { grid.innerHTML = '<p class="muted">Could not load projects. Please refresh.</p>'; });
  }

  /* ---------- GitHub ---------- */
  const cal = $('#gh-cal');
  if (cal) {
    const load = () => fetch('/api/github').then((r) => r.json()).then((d) => {
      if (!d.enabled) return;
      const c = d.contributions;
      if (c && c.days?.length) {
        $('#gh-total').textContent = Number(c.total).toLocaleString();
        const first = new Date(c.days[0].date + 'T00:00:00').getDay();
        cal.innerHTML = '<i style="visibility:hidden"></i>'.repeat(first) +
          c.days.map((x) => `<i class="l${x.level}" title="${x.count} contributions on ${x.date}"></i>`).join('');
        const sc = cal.parentElement; sc.scrollLeft = sc.scrollWidth;
      } else {
        $('.gh-graph').innerHTML = '<p class="muted">Contribution graph is unavailable right now.</p>';
      }
      const repos = d.repos || [];
      $('#gh-repos').innerHTML = repos.map((r) => `
        <a class="card repo reveal" href="${esc(r.url)}" target="_blank" rel="noopener">
          <strong>${esc(r.name)}</strong>
          <p>${esc(r.description || 'No description')}</p>
          <div class="repo-meta">${r.language ? `<span><i class="lang-dot"></i>${esc(r.language)}</span>` : ''}<span>★ ${r.stars}</span><span>Updated ${new Date(r.updated_at).toLocaleDateString(undefined, { month: 'short', year: 'numeric' })}</span></div>
        </a>`).join('') || '<p class="muted">No public repositories yet.</p>';
      observe($$('.reveal', $('#gh-repos')));
    }).catch(() => {});
    io ? new IntersectionObserver((en, o) => { if (en[0].isIntersecting) { o.disconnect(); load(); } }, { rootMargin: '400px' }).observe(cal) : load();
  }

  /* ---------- Contact form ---------- */
  const form = $('#contact-form');
  if (form) {
    const status = $('.form-status', form), btn = $('button[type=submit]', form);
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      $$('.field-error', form).forEach((x) => x.remove());
      $$('[aria-invalid]', form).forEach((x) => x.removeAttribute('aria-invalid'));
      status.className = 'form-status'; status.textContent = 'Sending…'; btn.disabled = true;
      try {
        const r = await fetch('/api/contact', { method: 'POST', body: new FormData(form) });
        const d = await r.json();
        if (d.ok) { form.reset(); status.classList.add('ok'); status.textContent = 'Thanks! Your message is in. I’ll reply within 24 hours.'; }
        else {
          status.classList.add('err'); status.textContent = 'Please fix the highlighted fields.';
          Object.entries(d.errors || {}).forEach(([k, msg]) => {
            const f = form.elements[k]; if (!f) { status.textContent = msg; return; }
            f.setAttribute('aria-invalid', 'true');
            f.insertAdjacentHTML('afterend', `<span class="field-error">${esc(msg)}</span>`);
          });
        }
      } catch (err) { status.classList.add('err'); status.textContent = 'Network error. Please try again or email me directly.'; }
      btn.disabled = false;
    });
  }

  /* ---------- Code highlighting ---------- */
  function highlight(scope = document) {
    if (!window.hljs) return;
    $$('pre code', scope).forEach((el) => { if (!el.dataset.highlighted) window.hljs.highlightElement(el); });
  }
  window.addEventListener('load', () => highlight());

  /* ---------- Blog view counter ---------- */
  const article = $('[data-post-slug]');
  if (article) {
    fetch('/api/posts/' + encodeURIComponent(article.dataset.postSlug) + '/view', { method: 'POST' })
      .then((r) => r.json()).then((d) => { if (d.views != null) $('#view-count').textContent = Number(d.views).toLocaleString(); }).catch(() => {});
  }
})();
