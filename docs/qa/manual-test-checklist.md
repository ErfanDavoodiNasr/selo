# چک‌لیست تست دستی SELO

پر می‌شود در **فاز ۵**. شناسه‌ها از الان رزرو شده‌اند تا در ماتریس ارجاع داده شوند.

وضعیت: `pending` | `pass` | `fail` | `blocked`

| ID | پیش‌شرط | مراحل | انتظار | واقعی | شواهد | وضعیت |
|---|---|---|---|---|---|---|
| M-INSTALL-01 | ZIP release تازه‌ساخت | نصب روی شبیه cPanel بدون Node/Composer | installer موفق، config نوشته، installer قفل | — | — | pending |
| M-INSTALL-02 | DB اشتباه / prefix عجیب | ورودی‌های غلط installer | خطای تمیز بدون نشت credential | — | — | pending |
| M-ZIP-01 | ZIP از workflow/اسکریپت | لیست محتویات | بدون `.git`/`tests`/`node_modules`/secrets؛ با assets/emojis/vendor | — | — | pending |
| M-HTACCESS-01 | Apache واقعی | درخواست به `/vendor` `/config` `/storage` | 403 | — | — | pending |
| M-UPGRADE-01 | دیتای v1.2.x | ارتقا به v1.3.0 | داده حفظ، schema سازگار | — | — | pending |
| M-BROWSER-01 | Chrome/Firefox/WebKit | فلوی اصلی چت | بدون overflow/خطای کنسول بحرانی | — | — | pending |
| M-HOST-01 | `disable_functions=exec`, بدون ffmpeg | آپلود ویدیو/ویس | شکست کنترل‌شده، نه 500 خام | — | — | pending |
| M-SSE-01 | max_execution_time کوتاه | SSE طولانی | reconnect/fallback به poll | — | — | pending |
| M-LOG-01 | بعد از سناریوها | خواندن `storage/logs` | بدون exception/secret غیرمنتظره | — | — | pending |

جزئیات و اسکرین‌شات‌ها در فاز ۵ اضافه می‌شوند.
