# Sably

An online CV library built as a WordPress theme: candidates write their CV section by section and export it as a PDF, recruiters browse every published CV and download it.

![Recruiter view of a candidate's CV](docs/screenshots/cv-detail.webp)

> School project (NFactory, February 2021), team of 5, two weeks — my role: front-end (header and footer, recruiter area styling, CV section of the profile page, 404/403 and legal pages).

## Features

- Candidates sign up, confirm their e-mail address with a single-use link, then log in (a new link can be requested from the login page).
- A candidate profile to edit personal details and build a CV: experiences, education, skills, hobbies and awards.
- One-click PDF preview or download of the CV (FPDF).
- A recruiter area listing every published CV, with a detail page and the same PDF export.
- Changing the e-mail address requires confirming the new one; forgotten password by e-mail, contact form saved to the database and listed in the WordPress admin.
- Pages, database tables and roles are created automatically when the theme is activated.

| Home | CV list (recruiter) | Candidate dashboard |
|---|---|---|
| ![Home](docs/screenshots/home.webp) | ![CV list](docs/screenshots/cv-list.webp) | ![Candidate dashboard](docs/screenshots/candidate-dashboard.webp) |

## Tech stack

**PHP 8.4 · WordPress 7.1 (custom theme based on _s) · MariaDB 12.3 · jQuery · FPDF · Docker**

## Run it locally

```sh
docker compose up -d
docker compose run --rm cli /tools/setup.sh   # installs WordPress, activates the theme, loads demo data
```

Open http://localhost:4290. Demo accounts (password `demo-password`): candidate `candidat@example.com`, recruiter `recruteur@example.com`. WordPress admin: `admin` / `admin-password`. Running `setup.sh` again resets the demo data.

## How it works

- The theme is the whole application: each screen is a page template (`template-*.php`) that handles its own form posts.
- On activation (`after_switch_theme`, and again in the admin when the schema version changes) `inc/setup.php` creates the roles, the CV tables with `dbDelta` and the pages with their slugs, sets the front page and "Post name" permalinks. It is idempotent and renames the unprefixed `sbl_*` tables of older installs to `{prefix}sbl_*`.
- CV data lives in custom tables (`{prefix}sbl_cv` plus one table per section); every query goes through `$wpdb->prepare` or `$wpdb->insert/update`, and all output is escaped.
- `inc/auth.php` issues validation and reset tokens (64 hex characters from `random_bytes`, stored as SHA-256 hashes with an expiry, deleted once used) and blocks the login of unvalidated accounts through the `authenticate` filter. Validation links last 24 h and reset links 30 minutes: the original 3 minutes was shorter than common e-mail delays.
- Forms carry WordPress nonces; recruiters and candidates only reach their own area.

<details><summary>Project structure</summary>

```
compose.yaml                  local stack: WordPress (php8.4-apache), MariaDB 12.3, WP-CLI
tools/setup.sh                install WordPress, activate the theme, seed
tools/seed.php                demo recruiter and 8 candidates with full CVs
docs/screenshots/             README images
wp-content/themes/sably/
  functions.php               loads inc/*
  inc/setup.php               activation: roles, tables (dbDelta + migration), pages
  inc/auth.php                tokens, validation/reset e-mails, login check
  inc/func.php                validation helpers, CV queries, PDF export
  inc/class-sably-cv-pdf.php  CV PDF layout (FPDF subclass)
  inc/function-mail.php       sably_mail() (wp_mail, optional SMTP)
  inc/main.php                theme setup, assets, admin "Contact" page, access helpers
  template-*.php              one template per page (home, login, signin, profile, recruiter, ...)
  assets/                     CSS (polish.css = 2026 clean-up), JS, images
```
</details>

<details><summary>Configuration</summary>

`compose.yaml` reads these variables (copy `.env.example` to `.env` to change them):

| Variable | Default | Purpose |
|---|---|---|
| `SABLY_PORT` | `4290` | Local HTTP port |
| `SABLY_URL` | `http://localhost:4290` | Site URL used by `setup.sh` |
| `DB_NAME` / `DB_USER` / `DB_PASSWORD` | `wordpress` | MariaDB database and account |
| `WP_DEBUG` | `0` | `1` shows PHP notices and writes every e-mail (with its links) to the container log |

To send real e-mails, define an SMTP account in `wp-config.php` (never commit it):
`SABLY_SMTP_HOST`, `SABLY_SMTP_PORT`, `SABLY_SMTP_SECURE`, `SABLY_SMTP_USER`, `SABLY_SMTP_PASS`.
Without it, `wp_mail()` uses the server's default mailer. Recruiter accounts are created in the WordPress admin with the *Recruteur* role.
</details>

## Team & credits

- Lucas Bellier ([ImJustLucas](https://github.com/ImJustLucas)): login system, CV builder, PDF export, tab system.
- Safia Medjahed: responsive layout, modals, contact and about pages.
- Kais Amirouche ([KA3SS](https://github.com/KA3SS)): early CSS, home page video.
- A teammate whose commits are recorded as `unknown` (38 commits, mostly on the login, sign-up, e-mail validation and password reset templates).
- Younes Bessa ([YounesBessa](https://github.com/YounesBessa)): front-end, about 30 of 248 commits (see role above).

Original team repository: [Kais-Amirouche/sably](https://github.com/Kais-Amirouche/sably). This fork was cleaned up in 2026 (security fixes, automatic setup, Docker, UI polish).
Built on the [_s (Underscores)](https://underscores.me/) starter theme; PDFs with [FPDF](http://www.fpdf.org/).
