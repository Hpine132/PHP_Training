# Internal Helpdesk Management API

Laravel REST API quản lý ticket hỗ trợ nội bộ (auth Sanctum Bearer token, phân quyền bằng Policy, workflow trạng thái, lịch sử thay đổi, dashboard).

## Yêu cầu
PHP >= 8.3 (extension `pdo_mysql`), Composer, MySQL 8.

## Cài đặt & chạy
```bash
composer install
cp .env.example .env
php artisan key:generate
# tạo database MySQL `helpdesk_final`, chỉnh DB_USERNAME/DB_PASSWORD trong .env (không commit .env)
php artisan migrate:fresh --seed
php artisan serve
```


## Quy tắc
- Workflow: `open -> in_progress -> resolved -> closed` (không nhảy bước, không quay lại; ticket `closed` không sửa/assign/comment).
- Đổi trạng thái yêu cầu ticket đã có assignee. Assignee phải là user `active` cùng department với ticket.
- Quyền: mọi user `active` có thể xem danh sách/chi tiết/comment và dashboard; `admin` toàn quyền; `staff` tạo/cập nhật/phân công/đổi trạng thái ticket cùng department; `user` sửa ticket mình tạo khi chưa assign và còn `open`, hoặc sửa/đổi trạng thái ticket được giao cho mình. Chỉ `admin` xóa (soft delete) và chỉ khi ticket `open`.
- Mọi thao tác ghi assign/đổi trạng thái/xóa ghi `ticket_histories`.
- Lỗi trả JSON thống nhất: `{success:false, message, error_code, errors?}`.
- Log (`storage/logs`) chỉ ghi id, không ghi password/token.

## Permission Matrix
> User có `status !== 'active'` bị chặn toàn bộ (`403 USER_INACTIVE`).

| Hành động | `admin` | `staff` | `user` | Ràng buộc bổ sung |
|---|---|---|---|---|
| Xem danh sách / chi tiết / comments / dashboard | Tất cả | Tất cả | Tất cả | - |
| Tạo ticket (`POST /tickets`) | Mọi department | Chỉ đúng `department_id` của mình | Mọi department | Nếu có `assignee_id` phải `active` và cùng department |
| Cập nhật ticket (`PATCH /tickets/{id}`) | Tất cả | Cùng `department_id` | Assignee, hoặc creator khi chưa assign & còn `open` | Không cho sửa khi ticket `closed` |
| Xóa ticket (`DELETE /tickets/{id}`) | Có | Không | Không | Chỉ xóa mềm khi ticket còn `open` |
| Phân công (`PATCH /tickets/{id}/assignment`) | Tất cả | Cùng `department_id` | Không | Assignee mới phải `active` & cùng department; không gán khi `closed` |
| Đổi trạng thái (`PATCH /tickets/{id}/status`) | Tất cả | Cùng `department_id` | Chỉ khi là assignee | Phải có assignee và đi đúng luồng `open -> in_progress -> resolved -> closed` |
| Thêm comment (`POST /tickets/{id}/comments`) | Tất cả | Tất cả | Tất cả | Không cho comment khi ticket `closed` |

## ERD
```mermaid
erDiagram
    direction LR
    departments ||--o{ users : has
    departments ||--o{ tickets : owns
    users ||--o{ tickets : creates
    users |o--o{ tickets : "assigned to"
    tickets ||--o{ comments : has
    users ||--o{ comments : writes
    tickets ||--o{ ticket_histories : logs
    users ||--o{ ticket_histories : acts
    departments {
        bigint id PK
        string code UK
        string name
    }
    users {
        bigint id PK
        string name
        string email UK
        string password
        bigint department_id FK
        string role
        string status
    }
    tickets {
        bigint id PK
        bigint department_id FK
        bigint creator_id FK
        bigint assignee_id FK
        string title
        text description
        string priority
        string status
        timestamp resolved_at
        timestamp deleted_at
    }
    comments {
        bigint id PK
        bigint ticket_id FK
        bigint user_id FK
        text content
    }
    ticket_histories {
        bigint id PK
        bigint ticket_id FK
        bigint actor_id FK
        string action
        text old_value
        text new_value
        timestamp created_at
    }
```

