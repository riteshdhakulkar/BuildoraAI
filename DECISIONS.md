# Buildora AI — Technical & Architectural Decisions

This document records the core architectural decisions behind **Buildora AI** and the trade-offs made for reliability, factual accuracy, and security.

---

## 1. Why Laravel 12 and MySQL Were Selected
- **Unified Full-Stack Architecture**: Laravel 12 with Blade, Tailwind CSS, and Alpine.js delivers authentication (Breeze), server-side validation, Eloquent ORM, policy authorization, queues/rate limiting, and reactive UI without maintaining a separate Node/React API + SPA codebase.
- **Relational Integrity**: MySQL (`buildora_ai`) cleanly models ownership and traceability across `users -> websites -> website_sources -> business_facts -> website_sections -> generation_runs -> web_search_results` with foreign key cascades.

## 2. Why Google Gemini Is Used
- **Structured JSON & Multimodal Support**: The Gemini REST API supports `responseMimeType: application/json`, multimodal image inspection (Gemini Vision for uploaded business photos), and `google_search` grounding in a single provider SDK/REST surface configured solely through `.env` (`GEMINI_API_KEY`, `GEMINI_MODEL`).
- **Model Versioning**: During live verification, `gemini-2.5-flash` returned a deprecation notice for new users; the default was updated to `gemini-3.5-flash-lite` in `.env`, `.env.example`, `config/services.php`, and `GeminiService.php`.

## 3. Why Structured JSON Generation Is Used Instead of Arbitrary HTML
- **XSS & Layout Safety**: Asking an LLM for raw HTML/CSS/JS risks broken layouts, injected `<script>` tags, and inconsistent responsiveness.
- **Clean Separation of Content & Presentation**: Gemini returns a validated JSON array of typed sections (`hero`, `about`, `services`, `products_pricing`, `highlights`, `gallery`, `contact`, `location`, `opening_hours`, `cta`, `footer`). Laravel validates, sanitizes, and renders them through reusable Blade components (`x-site.renderer`, `x-site.section`) using `{{ ... }}` auto-escaping across 3 visual templates.

## 4. How Verified Facts Prevent Fabricated Business Information
- **Strict Pipeline Gate**: `WebsiteBuilderService` loads **only** `BusinessFact` records with `verification_status = 'verified'`. Unverified facts, conflicting facts, missing facts, and unconfirmed `web_search_results` are excluded from prompts.
- **Post-Generation PHP Enforcement**: Even if Gemini attempts to include unsupported details, `validateAndSanitizeSections()` and `proposeSectionRegeneration()` run deterministic guards:
  - `location` is omitted unless a verified `address` exists.
  - `opening_hours` is omitted unless verified `opening_hours` exist.
  - `gallery` is omitted unless the website owns uploaded photos.
  - Unverified phone numbers, emails, and `$`/`€`/`£`/`₹` prices are rejected or stripped.
  - Unsupported section types (such as fake testimonial blocks) are filtered out.

## 5. How Source Conflicts Are Handled
- `FactVerificationService` normalizes candidate values per `fact_key` across all sources (for example, normalizing phone digits so formatting differences do not cause false alarms, while `9876543210` vs `9123456780` triggers a real conflict).
- Conflicting values are never auto-resolved. Both values and their source citations are stored in `conflicting_options` and rendered in the Source Verification UI so the business owner explicitly selects or enters the correct value.

## 6. Why Private File Storage Is Used
- Business price lists, contracts, and draft photos may contain sensitive or pre-launch information.
- Uploaded files are saved on the `local` private disk (`storage/app/private`) instead of `public/storage`.
- Documents (PDF, DOCX, TXT, CSV) are downloadable only by the authenticated owner via `WebsiteSourceController::download` (`WebsitePolicy` check).
- Photos are served through `PublicSiteController::media`, which allows access **only** to the website owner while in draft, and publicly only after the website is published.

## 7. How Inaccessible Social Platforms Are Handled
- Platforms such as Instagram, Facebook, LinkedIn, and Google Maps frequently block automated requests with login walls, CAPTCHAs, or `robots.txt` rules.
- Buildora AI never attempts to bypass authentication, CAPTCHAs, or `robots.txt`. `SocialAndLinkCollectorService` marks blocked or login-gated links as `inaccessible`, records the exact reason, and prompts the owner to upload screenshots/PDFs or enter facts manually.

## 8. How Public Publishing and Owner-Only Draft Previews Work
- Each website gets a unique slug (`/site/{slug}`).
- `PublicSiteController::show()` returns `404` to unauthenticated visitors and other users while `status !== 'published'`, while showing an explicit **"Owner Draft Preview"** banner to the authenticated owner.
- Clicking **Publish Live** sets `status = 'published'` and `published_at = now()`; clicking **Unpublish** immediately revokes public access to both `/site/{slug}` and `/site/{slug}/media/{source}`.
- Deleting a section in the editor uses `SoftDeletes` (`Restore` available), and AI section regeneration writes to `pending_ai_content` first so existing owner content is never silently overwritten.

## 9. Known Trade-Offs and Limitations
- **Synchronous AI Requests**: Website generation and web search execute synchronously within the HTTP request (45s timeout) for MVP simplicity; moving them to Laravel Queue workers is straightforward using the existing `generation_runs` table.
- **Static URL Fetching**: `SocialAndLinkCollectorService` reads static HTML/OpenGraph/JSON-LD metadata rather than running a headless browser, so JavaScript-only websites require PDF/screenshot uploads or manual confirmation.
- **Scanned PDFs**: `smalot/pdfparser` extracts selectable text only; image-only PDFs require uploading page images for Gemini Vision or manual entry.
