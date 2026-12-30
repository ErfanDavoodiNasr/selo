# ماتریس پوشش تست SELO

وضعیت‌ها: `none` | `partial` | `covered` | `manual-planned` | `blocked`  
هدف فازهای بعد: هیچ خانه‌ای بدون توجیه `none` نماند.

آخرین به‌روزرسانی: **2026-12-30**. PHPUnit روی PHP 8.2.37 و MySQL 8.0: **38 tests / 82 assertions**. Vitest: **۹ تست** در ۴ فایل.

---

## A) API Endpoints (`routes/api.php`)

| # | Method | Path | Controller | Unit | Integration | E2E | Manual | وضعیت فعلی / شواهد |
|---|---|---|---|---|---|---|---|---|
| 1 | POST | `/api/register` | AuthController::register | none | partial | none | planned | Feature: AuthSecurity؛ cookie/header regression افزوده شد |
| 2 | POST | `/api/login` | AuthController::login | none | partial | none | planned | Feature: AuthSecurity |
| 3 | POST | `/api/logout` | AuthController::logout | none | partial | none | planned | Feature جزئی |
| 4 | POST | `/api/token/refresh` | AuthController::refresh | none | partial | none | planned | نیاز به reuse/race |
| 5 | GET | `/api/me` | UserController::me | none | partial | none | planned | از طریق authz |
| 6 | POST | `/api/me` | UserController::update | none | none | none | planned | شامل تغییر رمز/revoke |
| 7 | PATCH | `/api/me/settings` | UserController::updateSettings | none | none | none | planned | last_seen_privacy |
| 8 | GET | `/api/users/search` | UserController::search | none | none | none | planned | LIKE/%/_/homoglyph |
| 9 | GET | `/api/users/{userId}` | UserController::getProfile | none | partial | none | planned | Adversarial/privacy |
| 10 | POST | `/api/groups` | GroupController::create | none | partial | none | planned | GroupAuthz |
| 11 | GET | `/api/groups/search` | GroupController::search | none | none | none | planned | SqlLike |
| 12 | POST | `/api/groups/join-by-link` | GroupController::joinByLink | none | partial | none | planned | |
| 13 | POST | `/api/groups/{token}/join` | GroupController::join | none | partial | none | planned | invite TTL |
| 14 | GET | `/api/groups/{groupId}/messages` | GroupMessageController::listMessages | none | partial | none | planned | |
| 15 | POST | `/api/groups/{groupId}/messages` | GroupMessageController::sendMessage | none | partial | none | planned | |
| 16 | POST | `/api/groups/{groupId}/invite` | GroupController::invite | none | partial | none | planned | |
| 17 | DELETE | `/api/groups/{groupId}/members/{memberId}` | GroupController::removeMember | none | partial | none | planned | GroupAuthz |
| 18 | POST | `/api/groups/{groupId}/leave` | GroupController::leave | none | partial | none | planned | |
| 19 | GET | `/api/groups/{slug}` | GroupController::info | none | partial | none | planned | |
| 20 | PATCH | `/api/groups/{groupId}` | GroupController::update | none | none | none | planned | mass-assignment |
| 21 | GET | `/api/conversations` | ConversationController::list | none | partial | none | planned | |
| 22 | POST | `/api/conversations` | ConversationController::start | none | partial | none | planned | تست برگشت شناسهٔ پایدار اضافه شد؛ race واقعی هنوز نیازمند اجرای چند اتصال است |
| 23 | POST | `/api/conversations/saved` | ConversationController::saved | none | none | none | planned | uniqueness |
| 24 | PATCH | `/api/conversations/settings` | ConversationController::updateSettings | none | none | none | planned | |
| 25 | POST | `/api/conversations/delete-for-me` | ConversationController::deleteForMe | none | none | none | planned | |
| 26 | POST | `/api/conversations/delete-for-everyone` | ConversationController::deleteForEveryone | none | none | none | planned | فقط پیام‌های خود |
| 27 | GET | `/api/messages` | MessageController::list | none | partial | none | planned | MessageAuthz |
| 28 | GET | `/api/unread-count` | MessageController::unreadCount | none | none | none | planned | concurrency |
| 29 | POST | `/api/messages` | MessageController::send | none | partial | none | planned | retry با client_id و مرز ۴۰۰۰ نویسه تست شد |
| 30 | POST | `/api/messages/edit` | MessageController::edit | none | partial | none | planned | edit دیگران + ویرایش بدون تغییر regression دارد |
| 31 | POST | `/api/messages/ack` | MessageController::ack | none | none | none | planned | ack دیگران |
| 32 | POST | `/api/messages/mark-read` | MessageController::markRead | none | none | none | planned | |
| 33 | GET | `/api/messages/status` | MessageController::status | none | none | none | planned | |
| 34 | PUT | `/api/messages/{id}/reaction` | MessageController::react | none | none | none | planned | rate/cooldown |
| 35 | DELETE | `/api/messages/{id}/reaction` | MessageController::removeReaction | none | none | none | planned | |
| 36 | GET | `/api/messages/{id}/reactions` | MessageController::reactions | none | none | none | planned | |
| 37 | POST | `/api/messages/delete-for-me` | MessageController::deleteForMe | none | partial | none | planned | |
| 38 | POST | `/api/messages/delete-for-everyone` | MessageController::deleteForEveryone | none | partial | none | planned | MessageAuthz |
| 39 | POST | `/api/uploads` | UploadController::upload | none | none | none | planned | MIME/quota/race |
| 40 | GET | `/api/stream` | StreamController::stream | none | none | none | planned | SSE leak/timeout |
| 41 | GET | `/api/poll` | StreamController::poll | none | none | none | planned | isolation |
| 42 | GET | `/api/media/{mediaId}` | MediaController::serve | none | partial | none | planned | MediaAuthz |
| 43 | POST | `/api/profile/photo` | ProfileController::uploadPhoto | none | none | none | planned | |
| 44 | POST | `/api/profile/photo/active` | ProfileController::setActive | none | none | none | planned | IDOR |
| 45 | DELETE | `/api/profile/photo/{photoId}` | ProfileController::deletePhoto | none | none | none | planned | IDOR |

