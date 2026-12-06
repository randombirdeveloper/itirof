<div align="center">
  <h1>itirof</h1>
  <p>
    <strong>Modular anonymous campus confessions, story stage, polls, matchmaking, and multi-campus community platform.</strong><br />
    <sub>Domain-agnostic PHP 8.4+ micro-kernel, 22 pluggable extensions, multi-provider AI moderation, and strict Twig/CSP theming.</sub>
  </p>

  <br />

  <p align="center">
    <a href="#technology-stack"><img src="https://img.shields.io/badge/PHP_8.4%2B-0F172A?style=for-the-badge&logo=php&logoColor=818CF8" alt="PHP 8.4+" height="24" /></a>&nbsp;<a href="#technology-stack"><img src="https://img.shields.io/badge/MariaDB_%2B_Redis-0F172A?style=for-the-badge&logo=redis&logoColor=F87171" alt="MariaDB and Redis" height="24" /></a>&nbsp;<a href="#quick-start"><img src="https://img.shields.io/badge/Docker_Ready-0F172A?style=for-the-badge&logo=docker&logoColor=38BDF8" alt="Docker Ready" height="24" /></a>&nbsp;<a href="#developer-tooling-and-automation"><img src="https://img.shields.io/badge/PHPStan_Max-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMzREMzk5IiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cGF0aCBkPSJNMTIgMjJzOC00IDgtMTBWNWwtOC0zLTggM3Y3YzAgNiA4IDEwIDggMTB6Ii8%2BPHBhdGggZD0ibTkgMTIgMiAyIDQtNCIvPjwvc3ZnPg%3D%3D" alt="PHPStan Level Max" height="24" /></a>&nbsp;<a href="#developer-tooling-and-automation"><img src="https://img.shields.io/badge/233_Tests_Passing-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMkRENEJGIiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cG9seWxpbmUgcG9pbnRzPSIyMCA2IDkgMTcgNCAxMiIvPjwvc3ZnPg%3D%3D" alt="233 Tests Passing" height="24" /></a>&nbsp;<a href="#license"><img src="https://img.shields.io/badge/MIT_License-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjQTc4QkZBIiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cGF0aCBkPSJNMjEgOGEyIDIgMCAwIDAtMS0xLjczbC03LTRhMiAyIDAgMCAwLTIgMGwtNyA0QTIgMiAwIDAgMCAzIDh2OGEyIDIgMCAwIDAgMSAxLjczbDcgNGEyIDIgMCAwIDAgMiAwbDctNEEyIDIgMCAwIDAgMjEgMTZaIi8%2BPHBhdGggZD0ibTMuMyA3IDguNyA1IDguNy01TTEyIDIyVjEyIi8%2BPC9zdmc%2B" alt="MIT License" height="24" /></a>
  </p>

  <br />

  <p>
    <sub>
      <a href="#overview">Overview</a> &nbsp;·&nbsp;
      <a href="#visual-showcase">Showcase</a> &nbsp;·&nbsp;
      <a href="#modular-extensions">Extensions</a> &nbsp;·&nbsp;
      <a href="#key-platform-features">Features</a> &nbsp;·&nbsp;
      <a href="#quick-start">Quick Start</a> &nbsp;·&nbsp;
      <a href="#developer-tooling-and-automation">Tooling</a> &nbsp;·&nbsp;
      <a href="#documentation">Docs</a> &nbsp;·&nbsp;
      <a href="#license">License</a>
    </sub>
  </p>
</div>

<br />

<p align="center">
  <img src="docs/screenshots/home-preview.png" alt="itirof Community Feed and Interactive Story Stage" width="96%" />
</p>

---

## Overview

**itirof** (`v2.4.9`) is a modern anonymous community and campus social platform designed for universities and localized networks. Beyond standard confession streams, it integrates **multi-provider AI moderation**, an **interactive story stage**, **campus polls**, a **matchmaking (ship) board**, **visual PageBuilder**, and a **multi-campus franchise architecture**:

- **Pure Core Isolation:** The core framework (`app/`) is domain-agnostic; all features live inside independent pluggable extensions (`extensions/`), and presentation is decoupled into strict CSP Twig themes (`themes/`).
- **Safe &amp; Layered Anonymity:** Encourages open expression while preventing harassment through multi-provider AI screening (Gemini, Claude, OpenAI, DeepSeek, Groq), profanity masking, and transparent appeal workflows.
- **High Concurrency &amp; Multi-Campus Scale:** Redis caching and rate limiting, PSR-15 middleware pipeline, asynchronous job queues, cron scheduler, and subdomain-isolated university portals (`*.localhost`) from a single deployment.

