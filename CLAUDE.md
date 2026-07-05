# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repository is

This is the workspace for an Indonesian undergraduate thesis (skripsi) project: a web-based
**Decision Support System that classifies MBG ("Makan Bergizi Gratis" / Free Nutritious Meal
Program) menus** into `Sehat` (Healthy) / `Cukup Sehat` (Fairly Healthy) / `Tidak Sehat`
(Unhealthy) using the **K-Nearest Neighbor (KNN)** algorithm, based on a menu's calories,
protein, fat, and carbohydrate values.

This directory itself is **not a git repository**.

Implementation has started: **plain/native PHP** (no framework) backed by **MySQL**, run via
Docker. The stack decision was made directly with the user — plain PHP over Laravel, MySQL over
the PRD's recommended PostgreSQL — so don't "correct" the code back toward the PRD's tech-stack
section; that section is superseded by this decision.

## Running the app

```
docker compose up -d --build     # build & start the app (PHP/Apache) and db (MySQL) containers
docker compose down              # stop
docker compose down -v           # stop and wipe the MySQL data volume (re-runs db/init.sql fresh next start)
docker compose logs -f app       # tail PHP/Apache logs
```

- App: http://localhost:8080 (port configurable via `APP_PORT` in `.env`)
- Default seeded login: `admin@nutriclass.local` / `admin123` (see `db/init.sql`)
- MySQL is exposed on `localhost:3306` (configurable via `DB_EXTERNAL_PORT`) for **DBeaver** —
  connect with the credentials in `.env` (`DB_USERNAME`/`DB_PASSWORD`/`DB_DATABASE`, or root via
  `DB_ROOT_PASSWORD`).
- `db/init.sql` is only executed by MySQL on first container creation (empty data volume). If you
  change the schema in `db/init.sql`, you must `docker compose down -v` before `up` again to see
  it take effect — it will NOT re-run against an existing volume.
- There is no test suite, linter, or build step yet.

The app is now feature-complete against the PRD's MVP scope (auth, food CRUD + CSV import, KNN
classification, history, reports, settings, user management). There are three end-user manuals,
split by concern rather than one combined file — keep edits in the matching one rather than
re-merging them:
- `MANUAL_SETUP.md` — installation (Docker and XAMPP).
- `MANUAL_APLIKASI.md` — per-page usage walkthrough + role permission table.
- `MANUAL_KODE.md` — architecture, DB schema, the KNN algorithm walkthrough, the dataset
  category-labeling rule, and a per-page technical reference. Keep this one in sync with reality
  when you change `Knn.php`, the schema, or add/remove pages — it's written for human readers
  (thesis documentation), so treat it as a second surface that can drift, not just this file.

## Code layout

- `public/` — Apache document root (only files here are web-accessible):
  - `index.php` — redirects to `dashboard.php` or `login.php` based on session.
  - `login.php` / `logout.php` — session-based auth.
  - `dashboard.php` — summary cards + bar charts (classification stats, nutrition distribution).
  - `foods.php` / `food_form.php` — Food Dataset CRUD (search, paginate, add/edit/delete) and
    CSV bulk import (`Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category`).
  - `food_search.php` — JSON endpoint (`?q=...`, auth required) used by the Classify page's
    live ingredient autocomplete. Returns up to 12 `foods` rows matching the query.
  - `classify.php` + `assets/classify.js` — the menu builder: the user searches and adds
    individual **ingredients** one at a time (not a single whole-menu entry). Each added
    ingredient gets an editable gram quantity; nutrition is scaled from the ingredient's
    `serving_grams` reference and summed live client-side for display. On submit, the server
    **recomputes the totals itself** from the posted `items[i][food_id]`/`items[i][grams]` pairs
    (never trusts client-side sums), builds a combined menu name (e.g. `"Ikan Lele goreng (200g)
    + Nasi (150g)"`), runs `Knn::classify()` on the summed totals, and persists a row to
    `classifications`.
    - `classify.js` note: row re-rendering is split into a structural `renderRows()` (called only
      on add/remove) and a lightweight `updateComputedForRow()` (called on every grams keystroke).
      Don't collapse these back into one full re-render on `input` — that was a real bug (typing
      in the grams field destroyed and recreated the focused `<input>` on every keystroke,
      corrupting whatever the user was typing mid-edit). Caught via an interactive Puppeteer test,
      not by reading the code — prefer that kind of test over curl for anything JS-driven here.
  - `history.php` / `classification_view.php` — classification history list (date filter,
    delete with owner/admin check) and a detail view that recomputes the neighbor table on the
    fly from the stored inputs + k_value.
  - `reports.php` — date-range report (monthly/yearly/custom, or a single `?id=` record) with
    CSV and PDF (Dompdf) export.
  - `settings.php` / `users.php` — admin-only (`require_admin()`): edit `k_value`, and user CRUD.
  - `assets/style.css` — the one shared stylesheet for all pages. Brand accent is **fuchsia**
    (`--accent`/`--accent-light`/`--accent-dark` custom properties); category badges
    (`badge-healthy`/`badge-fairly`/`badge-unhealthy`) intentionally stay semantic
    green/amber/red, independent of the accent, since they encode health-status data.
  - `assets/images/logo.png` — the app's logo, rendered as a circle (`border-radius:50%`) in the
    nav bar and login page. This is the **real official emblem of Badan Gizi Nasional** (the
    Indonesian government body that actually runs the MBG program) — the user placed it
    deliberately, it is not a generic placeholder. Don't regenerate or replace it.
- `src/config/database.php` — `get_db_connection()` returns a shared PDO instance, configured via
  the `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` env vars injected by
  docker-compose (see `.env`).
- `src/includes/auth.php` — `current_user()`, `require_login()`, `require_admin()` (403s
  non-admins — used by `settings.php`/`users.php`).
