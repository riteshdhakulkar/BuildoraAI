# Buildora AI

**"Your Business. Your Website. Built by AI."**

Buildora AI is a Laravel 12 SaaS application that helps local business owners turn verified business details, uploaded documents, price lists, photos, and online links into a responsive, ready-to-publish website — without ever inventing business facts.

---

## Problem Statement

Many AI website builders hallucinate phone numbers, street addresses, opening hours, prices, and fake customer testimonials when information is incomplete. Local businesses cannot safely publish inaccurate details.

Buildora AI solves this with a **Fact-First Pipeline**:
1. Collects information from business onboarding inputs, uploaded documents, photos, reachable websites, and Google Search grounding.
2. Flags missing, uncertain, and conflicting facts across sources so the business owner confirms or omits them before generation.
3. Generates structured JSON website sections grounded strictly in verified facts.
4. Lets owners review, edit, reorder, switch templates, review non-destructive AI section proposals, and publish to a clean public URL.

---

## Main Features

- **Authentication & SaaS Dashboard**: Laravel Breeze authentication, per-user MySQL metrics (Total, Published, Draft, Currently Generating), business preview cards, and empty states.
- **Business Onboarding & Private Uploads**: Drag-and-drop multi-file uploader supporting PDF, TXT, DOCX, CSV, MD, JSON, JPG/JPEG, PNG, and WEBP with upload progress bar, file validation, and private `local` storage.
- **Multi-Source Extraction Engine**:
  - Real text extraction for PDF (`smalot/pdfparser`), DOCX (`ZipArchive` + `DOMDocument`), CSV, TXT, MD, JSON, and image analysis via Gemini Vision.
  - SHA-256 deduplication and safe error handling for empty/corrupted files.
  - Public-only link checking respecting `robots.txt` and SSRF protection; login-walled social platforms (Instagram, Facebook, LinkedIn, Google Maps) are honestly marked `Inaccessible`.
  - Gemini Google Search grounding with cross-city ambiguity checks requiring explicit owner confirmation.
- **Source Verification & Conflict Detection**: Side-by-side resolution for conflicting values (e.g., differing phone numbers across sources), confidence indicators, and explicit missing-fact confirmation.
- **AI Website Generation (3 Templates)**:
  - **Modern & Minimal**, **Professional & Corporate**, and **Creative & Bold** templates with category-adapted prompts and strict post-generation PHP sanitization.
- **3-Pane Website Editor**:
  - Left section navigator (move up/down, drag-and-drop reorder, add supported sections, soft-delete + restore).
  - Center Desktop/Mobile live preview.
  - Right settings panel with unsaved-changes indicator, visibility toggle, structured item editor, website-owned image picker/upload/remove, non-destructive template switching, and **non-destructive AI section regeneration** (Accept/Reject proposals).
- **Publishing & Public URLs**: One-click publish/unpublish at `/site/{slug}`, owner-only draft preview banner, and access-controlled media serving (`/site/{slug}/media/{source}`).

---

## Screenshots

> Add rendered screenshots before final submission by placing image files in `docs/screenshots/` and updating the links below:

- **Landing Page**: `![Buildora AI Landing Page](docs/screenshots/landing.png)` *(placeholder)*
- **SaaS Dashboard**: `![Buildora AI Dashboard](docs/screenshots/dashboard.png)` *(placeholder)*
- **Business Onboarding & Uploads**: `![Business Onboarding](docs/screenshots/onboarding.png)` *(placeholder)*
- **Source Verification & Conflict Resolution**: `![Source Verification](docs/screenshots/verification.png)` *(placeholder)*
- **Website Generation & Template Selector**: `![AI Generation](docs/screenshots/generation.png)` *(placeholder)*
- **3-Pane Website Editor**: `![Website Editor](docs/screenshots/editor.png)` *(placeholder)*
- **Published Public Site**: `![Published Site](docs/screenshots/public-site.png)` *(placeholder)*

---

## Technology Stack

- **Backend**: Laravel 12 (`laravel/framework v12.75.0`), PHP 8.2+ (verified on PHP 8.5.13 via Laravel Herd)
- **Database**: MySQL 8.0 (`buildora_ai`)
- **Frontend**: Laravel Blade, Tailwind CSS, Alpine.js, Vite
- **Authentication**: Laravel Breeze (`v2.4.2`)
- **AI & Search**: Google Gemini REST API (`gemini-3.5-flash-lite`, Vision, Google Search Grounding)
- **Document Parsing**: `smalot/pdfparser` (`v2.14.0`), PHP `ZipArchive` & `DOMDocument`

---

## Architecture Overview