## API
Base `/api`; header `Authorization: Bearer <token>`. Response thành công: `{success, message, data, meta?}`.

### Postman Collection
Import file [`postman/Internal_Helpdesk_API.postman_collection.json`](postman/Internal_Helpdesk_API.postman_collection.json) vào Postman, chạy `php artisan serve`, sau đó chạy request **Auth > Login** để tự động lưu `{{token}}` cho các request còn lại.

| Method | Path | Mô tả |
|---|---|---|
| POST | /login | `email`, `password` -> token |
| POST | /logout | thu hồi token hiện tại |
| GET | /me | thông tin user hiện tại |
| GET | /dashboard/tickets | thống kê theo status/priority |
| GET | /tickets | `keyword,status,priority,assignee_id,department_id,page,per_page(<=100)` |
| POST | /tickets | `title,description(>=20),priority(low/medium/high),department_id,assignee_id?` |
| GET | /tickets/{id} | chi tiết + histories |
| PATCH | /tickets/{id} | `title?,description?,priority?` |
| DELETE | /tickets/{id} | xóa mềm (admin) |
| PATCH | /tickets/{id}/assignment | `assignee_id` |
| PATCH | /tickets/{id}/status | `status` |
| GET | /tickets/{id}/comments | danh sách comment |
| POST | /tickets/{id}/comments | `content` |

Mã lỗi: `VALIDATION_ERROR`(422) `UNAUTHENTICATED`(401) `FORBIDDEN`(403) `NOT_FOUND`(404) `INVALID_CREDENTIALS`(401) `USER_INACTIVE`(403) `INVALID_TRANSITION` `TICKET_CLOSED` `TICKET_NOT_ASSIGNED` `TICKET_NOT_DELETABLE` `INVALID_ASSIGNEE`(422).

## Tài khoản & dữ liệu demo (password: `password`)
`DatabaseSeeder` tạo sẵn **10 phòng ban (`1`: IT, `2`: HR, ...), 20 users, 1000 tickets, 1000 comments, 750 ticket_histories**, gồm các tài khoản cố định:

| ID | Email | Role | Department | Status |
|---|---|---|---|---|
| 1 | `admin@example.com` | `admin` | - | `active` |
| 2 | `it.staff@example.com` | `staff` | IT (`id=1`) | `active` |
| 3 | `hr.staff@example.com` | `staff` | HR (`id=2`) | `active` |
| 4 | `it.user@example.com` | `user` | IT (`id=1`) | `active` |
| 5 | `hr.user@example.com` | `user` | HR (`id=2`) | `active` |
| 20 | `inactive.user@example.com` | `user` | IT (`id=1`) | `inactive` |

> **Ticket mẫu đầu tiên sau khi seed:** `id=1` (`IT`, `open`, chưa assign, creator `4`), `id=2` (`IT`, `in_progress`, assignee `2`), `id=3` (`IT`, `resolved`, assignee `2`), `id=4` (`IT`, `closed`, assignee `2`), `id=5` (`HR`, `open`, chưa assign, creator `5`).

## Test
```bash
# tạo trước database rỗng `helpdesk_test` (phpunit.xml dùng DB này, tránh xóa dữ liệu dev)
DB_USERNAME=root DB_PASSWORD=... php artisan test
# hoặc xem chi tiết từng case:
./vendor/bin/phpunit --testdox
```

## Kết quả kiểm thử tự động & Kịch bản test chi tiết
- **Kết quả PHPUnit:** `OK (45 tests, 143 assertions)` — **Pass 45/45** (PHPUnit 12.5.48, PHP 8.6.0).
- Các ID/email dưới đây khớp trực tiếp với dữ liệu sau khi chạy `php artisan migrate:fresh --seed` để có thể copy test tay trên Postman/`curl` (lưu ý chạy lại `migrate:fresh --seed` nếu đã sửa/xóa ticket `1`).

