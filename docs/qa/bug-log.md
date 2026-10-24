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
- وضعیت: open
- بازتولید: `composer audit` → exit 100؛ advisory TokenGuard auth bypass CVE-2026-114509 برای `<12.68.0`
- واقعی: بسته آسیب‌پذیر در lockfile
- مورد انتظار: بدون advisory critical یا اثبات صریح عدم‌استفاده از مسیر آسیب‌پذیر + ارتقا
- ریشه: نسخه Laravel زیر آستانه وصله
- تست regression: پس از ارتقا + تست auth موجود/جدید
- Commit رفع: —
- یادداشت: SELO JWT سفارشی دارد؛ **ادعا نکن** بی‌اثر است تا فاز ۳ مسیر TokenGuard را در runtime رد/تأیید کند.

### BUG-DEP-002 — `npm audit` آسیب‌پذیری high/critical در درخت npm
- شدت: High (و Critical در tooling)
- مؤلفه: npm dependencies
- وضعیت: open
- بازتولید:
  - قبل از tooling فرانت: total 10 (high 8, critical 0)
  - بعد از افزودن Vitest/RTL/MSW/Playwright: total **13** (high 8, critical **2**)
  - criticalها: `vitest` (path traversal در mocker)، `tinypool` (prototype pollution → RCE) — **dev-only**
- واقعی: audit قرمز
- مورد انتظار: صفر critical/high در production bundle؛ برای devDeps یا ارتقا امن یا پذیرش ریسک مستند در CI
- ریشه: وابستگی‌های build/test قدیمی/آسیب‌پذیر
- تست regression: `npm audit` در CI
- Commit رفع: —

### BUG-QA-001 — پوشش تست خودکار فرانت ناکافی
- شدت: High (شکاف کیفیت)
- مؤلفه: QA tooling
- وضعیت: open (scaffold فاز ۰: Vitest/RTL/MSW/Playwright deps + ۳ تست smoke؛ پوشش واقعی فاز ۴ مانده)
- بازتولید: اکثر کامپوننت/هوک بدون تست
- واقعی: ۳ تست Vitest
- مورد انتظار: پوشش فاز ۴
- ریشه: tooling تازه scaffold شده
- Commit رفع: (partial) فاز ۰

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

## شمارش فعلی

| شدت | open | fixed |
|---|---|---|
| Critical | 1 (DEP-001) | 0 |
| High | 3 | 0 |
| Medium | 2 | 0 |
| Low/Info | 1 | 0 |

هیچ باگ محصولی هنوز با تست شکست‌خوردهٔ جدید در فاز ۰ اثبات و رفع نشده — فاز ۰ فقط شناخت و baseline است.
