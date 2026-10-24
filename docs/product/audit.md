# ممیزی محصول و کد — SELO (فاز ۰)

تاریخ: 2026-10-24  
شاخه: `feat/selo-v2-polish`  
محدوده: **بدون تغییر رفتار/کد محصول** — فقط مشاهده و سند.  
شواهد UI: `docs/product/screenshots/`  
محیط: PHP 8.2 built-in + `config.perf.php` + MySQL seed (۲۰۰۰ کاربر / ۱۰۰ک پیام).

---

## ۱) سلامت کد

### ۱.۱ اندازه و تمرکز پیچیدگی

| ناحیه | مشاهده |
|---|---|
| PHP دامنه | ~۷۸۰۰ خط در `app/controllers` + `app/core` (~۴۲ فایل) |
| بزرگ‌ترین‌ها | `UploadController` ~۶۷۴، `GroupController` ~۶۶۰، `MessageController` ~۶۲۰، `MediaLifecycleService` ~۵۳۱، `useMessenger.js` ~۵۳۰ |
| سبک | تقریباً همهٔ منطق `public static` (~۱۷۶ متد) — تست‌پذیر است ولی DI/mock سخت و state پنهان (`Auth::$user`, flags در AuthController) دارد |
| فرانت | ۱۳ کامپوننت؛ state عمدتاً در یک هوک غول (`useMessenger`) — coupling بالا UI↔API↔realtime |

### ۱.۲ تکرار / بوی کد

- **ارسال پیام DM vs گروه:** منطق مشابه در `MessageController::send` و `GroupMessageController::sendMessage` (client_id، attachments، reply/forward).
- **لیست پیام‌ها:** دو مسیر جدا با hydrate مشترک در `MessageRepository` (خوب) ولی کنترلر هنوز boilerplate تکراری دارد.
- **DDL در runtime:** `ConversationController` گاهی `CREATE TABLE IF NOT EXISTS` برای settings — بوی schema drift کنار `schema.sql`.
- **فرانت:** `window.prompt` برای edit پیام؛ reaction فعلاً hardcode `👍` در `useMessenger` — UX ناقص نه فقط بوی کد.
- **TODO/FIXME در کد:** practically خالی (جست‌وجو نتیجه‌ی معنادار نداد) — بدهی بیشتر ساختاری است تا comment.

### ۱.۳ وابستگی و کیفیت ایستا

| ابزار | وضعیت |
|---|---|
| PHPStan | level **3** (پایین برای Staff bar) |
| PHPUnit | ۳۱ تست، تمرکز authz — پوشش دامنه/UX ناچیز |
| Vitest | ۳ تست smoke |
| Playwright E2E | scaffold؛ browser قبلاً نصب ناقص بود — برای این ممیزی از `channel: 'chrome'` استفاده شد |
| knip/madge/phpcpd | در فاز ۰ اجرا نشد (نصب شبکه/زمان) — ⚠️ تأییدنشده برای dead-export دقیق JS |
| composer/npm audit | آسیب‌پذیری‌های شناخته‌شده از فاز QA/perf (Laravel advisory و vitest dev) |

### ۱.۴ قراردادهای ناسازگار

- پاسخ‌ها عموماً `{ok, error|data}` ولی بعضی مسیرها `exit`/binary media بدون JSON.
- Auth media: `Auth::user` + fallback cookie دستی در `MediaController` جدا از `requireUser`.
- تاریخ UI: اعداد فارسی در لیست چت دیده شد؛ تقویم شمسی کامل ⚠️ تأییدنشده / احتمالاً غایب.
- نمایش `@user1` در هدر شبیه برش ایمیل/`username` — به نظر باگ نمایش (اسکرین‌شات authenticated).

### ۱.۵ ریسک فنی برای refactor امن

- بدون characterization بیشتر روی Upload/Group/Message، تقسیم فایل‌های ۶۰۰خطی خطر رگرسیون دارد.
- static + `$GLOBALS['config']` + خروجی side-effect (`Response::json` never) الگوی تست HTTP را وابسته به `TestServer` کرده.

---

## ۲) ممیزی UX (شاهد اسکرین‌شات + کد)

### ۲.۱ جریان‌های مشاهده‌شده