| # | Actor | Route | Body / Query | Result |  |
|---|---|---|---|---|---|
| 1 | Guest | `POST /api/login` | `{"email":"it.user@example.com","password":"password"}` | `200`, trả `token`, `Bearer`, ẩn `password` | Pass |
| 2 | Guest | `POST /api/login` | `{"email":"it.user@example.com","password":"wrong-password"}` | `401 INVALID_CREDENTIALS` | Pass |
| 3 | Guest | `POST /api/login` | `{}` | `422 VALIDATION_ERROR` | Pass |
| 4 | Guest | `POST /api/login` | `{"email":"inactive.user@example.com","password":"password"}` | `403 USER_INACTIVE` | Pass |
| 5 | `it.user` | `GET /api/me` | `-` | `200`, đúng user `id=4`, ẩn `password` & `remember_token` | Pass |
| 6 | Guest | `GET /api/me` | `-` (không gửi Bearer token) | `401 UNAUTHENTICATED` | Pass |
| 7 | `it.user` | `POST /api/logout` | `-` | `200`, xóa token khỏi `personal_access_tokens` | Pass |
| 8 | `it.user` | `POST /api/tickets` | `{"title":"Cannot connect to VPN","description":"The VPN client fails to connect since this morning.","priority":"high","department_id":1}` | `201`, `status: open`, `creator.id = 4`, lưu DB | Pass |
| 9 | `it.user` | `POST /api/tickets` | `{"title":"","description":"short","priority":"urgent","department_id":1}` | `422`, lỗi validation `title`, `priority`, `description` | Pass |
| 10 | `it.user` | `POST /api/tickets` | `{"title":"Wifi slow on floor 3","description":"Connection drops every 5 minutes during meetings.","priority":"medium","department_id":1,"assignee_id":2}` | `201`, tạo ticket kèm history `assigned` -> `2` | Pass |
| 11 | `hr.staff` | `POST /api/tickets` | `{"title":"Cannot connect to VPN","description":"The VPN client fails to connect since this morning.","priority":"high","department_id":1}` | `403 FORBIDDEN` (`hr.staff` không được tạo cho IT) | Pass |
| 12 | Guest | `GET /api/tickets` | `-` (không gửi Bearer token) | `401 UNAUTHENTICATED` | Pass |
| 13 | `it.user` | `GET /api/tickets?per_page=2` | Query: `per_page=2` | `200`, 2 item/trang, đúng `meta.total` & `meta.last_page` | Pass |
| 14 | `it.user` | `GET /api/tickets?per_page=10` | Query: `per_page=10` *(Auto test đo query log)* | `200`, số SQL query `<= 10` (không N+1) | Pass |
| 15 | `it.user` | `GET /api/tickets?keyword=Support` | Query: `keyword=Support` *(Auto test tìm `printer`)* | `200`, trả đúng các ticket chứa từ khóa | Pass |
| 16 | `it.user` | `GET /api/tickets` | Thử lần lượt: `?status=in_progress`, `?priority=low`, `?assignee_id=2`, `?department_id=2`, và `?status=bogus` | `200` đúng kết quả từng filter; `422` với `status=bogus` | Pass |
| 17 | `it.user` | `GET /api/tickets/2` | `-` | `200`, chi tiết ticket `2` kèm mảng `histories` | Pass |
| 18 | `it.user` | `GET /api/tickets/9999` | `-` | `404 NOT_FOUND` | Pass |
| 19 | `it.user` | `PATCH /api/tickets/1` | `{"title":"Updated VPN issue title"}` | `200`, cập nhật `title` (creator của ticket `open` chưa assign) | Pass |
| 20 | `hr.user` | `PATCH /api/tickets/1` | `{"title":"Hacked title"}` | `403 FORBIDDEN`, DB giữ nguyên | Pass |
| 21 | `admin` | `PATCH /api/tickets/4` | `{"title":"Edit closed ticket"}` | `422 TICKET_CLOSED` | Pass |
| 22 | `it.user` rồi `admin` | `DELETE /api/tickets/1` | `-` (gọi bằng `it.user` trước, sau đó bằng `admin`) | `it.user`: `403`; `admin`: `200`, soft delete + history `deleted` | Pass |
| 23 | `admin` | `DELETE /api/tickets/2` | `-` (ticket `2` đang `in_progress`) | `422 TICKET_NOT_DELETABLE` | Pass |
| 24 | `it.user` | `GET /api/dashboard/tickets` | `-` | `200`, trả đúng `total`, `by_status`, `by_priority` | Pass |
| 25 | `it.staff` | `PATCH /api/tickets/1/assignment` | `{"assignee_id":2}` | `200`, gán `it.staff` (`id=2`), ghi history `assigned` | Pass |
| 26 | `it.staff` | `PATCH /api/tickets/1/assignment` | `{"assignee_id":3}` (`hr.staff` khác phòng ban) | `422`, lỗi validation `assignee_id` | Pass |
| 27 | `it.staff` | `PATCH /api/tickets/1/assignment` | `{"assignee_id":20}` (`inactive.user`) | `422`, lỗi validation `assignee_id` | Pass |
| 28 | `it.user` | `PATCH /api/tickets/1/assignment` | `{"assignee_id":2}` | `403 FORBIDDEN` (`user` thường không được assign) | Pass |
| 29 | `it.staff` | `PATCH /api/tickets/1/status` | Gọi tuần tự sau khi đã assign: `{"status":"in_progress"}` → `{"status":"resolved"}` → `{"status":"closed"}` | `200` cả 3 bước, ghi 3 `status_changed` histories, có `resolved_at` | Pass |
| 30 | `it.staff` | `PATCH /api/tickets/1/status` | `{"status":"resolved"}` *(khi ticket `1` đang `open` & đã assign)* | `422 INVALID_TRANSITION` | Pass |
| 31 | `it.staff` | `PATCH /api/tickets/4/status` | `{"status":"open"}` *(ticket `4` đang `closed`)* | `422 TICKET_CLOSED` | Pass |
| 32 | `it.staff` | `PATCH /api/tickets/1/status` | `{"status":"in_progress"}` *(khi ticket `1` chưa có `assignee_id`)* | `422 TICKET_NOT_ASSIGNED` | Pass |
| 33 | `hr.user` | `PATCH /api/tickets/2/status` | `{"status":"resolved"}` | `403 FORBIDDEN` (không cùng phòng ban / không phải assignee) | Pass |
| 34 | `it.staff` | `PATCH /api/tickets/2/status` | `{"status":"done"}` | `422`, lỗi validation `status` | Pass |
| 35 | `it.user` | `POST` & `GET /api/tickets/1/comments` | `POST`: `{"content":"Any update on this VPN ticket?"}`, sau đó `GET` | `POST 201`, `GET 200` trả đúng comment vừa thêm | Pass |
| 36 | `it.user` | `POST /api/tickets/1/comments` | `{"content":"   "}` | `422`, lỗi validation `content` | Pass |
| 37 | `it.user` | `POST /api/tickets/4/comments` | `{"content":"Comment after closed"}` *(ticket `4` đang `closed`)* | `422 TICKET_CLOSED` | Pass |
| 38 | `it.user` (bị khóa) | `GET /api/me` | `-` (dùng token còn hạn của user vừa đổi `status = inactive`) | `403 USER_INACTIVE` | Pass |
| 39 | `admin` | `PATCH /api/tickets/4/assignment` | `{"assignee_id":2}` *(ticket `4` đang `closed`)* | `422 TICKET_CLOSED` | Pass |
| 40 | `admin` *(Service)* | `TicketService::assignTicket()` | Truyền `ticket` (`dept=1`), `assignee_id=3` (`dept=2`), `actor_id=1` *(Auto test tầng service)* | Ném `InvalidAssigneeException` | Pass |
| 41 | `admin` | `PATCH /api/tickets/1` | `{"status":"closed"}` | `422 VALIDATION_ERROR` (lỗi `status` & `fields`) | Pass |
| 42 | `admin` | `GET /api/tickets/1` | `-` *(sau khi đã `DELETE /api/tickets/1`)* | `404 NOT_FOUND` | Pass |
| 43 | `it.user` | `POST /api/me` | `-` (gọi sai HTTP method `POST` thay vì `GET`) | `405 METHOD_NOT_ALLOWED` | Pass |
| 44 | Guest | `POST /api/login` | `{"email":"it.user@example.com","password":"wrong-password"}` (gửi 6 lần liên tiếp trong 1 phút) | Lần 1–5: `401`; Lần 6: `429 TOO_MANY_REQUESTS` | Pass |
| 45 | `it.user` | `GET /api/dashboard/tickets` | `-` *(Auto test mock `TicketService` ném `RuntimeException`)* | `500 SERVER_ERROR`, không lộ thông tin nhạy cảm | Pass |