```text
app/
├── Http/Controllers/
│   ├── DashboardController.php          # User-scoped website stats & preview cards
│   ├── WebsiteController.php            # Onboarding, private file storage, publish/unpublish, delete
│   ├── WebsiteSourceController.php      # Authorized source downloads & deletion
│   ├── FactVerificationController.php   # Re-scan, web search, match confirm, conflict resolution
│   ├── WebsiteGenerationController.php  # Template selection & Gemini website generation
│   ├── WebsiteEditorController.php      # 3-pane editor CRUD, reorder, restore, AI proposals
│   └── PublicSiteController.php         # Public site & authorized media rendering
├── Models/                              # User, Website, WebsiteSource, BusinessFact, WebsiteSection, GenerationRun, WebSearchResult
├── Policies/WebsitePolicy.php           # Multi-tenant ownership checks
└── Services/
    ├── AI/GeminiService.php             # Gemini JSON, Vision, and Google Search grounding client
    ├── Extraction/                      # DocumentParserService, SocialAndLinkCollectorService, WebSearchService, FactVerificationService
    ├── Generation/WebsiteBuilderService.php # Structured generation, sanitization & proposal review
    └── Security/UrlSafetyService.php    # SSRF validation & private IP blocking
```

---

## Windows Installation & Setup

### Prerequisites
- **PHP 8.2+** (PHP 8.3–8.5) and **Composer** — recommended via **[Laravel Herd for Windows](https://herd.laravel.com/windows)** (includes PHP, Composer, and required extensions without conflicting MySQL).
- **Node.js & npm** (v18+ / v24 tested).
- **MySQL 8.0** (e.g., MySQL Community Server 8.0 + MySQL Workbench).

### 1. Clone & Install Dependencies
```powershell
git clone <your-repository-url> buildora-ai
cd buildora-ai

composer install
npm install
npm run build
```

### 2. MySQL Database Setup
Create the database in MySQL Workbench or CLI:
```sql
CREATE DATABASE IF NOT EXISTS buildora_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Environment Configuration (`.env`)
```powershell
copy .env.example .env
php artisan key:generate
```
Edit `.env` with your local credentials (never commit `.env` to Git):
```env
APP_NAME="Buildora AI"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=buildora_ai
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

GEMINI_API_KEY=your_google_gemini_api_key
GEMINI_MODEL=gemini-3.5-flash-lite
```

### 4. Storage Link, Migrations & Optional Demo Seeder
```powershell
php artisan storage:link
php artisan migrate
```
*(Optional)* Seed clearly labelled `[Sample Data]` demo projects (`demo@buildora.ai` / `password`):
```powershell
php artisan db:seed
```

### 5. Running Locally

#### Option A: Artisan Serve (Windows + Laravel Herd PHP)
If using Laravel Herd's PHP on Windows, prepend your active Herd PHP binary folder (e.g. `php85`) to `PATH` and run with `--no-reload` so PHP extensions (`curl`) load cleanly in child worker processes:
```powershell
$env:Path = "C:\Users\lenovo\.config\herd\bin\php85;" + $env:Path
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
```
Open **http://127.0.0.1:8000**.

#### Option B: Laravel Herd Site (`.test` Domain)
1. Open **Laravel Herd** -> **Sites** -> **Add** -> select the `buildora-ai` project folder.
2. Select PHP 8.3/8.4/8.5 and set `APP_URL=http://buildora-ai.test` in `.env`.
3. Open **http://buildora-ai.test**.

#### Frontend Watch Mode (during active styling changes)
```powershell
npm run dev
```

---

## Testing

Automated tests run in isolated in-memory SQLite (`phpunit.xml`) with mocked external HTTP/Gemini calls:
```powershell
php artisan test
```
To compile production assets and check Blade templates:
```powershell
npm run build
php artisan view:cache
php artisan view:clear
```

---

## Publishing Workflow

1. Create a business project on `/websites/create` and upload documents/photos/links.
2. Review extracted facts, resolve conflicts, confirm web search matches, and fill or omit missing details on `/websites/{id}/verification`.
3. Choose a visual template and click **Generate My Website** on `/websites/{id}/generate`.
4. Refine sections, images, order, visibility, or review AI section proposals in `/websites/{id}/editor`.
5. Click **Publish Live** to make `/site/{slug}` publicly accessible, or **Unpublish** to restrict it back to owner-only draft preview.

---

## Security Notes

- API keys (`GEMINI_API_KEY`) live strictly in `.env` and are never exposed in frontend code or logs.
- Uploaded files are stored on the private `local` disk (`storage/app/private`) and served only through authorized controller endpoints (`WebsiteSourceController::download`, `PublicSiteController::media`).
- `WebsitePolicy` enforces ownership checks on every view, edit, delete, reorder, upload, generation, and regeneration route.
- Outbound link inspection uses `UrlSafetyService` to block SSRF (`localhost`, private/link-local IPs, non-HTTP schemes) and `robots.txt` restrictions.
- Expensive AI/extraction endpoints are rate-limited via `throttle:extraction` (`10 requests/min`).
- Generated content is stored as structured JSON, stripped of scripts/HTML tags, and auto-escaped by Blade `{{ ... }}`.

---

## Known Limitations

- Social platforms with strict login walls or anti-bot protections (Instagram, Facebook, LinkedIn, Google Maps) cannot be scraped automatically; Buildora AI marks them `Inaccessible` and asks the owner to upload screenshots/PDFs or enter facts manually.
- Image-only/scanned PDFs without selectable text cannot be parsed by `smalot/pdfparser` and require image uploads or manual entry.
- Automated PHPUnit tests use mocked Gemini responses (`Http::fake()`); live Gemini generation requires a valid `GEMINI_API_KEY` and active network access.