| جریان | شاهد | یافته |
|---|---|---|
| Login/Register موبایل+دسکتاپ | `login-*.png` | کارت تمیز، RTL درست، segmented ورود/ثبت‌نام؛ **بدون** forgot-password، بدون توضیح خطا روی صفحه خالی، بدون skeleton برند قوی‌تر |
| لیست چت دسکتاپ | `chats-desktop.png` | دو پنل؛ empty state با برند؛ فیلتر همه/خصوصی/گروه؛ saved messages؛ آواتار حروفی |
| لیست چت موبایل | `chats-mobile.png` | لیست کامل‌صفحه؛ فیلترها هست؛ حس «اپ موبایل اول» متوسط — هنوز شبیه وب جمع‌شده |
| چت باز | تلاش برای باز کردن؛ اسکرین مشابه لیست ماند | ⚠️ تعامل کلیک روی ردیف در اتوماسیون پایدار نبود — باز بودن چت در این ممیزی کامل تأیید نشد |
| شبکه خارجی | Playwright request log | **صفر** درخواست cross-origin روی login/لیست |

### ۲.۲ شکاف‌های UX نسبت به Telegram/WhatsApp-level

**فیدبک و وضعیت**
- Optimistic send هست ولی وضعیت‌های delivered/seen در حباب به‌صورت غنی (تیک آبی و…) از کد UI محدود به نظر می‌رسد — receipts در بک‌اند هست.
- Edit با `window.prompt` — غیرقابل‌قبول برای محصول نهایی.
- Reaction UI ابتدایی (یک ایموجی ثابت از هوک).
- Toast ساده؛ undo برای حذف دیده نشد.
- نوار «در حال اتصال…» / offline queue ارسال ⚠️ غایب یا ضعیف.

**ناوبری و چیدمان**
- دسکتاپ: پنل خالی بزرگ وقتی چتی انتخاب نشده — خوب؛ ولی بدون میان‌بر Ctrl+K / keyboard nav.
- موبایل: stack/swipe-back ژست‌گونه تلگرامی دیده نشد.
- Context menu پیام وجود دارد (MessageBubble) ولی bottom-sheet موبایل استاندارد تأیید نشد.

**لیست چت**
- Mute در schema/API settings هست؛ کنترل واضح UI برای mute/archive/pin-chat در اسکرین لیست دیده نشد (pin پیام در چت هست).
- Unread badge شمارنده روی ردیف ⚠️ در اسکرین seed واضح نبود.
- همه پیش‌نمایش‌ها `msg-1000` به‌خاطر seed — ولی UI پیش‌نمایش را یکنواخت نشان می‌دهد (فاصله زیاد تا timestamp).

**پروفایل/تنظیمات**
- Settings dialog و theme light/dark در کد هست (`localStorage selo-theme`)؛ auto `prefers-color-scheme` ⚠️ تأییدنشده.
- هدر `@user1` بریده‌شده — باگ polish.

**دسترس‌پذیری**
- LH قبلی: A11y 89 (contrast، aria-required-children).
- Icon-only buttons نیاز به `aria-label` دارند (الگوی Icon بدون متن).
- `aria-live` برای پیام جدید ⚠️ تأییدنشده.

**PWA**
- `sw.js` هست؛ `manifest.webmanifest` غایب بود (SPA fallback) — نصب‌پذیری ناقص.

**ریزه‌کاری‌های حس محصول**
- صدا/haptic/wallpaper چت غایب.
- تاریخ جداکننده / «پیام‌های نخوانده» جداکننده ⚠️ غایب یا ضعیف.
- Typing indicator غایب.
- جست‌وجوی داخل مکالمه غایب (جست‌وجوی کاربر/گروه در سایدبار هست).

---

## ۳) Gap analysis با Telegram / WhatsApp / Signal

راهنما: امکان‌پذیری = روی cPanel + بدون اینترنت بین‌الملل + بدون Redis/cron تضمینی.

