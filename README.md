<div align="center">
  <img src="https://via.placeholder.com/150x150.png?text=AmanProjects" alt="AmanProjects Logo" width="140" height="140" style="border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);" />
  <h1 style="font-weight: 800; margin-top: 15px;">AmanProjects CMS & Enterprise Portfolio Platform</h1>
  <p><strong>A Next-Generation, Ultra-Fast Full-Stack Digital Agency, SaaS Showcase & Portfolio CMS built with Laravel 12 & Tailwind CSS.</strong></p>
  <p><em>Engineered for Peak Performance, Granular Caching, Deep SEO/AEO/GEO Optimization, and Effortless Admin Content Management.</em></p>

  <p>
    <a href="https://laravel.com"><img alt="Laravel 12" src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" /></a>
    <a href="https://php.net"><img alt="PHP ^8.2" src="https://img.shields.io/badge/PHP-%5E8.2-777BB4?style=for-the-badge&logo=php&logoColor=white" /></a>
    <a href="https://tailwindcss.com"><img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" /></a>
    <a href="https://alpinejs.dev"><img alt="Alpine.js" src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white" /></a>
    <a href="https://pestphp.com"><img alt="Pest PHP" src="https://img.shields.io/badge/Tested_with-Pest_3.x-FF4088?style=for-the-badge&logo=pest&logoColor=white" /></a>
    <img alt="License: MIT" src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" />
    <img alt="PRs Welcome" src="https://img.shields.io/badge/PRs-Welcome-brightgreen?style=for-the-badge" />
  </p>
</div>

---

## 📑 Table of Contents

