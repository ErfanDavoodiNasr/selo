# SELO Performance Docs

شاخه: `perf/full-optimization`

| فایل | نقش |
|---|---|
| `baseline.md` | اعداد قبل از هر بهینه‌سازی |
| `results.md` | جدول قبل/بعد تجمعی |
| `changelog.md` | هر تغییر با عدد |
| `FINAL-REPORT.md` | گزارش پایانی (فاز ۷) |
| `lighthouse/` | خروجی خام LH |
| `_bench-api-latest.json` | آخرین bench API |

## بازتولید سریع baseline

```bash
export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"
cd /Users/erfan/selo-qa   # کلون SSD؛ SanDisk برای vendor مناسب نیست

# DB
docker start selo-mysql
php scripts/perf/seed-large.php --users=2000 --conversations=1000 --messages=100000 --groups=500

# Server (شبیه محدودیت حافظه)
php -c /tmp/selo-perf-php.ini -S 127.0.0.1:8088 -t public scripts/perf/router.php

# API
php scripts/perf/bench-api.php --base=http://127.0.0.1:8088 --runs=11

# Lighthouse (۵ بار)
export CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
npx lighthouse http://127.0.0.1:8088/ --preset=desktop --output=json --output-path=docs/perf/lighthouse/recheck
```