---

## Visual Showcase

<p align="center">
  <a href="docs/screenshots/admin-preview.png"><img src="docs/screenshots/admin-preview.png" alt="Administration Control Center and Metric Dashboard" width="92%" /></a><br />
  <strong>Administration Control Center &amp; Metric Dashboard</strong>
</p>

---

## Modular Extensions

The platform ships with **22 pluggable domain and infrastructure extensions**:

| Extension | Capabilities |
| :--- | :--- |
| **`confession`** | Anonymous or member confessions, category filters, emotion reactions, and threaded comments |
| **`aimoderation`** | Multi-provider spam, toxicity, and hate-speech screening (Gemini, Claude, OpenAI, DeepSeek, Groq) |
| **`wordfilter`** | Keyword profanity filtering, asterisk masking, and quarantine queue routing |
| **`poll`** | Campus pulse polls, opinion surveys, and inline confession voting |
| **`ship`** | Campus matchmaking board with real-time compatibility voting and commentary |
| **`versus`** | Interactive Campus Duel ("A vs B") voting battles (`vs_duels`, `vs_votes`) |
| **`askbox`** | Daily Campus AskBox (`ab_questions`, `ab_answers`) for anonymous community Q&amp;A |
| **`campusboard`** | Campus Board (`cb_listings`, `cb_responses`) for Lost &amp; Found, Roommates, and Course Notes |
| **`gamification`** | Anonymous karma, badges, streaks (`gm_badges`, `gm_profiles`), and campus leaderboards |
| **`socialstudio`** | 9:16 Story (`1080×1920`) and 1:1 Post (`1080×1080`) SVG/WebP social card generator |
| **`pagebuilder`** | Drag-and-drop layout composer for landing pages, sidebars, and slot placements |
| **`franchise`** | Multi-campus franchise network with isolated subdomains (`*.localhost`) and per-campus admins |
| **`auth`** | Membership portal, encrypted credentials, session security, and registration toggles |
| **`two-factor`** | RFC 6238 TOTP 2FA with Sodium-encrypted secrets, replay protection, and Argon2id recovery codes |
| **`announcement`** | Campus alerts, activity calendars, urgent broadcasts, and administrative notices |
| **`report`** | Community flagging workflow, moderation queues, and GDPR/privacy content appeals |
| **`media`** | Centralized media library with EXIF/GPS stripping and background image variants |
| **`notification`** | In-app notification center with ETag-aware unread polling, mute rules, and broadcasts |
| **`backup`** | Sodium-encrypted ORM NDJSON + manifest `ZipArchive` snapshots and scheduled retention pruning |
| **`seo`** | Dynamic XML sitemaps, `robots.txt`, route meta overrides, redirects, and OpenGraph/Twitter Cards |
| **`performance`** | Full-page micro-caching with CSRF/CSP nonce restoration, Speculation Rules, and Core Web Vitals RUM |
| **`feed`** | RSS 2.0 &amp; JSON Feed 1.1 syndication paired with automated `1200×630` vector SVG/WebP social cards |

---

## Key Platform Features

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>Community &amp; Interactive Engagement</h3>
      <ul>
        <li>Anonymous or verified confessions with categories, hashtags, emotion reactions, and threaded discussions</li>
        <li>Top-of-feed interactive <strong>Story Stage</strong> carousel for trending campus stories</li>
        <li>Inline &amp; sidebar <strong>Campus Polls</strong>, <strong>Ship Board</strong> matchmaking, <strong>AskBox</strong>, and <strong>Versus Duels</strong></li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>AI Moderation, 2FA &amp; Compliance</h3>
      <ul>
        <li>Pre-publication moderation pipeline supporting Gemini, Claude, OpenAI, DeepSeek, and Groq</li>
        <li>Real-time profanity masking, quarantine queues, and one-click community flagging</li>
        <li>Transparent privacy appeal tracking, RBAC authorization, and strict CSP with zero inline scripts</li>
      </ul>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <h3>4-Tab Theme Customizer &amp; PageBuilder</h3>
      <ul>
        <li>4 surface modes (Light, Dark, Midnight, Ocean) × 5 accent colors (Crimson, Blue, Emerald, Cyan, Amber)</li>
        <li>Dynamic typography switching (<code>Outfit</code> or <code>Caveat</code>) and flexible 1/2/3-column layouts</li>
        <li>Visual drag-and-drop PageBuilder for sidebars, slots, and widgets without editing templates</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>Multi-Campus Franchise &amp; Bilingual UI</h3>
      <ul>
        <li>Run isolated university or faculty portals under dedicated subdomains from one codebase</li>
        <li>Dedicated confession streams, moderators, and settings per campus</li>
        <li>Native <strong>English (`en`)</strong> and <strong>Turkish (`tr`)</strong> localization with 100% key parity</li>
      </ul>
    </td>
  </tr>
