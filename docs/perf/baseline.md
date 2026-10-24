# Performance Baseline — SELO (فاز ۰)

تاریخ: 2026-10-24  
شاخه: `perf/full-optimization`  
کلون کاری: `/Users/erfan/selo-qa`  
قانون: هیچ بهینه‌سازی قبل از این اعداد اعمال نشده است.

---

## ۱) محیط اندازه‌گیری

| جزء | مقدار |
|---|---|
| PHP | 8.2.34 (`php@8.2`) + `memory_limit=64M`, `max_execution_time=30` via `/tmp/selo-perf-php.ini` |
| OPcache | enable=On (non-CLI), memory_consumption=128 |
| سرور | PHP built-in `127.0.0.1:8088` با `scripts/perf/router.php` (فایل‌های استاتیک مثل Apache) |
| DB | Docker MySQL 8.0 `:3307` / db=`selo_perf` / prefix=`p_` |
| Seed | users=2000, conversations=1000, messages=100000 (hot chat=20000), groups=500, members=3000 |
| فرانت | `npm run build` production (Vite 8) |
| Lighthouse | CLI 13.5.0 + Google Chrome؛ هر سناریو **۵ اجرا** → میانه |
| شبکه خارجی | در LH فقط host `127.0.0.1` دیده شد (۰ cross-origin) |

**محدودیت اندازه‌گیری:** این baseline روی PHP built-in است نه Apache/`mod_php` واقعی cPanel. TTFB/HTTP2/Brotli/`.htaccess` فشرده‌سازی در فاز ۴ روی Apache جداگانه تأیید می‌شود.

اسکریپت‌ها:

- `scripts/perf/seed-large.php`
- `scripts/perf/bench-api.php`
- `scripts/perf/router.php`
- `scripts/perf/icon-inventory.py`

---

## ۲) حجم Asset (دیسک / gzip)

| Asset | Raw | gzip -9 | یادداشت |
|---|---:|---:|---|
| `messenger.js` | 327 509 B (~320 KB) | **90 087 B (~88 KB)** | نزدیک سقف هدف ~100KB gzip؛ **بدون code-split**؛ 49% unused روی صفحه login (LH) |
| `messenger.css` | 23 787 B | 5 641 B | |
| `material-symbols-rounded.woff2` | **867 864 B (~848 KB)** | (woff2 از قبل فشرده) | فقط **۲۶** آیکن در JSX استفاده می‌شود |
| `vazirmatn-arabic.woff2` | 46 308 B | — | variable 100–900 |
| `vazirmatn-latin.woff2` | 34 524 B | — | |
| `fonts.css` | 1 234 B | — | |
| `config-boot.js` | 295 B | — | |
| `sw.js` | 4 172 B | — | |
| `public/emojis/` | **~26.3 MB** / **3793** PNG | — | بارگذاری هم‌زمان خطرناک؛ باید lazy/virtualized |
| نام فایل build | `messenger.js` ثابت | — | **بدون content hash** → cache immutable ضعیف |

مجموع تقریبی critical path صفحه login (بدون Material font تا اولین Icon): ~JS+CSS+Vazir ≈ **430 KB transfer** در LH mobile.

---

## ۳) Lighthouse — صفحه Login (`/`) — میانه ۵ اجرا

### Mobile (form-factor mobile + throttling پیش‌فرض LH)

| متریک | میانه | هدف | فاصله |
|---|---:|---:|---|
| Performance | **84** | 100 | −16 |
| Accessibility | **89** | 100 | −11 |
| Best Practices | **96** | 100 | −4 |
| SEO | **82** | 100 | −18 |
| FCP | **3312 ms** | پایین | کند |
| LCP | **3464 ms** | ≤1500 ms | ~۲× بدتر |
| TBT | **0 ms** | ≈0 | ✅ |
| CLS | **0** | 0 | ✅ |
| Speed Index | ~3312 ms | — | |
| Requests | 10 | — | فقط 127.0.0.1 |
| Transfer | ~429 KB | — | |

اجراها: P=84/84/89/84/84 — پایدار.

یافته‌های audit (run1):