- `src/includes/layout.php` — `render_header()`/`render_footer()` (shared nav chrome),
  `category_badge()`, and session-flash helpers (`set_flash()`/`render_flash()`).
- `src/includes/constants.php` — `FOOD_CATEGORIES` (`Healthy`/`Fairly Healthy`/`Unhealthy`), the
  single source of truth for valid categories used by forms, CSV import, and the DB enum.
- `src/services/Knn.php` — the classification engine: min-max normalizes `foods` + the input
  row together (so out-of-range inputs don't break scaling), computes Euclidean distance, sorts,
  takes the top `k`, and majority-votes (ties break toward the nearest neighbor's category).
- `src/services/ReportRange.php` — resolves `period=monthly|yearly|custom` query params into a
  `{label, from, to}` date range for `reports.php`.
- `docker/php/` — the app container's `Dockerfile` (php:8.2-apache + pdo_mysql + mbstring +
  Composer binary) and an Apache vhost conf pointing `DocumentRoot` at `public/`.
- `composer.json` / `vendor/` — only dependency is `dompdf/dompdf` (PDF export in `reports.php`).
  `vendor/` is populated via `docker compose exec app composer install` — it lives on the host
  through the bind mount, so it survives `docker compose down -v` (only the DB volume is wiped).
- `db/init.sql` — schema (`users`, `foods`, `classifications`, `settings` per the PRD's section 7,
  `foods` additionally carrying a `serving_grams` column — see below) plus seed data (default
  settings row, default admin user). Treat this as the source of truth for schema changes — edit
  it directly rather than hand-editing the DB, since a fresh `docker compose down -v && up` should
  always reproduce the full schema. (If you ever `ALTER TABLE` on a live container instead, mirror
  the same change into `init.sql` immediately, or a fresh install will silently regress.)
- `db/seed_foods.csv` — **1346 individual ingredients** (foods/drinks/fruits/etc., per-100g basis:
  `Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category`), not whole combo
  meals. This replaced an earlier version of this file that held 1467 pre-combined thesis menu
  rows (e.g. `"Nasi 150g + Tempe 100g + Kangkung"`) — that model was abandoned because it couldn't
  support picking individual ingredients (the user's actual requirement; see `classify.php`
  above). The current data comes from a since-deleted third-party repo
  (`github.com/ayu09876/nutrition-recommendation`, per-100g Indonesian food composition data) —
  it was re-cloned specifically to rebuild this file, then the clone was discarded again; only
  `seed_foods.csv` is meant to persist.
  - **Category labeling methodology**: the source data has no health-category column, so each
    row's `Category` was assigned programmatically via a nutrient-profiling rule (fat-energy
    ratio + caloric density + protein content), *not* hand-labeled or sourced from the thesis.
    Rule: `fat_ratio = (fat_g * 9) / calories`; **Unhealthy** if `fat_ratio > 0.45` or
    `calories > 400`; **Healthy** if (`calories <= 150` and `fat_g <= 3`) or (`protein_g >= 15`
    and `fat_ratio <= 0.30`); otherwise **Fairly Healthy**. This is a reasonable heuristic, not a
    validated clinical standard — if the thesis needs a specific citable methodology (e.g. a
    named nutrient-profiling model), the thresholds here should be revisited and the rationale
    written up accordingly rather than assumed.
  - Load it via the Food Dataset page's CSV import, not by hand — that's also how it was
    originally seeded (and how you'd reseed after a schema change requiring `TRUNCATE TABLE foods`).

## Directory contents

- `test.prd` — the Product Requirements Document for the planned app ("NutriClass"). This is
  the primary spec: functional requirements, DB schema (`users`, `foods`, `classifications`,
  `settings`), API endpoints, page list, and the KNN processing pipeline (Min-Max normalize →
  Euclidean distance → sort → pick K neighbors → majority vote). Read this before implementing
  any feature — it's the source of truth for scope.
  - PRD's recommended stack: ASP.NET Core 9 backend, Next.js + Tailwind CSS frontend, PostgreSQL
    DB. **Not what was built** — see "Running the app" below for the actual stack in use.
- `HANIDA LUTFIA (...).docx` — the underlying thesis document (BAB I–III: introduction,
  literature review, methodology) that the PRD was derived from. Treat as background/reference
  for the research methodology, not as something to edit.

Two cloned third-party dataset git repos briefly lived under this directory
(`Dataset_Program-Makan-Bergizi-Gratis/` and `dataset/nutrition-recommendation/`) and were
deleted — neither exists on disk, and don't re-clone them as folders in this project again.
`Dataset_Program-Makan-Bergizi-Gratis/`'s raw thesis combo-menu data is obsolete (see
`db/seed_foods.csv` above — the whole data model moved to per-ingredient). The
`nutrition-recommendation` repo's `nutrition.csv` *is* still relevant — it's the origin of the
current `db/seed_foods.csv` — but only that converted, category-labeled CSV needs to persist;
don't re-clone the repo itself into the project again if you need to regenerate it, just note the
source URL above.

## Working in this repo

- Still no test suite or linter — verify changes by curling the affected page(s) with an
  authenticated session cookie, not just by eyeballing the PHP. For anything involving
  `classify.js` (or future client-side JS), curl isn't enough — it only sees server-rendered HTML,
  not JS behavior. Drive it with `puppeteer-core` pointed at the existing Chrome install
  (`C:\Program Files\Google\Chrome\Application\chrome.exe`, no bundled Chromium download needed)
  to actually type/click/submit and catch real interaction bugs.
- PHP sessions live in the container's memory/tmpfs, not the bind-mounted host dir — recreating
  the `app` container (`docker compose up --build`, `down`/`up`) invalidates all logged-in
  sessions, so re-login after any container recreation.
