# Bug Log — SELO QA Audit (`qa/full-audit`)

قالب هر باگ:

```
### BUG-XXX — عنوان
- شدت: Critical | High | Medium | Low | Info
- مؤلفه:
- وضعیت: open | fixed | accepted-risk | blocked
- بازتولید:
- واقعی vs مورد انتظار:
- ریشه:
- تست regression:
- Commit رفع:
```

---

## فاز ۰ — یافته‌های اولیه (هنوز وارد چرخه fail→fix نشده‌اند مگر ذکر شود)

### BUG-ENV-001 — نصب Composer روی volume SanDisk شکست می‌خورد
- شدت: High (برای توسعه/CI روی همان دیسک؛ نه لزوماً باگ محصول)
- مؤلفه: محیط توسعه / filesystem
- وضعیت: open (workaround: کلون SSD در `/Users/erfan/selo-qa`)
- بازتولید: `cd /Volumes/SanDisk/selo && composer install` → zip خراب / ClassMapGenerator failure؛ `df -i` نشان‌دهنده `ifree 0`
- واقعی: vendor ناقص یا حذف‌نشدنی
- مورد انتظار: install کامل روی مسیر پروژه
- ریشه: کمبود inode / رفتار volume (احتمالاً exFAT یا محدودیت FS)
- تست regression: n/a محیط
- Commit رفع: —

### BUG-DEP-001 — `composer audit` آسیب‌پذیری Critical روی `laravel/framework`
- شدت: Critical (وابستگی؛ اثر روی SELO هنوز اثبات‌نشده)
- مؤلفه: composer dependency
- وضعیت: fixed (2026-12-30)
- بازتولید: `composer audit` → exit 100؛ advisory TokenGuard auth bypass CVE-2026-114509 برای `<12.68.0`
- واقعی: بسته آسیب‌پذیر در lockfile
- مورد انتظار: بدون advisory قابل‌رفع در dependency tree
- ریشه: lockfile قدیمی
- رفع: Composer وابستگی‌ها را در محدودهٔ constraints به‌روز کرد؛ Laravel `12.62.0` → `12.78.0`.
- تست regression: `composer audit` → `No security vulnerability advisories found`; PHPUnit `38 tests / 82 assertions`.
- Commit رفع: —

### BUG-DEP-002 — `npm audit` آسیب‌پذیری high/critical در درخت npm
- شدت: High (و Critical در tooling)
- مؤلفه: npm dependencies
- وضعیت: fixed (2026-12-30)
- بازتولید:
  - قبل از tooling فرانت: total 10 (high 8, critical 0)
  - بعد از افزودن Vitest/RTL/MSW/Playwright: total **13** (high 8, critical **2**)
  - criticalها: `vitest` (path traversal در mocker)، `tinypool` (prototype pollution → RCE) — **dev-only**
- واقعی: audit قرمز
- مورد انتظار: بدون advisory قابل‌رفع در dependency tree
- ریشه: وابستگی‌های build/test قدیمی/آسیب‌پذیر
- رفع: Vitest به `^5.1.2` و jsdom به `^31.3.0` ارتقا یافت؛ `npm audit fix` اجرا شد.
- تست regression: `npm audit --audit-level=low` → `found 0 vulnerabilities`
- Commit رفع: —

### BUG-DOM-001 — ویرایش بدون تغییر متن پیام خطا می‌داد
- شدت: Medium
- مؤلفه: `MessageController::edit`
- وضعیت: fixed (2026-12-30؛ PHPUnit regression سبز)
- بازتولید: متن موجود را با همان متن در `/api/messages/edit` ذخیره کن.
- واقعی: PDO/MySQL برای UPDATE بدون تغییر `rowCount() === 0` می‌دهد و endpoint پیام را 422 رد می‌کرد.
- مورد انتظار: متن یکسان موفق باشد؛ پیام حذف‌شده یا دیگر قابل ویرایش نباشد.
- ریشه: تعبیر rowCount به‌عنوان تعداد ردیف‌های match شده.
- تست regression: `MessageAuthzTest::testEditingMessageToItsCurrentTextSucceeds`
- Commit رفع: —

### BUG-QA-001 — پوشش تست خودکار فرانت ناکافی
- شدت: High (شکاف کیفیت)
- مؤلفه: QA tooling
- وضعیت: in progress (Vitest/RTL/MSW/Playwright + ۹ تست در ۴ فایل؛ پوشش کامل UI و E2E هنوز مانده)
- بازتولید: اکثر کامپوننت/هوک بدون تست
- واقعی: ۹ تست Vitest؛ API refresh همزمان، menu کیبوردی و ویرایش پیام اضافه شدند.
- مورد انتظار: پوشش فاز ۴
- ریشه: tooling تازه scaffold شده
- Commit رفع: (partial) فاز ۰

### BUG-QA-005 — تست‌های تازهٔ backend در checkout فعلی اجرا نشده‌اند
- شدت: Medium
- مؤلفه: محیط تست / PHPUnit
- وضعیت: fixed (2026-12-30)
- بازتولید: `php` و `composer` روی host در PATH نبودند؛ تست‌ها با Docker اجرا شدند.
- واقعی: PHP 8.2.37 + MySQL 8.0؛ **38 tests / 82 assertions passed**.
- مورد انتظار: PHPUnit و PHPStan روی PHP 8.2.x + MySQL 8 سبز شوند.
- ریشه: runtime/dependencies تست backend در محیط فعلی نصب نیست.
- تست regression: `vendor/bin/phpunit` داخل `php:8.2-cli` و MySQL test service.
- Commit رفع: —

### BUG-QA-002 — بدون driver پوشش کد PHP (pcov/xdebug)
- شدت: Medium
- مؤلفه: QA tooling
- وضعیت: open / blocked تا نصب extension
- بازتولید: `php -m` روی php@8.2 فاقد pcov/xdebug
- واقعی: نمی‌توان ≥۹۰٪ را اندازه گرفت
- مورد انتظار: گزارش coverage واقعی
- Commit رفع: —

### BUG-QA-003 — MariaDB 10.2 در محیط تست تأیید نشد
- شدت: Medium (شکاف نسبت به ادعای README)
- مؤلفه: compatibility matrix
- وضعیت: blocked (شبکه Docker pull timeout در فاز ۰)
- بازتولید: `docker pull mariadb:10.2` → TLS handshake timeout
- واقعی: فقط MySQL 8.0 تست شد
- مورد انتظار: matrix MySQL 5.7 + MariaDB 10.2 + نسخه جدید
- Commit رفع: —

### BUG-QA-004 — PHPStan روی level 3 (پایین نسبت به هدف فاز ۶)
- شدت: Low / Info
- مؤلفه: static analysis
- وضعیت: open (عمدی برای فاز ۰؛ ارتقا در فاز ۶)
- بازتولید: `phpstan.neon` → `level: 3`
- واقعی: سطح پایین
- مورد انتظار: بالاترین سطح ممکن بدون baseline بی‌دلیل
- Commit رفع: —

---

## وضعیت فعلی

- `BUG-DEP-001` با ارتقای Laravel/Symfony dependency tree و صفر شدن `composer audit` بسته شد.
- `BUG-DEP-002` با صفر شدن `npm audit` بسته شد.
- `BUG-DOM-001` با regression سبز در PHPUnit بسته شد.
- پوشش frontend از ۳ به ۹ تست رسیده؛ شکاف E2E و پوشش بقیهٔ اجزا باقی است.