</table>

---

## Technology Stack

- **Runtime &amp; Web:** PHP 8.4+ / 8.5 (CLI &amp; PHP-FPM) · Nginx 1.27+ · Twig 3.14+ / 3.30+ (strict CSP)
- **Data &amp; Cache:** MariaDB 11.4+ · Redis 7.4+ (caching, sessions, distributed rate limiting, queues)
- **Quality Gates:** PHPUnit 12.5 (**233 tests, 917k+ assertions**) · PHPStan **Level Max** (0 errors) · PER-CS 2.0

---

## Quick Start

```bash
git clone https://github.com/randombirdeveloper/itirof.git
cd itirof
cp .env.example .env
docker compose up -d --build
```

### Default Endpoints

| Destination | English Route | Turkish Route |
| :--- | :--- | :--- |
| **Install Wizard** | `http://localhost:8081/en/install` | `http://localhost:8081/tr/kurulum` |
| **Home / Feed** | `http://localhost:8081/en/confessions` | `http://localhost:8081/tr/itiraflar` |
| **Submit Confession** | `http://localhost:8081/en/submit-confession` | `http://localhost:8081/tr/itiraf-yaz` |
| **Ship Board** | `http://localhost:8081/en/ship` | `http://localhost:8081/tr/ship` |
| **Appeals &amp; Privacy** | `http://localhost:8081/en/content-appeal` | `http://localhost:8081/tr/itiraz-basvurusu` |
| **Admin Sign-In** | `http://localhost:8081/en/admin/sign-in` | `http://localhost:8081/tr/yonetim/oturum-ac` |
| **Admin Dashboard** | `http://localhost:8081/en/admin` | `http://localhost:8081/tr/yonetim` |

> [!TIP]
> **Default local dev admin credentials:** Username `admin` (or `admin@example.com`) · Password `admin` — change immediately in non-local environments.

---

## Developer Tooling and Automation

```bash
composer run test            # Execute PHPUnit test suite (233 tests, 917k+ assertions)
composer run analyse         # Run PHPStan static analysis (Level Max)
composer run style           # Check PER-CS 2.0 coding style compliance
composer run style:fix       # Auto-fix coding style violations
php bin/console queue:work   # Process async queues (default, moderation, notifications, media, backup)
php bin/console schedule:run # Execute due cron-scheduled tasks
php bin/console optimize     # Pre-compile realpath, SRI, i18n, component, Twig, and route caches
```

<details>
  <summary><strong>Directory Structure</strong></summary>

```text
├── app/                     # Micro-kernel, PSR-7/15 HTTP, ORM, RBAC, Twig adapter, Queue & Scheduler
├── config/                  # Modular configuration files
├── database/                # Schema definitions, migrations, and seeders
├── docs/                    # Architecture, security, extensions, PageBuilder, multisite & Docker guides
├── extensions/              # 22 pluggable domain & platform extensions
├── public/                  # Document root (index.php, compiled assets, static files)
├── resources/               # EN/TR language dictionaries and views
├── storage/                 # Cache, logs, and uploads
├── tests/                   # PHPUnit test suites
└── themes/                  # default, admin-default, and admin-ocean Twig themes
```

</details>

---

## Documentation

| Document | Scope |
| :--- | :--- |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Layered MVC architecture, core isolation, and HTTP request lifecycle |
| [`docs/SECURITY.md`](docs/SECURITY.md) | CSP headers, RBAC, session security, and moderation audit trails |
| [`docs/EXTENSIONS.md`](docs/EXTENSIONS.md) | Extension, theme, and hook development handbook |
| [`docs/PAGEBUILDER.md`](docs/PAGEBUILDER.md) | Drag-and-drop slot architecture and UI component library |
| [`docs/MULTISITE.md`](docs/MULTISITE.md) | Multi-campus franchise isolation and subdomain routing |
| [`docs/DOCKER.md`](docs/DOCKER.md) | Container orchestration, tuning, and production deployment |
| [`CHANGELOG.md`](CHANGELOG.md) | Release notes and migration history |

---

## License

Released under the [MIT License](LICENSE).
