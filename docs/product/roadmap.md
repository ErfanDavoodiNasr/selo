# نقشه راه اولویت‌دار — SELO v2 polish

منبع: `docs/product/audit.md`  
تاریخ: 2026-10-24  
قانون: **بدون تأیید مالک، فیچر محصولی اضافه نمی‌شود.** Refactor بدون تغییر رفتار و رفع باگ واضح مجاز است.

شناسه‌ها برای رأی‌گیری: `QW-*` / `CORE-*` / `LONG-*`

---

## 🟢 Quick wins — ارزش بالا / هزینه کم

| ID | مورد | چرا | طراحی کوتاه (هاست‌دوست) | DB/API | ریسک | تخمین | معیار پذیرش |
|---|---|---|---|---|---|---|---|
| QW-1 | Design tokens + کامپوننت پایه (Button/Input/Modal/Toast/Avatar/Skeleton) | یکدستی بصری و a11y | CSS variables؛ بدون lib سنگین | — | کم | S | LH A11y↑؛ بدون رگرسیون visual شدید |
| QW-2 | وضعیت پیام در UI (ارسال/✓/✓✓/ناموفق+retry) روی receipts موجود | حس لحظه‌ای | map `client_id` + receipts؛ بدون endpoint جدید اجباری | خواندن API موجود | کم | S | تیک‌ها در DM درست؛ fail→retry |
| QW-3 | Draft per-chat در `localStorage` | از دست نرفتن متن | کلید per `chat_type:id` | — | کم | XS | تعویض چت draft را حفظ کند |
| QW-4 | جایگزینی `window.prompt` edit با modal درون‌برنامه | UX حرفه‌ای | Modal + focus trap | API edit موجود | کم | XS | Esc/ذخیره/لغو؛ a11y |
| QW-5 | Reaction picker واقعی (نه فقط 👍) | قابلیت موجود زنده شود | bottom sheet/popover از emoji محلی | API reaction موجود | کم | S | انتخاب چند اموجی مجاز |
| QW-6 | Mute/Pin-chat از UI لیست (API settings هست) | کنترل‌های نیمه‌کاره | swipe یا منوی ردیف | `PATCH /conversations/settings` | کم | S | mute/pin در لیست پایدار |
| QW-7 | جداکننده تاریخ + «پیام‌های نخوانده» | اسکن مکالمه | فقط فرانت روی لیست پیام | — | کم | S | جداکننده‌ها در RTL درست |
| QW-8 | `manifest.webmanifest` + آیکن maskable + بنر «نسخه جدید» | PWA ناقص | فایل در `public/`؛ SW موجود | — | کم | S | Lighthouse PWA/SEO بهتر؛ صفر خارجی |
| QW-9 | اصلاح نمایش `@username` بریده‌شده در هدر | باگ polish | فقط UI | — | کم | XS | نمایش درست username |
| QW-10 | Theme auto (`prefers-color-scheme`) + انتقال نرم | تم موجود کامل شود | CSS + localStorage override | — | کم | XS | سه حالت light/dark/auto |
| QW-11 | Empty/error/skeleton فارسی یکدست | اعتماد | کامپوننت EmptyState | — | کم | S | همه صفحات کلیدی پوشش |
| QW-12 | `aria-label` روی دکمه‌های آیکن‌دار | A11y 89→↑ | props اجباری Icon/Button | — | کم | XS | axe critical صفر روی shell |

---

## 🟡 فیچرهای اصلی (نیاز به تأیید)

