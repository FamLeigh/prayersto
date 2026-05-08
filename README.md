# Prayers To

A Catholic prayer site (novenas, prayers to Mary, Holy Spirit, saints) built
as plain PHP + flat JSON storage. No WordPress. No database.

## Local development

Runs on MAMP. Document root: `/Users/kevinbleigh/Sites/Prayersto/`.

- Public site: open the configured local hostname in your browser.
- Admin: `/admin/` — first sign-in is `me@kevinleigh.com` / `changeme`
  (change immediately via `/admin/profile.php`).

## Deploy

Push to `main`, then SSH to Hostinger and run `~/prayersto/deploy.sh`.
See [CLAUDE.md](CLAUDE.md) for the full architecture, deploy rules, and gotchas.

## WordPress import

```sh
php scripts/wp-import.php --posts --pages --media
```

Pulls posts, pages, and images from the live `prayersto.com` REST API and
writes them into this repo as JSON + binaries.
