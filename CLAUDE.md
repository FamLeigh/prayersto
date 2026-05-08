# CLAUDE.md

Project notes for Claude Code sessions on **prayersto.com** — a Catholic prayer site
(novenas, prayers to Mary, Holy Spirit, saints, chaplets) with a built-in admin.

## Project at a glance

- Plain PHP site (no framework). Runs on Hostinger shared hosting (LiteSpeed + PHP).
- Local dev: MAMP serving `/Users/kevinbleigh/Sites/Prayersto/`.
- Production: `https://prayersto.com/`.
- Content stored as flat JSON files (`prayer/posts/`, `pages/data/`) — no database.
- Admin lives at `/admin/`. Auth in `admin/auth.php`; users in gitignored `admin/config.php`.
- Inspired by the sellinglane.com structure (same admin pattern, post-as-JSON model).

## Deploying

After pushing to `main`:

```sh
git push origin main
ssh -p 65002 u535581001@77.37.59.82 'bash ~/prayersto/deploy.sh'
```

`deploy.sh` does `git pull` on the server, then `rsync -a --delete` from
`~/prayersto/` to `~/domains/prayersto.com/public_html/`, then touches all
`*.php` to flush opcache.

### CRITICAL: rsync uses `--delete`

Anything in production not in the repo gets **wiped** on every deploy unless
excluded in `deploy.sh`. Before adding a feature that writes files at runtime,
add the destination to `deploy.sh`'s exclude list **first**.

Currently excluded (production source of truth — never overwritten by deploy):

- `admin/config.php`, `admin/settings.json`, login throttle/cache files
- `content/changelog.json`, `content/contact-messages.json`,
  `content/newsletter-subscribers.json`, `content/loops-debug.log`
- `prayer/uploads/`

## Content stored in git vs. production-only

- **In git** (deploys overwrite production): all PHP, CSS, JS, the bundled
  /images/, `prayer/posts/`, `pages/data/`, robots.txt, .htaccess.
- **Production-only** (deploy never touches): the excludes above.
  Production owns `prayer/uploads/` and admin runtime state.

### Adding new posts to production

`prayer/posts/` IS tracked in git (unlike sellinglane's). To add a post:

1. Use `/admin/edit.php` locally → save → commit → push → deploy.
2. OR edit on production via `/admin/edit.php` directly. **But note:** the
   next deploy will overwrite production posts with the repo's version. So if
   you edit on production, pull that change into the repo immediately.

If editing-on-production becomes the norm, move `prayer/posts/` into the
gitignore + deploy-exclude list (like sellinglane's `auction-school/posts/`).

## Posts

- Storage: `prayer/posts/<slug>.json` — schema mirrors sellinglane's auction-school
  posts. Keys: `slug`, `title`, `date`, `author`, `status`, `excerpt`,
  `featured_image`, `content_html`, `tags`, `categories`, `seo_*`,
  `created_at`, `updated_at`, `source_url`.
- Library: `prayer/lib.php` (`pt_load`, `pt_save`, `pt_all_posts`, `pt_safe_slug`).
- Admin: `/admin/index.php` lists posts; `/admin/edit.php` edits.
- Public: `/prayer/<slug>/` (rewritten to `/prayer/post.php?slug=...` by .htaccess).

## Pages

- Storage: `pages/data/<slug>.json`. Same admin pattern.
- Public: `/<slug>/` (any root URL that isn't a real file/dir → `/page.php?slug=...`).
- Admin: `/admin/pages.php` and `/admin/edit-page.php`.
- The homepage is `/index.php` (which can render the `home` page from
  `pages/data/home.json` if present).

## WordPress import

`scripts/wp-import.php` reads from the live `https://prayersto.com/wp-json/wp/v2/`
REST API and writes posts/pages/media to the repo. Run once during migration:

```sh
php scripts/wp-import.php --posts
php scripts/wp-import.php --pages
php scripts/wp-import.php --media   # downloads images, rewrites URLs in content
```

## Conventions

### Site-wide assets

`robots.txt`, `.htaccess`, sitemap, etc. live in git and flow through
`deploy.sh`. Never one-off them on the server.

### Hostinger WebP image-compression cache

The hPanel "WebP Image Compression" feature is keyed on filename only and
**must stay OFF** if you ever want to replace an image at the same filename.
Same gotcha as sellinglane.

## Files not to touch casually

- `admin/config.php` — gitignored, holds real user records and password hashes.
- `admin/settings.json` — gitignored, holds API keys.
- Anything in the `--exclude` list — assume production has newer content.
