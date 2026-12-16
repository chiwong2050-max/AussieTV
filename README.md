# AussieTV (aussietv.app) - starter source

Copy of the live aussietv.app code, taken from the server (OVH1) on 16 Dec 2026.
The folder layout matches the server: /var/www/sites/aussietv.app/

## Stack
- Static site served by nginx (with PHP 8.3 for a few small PHP files). No Node.js and no build step.
- `public_html/` is the web root:
  - `index.html` - home page, including the footer
  - `terms/index.html` - Terms page (https://aussietv.app/terms/)
  - `privacy/`, `about/`, `contact/`, `disclaimer/`, `trust/`, `offline/`, `faq/`
  - `assets/` - CSS, JS and icons
  - `sw.js`, `manifest.webmanifest` - installable app (PWA)
  - `ads.txt`, `sitemap.xml`, `robots.txt`, `llms.txt`
  - `fb-submit.php`, `zz-amz-geo.php`, `api/` - small PHP helpers
- `private/wp/wp-content/` holds the WordPress add-ons behind the site:
  - `mu-plugins/` - PWA, feedback, watch/favourites, FAQ, hardening and similar
  - `plugins/aussietv-core/` - the AussieTV Core plugin

## What is NOT in this starter
Left out to keep it small and safe: WordPress core, third-party plugins (Akismet, Koko Analytics) and default themes,
uploads and media, generated pages (channel, radio, card and language pages), caches, logs, databases,
and config files that hold passwords or keys (`wp-config.php`, `fb-config.php`, report keys).
`.env.example` lists the setting NAMES only.

## Note for the Terms / footer task
Some pages are regenerated on the server by scheduled jobs, which can overwrite footer edits made only in generated HTML.
If a footer link must appear on every page, the generator or a mu-plugin may also need changing when the change is deployed.
The bot handles the deploy and will check this.

## Run it locally (optional)
No install needed. Open `public_html/index.html` in a browser, or from this folder run:

    python -m http.server 8080 --directory public_html

then open http://localhost:8080/ . (PHP helpers will not run with this simple server; they are not needed for the Terms/footer work.)

## Deploys
Deploys are done by the bot, not from Trae. After you push to `main` on GitHub
(https://github.com/chiwong2050-max/AussieTV), the bot puts the change live on the server.
Do not add server passwords, SSH keys, wp-config.php or .env files to this repo.