| قابلیت | وضعیت SELO | ارزش کاربر | امکان‌پذیری هاست | هزینه | ریسک | حکم |
|---|---|---|---|---|---|---|
| چت ۱‑۱ / گروه / رسانه | هست | حیاتی | بله | — | — | پایه |
| Reply / forward / edit / delete | هست (UX ضعیف edit) | بالا | بله | کم | کم | 🟢 polish |
| Receipts delivered/seen | بک‌اند هست؛ UI ناقص | بالا | بله | کم | کم | 🟢 |
| Optimistic send | جزئی | بالا | بله | کم | متوسط | 🟢 تکمیل |
| Reaction | API هست؛ UI ضعیف | متوسط | بله | کم | کم | 🟢 |
| Pin پیام + mute (settings) | API/schema جزئی | متوسط | بله | کم | کم | 🟢 تکمیل UI |
| Theme dark/light | هست | متوسط | بله | کم | کم | 🟢 auto+polish |
| Presence / last seen | هست + privacy | بالا | بله | کم-متوسط | متوسط (poll cost) | 🟡 |
| Typing indicator | نیست | بالا | بله با مصالحه (poll سبک/بیت در presence) | متوسط | متوسط بار | 🟡 |
| Draft per-chat | draft سراسری فقط | بالا | بله (localStorage) | کم | کم | 🟢 |
| Offline send queue | نیست | بالا | بله (IndexedDB) | متوسط | متوسط sync | 🟡 |
| جست‌وجوی داخل چت | نیست | بالا | بله (LIKE/FULLTEXT محدود) | متوسط | perf DB | 🟡 |
| Archive / pin chat / folders | mute هست؛ archive/folder نیست | متوسط | بله | متوسط | کم | 🟡 |
| Multi-select / batch forward | نیست | متوسط | بله | متوسط | authz | 🟡 |
| Voice UX پیشرفته (waveform/speed) | ویس پایه | متوسط | بله | متوسط | کم | 🟡 |
| Media gallery + lightbox | carousel جزئی | بالا | بله | متوسط | کم | 🟡 |
| Group roles/permissions غنی | owner/member پایه | بالا | بله | متوسط-زیاد | امنیتی | 🟡 |
| Invite link مدیریت‌شده | هست (TTL) | بالا | بله | کم-متوسط | امنیتی | 🟢 harden+UI |
| Poll در گروه | نیست | متوسط | بله | متوسط | کم | 🟡 |
| Block/report | نیست | بالا | بله | متوسط | moderation | 🟡 |
| Sessions / logout دیگر دستگاه‌ها | refresh revoke روی تغییر رمز؛ لیست دستگاه نیست | متوسط | بله | متوسط | امنیتی | 🟡 |
| 2FA TOTP | نیست | متوسط | بله (local) | متوسط | بازیابی | 🟡 |
| Disappearing messages | نیست | متوسط | بله (lazy GC) | متوسط | privacy/consistency | 🟡 |
| Admin panel | نیست | بالا برای self-host | بله | زیاد | Critical authz | 🟡/🔴 |
| Backup/restore از UI | نیست | بالا برای هاست | بله با محدودیت memory | زیاد | داده | 🟡 |
| In-app update ZIP | installer هست؛ updater محصولی ضعیف | بالا | بله | زیاد | migration | 🟡 |
| Web Push | نیست | متوسط | **مشکل دسترسی FCM/Mozilla در ایران** | — | اتکا به خارج | 🔴 غیر ستون اصلی |
| Calls WebRTC | نیست | بالا | **نیاز STUN/TURN** | — | خارج/سرور | 🔴 غیرممکن بدون زیرساخت |
| E2EE واقعی | نیست | بالا برای برخی | پیچیده روی هاست+چند دستگاه | خیلی زیاد | ادعای امنیتی | 🔴 پروژه جدا |
| Link preview اینترنتی | نیست | متوسط | خلاف قید no-external | — | — | 🔴 ممنوع مگر local-only |
| Stickers pack ابری | نیست | متوسط | فقط self-hosted | متوسط | حجم ZIP | 🟡 اختیاری local |
| CDN fonts/analytics | نیست (خوب) | — | باید همین بماند | — | — | حفظ |

---

## ۴) جمع‌بندی ممیزی

**نقاط قوت:** RTL و هویت فارسی پایه، self-hosted بودن، authz نسبتاً جدی، realtime بدون WebSocket، optimistic اولیه، پین پیام/میوت در داده، saved messages، فیلتر لیست.

**بزرگ‌ترین فاصله تا حس تلگرام/واتساگ:** micro-interactions و وضعیت پیام، typing/presence ملموس، جست‌وجوی داخل چت، صف آفلاین، گالری رسانه، نقش گروه، ادمین هاست، PWA/manifest، و polish بصری (آواتار، فاصله‌ها، empty/error، حذف `prompt`).

**بزرگ‌ترین بدهی کد:** هوک/کنترلرهای ۶۰۰خطی، تکرار send مسیرها، PHPStan پایین، نبود design system، نبود E2E پایدار.

---

## ۵) محدودیت‌های این ممیزی

- اسکرین «چت باز با حباب‌ها» پایدار گرفته نشد (کلیک لیست در اتوماسیون).
- knip/madge/phpcpd اجرا نشد.
- Firefox/WebKit و a11y axe کامل روی authenticated اجرا نشد.
- Apache واقعی / `.htaccess` در این فاز دوباره سنجیده نشد.
