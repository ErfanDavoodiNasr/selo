# SELO (سلو) — راهنمای زنده برای Agentها

Messenger خودمیزبان برای shared hosting.  
**آخرین به‌روزرسانی:** 2026-12-30 · **نسخه تگ:** v1.3.1 · **ریپو:** https://github.com/ErfanDavoodiNasr/selo · **شاخه محصول جاری:** `feat/selo-v2-polish`

---

## چگونه این فایل را به‌روز کنیم (الزامی)

هر agent که پروژه را تغییر می‌دهد **در همان session** این فایل را هم به‌روز کند.

**تریگر به‌روزرسانی:** endpoint/جدول DB جدید یا تغییر، دستور build/test/deploy، dependency مهم، باگ/دام جدید، تصمیم معماری، قرارداد کدنویسی، محدودیت هاست.

**قوانین ویرایش:** (۱) مورد موجود را اصلاح کن، پاراگراف تکراری نساز؛ (۲) منسوخ را حذف کن؛ (۳) نکته‌ی جدید را در بخش درست + «درس‌های آموخته» با تاریخ بگذار؛ (۴) یک خط به Changelog همین فایل اضافه کن؛ (۵) تاریخ هدر را عوض کن؛ (۶) اگر از ~۳۵۰ خط گذشت، جزئیات را به `docs/` ببر و فقط ارجاع بگذار؛ (۷) حدس = `⚠️ تأییدنشده`؛ (۸) هیچ راز/توکن/رمز ننویس.

**تعارض با کد:** کد درست است — فایل را فوراً اصلاح کن و در درس‌های آموخته ثبت کن.

بررسی خودکار: `bash scripts/check-claude-md.sh`

---

## ۱) قوانین طلایی

1. Production = cPanel/Apache/PHP **8.2.x**/MySQL|MariaDB؛ بعد از نصب: **بدون** Node/Composer/Redis/queue/SSH.
2. **صفر** درخواست خارجی (Fonts/CDN/Analytics/API). همه self-hosted. `scripts/check-offline-compliance.php`.
3. ZIP release باید بدون build روی هاست نصب شود؛ assetها از قبل build شده باشند.
4. امنیت/privacy/authz فدای سرعت یا DX نشود.
5. قبل از تغییر: کد + تست مرتبط را بخوان. بعد: تست‌ها را اجرا کن.
6. PHP پلتفرم: `>=8.2 <8.3` (Composer platform 8.2.29). روی 8.3+ تست نکن به‌عنوان production.
7. منطق دامنه در `app/controllers` + `app/core` (static services)؛ Laravel عمدتاً routing/HTTP/Blade.
8. Config اجرایی: `config/config.php` (از installer)، نه `.env` اپ.
9. رسانه فقط از API احراز‌شده؛ فایل خام `storage/uploads` عمومی نیست.
10. کار روی branch جدا؛ commit کوچک؛ راز در git نگذار.

---

## ۲) معرفی پروژه

چت ۱‑به‑۱، گروه، saved messages، reply/forward/reaction، رسانه (عکس/ویدیو/ویس/فایل)، پروفایل، realtime با **SSE و/یا polling** (بدون WebSocket سرور).

تصمیم‌های عمدی: SSE/poll برای هاست مشترک؛ Laravel فقط لایه HTTP؛ `config.php` قابل‌نوشتن توسط installer وب؛ `scripts/flatten-vendor.php` بعد از composer برای استقرار امن‌تر روی docroot ناقص.

جزئیات محصول: `README.md` · خلاصه عمیق: `PROJECT_SUMMARY.md` ⚠️ ممکن است روی بعضی checkoutها نباشد.

---

## ۳) Stack و نسخه‌ها

| لایه | نسخه / نکته |
|---|---|
| PHP | `>=8.2 <8.3` — installed Laravel tests: 8.2.x |
| Laravel | `^12` — installed **12.78.0**; `composer audit` clean |
| React / Vite | **19.2.6** / **8.4.6** (devDependencies؛ فقط build) |
| DB | MySQL 5.7+ / MariaDB 10.2+ (ادعای README) |
| Ext | pdo_mysql, mbstring, json, openssl, fileinfo, gd |
| Quality | PHPUnit 11, PHPStan level **3**, ESLint 9, Vitest **5.1.2**, jsdom **31.3.0** |
| Realtime | SSE (`/api/stream`) + poll (`/api/poll`) |

