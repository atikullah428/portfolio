# Atikullah: Personal Portfolio

A database-backed personal portfolio with a secure admin dashboard, a Markdown blog, filterable projects, analytics and GitHub integration.

**Live:** https://portfolio.atikullah.net  
**Admin:** https://portfolio.atikullah.net/admin

Built with **PHP 8 + SQLite** and vanilla JavaScript, with no framework and no build step, so it runs on any shared host (deployed on Hostinger).

---

## Features

### Public site
| Requirement | How it's done |
|---|---|
| Sticky, responsive navbar | Sticky blurred header; below 900px it collapses into an accessible drawer (`aria-expanded`, focus trap, ESC to close, backdrop click) |
| Hero with typing effect | Roles typed one after another (editable in Settings); respects `prefers-reduced-motion` |
| Downloadable / printable resume | Upload a PDF in Settings to get a download button, or use the auto-generated `/resume` page with A4 print CSS (“Download / Print PDF”) |
| Experience & education timeline | Chronological, alternating on desktop and single-column on mobile; each entry expands to show Markdown details; filter All / Experience / Education |
| Filterable projects | Loaded from `/api/projects` (JSON); live search + **multi-tag AND filter** + clear button + result count |
| Project detail | Modal (deep-linkable via `#project=slug`) **and** a dedicated route `/projects/{slug}` with architecture notes, challenges, live demo and GitHub links |
| Blog | Markdown posts with syntax-highlighted code (highlight.js), estimated reading time, category tags + filter, search, and a view counter (deduplicated per visitor for 24h) |
| Contact form | Validated server-side, honeypot + per-IP rate limit, stored in the database |
| GitHub integration (bonus) | Latest public repos from the GitHub REST API + a contribution graph (GraphQL API when a token is saved, public fallback otherwise), cached for 1 hour |
| Dark / light mode | Follows the OS preference by default; manual toggle is remembered; no flash on load |

### Admin dashboard (`/admin`)
| Requirement | How it's done |
|---|---|
| Authentication | Session-based login, passwords hashed with `password_hash` (bcrypt), session ID regenerated on login, HttpOnly + SameSite cookies, 2-hour idle timeout, 5 failed attempts → 15-minute lockout |
| CSRF protection | Token on every form and AJAX request |
| Projects CRUD | Create / edit / delete with image upload (validated by MIME type, max 5 MB, stored in `/uploads`, PHP execution disabled there) |
| Blog CRUD | Split-view Markdown editor with **live preview**, toolbar, image upload into the post, word count and reading time, draft/published |
| Skills CRUD | Name, category, proficiency slider, sort order |
| Timeline CRUD | Experience and education entries |
| Message inbox | Unread badge, filter unread, opening a message marks it read, mark read/unread, delete, reply by email |
| Analytics | Total page views, views today, unique visitors (30 days, hashed IPs), unread count, most-viewed project, most-read post, 14-day chart, top pages |
| Settings | Hero text, about, stats, contact/social links, resume PDF, GitHub username + token, password change |

### Non-functional
- Responsive from 320px up with no horizontal overflow; admin tables turn into cards on mobile
- Accessible: skip link, landmarks, focus styles, ARIA on drawer/tabs/progress bars, reduced-motion support
- Security: prepared statements everywhere, output escaping, Markdown rendered in safe mode, `app/` and `storage/` blocked from the web, security headers

---

## Tech stack

- **Backend:** PHP 8.1+ (no framework), PDO
- **Database:** SQLite (`storage/portfolio.sqlite`, created and seeded automatically on first request)
- **Markdown:** [Parsedown](https://github.com/erusev/parsedown) (safe mode)
- **Frontend:** vanilla JS + hand-written CSS (custom properties for theming)
- **Code highlighting:** highlight.js (CDN)
- **Hosting:** Hostinger (Apache/LiteSpeed), deployed from this repo

## Project structure

```
├── index.php              # Front controller + route table
├── .htaccess              # Rewrites to index.php, blocks app/ and storage/
├── app/
│   ├── bootstrap.php      # Config, session, includes
│   ├── db.php             # Schema (migrations) + seed data
│   ├── auth.php           # Login, lockout, sessions
│   ├── helpers.php        # Escaping, CSRF, uploads, Markdown, reading time
│   ├── github.php         # GitHub REST/GraphQL + cache
│   ├── routes_public.php  # Public pages + JSON API
│   ├── routes_admin.php   # Dashboard + CRUD
│   ├── lib/Parsedown.php
│   └── views/             # PHP templates (public, partials, admin)
├── assets/
│   ├── css/app.css, admin.css
│   ├── js/app.js, admin.js
│   └── img/
├── storage/               # SQLite DB, cache, logs (git-ignored, web-blocked)
└── uploads/               # Uploaded images and resume (git-ignored)
```

## Database schema

`admins`, `login_attempts`, `settings` (key/value), `projects`, `posts`, `skills`, `timeline`, `messages`, `page_views`. See [`app/db.php`](app/db.php).

## API

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/projects` | All projects + tag list |
| GET | `/api/projects/{slug}` | One project with rendered Markdown (counts a view) |
| POST | `/api/posts/{slug}/view` | Increments a post's view counter (once per visitor per day) |
| POST | `/api/contact` | Submit the contact form |
| GET | `/api/github` | Profile, repos and contribution calendar |

---

## Run locally

Requirements: PHP 8.1+ with `pdo_sqlite`, `curl`, `fileinfo`, `mbstring`.

```bash
git clone https://github.com/atikullah428/portfolio.git
cd portfolio
php -S localhost:8000 dev-router.php
```

Open http://localhost:8000. The database is created and filled with sample content on the first request.  
Then go to http://localhost:8000/admin/setup to create your admin account (this page only works while no admin exists).

To reset everything, delete `storage/portfolio.sqlite`.

## Deploy (shared hosting, e.g. Hostinger)

1. Create a website/subdomain and point its document root at the repo files (Hostinger: **Advanced → GIT**, repository `https://github.com/atikullah428/portfolio.git`, branch `main`, empty install path).
2. Make sure `storage/` and `uploads/` are writable by PHP (they're created automatically).
3. Visit `/admin/setup` once to create the admin account.
4. Optional: in **Settings**, add a GitHub token (read-only) for the official contribution graph.
5. For auto-deploy on every push, add Hostinger's webhook URL in GitHub → Settings → Webhooks.

`storage/` and `uploads/` are git-ignored, so redeploying never touches your data.

## Environment variables (optional)

| Variable | Purpose |
|---|---|
| `APP_DEBUG=1` | Show error details (local only) |
| `DB_PATH` | Custom SQLite file location |

## License

MIT. Parsedown is MIT-licensed by Emanuil Rusev.
