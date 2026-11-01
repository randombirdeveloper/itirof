# 🎓 itirof — Campus Confessions & Community Platform

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B%20%7C%208.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Version](https://img.shields.io/badge/Version-v2.4.9-blue.svg)](CHANGELOG.md)
[![Architecture](https://img.shields.io/badge/Architecture-Modular%20Extensions%20%2F%20Hexagonal-blue)](docs/ARCHITECTURE.md)
[![Quality Gate](https://img.shields.io/badge/PHPStan-Level%20Max%20(0%20errors)-brightgreen)](phpstan.neon)
[![Test Suite](https://img.shields.io/badge/Tests-233%20Passed%20(917k%2B%20assertions)-success)](tests/)
[![Docker Ready](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)](docker-compose.yml)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![i18n](https://img.shields.io/badge/i18n-EN%20%7C%20TR-orange)](resources/lang/)
[![Franchise](https://img.shields.io/badge/Network-Multi--Campus%20(Franchise)-purple.svg)](docs/MULTISITE.md)

Next-generation anonymous community and social interaction platform built for universities, campuses, and localized networks — empowering students to express themselves freely with smart AI moderation, interactive story feeds, campus polls, and matchmaking boards.

---

## 🌟 Executive Overview

**itirof** is a modern digital hub where students and community members can share memories, unfiltered thoughts, and personal stories without identity anxiety.

Going beyond traditional confession boards, the platform provides a rich social ecosystem powered by **intelligent AI moderation**, an **interactive story stage**, **campus polls**, an **affinity matchmaking (ship) board**, and a **multi-campus franchise architecture**:
- **Pure Core Isolation**: The core framework (`app/`) is completely domain-agnostic; all business logic is encapsulated in modular extensions (`extensions/`), and presentation is decoupled into Twig themes (`themes/`).
- **Safe & Layered Anonymity**: Provides privacy and freedom of expression while eliminating cyberbullying and hate speech through multi-provider AI moderation (Gemini, Claude, OpenAI, DeepSeek, Groq) and automatic profanity masking.
- **High Concurrency & Resilience**: Redis-backed caching and session storage, PSR-15 layered middleware pipeline, drag-and-drop PageBuilder, and a native multi-campus franchise network capable of running hundreds of independent university portals on a single deployment.

---

## 📸 Visual Showcase

### Community Discussion Feed & Interactive Story Stage
![Community Feed & Story Stage Preview](docs/screenshots/home-preview.png)

### Administration Control Center & Metric Dashboard
![Admin Dashboard & Control Center Preview](docs/screenshots/admin-preview.png)

---

## 🏛️ System Architecture & Modular Extensions

The platform is designed around a domain-agnostic micro-kernel extended by independent, pluggable extensions:

| Extension | Responsibility & Capabilities |
| :--- | :--- |
| **`extensions/confession`** | Anonymous or authenticated confession submissions, category filters, emotion reactions, and threaded comments. |
| **`extensions/aimoderation`** | Multi-provider automated spam, toxicity, and hate speech screening (Gemini, Claude, OpenAI, DeepSeek, Groq). |
| **`extensions/wordfilter`** | Keyword-based profanity filtering, asterisk masking, and automated quarantine queue routing. |
| **`extensions/poll`** | Campus pulse polls, topic-based opinion surveys, and inline confession voting integrations. |
| **`extensions/ship`** | Campus matchmaking board featuring real-time community compatibility voting and commentary. |
| **`extensions/pagebuilder`** | Code-free drag-and-drop layout composer for landing pages, sidebars, and custom slot placements. |
| **`extensions/franchise`** | Multi-campus franchise architecture enabling isolated subdomains (`*.localhost`) and per-campus administration. |
| **`extensions/auth`** | Membership portal, encrypted credential management, session security, and admin-gated registration toggles. |
| **`extensions/announcement`** | Campus alerts, activity calendars, urgent system broadcasts, and administrative notices. |
| **`extensions/report`** | Community reporting workflow, moderation review queues, and transparent content appeal tracking. |
| **`extensions/media`** | Centralized media library with EXIF/GPS metadata stripping, background variant generation, and PageBuilder options source. |
| **`extensions/notification`** | In-app notification center with ETag-aware unread polling, user mute preferences, and admin system broadcasts. |
| **`extensions/two-factor`** | RFC 6238 TOTP two-factor authentication with Sodium-encrypted secrets at rest, replay protection, and Argon2id recovery codes. |
| **`extensions/backup`** | Sodium-encrypted ORM NDJSON + manifest `ZipArchive` snapshots, cron-scheduled backups, and retention pruning. |
| **`extensions/seo`** | Dynamic XML sitemaps, robots.txt management, route-level meta overrides, 301/302 redirects, and OpenGraph/Twitter Card metadata. |
| **`extensions/performance`** | Full-page micro-caching with CSRF/CSP nonce placeholder restoration, Chromium Speculation Rules prerendering, and Core Web Vitals RUM telemetry. |
| **`extensions/feed`** | Syndication engine for RSS 2.0 and JSON Feed 1.1 feeds, paired with automated 1200x630 vector SVG & WebP social card generation. |
| **`extensions/askbox`** | Daily Campus AskBox (`ab_questions`, `ab_answers`) for anonymous community Q&A streams. |
| **`extensions/gamification`** | Anonymous Karma, Badges & Streak engine (`gm_badges`, `gm_profiles`) and campus leaderboards. |
| **`extensions/campusboard`** | Campus Board (`cb_listings`, `cb_responses`) for Lost & Found, Roommate calls, and Course Notes. |
| **`extensions/socialstudio`** | 9:16 Story (`1080x1920`) and 1:1 Post (`1080x1080`) SVG/WebP social card generator (`ss_templates`, `ss_exports`). |
| **`extensions/versus`** | Campus Duel ("A vs B") interactive voting module (`vs_duels`, `vs_votes`). |

---

## ✨ Key Platform Features

### 🗣️ Anonymous Confessions & Community Stream
- **Freedom of Expression**: Users can submit confessions completely anonymously or optionally with verified member accounts.
- **Categories & Hashtags**: Organized thematic streams including romance, coursework, dorm life, campus rumors, and exams.
- **Emotion Reactions & Comments**: Instant emotional feedback (like, surprise, love, sad) with healthy threaded discussions.
- **Trending & Highlights**: Automated algorithms surfacing the most engaging campus stories to the top of the feed.

### ⚡ Interactive Story Stage
- Dynamic story carousel positioned at the top of the page inspired by modern social media apps.
- Allows students to swipe through the day's most talked-about confessions in a fast, visual format.

### 📊 Campus Polls & Pulse Voting
- Regular surveys and opinion polls driving student engagement on hot campus topics.
- Inline poll questions embedded directly inside confessions, with instant sidebar voting.

### 💘 Campus Matchmaking (Ship Board)
- Dedicated interactive area for pairing and celebrating popular campus duos and friendships.
- Live community compatibility scoring with voting percentages and friendly commentary.

### 🤖 Intelligent AI Moderation & Security Shield
- **Multi-AI Provider Pipeline**: Automatic pre-publication inspection supporting Gemini, Claude, OpenAI, DeepSeek, and Groq.
- **Profanity & Abuse Protection**: Real-time filtering that masks offensive words and holds suspect content for review.
- **Community Flagging**: One-click user reporting that dispatches flagged entries directly to the moderation queue.
- **GDPR / Privacy Appeal Workflow**: Transparent appeal tracking portal for content removal requests and compliance.

### 🎨 4-Tab Appearance & Theme Customizer
- **4 Surface Modes**: Light, Dark, Midnight, and Ocean.
- **5 Accent Colors**: Crimson, Blue, Emerald, Cyan, and Amber.
- **Typography Engine**: Modern dynamic font (`Outfit`) or organic handwriting style (`Caveat`).
- **Flexible Navigation**: Top header bar or collapsible left sidebar; single, double, or triple-column content flows.

### 🏛️ Multi-Campus Franchise Network
- Host multiple university or faculty portals from a single unified installation using dedicated subdomains (`*.localhost`).
- Full data isolation: each campus maintains its own confession stream, moderation team, and student community.

### 🛠️ Visual PageBuilder & Administration
- Reorder and toggle layout blocks, sidebars, and dynamic widgets visually without modifying templates.
- Comprehensive administrative control over users, role permissions, broadcast announcements, and audit logs.

### 🌍 Bilingual Engine (EN / TR)
- Native bilingual support with 100% translation key parity across English and Turkish locales.

---

## 📋 Technology Stack & Prerequisites

- **Language Runtime**: PHP 8.4+ or PHP 8.5 (CLI & PHP-FPM)
- **Primary Database**: MariaDB 11.4+ (MySQL-compatible relational database)
- **Cache & Session Store**: Redis 7.4+ (Caching, session persistence, distributed rate limiting)
- **Web Server**: Nginx 1.27+ (Reverse Proxy & HTTP/2)
- **Template Engine**: Twig 3.14+ / 3.30+ (Strict CSP, zero inline scripts/styles)
- **Quality Gates**: PHPUnit 12.5 (223 tests, 894k+ assertions), PHPStan Level Max (Level 8)

---

## 🚀 Quick Start

### 1. Clone Repository & Setup Environment

```bash
git clone https://github.com/randombirdeveloper/itirof.git
cd itirof
cp .env.example .env
```

### 2. Start Docker Containers

```bash
docker compose up -d --build
```

### 3. Access Application Endpoints

Once containers are healthy, open your browser to the following URLs:

| Destination | English Route | Turkish Route | Description |
| :--- | :--- | :--- | :--- |
| **Install Wizard** | [http://localhost:8081/en/install](http://localhost:8081/en/install) | [http://localhost:8081/tr/kurulum](http://localhost:8081/tr/kurulum) | 5-step Default-Theme setup wizard (env, theme customizer, admin, plugins, entity tables & seeding) |
| **Home / Feed** | [http://localhost:8081/en/confessions](http://localhost:8081/en/confessions) | [http://localhost:8081/tr/itiraflar](http://localhost:8081/tr/itiraflar) | Campus homepage, story stage, and confession stream |
| **Submit Post** | [http://localhost:8081/en/submit-confession](http://localhost:8081/en/submit-confession) | [http://localhost:8081/tr/itiraf-yaz](http://localhost:8081/tr/itiraf-yaz) | New confession creation with category selection |
| **Ship Board** | [http://localhost:8081/en/ship](http://localhost:8081/en/ship) | [http://localhost:8081/tr/ship](http://localhost:8081/tr/ship) | Campus matchmaking and compatibility voting |
| **Appeals & Privacy** | [http://localhost:8081/en/content-appeal](http://localhost:8081/en/content-appeal) | [http://localhost:8081/tr/itiraz-basvurusu](http://localhost:8081/tr/itiraz-basvurusu) | Content removal requests and appeal tracking |
| **Admin Login** | [http://localhost:8081/en/admin/sign-in](http://localhost:8081/en/admin/sign-in) | [http://localhost:8081/tr/yonetim/oturum-ac](http://localhost:8081/tr/yonetim/oturum-ac) | Secure administrative authentication wall |
| **Admin Dashboard** | [http://localhost:8081/en/admin](http://localhost:8081/en/admin) | [http://localhost:8081/tr/yonetim](http://localhost:8081/tr/yonetim) | System metrics, extension toggles, and settings |
| **Site Settings** | [http://localhost:8081/en/admin/settings](http://localhost:8081/en/admin/settings) | [http://localhost:8081/tr/yonetim/ayarlar](http://localhost:8081/tr/yonetim/ayarlar) | System branding, logo text, theme preferences, multi-language toggles, and demo mode safeguard |

> **🔐 Default Administrator Credentials:**
> - **Username**: `admin` (or `admin@example.com`)
> - **Password**: `admin`

---

## 🛠️ Developer Tooling & Automation

Standard developer commands for quality assurance, static analysis, and code styling:

```bash
composer run test          # Execute PHPUnit test suite (156 tests, 681k+ assertions)
composer run analyse       # Run PHPStan static analysis (Level Max)
composer run style         # Check coding style compliance (PER-CS2.0)
composer run style:fix     # Automatically fix coding style violations
php bin/console queue:work # Process queued jobs across default/moderation/notifications/media/backup
php bin/console schedule:run # Execute due cron-scheduled platform and extension tasks
php bin/console optimize   # Pre-compile realpath, SRI digest, i18n, component manifest, Twig, and route caches
```

---

## 📁 Directory Structure

```text
├── app/
│   ├── Kernel/            # Service container, provider registration, bootstrap
│   ├── Http/              # PSR-7 / PSR-15 router, middleware pipeline, responders
│   ├── Controllers/       # Core and administrative HTTP controllers
│   ├── Database/          # Fluent ORM, QueryBuilder, and SchemaBuilder
│   ├── Entities/          # Domain entities and core data models
│   ├── Services/          # Authentication, theme preferences, support services
│   ├── Security/          # RBAC authorization engine, CSP, security policies
│   ├── View/              # Twig engine adapter and ui_* component library
│   ├── I18n/              # Bilingual (EN/TR) translation resolver
│   ├── Queue/             # Asynchronous job queue drivers (DatabaseQueue, RedisQueue, SyncQueue, QueueWorker)
│   ├── Scheduling/        # Pure-PHP 5-field cron evaluator and task scheduler
│   └── Assets/            # Asset pipeline and scope manager
├── config/                # Modular configuration files
├── database/              # Schema definitions, seeders, and migration scripts
├── docs/                  # Architecture, security, Docker, and memory indexes
├── extensions/            # 16 pluggable domain & platform extensions (confession, poll, ship, media, notification, two-factor, backup, etc.)
├── public/                # Document root (index.php, compiled assets, static files)
├── resources/             # Language dictionaries (resources/lang/{en,tr}) and views
├── storage/               # Application cache, logs, and user upload directory
├── tests/                 # Comprehensive PHPUnit test suites
└── themes/
    ├── default/           # 4-tab customizer modern community theme
    ├── admin-default/     # Clean administration theme
    └── admin-ocean/       # Ocean-variant administrative interface
```

---

## 📚 Technical Documentation Index

Comprehensive guides for architecture, security standards, extension development, and deployment:

| Document | Scope & Contents |
| :--- | :--- |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Layered MVC architecture, core isolation, and HTTP request lifecycle |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Security protocols, CSP headers, RBAC, session management, and moderation audits |
| [`docs/EXTENSIONS.md`](docs/EXTENSIONS.md) | Modular extension, theme, and hook development handbook |
| [`docs/PAGEBUILDER.md`](docs/PAGEBUILDER.md) | Drag-and-drop slot architecture and component library specification |
| [`docs/MULTISITE.md`](docs/MULTISITE.md) | Multi-campus franchise architecture and multi-tenant isolation principles |
| [`docs/DOCKER.md`](docs/DOCKER.md) | Container orchestration, performance tuning, and production deployment |
| [`CHANGELOG.md`](CHANGELOG.md) | Detailed version release notes and migration history |

---

## 🔒 Security Disclosure

If you identify a security vulnerability within Campus Confessions, please practice coordinated responsible disclosure by contacting the project maintainers directly. Security reports are reviewed promptly and remediated with immediate patch releases.

---

## 📄 License

This project is open-source software licensed under the [MIT License](LICENSE).