- [Overview](#-overview)
- [Key Features & Architecture](#-key-features--architecture)
  - [1. Granular Cache Architecture](#1-modular--granular-caching-architecture)
  - [2. SEO, AEO & GEO Mastery](#2-search-engine-optimization-seo-aeo--geo)
  - [3. Dynamic Visual Admin Control Center](#3-dynamic-visual-admin-control-center)
  - [4. Frontend Showcase & Corporate UX](#4-frontend-showcase--corporate-ux)
  - [5. Robust Security & Anti-Spam Protection](#5-security--anti-spam-shield)
- [Tech Stack](#-tech-stack)
- [Project Directory Architecture](#-project-directory-architecture)
- [Complete Routes Reference](#-complete-routes-reference)
- [Database Schema & Seeders](#-database-schema--seeders)
- [Installation & Quick Start](#-installation--quick-start)
- [Production & cPanel Deployment](#-production--cpanel-deployment)
- [Cron Job, Email & Self-Hosted Web Push Setup](#-cron-job-email--self-hosted-web-push-setup)
- [Git Workflow & Branching Guidelines](#-git-workflow--branching-guidelines)
- [Contributing](#-contributing)
- [License & Authorship](#-license--authorship)

---

## 🚀 Overview

**AmanProjects CMS** is an enterprise-grade web application tailored for digital agencies, developers, freelancers, and growing businesses. Unlike traditional bloated WordPress websites or standard CRUD templates, AmanProjects is engineered from the ground up on modern **Laravel 12**, featuring:

- **Ultra-low TTFB (Time to First Byte)** powered by intelligent tag-level cache invalidation.
- **Deep search visibility** targeting local, regional, and national search landscapes with automated XML sub-sitemaps and structured JSON-LD schemas.
- **Dynamic visual administration** allowing non-technical managers to edit pricing tables, service process steps, and FAQs using an intuitive visual card builder.
- **Corporate UI aesthetics** built with modern utility CSS, micro-interactions, responsive sliders, and zero font-blocking delays.

> **Authorship & Creator:** Designed, engineered, and continuously refined by **[Technical Aman](https://amanprojects.com)**.

---

## ✨ Key Features & Architecture

### 1. Modular & Granular Caching Architecture
- **Surgical Invalidation:** Modifying a project only invalidates the project cache; blog articles, service pages, and site branding remain served directly from the memory/file cache.
- **Observer-Driven Sync:** `AppServiceProvider` registers model observers (`ProjectObserver`, `PostObserver`, `SettingObserver`) to guarantee zero cache staleness without manual intervention.
- **Zero-FOIT Asset Delivery:** Modern preloading strategies guarantee zero Flash of Invisible Text during typography rendering.
- **One-Click Manual Cache Purge:** Dedicated admin action to flush application, configuration, view, and route caches on demand.

### 2. Search Engine Optimization (SEO, AEO & GEO)
- **Multi-Sitemap Engine (`/sitemap.xml`):**
  - Project Sitemap (`/sitemap-projects.xml`)
  - Blog & Content Sitemap (`/sitemap-blogs.xml`)
  - Category Directory (`/sitemap-categories.xml`)
  - Image Assets Sitemap (`/sitemap-images.xml`)
  - Local & Regional Business Sitemap (`/sitemap-local.xml`)
- **Automated Rich Snippets & JSON-LD:**
  - `Organization` & `WebSite` schema for corporate search authority.
  - `LocalBusiness` schema for local map pack and GEO-targeted queries.
  - `BreadcrumbList` & `BlogPosting` schemas for rich Google search cards.
- **Full Social Graph Meta:** Auto-generated OpenGraph (OG) and Twitter Card tags per page, including dynamic hero fallback images and sanitized excerpts.

### 3. Dynamic Visual Admin Control Center
- **Visual UI Builders:** Replaced raw JSON textarea editors with dynamic form builders for:
  - Service Pricing Packages (name, price, currency, badge, feature checklists).
  - Step-by-Step Delivery Processes (icon, step number, title, description).
  - FAQ Accordions (question, answer, category tag).
- **Summernote WYSIWYG Editor:** Rich formatting for blog articles, project case studies, and service landing page descriptions.
- **Live System Manager:**
  - Real-time Branding Previews (logo, favicon, brand name, primary/secondary color sync).
  - Mailer & SMTP Configuration with live email delivery tester.
  - Custom Header & Footer Script Injector (Google Analytics 4, Tag Manager, AdSense verification).
  - Feature Toggles (turn off pricing tables, testimonials, or blogs with a single switch).

### 4. Frontend Showcase & Corporate UX
- **Dynamic Hero Section:** Configurable headline, call-to-action buttons, trust badges, and hero badges.
- **Album & Gallery Slider:** High-resolution project image sliders with lightbox preview and multi-angle snapshots.
- **Services Landing Pages:** Dual-route routing (`/services/{slug}` and direct clean URLs `/{slug}`) with conversion-focused consultation forms.
- **Floating Quick Navigation Drawer:** Instant access shortcut menu for mobile and desktop users.
- **Automated Slug Generation:** Title-to-slug transformation with safe fallbacks and conflict avoidance.

### 5. Security & Anti-Spam Shield
- **Role-Based Access Control (RBAC):** Middleware-enforced permissions distinguishing between `super-admin`, `admin`, and standard users.
- **Honeypot Anti-Bot Shield:** Traps automated spammers on contact forms without cumbersome CAPTCHA challenges.
- **Rate Throttling:** Strict rate limits on authentication attempts and public contact endpoints (`throttle:5,1`).
- **HTML Sanitization:** Raw input processed via `HtmlPurifier` helper to eliminate XSS vectors.

---

## 🛠 Tech Stack

| Domain | Technology / Library | Description |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 12.x | Modern PHP web application framework |
| **Language** | PHP ^8.2 | Type-safe, strict types backend runtime |
| **Frontend Styling** | Tailwind CSS v4.0 | Modern utility-first CSS framework |
| **Frontend JavaScript** | Alpine.js & Vanilla JS | Declarative, lightweight reactive UI |
| **Components & UI** | Swiper JS, AOS, Summernote | Carousels, scroll animations, rich text editor |
| **Database** | MySQL / MariaDB / SQLite | Relational database with full index optimization |
| **Testing** | Pest PHP 3.x | Elegant and fast testing framework |
| **Build Tooling** | Vite 7.x & Concurrently | Ultra-fast HMR and bundle compilation |

---

## 📂 Project Directory Architecture

```text
AmanProjects/
├── app/
│   ├── Helpers/
│   │   ├── FileHelper.php            # Universal file upload, naming & storage helper
│   │   ├── FileUrlHelper.php         # CDN and local asset URL resolver
│   │   └── HtmlPurifier.php          # XSS purification & content sanitizer
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                # 18+ Dedicated Admin Resource Controllers
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ProjectController.php
│   │   │   │   ├── ServiceController.php
│   │   │   │   ├── SettingController.php
│   │   │   │   └── ...
│   │   │   ├── Auth/                 # Authentication & Session Handlers
│   │   │   ├── HomeController.php    # Frontend presentation & caching controller
│   │   │   └── SitemapController.php # High-speed XML sitemap generator
│   │   ├── Middleware/               # Role, Admin & Maintenance Gateways
│   │   └── Requests/Admin/           # Strongly validated FormRequests
│   ├── Models/                       # Eloquent Entities with Relationships & Traits
│   ├── Providers/
│   │   └── AppServiceProvider.php    # Cache invalidation observers & View Composers
│   └── Traits/
│       └── HandlesFileUploads.php    # Clean thumbnail generation & multi-file handler
├── config/                           # Application, cache, database & mail configurations
├── database/
│   ├── migrations/                   # 30+ Chronological schema migrations
│   └── seeders/                      # Production-ready demo & system data seeders
├── public/
│   ├── assets/                       # Static brand logos, hero images & icons
│   ├── css/ & js/                    # Optimized frontend scripts & styling
│   ├── ads.txt                       # Google AdSense authorized seller declaration
│   └── robots.txt                    # Search crawler indexing directives
├── resources/
│   ├── views/
│   │   ├── admin/                    # Admin Control Center Blade views & partials
│   │   ├── blog/                     # Blog index & reader views
│   │   ├── layouts/                  # App master layout & Admin dashboard master
│   │   ├── pages/                    # Services, About, Contact, Terms & Privacy
│   │   ├── partials/                 # Header, Footer, Navigation, Sitemaps
│   │   └── home.blade.php            # Modular, dynamic homepage
├── routes/
│   ├── web.php                       # Public frontend & sitemap routes
│   ├── admin.php                     # Secured admin control center routes
│   └── console.php                   # Scheduled Artisan commands
├── .cpanel.yml                       # Automated cPanel Git version-control deployment
├── composer.json                     # PHP dependencies & project scripts
└── vite.config.js                    # Vite bundler configuration
```

---

## 🧭 Complete Routes Reference

### Public Frontend Routes (`routes/web.php`)

| Method | URI Pattern | Name | Controller Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | `HomeController@index` | Main corporate portfolio homepage |
| `GET` | `/blog` | `blog` | `HomeController@blog` | Articles & insights listing |
| `GET` | `/blog/{slug}` | `blog.show` | `HomeController@blogShow` | Single article reader view |
| `GET` | `/category/{slug}` | `category.show` | `HomeController@categoryShow` | Filtered posts by category |
| `GET` | `/project` | `projects` | `HomeController@projects` | Complete portfolio projects directory |
| `GET` | `/project/{slug}` | `project.show` | `HomeController@projectShow` | Project case study & album gallery |
| `GET` | `/services/{slug}` | `services.show` | `HomeController@serviceShow` | Dynamic service landing page |
| `GET` | `/{slug}` | `services.direct` | `HomeController@serviceShow` | Direct friendly slug service routing |
| `GET` | `/about` | `about` | `HomeController@about` | Company / developer biography |
| `GET` | `/contact` | `contact` | `HomeController@showContactForm` | Public contact & inquiry page |
| `POST` | `/contact` | `contact.store` | `HomeController@contact` | Submit inquiry (Rate limited & Honeypot) |
| `GET` | `/terms` | `terms` | `HomeController@terms` | Terms of service |
| `GET` | `/privacy` | `privacy` | `HomeController@privacy` | Privacy policy |
| `GET` | `/sitemap.xml` | `sitemap.index` | `SitemapController@index` | Master XML sitemap index |
| `GET` | `/sitemap-projects.xml` | `sitemap.projects` | `SitemapController@projects` | Projects XML sitemap |
| `GET` | `/sitemap-blogs.xml` | `sitemap.blogs` | `SitemapController@blogs` | Blog articles XML sitemap |
| `GET` | `/sitemap-categories.xml`| `sitemap.categories`| `SitemapController@categories`| Categories XML sitemap |
| `GET` | `/sitemap-images.xml` | `sitemap.images` | `SitemapController@images` | Media assets XML sitemap |
| `GET` | `/sitemap-local.xml` | `sitemap.local` | `SitemapController@local` | Local SEO & Geo XML sitemap |

### Admin Management Routes (`routes/admin.php`)

| Prefix | Resource / URI | Name | Description |
| :--- | :--- | :--- | :--- |
| `/admin` | `/` | `admin.dashboard` | Analytical dashboard with live counters |
| `/admin` | `/frontend-manage` | `admin.frontend-manage` | Quick section visibility toggles |
| `/admin` | `/profile` | `admin.profile.edit` | Update admin credentials & avatar |
| `/admin` | `/projects` | `admin.projects.*` | Full CRUD for portfolio case studies |
| `/admin` | `/albums` | `admin.albums.*` | Image albums & gallery sliders |
| `/admin` | `/services` | `admin.services.*` | Dynamic services with Visual JSON builders |
| `/admin` | `/plans` | `admin.plans.*` | Pricing packages & recurring tiers |
| `/admin` | `/posts` | `admin.posts.*` | Blog publishing with Summernote editor |
| `/admin` | `/categories` | `admin.categories.*` | Taxonomy & article classifications |
| `/admin` | `/skills` | `admin.skills.*` | Tech stack icons & proficiency bars |
| `/admin` | `/contacts` | `admin.contacts.*` | View, read & delete lead submissions |
| `/admin` | `/leads` | `admin.leads.*` | Scraped leads, collapsible cards, Google Maps profile, Audit PDFs, bulk delete |
| `/admin` | `/call-schedules` | `admin.call-schedules.*` | Multi-call daily scheduler, reminders, edit/reschedule & email trigger |
| `/admin` | `/notifications/push/*` | `admin.push.*` | Self-hosted VAPID Web Push subscribe/unsubscribe/test endpoints |
| `/admin` | `/api-tokens` | `admin.api-tokens.*` | Manage Sanctum Bearer tokens for Chrome Extension sync |
| `/admin` | `/testimonials` | `admin.testimonials.*` | Client feedback & review management |
| `/admin` | `/why-choose-uses` | `admin.why-choose-uses.*` | Value proposition highlights |
| `/admin` | `/process-steps` | `admin.process-steps.*` | Workflow timeline milestones |
| `/admin` | `/settings` | `admin.settings.edit` | Dynamic system, branding, SEO & SMTP |
| `/admin` | `/settings/flush-cache`| `admin.settings.flush-cache`| Instant application cache purge |
| `/admin` | `/settings/test-email` | `admin.settings.test-email` | Live SMTP email connectivity test |

---

## 🗄 Database Schema & Seeders

The database layer utilizes modern foreign key constraints, JSON columns for flexible metadata, and performance-indexed slug columns.

```
+------------------+         +------------------+         +--------------------+
|      users       |         |     projects     |         |      services      |
+------------------+         +------------------+         +--------------------+
| id (PK)          |         | id (PK)          |         | id (PK)            |
| name, email      |         | title, slug      |         | title, slug        |
| password, role   |         | category_id (FK) |         | pricing_tiers JSON |
+--------+---------+         | description      |         | process_steps JSON |
         |                   | album_id (FK)    |         | faqs JSON          |
         v                   +--------+---------+         +--------------------+
+------------------+                  |
|   activity_logs  |                  v
+------------------+         +------------------+         +--------------------+
| id (PK)          |         |     albums       |         |      posts         |
| user_id (FK)     |         +------------------+         +--------------------+
| action, details  |         | id (PK), name    |         | id (PK), title     |
+------------------+         +--------+---------+         | slug, content      |
                                      |                   | category_id (FK)   |
                                      v                   +--------------------+
                             +------------------+
                             |   album_images   |
                             +------------------+
                             | id (PK)          |
                             | album_id (FK)    |
                             | image_path       |
                             +------------------+
```

### Seeder Suites
Run the pre-configured seeders to populate ready-to-use professional data:
```bash
# Seed all initial system configurations & demo content
php artisan db:seed

# Or seed individual targeted modules:
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=SettingSeeder
php artisan db:seed --class=DemoDataSeeder
php artisan db:seed --class=ServiceDataSeeder
```

---

## ⚡ Installation & Quick Start

### Prerequisites
- **PHP**: `^8.2` with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd`
- **Composer**: `v2.x`
- **Node.js**: `v20.x` or `v22.x` & **NPM**
- **Database**: MySQL 8.0+ or MariaDB 10.4+

### Step-by-Step Local Setup

#### 1. Clone the Repository
```bash
git clone https://github.com/amanprojects-ops/AmanProjects.git
cd AmanProjects
```

#### 2. Install Dependencies
```bash
# Install PHP Composer packages
composer install --optimize-autoloader

# Install Frontend Node packages
npm install
```

#### 3. Configure Environment
```bash
# Duplicate example configuration
cp .env.example .env

# Generate high-entropy application key
php artisan key:generate
```

Configure your database connection inside `.env`:
```env
APP_NAME="AmanProjects"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=amanprojects_db
DB_USERNAME=root
DB_PASSWORD=
```

#### 4. Run Migrations & Seeders
```bash
# Run database schema migrations
php artisan migrate

# Seed administrative account and initial configurations
php artisan db:seed
```

#### 5. Link Public Storage
```bash
php artisan storage:link
```

#### 6. Launch Development Environment
```bash
# Run backend server, queue listener, and Vite compiler simultaneously:
composer run dev

# Or launch independently in separate terminals:
php artisan serve
npm run dev
```

Visit **`http://localhost:8000`** in your browser.  
Access the Admin Dashboard at **`http://localhost:8000/admin`**.

---

## 🌐 Production & cPanel Deployment

The application includes out-of-the-box configuration for cPanel Git Version Control and automated webhook deployment via `.cpanel.yml`.

### Automated `.cpanel.yml` Deployment
```yaml
deployment:
  tasks:
    - export DEPLOYPATH=/home/username/public_html/
    - /bin/cp -R * $DEPLOYPATH
```

### Server Optimization Commands
When deploying to production, execute the following commands for maximum speed:
```bash
# Cache configuration, routes, and views
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Compile optimized frontend assets
npm run build

# Clear and pre-warm application cache
php artisan cache:clear
```

---

## ⏰ Cron Job, Email & Self-Hosted Web Push Setup

This platform includes **built-in Email Reminders** (via Laravel Mail / SMTP) and **Self-Hosted Web Push Notifications** (via W3C VAPID + `minishlink/web-push`) — **no OneSignal, Firebase, or Pusher third-party API required.**

### 1. Required Dependencies & Migrations
```bash
# Install PHP dependencies (includes barryvdh/laravel-dompdf & minishlink/web-push)
composer install --optimize-autoloader

# Run database migrations (creates lead_call_schedules, push_subscriptions, and reminder columns)
php artisan migrate
```

### 2. Required PHP Extensions
- `openssl` (required for VAPID P-256 key generation & Web Push signing)
- `curl` (required for delivering encrypted push payloads to browser push services)
- `mbstring`, `pdo_mysql`, `fileinfo`, `gd`

> **Windows / XAMPP Note:** `SelfHostedWebPushService` automatically falls back to `C:/xampp/php/extras/ssl/openssl.cnf` if `OPENSSL_CONF` is not configured in your Windows environment.

### 3. Configure Email Reminders (SMTP — Self-Hosted)
Configure SMTP either from **Admin Panel → System Manager** (recommended) or inside `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourdomain.com
MAIL_PORT=587
MAIL_USERNAME=noreply@yourdomain.com
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="AmanProjects"
```
Verify delivery using **Admin Panel → System Manager → Test Email**, or click the envelope button on any call inside **Admin Panel → Call Reminders**.

### 4. Configure Self-Hosted Web Push (VAPID Keys)
- **Automatic Mode (Default):** On first use, `SelfHostedWebPushService` auto-generates a valid P-256 VAPID keypair and stores it privately at:
  ```text
  storage/app/private/vapid-keys.json
  ```
- **Optional `.env` Override:** You can pin fixed VAPID keys in `.env` if you run multiple servers:
  ```env
  VAPID_PUBLIC_KEY=your_base64url_public_key
  VAPID_PRIVATE_KEY=your_base64url_private_key
  ```
- **Activate in Browser:**
  1. Open **Admin Panel → Call Reminders** on **HTTPS** (production) or **`http://localhost`** (local dev).
  2. Click **Enable Web Push** and allow browser notifications.
  3. Click **Test Push** to confirm delivery through `public/sw.js`.
  4. Expired browser subscriptions (`404` / `410`) are automatically cleaned up.

> **Important:** Web Push requires HTTPS in production (`localhost` works in Chrome/Edge/Firefox for local testing).

### 5. Cron Job Installation (`calls:send-reminders`)
The command `calls:send-reminders` is already registered in `routes/console.php` to run **every minute** (`withoutOverlapping()`). It checks pending calls inside their `remind_before_minutes` window (and overdue calls within 24 hours) and sends each reminder **once** (`email_reminded_at` and `push_reminded_at` prevent duplicates).

#### Option A — Linux / VPS (`crontab -e`)
```cron
* * * * * cd /var/www/AmanProjects && php artisan schedule:run >> /dev/null 2>&1
```
To log scheduler output for debugging:
```cron
* * * * * cd /var/www/AmanProjects && php artisan schedule:run >> /var/www/AmanProjects/storage/logs/cron.log 2>&1
```

#### Option B — cPanel Hosting (Step-by-Step)
1. Log in to **cPanel → Cron Jobs**.
2. Under **Add New Cron Job**, select **Common Settings → Once Per Minute (`* * * * *`)**.
3. Enter the command using your cPanel username and PHP 8.2+ binary path:
   ```bash
   /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/artisan schedule:run >> /dev/null 2>&1
   ```
   *(Replace `/usr/local/bin/php` with your host's PHP 8.2/8.3 CLI path, e.g. `/opt/cpanel/ea-php82/root/usr/bin/php`, if needed.)*
4. Click **Add New Cron Job**.

#### Option C — Windows / Local XAMPP Development
- **Live Foreground Watcher (quickest for local testing):**
  ```powershell
  cd C:\xampp\htdocs\AmanProjects
  php artisan schedule:work
  ```
- **Windows Task Scheduler (one-time setup):**
  ```powershell
  schtasks /create /tn "AmanProjectsScheduler" /sc minute /mo 1 /tr "C:\xampp\php\php.exe C:\xampp\htdocs\AmanProjects\artisan schedule:run"
  ```

### 6. Verification & Troubleshooting Commands
```bash
# Confirm scheduler registration
php artisan schedule:list

# Preview due reminders without sending emails/pushes
php artisan calls:send-reminders --dry-run

# Manually trigger one reminder pass
php artisan calls:send-reminders

# Confirm migrations ran
php artisan migrate:status
```

| Issue | Fix |
| :--- | :--- |
| `lead_call_schedules` / `push_subscriptions` missing | Run `php artisan migrate`. |
| Push button says permission denied | Allow notifications in browser site settings (`🔒` icon → Notifications → Allow). |
| Push does not register on `http://127.0.0.1` or LAN IP | Use `http://localhost` locally or HTTPS on production. |
| Email reminders not arriving | Verify SMTP in **Admin Panel → System Manager** and check `storage/logs/laravel.log`. |
| Cron not running on cPanel | Check exact PHP CLI binary path (`which php` or `/opt/cpanel/ea-php82/root/usr/bin/php`) and log to `storage/logs/cron.log`. |

---

## 📱 Team RBAC & Android App (Installable PWA)

### 1. Seed Default Roles & Permissions
```bash
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
```
Default roles created:
- **`super-admin`** — Full unrestricted access
- **`admin`** — Full team, leads, content & settings access
- **`sales-manager`** — All leads, assign staff, audits, proposals & call schedules
- **`staff`** — Only **assigned leads**, audits, draft proposals & **own call reminders**

Manage team members at **`/admin/users`** and customize permission checkboxes at **`/admin/roles`**.

### 2. Install as Android App (Zero Play Store Delay)
The entire Admin Panel works as a **standalone responsive Android & Tablet app (PWA)** with offline icon/manifest caching, **Mobile Bottom Navigation**, **SweetAlert2** confirmations, and **Self-Hosted Web Push** alerts:
1. Open `https://yourdomain.com/admin` in **Chrome on Android**.
2. Tap **Install Android App** in the sidebar (or Chrome menu `⋮` → **Add to Home screen / Install app**).
3. Launch **Aman CRM** directly from your Android home screen in fullscreen app mode!

### 3. Optional Native `.apk` / `.aab` Packaging
Because `public/admin-manifest.json`, `public/sw.js`, `public/icons/admin-192.png`, and `public/icons/admin-512.png` are already configured, you can generate a signed Play Store `.aab`/`.apk` anytime via **PWABuilder** (https://www.pwabuilder.com) or **Bubblewrap / Trusted Web Activity (TWA)** pointing to your HTTPS domain.

---

## 🌿 Git Workflow & Branching Guidelines

To maintain clean repository hygiene, avoid monolithic bulk commits. Adopt this standard branching model:

```mermaid
gitGraph
   commit id: "Initial Boilerplate"
   commit id: "Database & Models"
   branch feature/admin-services
   checkout feature/admin-services
   commit id: "feat(admin): visual service builder"
   commit id: "feat(admin): pricing tiers editor"
   checkout main
   merge feature/admin-services tag: "v2.1.0"
   branch feature/seo-engine
   checkout feature/seo-engine
   commit id: "feat(seo): multi-sitemaps"
   commit id: "feat(seo): dynamic json-ld"
   checkout main
   merge feature/seo-engine tag: "v2.2.0"
   commit id: "docs: update production manual" tag: "v2.2.1"
```

### Commit Message Conventions
We adhere to [Conventional Commits](https://www.conventionalcommits.org/):
- `feat(module):` New feature for a specific module (e.g., `feat(services): add visual JSON builder`)
- `fix(scope):` Bug fix (e.g., `fix(seo): resolve breadcrumb schema syntax`)
- `docs:` Documentation updates (e.g., `docs: upgrade README and API reference`)
- `perf:` Performance enhancements (e.g., `perf(cache): optimize project query tags`)
- `refactor:` Code refactoring without behavioral alterations

---

## 🤝 Contributing

Contributions make the open-source and developer community thrive. Follow these steps:

1. **Fork the Project** (`https://github.com/amanprojects-ops/AmanProjects/fork`)
2. **Create your Feature Branch** (`git checkout -b feature/AmazingFeature`)
3. **Commit your Changes** (`git commit -m 'feat: add some AmazingFeature'`)
4. **Push to the Branch** (`git push origin feature/AmazingFeature`)
5. **Open a Pull Request** with detailed screenshots and description.

---

## 📄 License & Authorship

Distributed under the **MIT License**. See `LICENSE` for more information.

- **Lead Architect & Developer:** **[Technical Aman](https://amanprojects.com)**
- **GitHub Organization:** [@amanprojects-ops](https://github.com/amanprojects-ops)
- **Official Website:** [https://amanprojects.com](https://amanprojects.com)
- **Contact Email:** [fullstackdeveloper014@gmail.com](mailto:fullstackdeveloper014@gmail.com)

<div align="center">
  <p><em>Crafted with ❤️ and precision in Bihar, India.</em></p>
</div>
