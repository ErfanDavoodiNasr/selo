# فاز ۰ — Baseline و آماده‌سازی

تاریخ: 2026-10-24  
شاخه: `qa/full-audit`  
کلون کاری: `/Users/erfan/selo-qa`  
PHP تست: `/opt/homebrew/opt/php@8.2/bin/php` → **8.2.34**

---

## ۱) محدودیت محیط کشف‌شده (قبل از تست)

### SanDisk قابل‌اتکا برای `composer install` نیست

- `df -i /Volumes/SanDisk` → inode آزاد عملاً صفر (`ifree 0`, `%iused 100%`).
- `composer install` روی `/Volumes/SanDisk/selo` با zip خراب / استخراج ناقص شکست خورد (`UnexpectedValueException: corrupted zip archive (0 bytes)` و `Could not scan ... phpunit/.../src`).
- راه‌حل فاز ۰: کلون روی APFS محلی (`git clone -b qa/full-audit /Volumes/SanDisk/selo /Users/erfan/selo-qa`) و نصب وابستگی‌ها آنجا.
- `move_agent_to_root(/Users/erfan/selo-qa)` در این نشست Cursor resolve نشد؛ کار با مسیر مطلق روی کلون SSD ادامه یافت.

### PHP سیستم ≠ پلتفرم پروژه

| باینری | نسخه |
|---|---|
| `/usr/bin` / Homebrew default | PHP **8.5.11** (خارج از `>=8.2 <8.3`) |
| `/opt/homebrew/opt/php@8.2/bin/php` | PHP **8.2.34** ✅ |

همه baselineها با PATH شامل `php@8.2` اجرا شدند.

### Coverage driver

- افزونه‌های `xdebug` / `pcov` روی PHP 8.2 نصب **نیستند** (تأیید با `php -m`).
- پوشش خطی در فاز ۰ اندازه‌گیری نشد → در بخش «محدودیت‌های تأییدنشده».

### MariaDB 10.2

- تلاش برای `docker pull mariadb:10.2` / `10.6` با خطای شبکه (`TLS handshake timeout`) نیمه‌کاره ماند.
- فعلاً فقط **MySQL 8.0** روی پورت `3307` آماده و برای PHPUnit استفاده شد.
- ادعای سازگاری با MariaDB 10.2 در README هنوز **اثبات نشده**.

---

## ۲) موجودی کد (استخراج‌شده از سورس، نه حدس)

| لایه | تعداد / فهرست |
|---|---|
| API routes (`routes/api.php`) | **45** endpoint |
| Controllers (`app/controllers`) | 10 فایل |
| Core services (`app/core`) | 32 فایل |
| جداول (`database/schema.sql`) | 21 جدول با prefix |
| React components | 12 |
| React hooks | 5 |
| React lib/utils | 12 فایل |
| تست‌های موجود | 31 تست / 58 assertion |

جزئیات پوشش در `coverage-matrix.md`.

---

## ۳) نتایج baseline (شواهد)

### PHPUnit

```text
دستور: export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"
       cd /Users/erfan/selo-qa && ./vendor/bin/phpunit
خروجی: OK (31 tests, 58 assertions)
زمان: ~12s
Exit code: 0
DB: Docker MySQL 8.0 @ 127.0.0.1:3307 / selo_test / prefix t_
```

### PHPStan

```text
دستور: ./vendor/bin/phpstan analyse --configuration=phpstan.neon --memory-limit=512M
سطح پیکربندی فعلی: level 3 (phpstan.neon)
خروجی: [OK] No errors
Exit code: 0
```

### Frontend build

```text
دستور: npm run build
خروجی: vite built messenger.css 23.78 kB / messenger.js 327.82 kB
Exit code: 0 (موفق)
```

### ESLint

```text
دستور: npm run lint  →  eslint resources/js
خروجی: بدون خطای گزارش‌شده
Exit code: 0
```

### composer audit

```text
دستور: composer audit
Exit code: 100 (یعنی آسیب‌پذیری پیدا شده)
بسته‌های دارای advisory (خلاصه): laravel/framework, league/commonmark, league/flysystem, symfony/http-foundation
نکته بحرانی مشاهده‌شده در JSON:
  laravel/framework — severity critical —
  "Laravel TokenGuard authentication bypass through non-string API credentials" (CVE-2026-114509)
  affected: <12.68.0 | >=13.0.0,<13.29.0
```

