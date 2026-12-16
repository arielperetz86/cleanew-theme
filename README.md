# cleanew.co.il theme

`cleanew/` is the site theme with **no plugins**. It keeps the exact look of the old
`homeclean` theme (kept untouched in `homeclean-original/` for reference) and builds in
everything the 16 plugins used to do.

| Old plugin | Now in |
|---|---|
| Yoast SEO (titles, descriptions, canonical, robots, Open Graph, breadcrumbs, sitemaps, llms.txt, Search Console tag) | `inc/seo.php` |
| Yoast schema + reviews LocalBusiness + FAQ microdata + HowTo | `inc/schema.php` (one JSON-LD graph) |
| ACF Pro (reading fields) | `inc/fields.php` (same `get_field` API, reads the same database rows) |
| ACF Pro (editing) | `inc/admin.php` (settings page, FAQ box, author checkbox; core Custom Fields for the rest) |
| Contact Form 7 + terms checkbox | `inc/forms.php` + `assets/js/site.js` (same markup, same mail settings read from the CF7 form posts) |
| Custom Permalinks | `inc/permalinks.php` |
| Redirection | `inc/redirects.php` |
| Google Reviews Display | `inc/reviews.php` (cached, refreshed daily from Google Places) |
| LuckyWP Table of Contents | `inc/toc.php` (same anchors) |
| Click to Chat, Cookie Compliance, AccessibleWP | `inc/widgets.php` + `parts/` |
| WP Rocket, EWWW | `inc/performance.php` (inline CSS, one deferred script, WebP, YouTube on click) + uPress server cache |
| Classic Editor, Classic Widgets | `inc/performance.php` |
| Advanced Editor Tools | not replaced (editor buttons only) |

## Build
CSS sources are in `cleanew/assets/src/`. After editing them run:

    python3 tools/build_css.py
    npx terser cleanew/assets/js/site.js -c -m -o cleanew/assets/js/site.min.js

## Package
    ./tools/package.sh   # writes dist/cleanew.zip (without the CSS sources)

No passwords, API keys or tokens are stored in this repository. The Google Places key stays in the site database.