- Console errors: `GET /api/me` → 401 و `POST /api/token/refresh` → 403 روی boot بدون لاگین (Best Practices)
- A11y: `color-contrast`, `aria-required-children`
- SEO: بدون `meta description`؛ `robots.txt` نامعتبر (در واقع HTML SPA برمی‌گردد — فایل وجود ندارد)
- Unused JavaScript: ~160 KB از messenger.js روی login (~49%)
- `manifest.webmanifest` وجود ندارد (SPA fallback 826 B)

### Desktop (preset=desktop) — میانه ۵ اجرا

| متریک | میانه | هدف |
|---|---:|---:|
| Performance | **100** | 100 ✅ |
| Accessibility | **89** | 100 |
| Best Practices | **96** | 100 |
| SEO | **82** | 100 |
| FCP | ~612 ms | — |
| LCP | ~612 ms | ≤1500 ✅ |
| TBT | 0 | ✅ |
| CLS | ~0 | ✅ |

**نتیجه:** گلوگاه Performance عمدتاً **mobile throttling + payload/JS monolith** است؛ دسکتاپ از نظر Performance الان ۱۰۰ است ولی A11y/BP/SEO هنوز نه.

فایل‌های خام: `docs/perf/lighthouse/baseline-*-login-run*`

---

## ۴) API latency — seed متوسط (۱۱ اجرا، ms)

منبع: `docs/perf/_bench-api-latest.json` و خروجی `bench-api.php`

| Endpoint | status | median | p95 | bytes |
|---|---:|---:|---:|---:|
| GET `/api/me` | 200 | 5.7 | 6.2 | 208 |
| GET `/api/conversations` | 200 | **38.0** | 41.0 | 20 677 |
| GET `/api/unread-count` | 200 | **19.5** | 22.5 | 71 |
| GET `/api/poll?last_message_id=0` | 200 | **205.6** | 209.2 | **35 229** |
| GET `/api/users/search?q=user` | 200 | 7.6 | 9.0 | 21 |
| GET `/api/groups/search?q=Group` | 200 | 6.2 | 6.8 | 2 607 |
| GET `/api/messages?conversation_id=1000&limit=50` | 200 | 8.4 | 9.9 | 31 062 |
| GET `/` SPA shell | 200 | 3.1 | 3.6 | ~826 |

**Hot path فشار:** `/api/poll` با p95≈209ms و payload بزرگ — زیر بار SSE/polling هاست مشترک خطرناک است. هدف فاز بعد: p95 &lt; 200ms روی دیتای خیلی بزرگ‌تر، ترجیحاً &lt;50ms برای poll خالی/ارزان.

### EXPLAIN (نمونه)

```text
SELECT ... FROM p_messages WHERE conversation_id=1 ORDER BY id DESC LIMIT 50
→ type=ref key=idx_conversation rows≈38248 Extra=Backward index scan
```

ایندکس هست، ولی cardinality/پوشش برای hot chat بزرگ هنوز باید با keyset و ایندکس ترکیبی `(conversation_id, id)` دقیق‌تر سنجیده شود.

---

## ۵) شبکه / آفلاین بودن CDN

- `rg` روی منابع: بدون Google Fonts / jsDelivr / unpkg / analytics در مسیرهای بررسی‌شده
- LH hosts: فقط `127.0.0.1:8088`
- فونت‌ها و emojiها self-hosted

 remانده: تأیید Playwright با abort همه originهای غیرlocalhost در فاز ۳/۵.

---

## ۶) Seed بزرگ‌تر (وضعیت)

| هدف کاربر | وضعیت فاز ۰ |
|---|---|
| 10k users / 1M messages / 2k groups / 50k media | اسکریپت آماده (`seed-large.php`)؛ baseline عددی روی **2k / 100k / 500** گرفته شد |
| 100k پیام در یک چت | hot chat فعلاً 20k |

دلیل: زمان/دیسک برای ۱M در فاز ۰ اولویت‌بندی شد؛ قبل از بهینه‌سازی DB در فاز ۲ seed کامل اجرا و دوباره اندازه‌گیری می‌شود.

---

## ۷) ۲۰ گلوگاه برتر (اثر × ریسک) — اولویت