**Web (غیر API):**

| Path | نقش | Unit | Integration | E2E | Manual | وضعیت |
|---|---|---|---|---|---|---|
| `GET /*` fallback | SPA shell + redirect install | none | none | none | planned | نیاز به تست install/uninstalled |
| `/install` | نصب‌گر | partial | none | none | planned | InstallerCleanup unit فقط |

---

## B) Core services (`app/core/*`)

| فایل | متدهای عمومی اصلی | Unit | Integration | وضعیت / شکاف |
|---|---|---|---|---|
| Auth.php | issueToken, decode/userFromToken, revoke, CSRF, requireUser | partial | partial | JWT: expired/alg=none/weak secret هست؛ nbf/kid/HS-RS/refresh reuse/clock skew نیست |
| Database.php | init, isSafePrefix, isSafeIdentifier, tableExists | none | partial | prefix injection باید unit شود |
| DbUtils.php | isUniqueViolation | none | none | |
| Filesystem.php | ensureDir, modes | none | none | |
| ImageSafety.php | validateForDecode | none | none | pixel bomb / corrupt |
| InstallerCleanup.php | removeIfPresent, isInstallRequest | partial | none | GuardTest |
| JsonExit.php | statusCode | none | none | trivial |
| LaravelValidator.php | passes | none | none | |
| LastSeenService.php | touch, statusFor, privacy | none | none | نشت privacy |
| LogContext.php | getters/setters | none | none | |
| LogRotator.php | append | none | none | |
| LogSanitizer.php | sanitizeMessage/Context | none | none | CRLF/secret scrub |
| Logger.php | info/error/handlers | none | none | |
| MediaLifecycleService.php | quotas, pending GC, deleteIfUnreferenced | none | none | race quota |
| MessageAccessService.php | requireReadableMessage | partial | partial | Unit موجود |
| MessageAttachmentService.php | hydrate | none | none | |
| MessageMediaService.php | normalizeMediaIds, loadUserMedia | none | none | |
| MessageReactionService.php | allowed/hydrate/summary | none | none | |
| MessageReceiptService.php | hydrate, unread, markRead, status | none | none | monotonicity |
| MessageRepository.php | list/poll/hydrate/visibility | none | partial | |
| PresenceService.php | ping, onlineMap | none | none | |
| QuotaExceededException.php | statusCode | none | none | trivial |
| RateLimiter.php | login/endpoint/reaction limits | none | none | XFF bypass |
| Request.php | json/param/header | none | none | JSON خراب → 400 |
| RequestGuard.php | guardWrite, body/array limits | none | none | |
| Response.php | json | none | none | |
| SchemaMigrator.php | applyFile/Sql/indexes | none | partial | از TestDatabase |
| SecurityHeaders.php | web/api headers | none | none | |
| SqlLike.php | escape, prefixPattern | none | none | wildcard injection |
| UploadPaths.php | mediaDir/baseDir | none | none | traversal |
| Utils.php | base64Url encode/decode | none | via Auth | |
| Validator.php | username/email/password/… | partial | none | ValidatorTest |

