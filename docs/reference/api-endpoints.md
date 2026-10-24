# API Endpoints (منبع حقیقت: `routes/api.php`)

همه از طریق `ApiActionController::call` اجرا می‌شوند. پیشوند URL: `/api`.

Auth: `yes` = `Auth::requireUser` (یا معادل)؛ `cookie/bearer` = توکن از کوکی یا `Authorization: Bearer`.  
CSRF: برای write با کوکی (`X-CSRF-Token`)؛ logout با Bearer بدون CSRF مجاز است.  
RL = rate limit endpoint اختصاصی در `config` (`register`/`login`/`upload`/`send`/`ack`/…).

| Method | Path | Handler | Auth | Notes |
|---|---|---|---|---|
| POST | `/register` | AuthController::register | no | RL register |
| POST | `/login` | AuthController::login | no | RL login؛ timing-safe dummy hash |
| POST | `/logout` | AuthController::logout | token optional | CSRF مگر Bearer |
| POST | `/token/refresh` | AuthController::refresh | refresh cookie | rotation + reuse lock |
| GET | `/me` | UserController::me | yes | |
| POST | `/me` | UserController::update | yes | password change → revoke sessions |
| PATCH | `/me/settings` | UserController::updateSettings | yes | last_seen_privacy |
| GET | `/users/search` | UserController::search | yes | SqlLike |
| GET | `/users/{userId}` | UserController::getProfile | yes | privacy fields |
| POST | `/groups` | GroupController::create | yes | RL group_create |
| GET | `/groups/search` | GroupController::search | yes | |
| POST | `/groups/join-by-link` | GroupController::joinByLink | yes | |
| POST | `/groups/{token}/join` | GroupController::join | yes | invite token |
| GET | `/groups/{groupId}/messages` | GroupMessageController::listMessages | yes | member only |
| POST | `/groups/{groupId}/messages` | GroupMessageController::sendMessage | yes | RL send |
| POST | `/groups/{groupId}/invite` | GroupController::invite | yes | |
| DELETE | `/groups/{groupId}/members/{memberId}` | GroupController::removeMember | yes | |
| POST | `/groups/{groupId}/leave` | GroupController::leave | yes | |
| GET | `/groups/{slug}` | GroupController::info | yes | handle/slug |
| PATCH | `/groups/{groupId}` | GroupController::update | yes | |
| GET | `/conversations` | ConversationController::list | yes | |
| POST | `/conversations` | ConversationController::start | yes | |
| POST | `/conversations/saved` | ConversationController::saved | yes | |
| PATCH | `/conversations/settings` | ConversationController::updateSettings | yes | |
| POST | `/conversations/delete-for-me` | ConversationController::deleteForMe | yes | |
| POST | `/conversations/delete-for-everyone` | ConversationController::deleteForEveryone | yes | فقط پیام‌های خود caller برای همه |
| GET | `/messages` | MessageController::list | yes | |
| GET | `/unread-count` | MessageController::unreadCount | yes | |
| POST | `/messages` | MessageController::send | yes | RL send |
| POST | `/messages/edit` | MessageController::edit | yes | فقط sender |
| POST | `/messages/ack` | MessageController::ack | yes | RL ack |
| POST | `/messages/mark-read` | MessageController::markRead | yes | |
| GET | `/messages/status` | MessageController::status | yes | |
| PUT | `/messages/{messageId}/reaction` | MessageController::react | yes | cooldown |
| DELETE | `/messages/{messageId}/reaction` | MessageController::removeReaction | yes | |
| GET | `/messages/{messageId}/reactions` | MessageController::reactions | yes | |
| POST | `/messages/delete-for-me` | MessageController::deleteForMe | yes | |
| POST | `/messages/delete-for-everyone` | MessageController::deleteForEveryone | yes | |
| POST | `/uploads` | UploadController::upload | yes | RL upload؛ quota |
| GET | `/stream` | StreamController::stream | yes | SSE |
| GET | `/poll` | StreamController::poll | yes | hotspot perf |
| GET | `/media/{mediaId}` | MediaController::serve | yes | authz conversation/group؛ نه static |
| POST | `/profile/photo` | ProfileController::uploadPhoto | yes | |
| POST | `/profile/photo/active` | ProfileController::setActive | yes | |
| DELETE | `/profile/photo/{photoId}` | ProfileController::deletePhoto | yes | |

Web: `routes/web.php` → SPA Blade fallback؛ اگر `installed=false` → redirect `/install/`.