---

## ۴) نقشه‌ی پوشه‌ها — کجا را ویرایش کنی

| مسیر | نقش |
|---|---|
| `routes/api.php` | تعریف endpoint |
| `routes/web.php` | SPA shell / redirect install |
| `app/controllers/` | منطق HTTP دامنه |
| `app/core/` | سرویس‌ها (Auth, DB, media, rate limit, …) |
| `app/Http/Controllers/ApiActionController.php` | پل Laravel ↔ domain |
| `app/bootstrap.php` | boot config/autoload/logger/DB |
| `config/config.dist.php` | قالب config؛ `config.php` تولید installer |
| `database/schema.sql` | schema با `{{prefix}}` |
| `resources/js/` | React SPA |
| `resources/views/app.blade.php` | HTML shell |
| `public/` | document root |
| `install/` | installer وب |
| `tests/` | PHPUnit |
| `scripts/` | build/ops/compliance |
| `docs/` | QA/perf/reference (فقط توسعه) |
| `.github/workflows/release-cpanel.yml` | ساخت ZIP |

**Endpoint جدید:** `routes/api.php` → controller → در صورت نیاز `app/core` → تست Feature/Unit → در صورت تغییر قرارداد: این فایل + `docs/reference/api-endpoints.md`.

---

## ۵) معماری و جریان داده

```
Browser (React) --cookie/CSRF/JSON--> public/index.php
  -> app/bootstrap.php + Laravel Kernel
  -> routes/api|web
  -> ApiActionController::call
  -> App\Controllers\* + App\Core\*
  -> PDO MySQL (prefix) + storage/uploads
Realtime: EventSource /api/stream  یا  GET /api/poll
Media: POST /api/uploads -> GET /api/media/{id} (authz)
```

**Auth:** JWT HS256 (`selo_token` cookie یا Bearer) + refresh cookie `selo_refresh` با rotation؛ `revoked_tokens`؛ CSRF برای write مبتنی بر کوکی (`selo_csrf` + `X-CSRF-Token`). تغییر رمز → revoke همه‌ی refreshها.

---

## ۶) فهرست API

**جدول کامل ۴۵ endpoint:** [`docs/reference/api-endpoints.md`](docs/reference/api-endpoints.md)  
منبع: `routes/api.php`. عمومی: `POST /register`, `POST /login`. بقیه نیاز به session/JWT دارند (logout/refresh قواعد خاص).

نرخ‌محدود: `config.dist.php` → `rate_limits.endpoints` (+ reaction cooldown).

---

## ۷) دیتابیس

۲۱ جدول با prefix (پیش‌فرض `selo_`):  
`users`, `user_presence`, `user_profile_photos`, `media_files`, `media_upload_state`, `media_usage`, `conversations`, `groups`, `group_members`, `messages`, `message_attachments`, `message_receipts`, `message_reactions`, `user_conversation_settings`, `message_deletions`, `revoked_tokens`, `refresh_tokens`, `group_invite_tokens`, `login_attempts`, `reaction_rate_limits`, `endpoint_rate_limits`.

- Charset: `utf8mb4` · Engine: InnoDB  
- اعمال: installer + `SchemaMigrator::applyFile` + `applyPerformanceIndexes` (idempotent) — **بدون ترمینال روی هاست**  
- تغییر schema: `database/schema.sql` + منطق migrator/installer؛ روی دیتای موجود با احتیاط تست کن.

---

## ۸) فرانت‌اند

- ورود: `resources/js/main.jsx` → `App.jsx` → `useMessenger` + realtime hooks  
- API: `lib/api.js` (credentials, CSRF, یک refresh مشترک برای 401های همزمان)
- UI: `components/*` · RTL/`lang=fa` در Blade  
- Emoji: PNG محلی `public/emojis/` + `LocalEmojiPicker`  
- SW: `public/sw.js` (precache asset؛ API را cache نکن)  
- Build: `npm run build` → `public/assets/build/messenger.js` + `messenger.css` (فعلاً **بدون content-hash**)  
- ZIP باید این build را داشته باشد؛ هاست Node ندارد.