---

## C) Controllers — سناریوهای دامنه (فراتر از جدول A)

| دامنه | سناریوهای الزامی فاز ۱–۲ | وضعیت |
|---|---|---|
| Auth | duplicate username/email case/unicode, weak/long password, timing, brute force, multi-device, password change revoke | partial |
| DM | self-chat, missing user, concurrent start, empty/huge body, edit/delete/reply/forward/reaction edge | partial |
| Saved | uniqueness, owner-only | none |
| Groups | empty/long name, LIKE injection, invite guess/expiry/reuse, concurrent join, leave last owner, non-admin remove | partial |
| Profile | multi photo, activate others’ photo, last-seen privacy via poll/SSE/search | none |
| Media | unauthorized download, Range, headers, spoof MIME, polyglot, traversal filename | partial |
| Realtime | ordering, dedupe, Last-Event-ID, reconnect, cross-user leak, buffering | none |
| Concurrency | unread, quota, refresh reuse, duplicate conversation, deadlocks | none |

---

## D) Database tables (`database/schema.sql`)

| جدول | Unit schema | Integration | Migration/idempotency | وضعیت |
|---|---|---|---|---|
| users | none | partial | via SchemaMigrator in tests | partial |
| user_presence | none | none | none | none |
| user_profile_photos | none | none | none | none |
| media_files | none | partial | none | partial |
| media_upload_state | none | none | none | none |
| media_usage | none | none | none | none |
| conversations | none | partial | UNIQUE/race | partial |
| groups | none | partial | none | partial |
| group_members | none | partial | none | partial |
| messages | none | partial | none | partial |
| message_attachments | none | none | none | none |
| message_receipts | none | none | none | none |
| message_reactions | none | none | none | none |
| user_conversation_settings | none | none | none | none |
| message_deletions | none | partial | none | partial |
| revoked_tokens | none | partial | none | partial |
| refresh_tokens | none | partial | none | partial |
| group_invite_tokens | none | partial | none | partial |
| login_attempts | none | none | none | none |
| reaction_rate_limits | none | none | none | none |
| endpoint_rate_limits | none | none | none | none |

یادداشت: تست روی **MySQL 5.7** و **MariaDB 10.2** هنوز اجرا نشده (فاز ۰ فقط MySQL 8).

---

## E) Frontend React

### Components

| فایل | Unit/RTL | E2E | Manual | وضعیت |
|---|---|---|---|---|
| App.jsx | none | none | planned | |
| AuthScreen.jsx | none | none | planned | |
| Sidebar.jsx | none | none | planned | |
| ChatPanel.jsx | none | none | planned | |
| MessageBubble.jsx | partial | none | planned | XSS-safe text، aria menu، Escape؛ یک RTL test |
| messenger.css | none | none | partial | حالت‌های hover/pressed/focus یکدست؛ reduced motion؛ بدون visual regression test |
| SettingsDialog.jsx | none | none | planned | a11y focus trap |
| UserProfileDialog.jsx | none | none | planned | |
| GroupProfileDialog.jsx | none | none | planned | |
| LocalEmojiPicker.jsx | none | none | planned | ZWJ/skin |
| AppleEmoji.jsx | none | none | planned | missing PNG |
| PhotoCarousel.jsx | none | none | planned | |
| UploadProgress.jsx | none | none | planned | |
| Icon.jsx | none | none | planned | |

