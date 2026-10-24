# SELO QA / Security Audit

شاخه کاری: `qa/full-audit`

## محیط کاری (مهم)

ریپوی اصلی روی `/Volumes/SanDisk/selo` است، اما **نصب `vendor`/`node_modules` روی SanDisk شکست می‌خورد** (کمبود inode / استخراج ناقص zip روی آن volume). برای همین یک کلون کاری روی SSD محلی استفاده می‌شود:

| مسیر | نقش |
|---|---|
| `/Volumes/SanDisk/selo` | منبع git اصلی (origin این کلون) |
| `/Users/erfan/selo-qa` | کلون کاری روی APFS برای install/test/build |

همه تست‌ها و commitهای audit از `/Users/erfan/selo-qa` اجرا/ثبت می‌شوند و با `git push origin qa/full-audit` به SanDisk برمی‌گردند.

### پیش‌نیازها

```bash
export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"   # الزامی: پروژه PHP >=8.2 <8.3
php -v   # باید 8.2.x باشد (نه 8.5 سیستم)

# MySQL تست (Docker)
docker start selo-mysql || docker run -d --name selo-mysql \
  -e MYSQL_ROOT_PASSWORD=selo_test_root \
  -e MYSQL_DATABASE=selo_test \
  -e MYSQL_USER=selo \
  -e MYSQL_PASSWORD=selo_test \
  -p 3307:3306 mysql:8.0 \
  --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

cd /Users/erfan/selo-qa
composer install
npm ci
```

متغیرهای پیش‌فرض تست (مطابق `tests/Support/TestDatabase.php`):

- `SELO_TEST_DB_HOST=127.0.0.1`
- `SELO_TEST_DB_PORT=3307`
- `SELO_TEST_DB_NAME=selo_test`
- `SELO_TEST_DB_USER=selo`
- `SELO_TEST_DB_PASS=selo_test`
- `SELO_TEST_DB_PREFIX=t_`

## اسناد این پوشه

| فایل | محتوا |
|---|---|
| `phase-0-baseline.md` | نتایج baseline فاز ۰ + شواهد دستورها |
| `coverage-matrix.md` | ماتریس پوشش endpoint/core/React/DB |
| `bug-log.md` | ثبت باگ‌ها (شناسه، شدت، وضعیت) |
| `manual-test-checklist.md` | چک‌لیست دستی (فاز ۵) |
| `FINAL-REPORT.md` | گزارش نهایی (پس از اتمام همه فازها) |

## دستورهای سریع baseline

```bash
export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"
cd /Users/erfan/selo-qa
./vendor/bin/phpunit
./vendor/bin/phpstan analyse --configuration=phpstan.neon --memory-limit=512M
npm run build
npm run lint
composer audit
npm audit
```

## وضعیت فازها

| فاز | وضعیت |
|---|---|
| ۰ شناخت و آماده‌سازی | تکمیل‌شده (گزارش در phase-0-baseline.md) |
| ۱ Unit بک‌اند | شروع نشده |
| ۲ Integration | شروع نشده |
| ۳ امنیت | شروع نشده |
| ۴ فرانت | شروع نشده |
| ۵ دستی | شروع نشده |
| ۶ کیفیت/Mutation | شروع نشده |
| ۷ CI | شروع نشده |