---

## ۹) دستورهای کار روزمره

از ریشهٔ ریپو؛ PHP را روی **8.2** بگذار (`export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"` روی macOS).

```bash
# deps
composer install          # انتظار: vendor/bin/phpunit و phpstan
npm ci                    # انتظار: node_modules + emoji-manifest

# frontend
npm run dev               # Vite روی 127.0.0.1
npm run build             # → public/assets/build/*
npm run lint              # eslint resources/js
npm run test:unit         # vitest
npm audit                 # audit کل درخت npm؛ باید ۰ vulnerability باشد

# backend quality (تأییدشده 2026-10-24)
./vendor/bin/phpunit
./vendor/bin/phpunit --filter AuthJwtTest
./vendor/bin/phpstan analyse --configuration=phpstan.neon --memory-limit=512M

# DB تست: MySQL 127.0.0.1:3307 / selo_test / user selo / pass selo_test / prefix t_
# یا: docker compose -f docker/docker-compose.test.yml up -d

# سرور محلی اندازه‌گیری (فایل استاتیک درست سرو شود)
php -S 127.0.0.1:8088 -t public scripts/perf/router.php

# compliance / CLAUDE
php scripts/check-offline-compliance.php
bash scripts/check-claude-md.sh

# release ZIP: GitHub Actions workflow release-cpanel.yml (push tag v*)
```

⚠️ `php artisan serve` مسیر ترجیحی مستند پروژه نیست؛ از `-t public` استفاده کن.

---

## ۱۰) قراردادهای کدنویسی

- Controller/Service: متدهای `public static`؛ پاسخ با `Response::json` / `JsonExit`  
- JSON خطا: `{ok:false, error:"..."}` (+ گاهی `request_id`)؛ ۵۰۰ عمومی بدون stack  
- ورودی: `Request::json()` + `Validator` / LaravelValidator  
- SQL: PDO prepared؛ prefix فقط اگر `Database::isSafePrefix`  
- لاگ: `Logger::*` + `LogSanitizer` — رمز/توکن ننویس  
- Branch توصیه‌شده برای کار بزرگ: جدا از `master`؛ commit کوچک و توصیفی  

---

## ۱۱) امنیت و حریم خصوصی

- IDOR: همیشه عضویت conversation/group را چک کن (`MessageAccessService` و مشابه)  
- Media: وجود در پیام قابل‌دسترس برای کاربر  
- Upload: MIME/اندازه/quota/`ImageSafety`؛ path traversal در نام فایل  
- Headers: `SecurityHeaders` + `.htaccess`  
- هرگز برنگردان: password_hash، refresh خام، مسیر فایل سرور، SQL، stack  
- Cookie auth write → CSRF  

---

## ۱۲) تست و کیفیت

| لایه | کجا |
|---|---|
| Unit | `tests/Unit` (JWT, Validator, access, installer) |
| Feature/HTTP | `tests/Feature` + `TestServer` روی PHP built-in |
| Front | Vitest (`resources/js/**/*.test.{js,jsx}`)؛ E2E Playwright scaffold |
| Static | PHPStan level 3 |

**DoD تغییر:** تست مرتبط سبز؛ اگر رفتار امنیتی/قرارداد عوض شد تست جدید؛ `check-claude-md.sh` و در صورت نیاز offline-compliance؛ بدون تضعیف assertion.

جزئیات QA: `docs/qa/`

---

## ۱۳) Build، Release و Deploy

1. CI: `composer install --no-dev` → `npm ci` → `npm run build` → lint PHP/`route:list`/offline-compliance  
2. `rsync` به `release/selo` با excludeهای workflow (**شامل excludeهای docs/CLAUDE** — ببین workflow)  
3. `selo.zip` → GitHub Release  
4. کاربر: extract روی cPanel → docroot=`public/` ترجیحاً → `/install`  
5. Installer: requirements، DB، schema/index، نوشتن `config/config.php`، حذف entry installer  