| # | گلوگاه | اثر | ریسک تغییر | شاهد |
|---:|---|---|---|---|
| 1 | `material-symbols-rounded.woff2` ~848KB برای ۲۶ آیکن | بسیار بالا (شبکه/LCP موبایل هنگام UI) | متوسط (SVG sprite) | du + icon-inventory |
| 2 | Monolith `messenger.js` بدون split؛ 49% unused روی login | بسیار بالا (FCP/LCP mobile) | متوسط | LH unused-js |
| 3 | `/api/poll` median 206ms + 35KB | بسیار بالا (CPU/DB هاست) | متوسط-بالا | bench-api |
| 4 | ۳۷۹۳ emoji PNG / 26MB | بالا (IO/شبکه چت) | متوسط (lazy/webp) | du |
| 5 | نبود content-hash + immutable cache روی build | بالا (cache busting/بازگشت کاربر) | پایین | vite.config.js |
| 6 | نبود `.br`/`.gz` ازپیش‌ساخته + وابستگی به mod_deflate | بالا روی هاست ضعیف | پایین با fallback | ls build |
| 7 | HTML shell بدون critical CSS / skeleton / preload هدفمند | بالا (LCP mobile 3.5s) | پایین | app.blade.php |
| 8 | Console 401/403 هنگام boot مهمان | متوسط (BP score) | پایین | LH errors-in-console |
| 9 | نبود `meta description` / `robots.txt` / `manifest` | متوسط (SEO/PWA) | پایین | curl 826B SPA |
| 10 | A11y contrast + aria-required-children | متوسط | پایین-متوسط | LH a11y |
| 11 | `/api/conversations` 38ms / 20KB روی 1k چت | متوسط-بالا در مقیاس | متوسط | bench |
| 12 | `/api/unread-count` 19.5ms | متوسط؛ با denormalize بهتر می‌شود | متوسط | bench |
| 13 | Laravel full boot هر درخواست API | متوسط (TTFB) | متوسط-بالا | architecture |
| 14 | SSE worker-per-connection (هنوز load تست نشده) | بسیار بالا در مقیاس | بالا | طراحی؛ شبیه‌سازی فاز ۶ |
| 15 | Password bcrypt در seed/login (cost) — OK ولی باید فقط در auth باشد | پایین فعلاً | پایین | Fixtures |
| 16 | LIKE search مقیاس‌پذیر نیست | متوسط در مقیاس | متوسط | کد search |
| 17 | Logging/handlers در hot path | متوسط | پایین | Logger::install |
| 18 | نبود route/config/view cache در ZIP | متوسط | متوسط | bootstrap |
| 19 | Media بدون Range/ETag تأییدشده در baseline | متوسط | متوسط | فاز ۱ اندازه |
| 20 | PHP built-in ≠ Apache؛ `.htaccess` هنوز سنجیده نشده | ریسک اندازه‌گیری | — | محیط |

---

## ۸) چیزهایی که عمداً هنوز اندازه نشده‌اند

- Lighthouse روی حالت‌های authenticated (چت باز، گروه، تنظیمات) با Playwright login
- INP واقعی تعامل کاربر (نیاز به trace تعاملی)
- ۱۰۰/۱۰۰۰ اتصال SSE همزمان
- MariaDB 10.2 / MySQL 5.7
- Apache + Brotli + HTTP/2
- Seed 1M پیام + 50k media
- Bundle visualizer HTML (npm install visualizer به‌خاطر شبکه نیمه‌کاره ماند؛ می‌توان با `npx` تکرار کرد)

---

## ۹) سؤالات از مدیر هاست (برای فازهای بعد)

1. نسخه دقیق Apache و فعال بودن: `mod_deflate`, `mod_brotli`, `mod_expires`, `mod_headers`, `mod_rewrite`, HTTP/2؟
2. OPcache / APCu در PHP Selector فعال است؟ مقدار `opcache.memory_consumption`؟
3. `memory_limit`, `max_execution_time`, `disable_functions` (به‌خصوص `exec`/`proc_open`)؟
4. آیا `.user.ini` یا MultiPHP INI Editor در دسترس است؟
5. محدودیت هم‌زمانی PHP (CloudLinux LVE / Entry Process)؟
6. آیا `mod_xsendfile` یا معادل برای استریم فایل وجود دارد؟