**یادداشت صادقانه:** SELO از JWT سفارشی (`App\Core\Auth`) استفاده می‌کند نه لزوماً TokenGuard لاراول؛ ولی وابستگی آسیب‌پذیر در درخت composer هست و باید در فاز ۳ به‌عنوان ریسک وابستگی بررسی/ارتقا شود. ادعای «بی‌اثر است» بدون اثبات ممنوع است.

### npm audit

```text
دستور: npm audit
خلاصه metadata: info=0 low=1 moderate=1 high=8 critical=0 total=10
Exit code: غیرصفر (آسیب‌پذیری گزارش شده)
```

جزئیات CVEهای npm در فاز ۳ شکافته می‌شود.

---

## ۴) ابزارهای موجود / غایب

| ابزار | وضعیت فاز ۰ |
|---|---|
| PHPUnit 11.5.56 | ✅ نصب‌شده |
| PHPStan 2.x | ✅ نصب‌شده (level 3) |
| ESLint 9 | ✅ |
| Vite 8 / React 19 | ✅ |
| Vitest 3.2.7 | ✅ اضافه‌شده (devDependency) + ۱ فایل تست smoke |
| React Testing Library + jest-dom + user-event | ✅ |
| MSW 2 | ✅ نصب‌شده (هنوز handler ندارد) |
| Playwright (`@playwright/test`) | ✅ وابستگی؛ **browser binaries هنوز نصب نشده** |
| axe-core + vitest-axe | ✅ نصب‌شده |
| pcov / xdebug | ❌ غایب روی php@8.2 |
| Infection / Stryker | ❌ غایب |
| CI workflow (`ci.yml`) | ❌ فقط `release-cpanel.yml` موجود است |
| Docker MySQL 8 (`selo-mysql:3307`) | ✅ آماده |
| MariaDB | ❌ pull در فاز ۰ timeout شد؛ compose با profile `mariadb` آماده است |

### Vitest baseline (پس از افزودن tooling)

```text
دستور: npm run test:unit
خروجی: Test Files 1 passed / Tests 3 passed
Exit code: 0
فایل: resources/js/utils/messageBody.test.jsx
```

### هشدار tooling

افزودن Vitest باعث شد `npm audit` از ۱۰ به **۱۳** آسیب‌پذیری برسد (۲ critical در `vitest`/`tinypool` — فقط زنجیره dev). این‌ها وارد ZIP production نمی‌شوند ولی باید در فاز ۳/۷ pin یا ارتقا شوند؛ فعلاً در bug-log به‌روز شده.

---

## ۵) تست‌های موجود (نقشه اولیه)

### Unit

- `AuthJwtTest`: weak secret, round-trip, expired, `alg=none`
- `ValidatorTest` (۳)
- `MessageAccessServiceTest` (۲)
- `InstallerCleanupGuardTest` (۱)

### Feature / Integration HTTP

- `AuthSecurityTest` (۳)
- `AdversarialAuthzTest` (۱۰)
- `GroupAuthzTest` (۳)
- `MessageAuthzTest` (۴)
- `MediaAuthzTest` (۱)

پوشش نسبت به ماتریس هدف **بسیار ناقص** است؛ اکثر endpointها و تقریباً همه سرویس‌های core بدون unit اختصاصی‌اند.

---

## ۶) تصمیم‌های فاز ۰ برای فازهای بعد

1. همه کارها روی `/Users/erfan/selo-qa` + branch `qa/full-audit`؛ push به `origin` (= SanDisk path).
2. PHPUnit با MySQL 8 روی 3307؛ MariaDB وقتی image قابل pull شد اضافه می‌شود.
3. PHPStan فعلاً level 3 سبز است؛ در فاز ۶ بدون baseline بی‌دلیل بالا می‌رود.
4. باگ‌های dependency (composer/npm audit) وارد `bug-log.md` می‌شوند ولی fix نسخه فقط پس از ارزیابی تأثیر روی shared-hosting/Laravel 12.

---

## ۷) Definition of Done فاز ۰

- [x] خواندن routes / controllers / core / schema / frontend inventory
- [x] محیط تست PHP 8.2 + MySQL تست
- [x] baseline با شواهد دستور
- [x] `docs/qa/coverage-matrix.md`
- [x] `docs/qa/bug-log.md` اولیه
- [x] مستند محدودیت‌ها
- [x] افزودن Vitest/RTL/MSW/Playwright deps + smoke Vitest (pcov هنوز نه؛ browser binaries Playwright هنوز نه)
- [ ] MariaDB آماده و تست‌شده
