# Theme Agent Blueprint

**Developer preview:** v2.3.0-beta.1  
**Author:** [Darshit Rajyaguru](https://profiles.wordpress.org/darshitrajyaguru97/)  
**License:** GPL-2.0-or-later  
**Requires:** WordPress 6.2+, PHP 7.4+; PHP DOM for HTML conversion; SCF/ACF for editable generated fields.

Theme Agent Blueprint helps professional WordPress developers create **project-aware blueprints**, import static HTML designs as new theme templates, generate **dynamic SCF/ACF field groups**, and review template history. Optional AI connections provide expert recommendations, without turning the plugin into an uncontrolled code-deployment agent.

## WordPress admin navigation

| Sidebar page | Purpose |
| --- | --- |
| **Project** | Set theme paths and project rules, import HTML ZIPs, inspect imports, save reusable project profiles and export Markdown blueprints |
| **History** | Revoke or restore tracked imports, inspect changed/missing files, export minimal Git-friendly change packages |
| **AI Integration** | Configure WordPress AI Client or direct OpenAI / Claude / Gemini / local Ollama, test connections and manage daily budgets |
| **AI Template Studio** | Request SCF/ACF mapping reviews, asset audits, template plans, code diagnostics and security suggestions |
| **Environments** | Save HTTPS staging/live profiles and test an authenticated, **read-only** connection to the same plugin on remote sites |
| **Diagnostics** | Inspect theme, WordPress/PHP versions, extensions, post types and existing SCF/ACF group titles; export limited JSON |
| **User Guide** | In-product workflow instructions and production safety checklist |

## Using the HTML template importer

1. Save your **Project** profile, including real theme-relative shared CSS/JS paths, template parts folder and SCF/ACF JSON folder.
2. Prepare a ZIP with an HTML file and its local dependencies. Maximum upload: 25 MB, with archive entry and expanded-size limits.
3. Choose a template name, the optional HTML filename, and **Static** or **Dynamic** content management.
4. Click **Preview package (no changes)** to check retained HTML, selected assets and ordered field candidates. Previews intentionally cannot execute source scripts and do not guarantee pixel-perfect appearance.
5. Import and verify the resulting PHP and SCF/ACF JSON files on **staging**. Generated templates are new files; existing core page.php/archive.php/single.php are preserved.
6. Use **History** to inspect, revoke or restore tracked files. Change exports include new files and isolated snippets, not existing shared CSS/JS whole files.

### Field annotations

```html
<section data-tab-repeater="features">
  <h3 data-tab-field="feature_heading">Feature heading</h3>
  <p data-tab-field="feature_description" data-tab-type="textarea">Description</p>
</section>

<h1 data-tab-field="hero_heading" data-tab-type="wysiwyg">
  Get smarter with <span class="accent">Theme Agent</span>
</h1>

<div data-tab-ignore>JavaScript-driven content that must remain static</div>
```

Supported type overrides: `text`, `textarea`, `wysiwyg`, `image`, `file`, `link`, `url`. Use `data-tab-ignore` for form internals, dynamic calculation displays and components controlled by runtime scripts.

## AI connections

Set the provider in **AI Integration**. The first option uses WordPress 7.0+'s native `wp_ai_client_prompt()` integration and installed AI provider Connectors. Other options directly call the official OpenAI Responses API, Anthropic Messages API, Gemini generateContent API or localhost Ollama. Connection tests run a real small prompt and may consume quota. Provider pricing/free-tier availability changes independently of this plugin.

For externally managed credentials, add one or more constants to `wp-config.php`:

```php
define( 'TAB_OPENAI_API_KEY', getenv( 'TAB_OPENAI_API_KEY' ) );
define( 'TAB_ANTHROPIC_API_KEY', getenv( 'TAB_ANTHROPIC_API_KEY' ) );
define( 'TAB_GEMINI_API_KEY', getenv( 'TAB_GEMINI_API_KEY' ) );
```

When keys are entered in admin, they are AES-256-GCM encrypted if OpenSSL is available, using a key derived from the site's WordPress auth salt. Rotating salts requires reconnecting. Keys are not sent to the browser after saving. Existing site administrators and server operators retain access to WordPress configuration; treat API keys as secrets.

**Token budgeting is an approximate local limiter**, not a provider billing guarantee. The plugin may record actual reported tokens or approximate counts and stores no raw prompt in request activity. Cached responses, if enabled, are stored in WordPress transients for 12 hours. Disable caching for confidential output. Never submit confidential files unless you have authorization and have assessed the provider's data handling terms.

The AI Template Studio is **advisory only**. It does not execute AI-suggested code, change existing theme files or deploy remotely. AI-generated instructions may be incorrect. Always compare them with the real project and test.

## Environments and change review

Environment profiles store only remote HTTPS URL and username. A remote installation with this plugin enabled exposes `GET /wp-json/tab/v1/status` to an authenticated administrator. Enter a WordPress Application Password temporarily to check connectivity; the password is not persisted in plugin settings. This is *not* a deployment endpoint.

The History screen has a **Change review & Git export** tool. It checks the tracked file status (unchanged, modified, missing, or missing marker). If PHP ZipArchive is available, it can export generated files and isolated CSS/JS snippets for **manual** review in Git or on staging. The ZIP is not itself an installable WordPress plugin.

## Developer release workflow

- Test first in LocalWP or on a disposable staging copy, with the same active theme and SCF/ACF configuration as your production target.
- Import both static and dynamic HTML packages, inspect field order, nested heading spans, functional form controls, JavaScript behavior, image deduplication and CSS/JS scoping.
- Review and approve diffs. Run PHPCS, PHP lint, browser-based responsiveness and accessibility checks.
- Back up database and files, then verify **Revoke** and **Restore** with a disposable import.
- Keep Git version control and only deploy with a separate approved release process.

## Supported vs not yet delivered in this beta

**Available for staging validation:** preserved importer and blueprint features; native admin submenus; multi-provider AI request adapters and saved settings; minimal-cost connection diagnostics; token budgets and caching; manual AI code/field review; non-writing template structural preview; profile snapshots; environment connectivity checks; project diagnostics and user guide; history change review and package export.

**Not implemented or not certified:** fully autonomous AI code generation into WordPress, browser-perfect live visual editor, automatic AI correction of functional scripts, arbitrary remote staging/production deployment, GitHub OAuth and pull-request creation, team approval workflows, end-to-end live API/provider verification and full cross-host compatibility certification. These require further implementation, security work and browser/server tests before a stable 2.3.0.

## Latest changelog notes (v2.3.0-beta.1)

- Strengthened exported blueprint guidance to prefer existing shared CSS/JS files for multi-template reuse, instead of creating duplicate per-template assets.
- Added stricter SCF/ACF mapping requirements for repeater, flexible content, URL, textarea, heading/title and rich-content fields to better match source HTML intent.
- Added explicit media deduplication guidance: check existing theme/media assets first and reuse matches to avoid naming/content conflicts.
- Clarified template-level CSS/JS marker comments (`START/END`) as required traceability blocks for shared-file maintenance.
- Expanded secure implementation expectations to emphasize sanitization, escaping, WordPress coding standards, and behavior fidelity to the source HTML template.
- Improved ZIP importer behavior to preserve source packages and copy referenced local CSS, JavaScript, images, fonts, and supported video files into configured shared theme destinations.
- Expanded dynamic conversion for embedded content: video/iframe blocks now expose editable URL plus image options (poster/preview image support).
- Added form-embed support for dynamic templates via a textarea field that can render plain markup or shortcode-based forms (HubSpot, Mautic, Gravity Forms, Contact Form 7, etc.).
- Reduced false-negative script/style exclusions so imported templates keep closer visual and functional parity with the provided HTML demo.

## Development and testing

From the plugin directory:

```sh
for file in tests/*.php; do php "$file"; done
find . -name '*.php' -exec php -l {} \;
node --check assets/admin.js
node --check assets/studio.js
```

HTML conversion test scripts require PHP's **DOM extension**; this package's offline test container lacks it, so those tests are explicitly skipped in that environment. The connector tests use **mocked HTTP responses** and do not prove access to actual provider APIs.

## Contributing

File detailed issues with the relevant WordPress version, active theme, selected template, redacted logs, reproducible steps and expected vs actual results. Never publish private API keys, production credentials or private client HTML in public issues.

© Darshit Rajyaguru · GPL-2.0-or-later.