### Hooks / lib / utils

| فایل | Unit | E2E | وضعیت |
|---|---|---|---|
| useMessenger.js | none | none | token refresh storm, optimistic |
| useRealtime.js | none | none | |
| useRealtimeEvents.js | none | none | |
| useRealtimePoll.js | none | none | cleanup/leak |
| useRealtimeSse.js | none | none | reconnect backoff |
| lib/api.js | partial | none | 401→single refresh برای درخواست‌های موازی با Vitest پوشش داده شد |
| lib/apiTypes.js | none | none | |
| lib/config.js | none | none | |
| lib/notify.js | none | none | |
| lib/realtime.js | none | none | |
| lib/serviceWorker.js | none | none | + `public/sw.js` |
| utils/chat.js | none | none | |
| utils/emoji.js | none | none | |
| utils/messageBody.jsx | partial | none | Vitest: empty/XSS-as-text/Persian+ZWNJ |
| components/MessageEditDialog.jsx | partial | none | ذخیره، خطای API، Escape، ورودی خالی |
| utils/messagePreview.js | none | none | |
| utils/messages.js | none | none | |
| utils/password.js | none | none | |

### ابزار فرانت

Vitest / RTL / MSW / Playwright / axe در `package.json` به‌عنوان **devDependencies** هستند. Vitest به 5.1.2 و jsdom به 31.3.0 ارتقا یافتند؛ `npm audit` صفر مورد گزارش می‌کند. browser binaries Playwright نصب نشده‌اند.

---

## F) امنیت / Infra (ماتریس OWASP سطح بالا)

| حوزه | Unit | Integration | Manual/Apache | وضعیت |
|---|---|---|---|---|
| SQL injection (query concat + prefix) | none | none | planned | grep نشان‌دهنده prepare غالب است؛ prefix در شناسه جدول الحاق می‌شود → نیاز تست `isSafePrefix` |
| XSS ذخیره‌شده (پیام/نام/bio/filename) | none | none | planned | |
| CSRF cookie writes | none | partial | planned | |
| IDOR/BOLA همه idها | none | partial | planned | Adversarial شروع شده |
| Upload RCE / polyglot / .htaccess | none | none | planned | |
| Path traversal uploads | none | none | planned | |
| SSRF | none | none | planned | ابتدا تأیید وجود/عدم fetch سمت سرور |
| Security headers / cookies flags | none | none | planned | `.htaccess` خوانده شد؛ تست Apache واقعی نه |
| Secrets via web (config/vendor/storage/.git) | none | none | blocked/partial | نیاز Apache؛ PHP built-in server کافی نیست |
| Installer lock after install | partial | none | planned | |
| Log secret scrub / CRLF | none | none | planned | |
| Dependency CVE | n/a | n/a | `npm audit --audit-level=low` و `composer audit` هر دو صفر |
| DoS body/JSON depth/ReDoS | none | none | planned | |

---

## G) خلاصه شکاف پوشش (فاز ۰)

| لایه | تقریبی covered/partial | none غالب |
|---|---|---|
| API 45 endpoint | ~20 partial از authz موجود | بقیه + تقریباً همه validation matrix |
| Core 32 | Auth/Validator/MessageAccess/InstallerCleanup | بقیه |
| DB 21 | چند جدول از طریق feature | اکثر جداول بدون assert مستقیم |
| React | 0 | همه |
| E2E | 0 | همه |
| Coverage % | اندازه‌گیری نشده (بدون pcov/xdebug) | — |

این ماتریس در هر فاز با تغییر وضعیت خانه‌ها به‌روز می‌شود؛ حذف یا ضعیف‌کردن تست برای سبز شدن ممنوع است.