نباید در ZIP باشد: `.git`, `.github`, `node_modules`, `config/config.php`, محتویات uploads/logs، **`docs/`، `CLAUDE.md`، `AGENTS.md`**.

---

## ۱۴) محدودیت‌ها و دام‌ها

- PHP built-in با `public/index.php` به‌عنوان router همه چیز را SPA می‌کند → برای سرو استاتیک از `scripts/perf/router.php` استفاده کن.  
- SSE زیر gzip/buffering Apache ممکن است بشکند → fallback poll؛ `X-Accel-Buffering: no`.  
- `disable_functions`/نبود ffmpeg: آپلود ویدیو باید degrade شود نه ۵۰۰ خام.  
- SanDisk/exFAT: `composer install` ممکن است به‌خاطر inode خراب شود → روی SSD کار کن.  
- Asset بدون hash: cache busting ضعیف (بدهی perf).  
- Material Symbols woff2 ~848KB برای ~۲۶ آیکن (بدهی perf).  
- `/api/poll` روی دیتای متوسط ~200ms median (بدهی perf).  

---

## ۱۵) بدهی فنی / نقشه

- Playwright E2E واقعی و اجرای Apache/.htaccess در CI هنوز ناقص است.
- Code-split فرانت، SVG icons، hash+immutable، بهینه poll/SSE: شاخه `perf/full-optimization`.  
- PHPStan level بالاتر؛ coverage driver (pcov) روی محیط‌های dev.  

---

## ۱۶) 🧠 درس‌های آموخته

| تاریخ | موضوع | نکته | منبع |
|---|---|---|---|
| 2026-10-24 | Static via PHP `-S` | بدون router اختصاصی، CSS/JS با اندازه HTML برمی‌گردند | `scripts/perf/router.php` |
| 2026-10-24 | Vendor روی SanDisk | inode تمام → install خراب؛ کلون SSD | docs/qa/phase-0-baseline |
| 2026-10-24 | Offline | فونت/emoji باید local بماند؛ CI: check-offline-compliance | `scripts/check-offline-compliance.php` |
| 2026-10-24 | Delete-for-everyone | سطح conversation فقط پیام‌های خود caller را برای همه پاک می‌کند | README |
| 2026-10-24 | محصول | WebRTC/WebPush-as-primary/E2EE کامل روی قیود هاست+ایران غیرعملی یا پرریسک؛ جایگزین درون‌برنامه | docs/product/roadmap.md |
| 2026-12-30 | SQL update rows | `PDOStatement::rowCount()` در MySQL فقط ردیف تغییرکرده را می‌شمارد؛ ویرایش بدون تغییر باید وضعیت معتبر ردیف را جدا بررسی کند | `MessageController::edit` |
| 2026-12-30 | Refresh concurrency | درخواست‌های همزمان 401 در کلاینت باید یک refresh مشترک داشته باشند تا چرخش refresh token دوباره‌کاری نشود | `resources/js/lib/api.js` |

---

## ۱۷) 📜 Changelog این فایل

- 2026-12-30 — آماده‌سازی انتشار v1.3.1؛ تست‌های فرانت API/dialog، همگام‌سازی refresh، کنترل‌های دسترس‌پذیر و کاهش حرکت؛ ارتقای Vitest/jsdom و ثبت وضعیت audit.
- 2026-10-24 — ارجاع `docs/product/audit.md` و `roadmap.md`؛ شاخه `feat/selo-v2-polish`.  
- 2026-10-24 — ایجاد اولیه `CLAUDE.md` + ارجاع API کامل به `docs/reference/api-endpoints.md`.

---

## ۱۸) مستندات تکمیلی

- `README.md` — نصب/امنیت کوتاه  
- `docs/reference/api-endpoints.md` — جدول API  
- `docs/qa/` — ماتریس پوشش، bug-log، baseline QA  
- `docs/perf/` — baseline/results پرفورمنس  
- `docs/product/audit.md` — ممیزی کد/UX/gap (فاز ۰ محصول)  
- `docs/product/roadmap.md` — اولویت QW/CORE/LONG (نیاز تأیید مالک برای فیچر)  
- `THIRD_PARTY_NOTICES.md` — فونت/emoji  
- `AGENTS.md` — اشاره‌گر به همین فایل  