| ID | مورد | چرا | طراحی کوتاه | DB/API | ریسک | تخمین | معیار پذیرش |
|---|---|---|---|---|---|---|---|
| CORE-1 | Typing indicator + presence ملموس | حس زنده بودن | بیت typing با TTL کوتاه در جدول presence یا ephemeral row؛ حمل با poll/SSE موجود؛ rate محدود | جدول کوچک یا ستون؛ event در poll | متوسط بار | M | نشان «در حال نوشتن…» با privacy؛ بدون انفجار درخواست |
| CORE-2 | Offline outbox (IndexedDB) + sync | اینترنت ضعیف ایران | صف ارسال؛ replay بعد از online؛ idempotent با `client_id` موجود | — / استفاده send موجود | متوسط | M | قطع شبکه→صف→ارسال خودکار |
| CORE-3 | جست‌وجوی داخل مکالمه | قابلیت ضروری | API `q` + keyset؛ ایندکس `(conversation_id, id)` / FULLTEXT اگر 5.7 اجازه | endpoint جدید | perf | M | نتیجه <300ms p95 روی ۱۰۰ک پیام در چت داغ |
| CORE-4 | گالری رسانه چت + lightbox | مرور عکس/فایل | API لیست media per chat؛ lazy | endpoint/query | متوسط | M | swipe/zoom/download؛ authz |
| CORE-5 | Voice UX (waveform، سرعت پخش، پیش‌نمایش) | ویس پایه ضعیف | فقط فرانت + فایل محلی | — | کم | M | ضبط→پیش‌نمایش→ارسال؛ سرعت ۱×/۱.۵×/۲× |
| CORE-6 | نقش‌ها/مجوز گروه + مدیریت invite | ادمین گروه واقعی | role permissions؛ revoke/expire invite UI | schema group_members/invites | امنیتی | L | غیرمالک نتواند kick/تغییر بدون حق |
| CORE-7 | Block کاربر + مخفی‌سازی چت | ایمنی اجتماعی | جدول blocks؛ فیلتر search/start/poll | جداول+API | authz | M | بلاک‌شده پیام/جست‌وجو نبینید |
| CORE-8 | لیست sessionها و logout دیگران | کنترل حساب | ذخیره user-agent/hash refresh؛ revoke انتخابی | refresh_tokens enrich | امنیتی | M | نمایش دستگاه‌ها؛ خروج یکی/همه |
| CORE-9 | Multi-select پیام (حذف/فوروارد دسته‌ای) | قدرت کاربر | UI + API batch محدود | endpoints batch | متوسط | M | سقف تعداد؛ authz هر پیام |
| CORE-10 | Archive چت | نظم لیست | flag در settings | ستون/جدول settings | کم | S-M | آرشیو از لیست اصلی خارج |
| CORE-11 | پنل Admin هاست | ارزش self-host | نقش admin در config یا جدول؛ آمار COUNT تقریبی؛ بدون ابزار خارجی | users.role یا config | **Critical** | L | فقط admin؛ تست IDOR؛ بدون نشت داده |
| CORE-12 | Health + updater ZIP درون‌برنامه | عملیات بدون SSH | صفحه/endpoint سلامت؛ اعمال schema migrator از UI | installer reuse | migration | L | آپدیت v1.3→جدید بدون از دست رفتن داده |
| CORE-13 | Format متن امن (bold/italic/code/link) | غنای پیام | subset Markdown→React nodes؛ بدون HTML خام | اختیاری | XSS | M | XSS تست‌ها قرمز نشوند |
| CORE-14 | Mention در گروه | گروه‌های شلوغ | parse `@user` + notify در poll | اختیاری index | متوسط | M | کلیک mention→پروفایل |
| CORE-15 | فشرده‌سازی تصویر سمت کلاینت قبل از آپلود | اینترنت ضعیف | canvas/bitmap compress | — | کیفیت عکس | S-M | حجم آپلود↓ بدون شکستن EXIF حساس |

---

## 🔴 بلندمدت / پرریسک یا غیرممکن روی قیود فعلی

| ID | مورد | حکم | جایگزین واقع‌بینانه |
|---|---|---|---|
| LONG-1 | WebRTC voice/video | **غیرممکن** بدون STUN/TURN (معمولاً خارجی یا سرور جدا) | ننویس؛ در محصول وعده نده |
| LONG-2 | Web Push به‌عنوان ستون | **نامناسب** برای کاربران ایران (FCM/Mozilla/Apple) | اعلان درون‌برنامه: عنوان تب، صدا local، `Notification` وقتی permission و تب مخفی |
| LONG-3 | E2EE واقعی | پروژه جدا؛ پیچیدگی کلید/چنددستگاه/جست‌وجو/گروه | فعلاً TLS+authz+اختیاری disappearing؛ بدون ادعای E2EE |
| LONG-4 | Link preview از اینترنت | خلاف قید no-external | فقط تشخیص URL و باز شدن با تأیید کاربر؛ بدون fetch سرور |
| LONG-5 | Stickers ابری / bot platform | خارج از محدوده هاست ساده | پک استیکر local اختیاری در ZIP جدا |
| LONG-6 | Full Telegram parity (stories, channels, miniapps) | over-scope | تمرکز messenger خصوصی/گروه کوچک |

---

## ترتیب پیشنهادی اجرا (پس از تأیید)

1. **Refactor بدون رفتار** موازی با QW (تقسیم `useMessenger`، استخراج SendMessageService) — نیاز به تأیید فیچر ندارد.  
2. بسته **QW-1…QW-12** در ۱–۲ اسپرینت.  
3. از COREها فقط موارد تأییدشدهٔ مالک، هر کدام commit/تست جدا.  
4. CORE-11/12 فقط با مدل تهدید مکتوب و تست امنیتی سخت.

---

## خارج از رأی فیچر (اجرا می‌شود مگر مخالفت کنی)

- Characterization تست برای Upload/Message/Group قبل از split بزرگ  
- بالا بردن تدریجی PHPStan با رفع واقعی  
- به‌روزرسانی `CLAUDE.md` همزمان با هر تغییر معنادار  
- حفظ بودجه perf (بدون پسرفت LH mobile 84 به‌عنوان کف فعلی؛ هدف بعدی بهبود)

---

## سؤال‌های تصمیم از مالک

در پیام فاز ۱ به‌صورت گزینه‌ای پرسیده می‌شود:

1. کدام بسته QW را همین الان شروع کنیم؟ (همه / فقط UI-system / فقط chat-status / سفارشی)  
2. از CORE کدام ۱–۳ مورد اولویت اول است؟  
3. Admin panel در v1.4 باشد یا عقب بیفتد؟  
4. Typing را می‌خواهی حتی اگر هزینه poll کمی بالا برود؟  
5. نسخه هدف بعدی: v1.4.0 (additive) یا v2.0.0 (اجازه breaking با migration)؟  
