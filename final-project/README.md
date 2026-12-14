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

## Tài khoản demo (password: `password`)
`DatabaseSeeder` tạo sẵn **10 phòng ban, 20 users, 1000 tickets, 1000 comments, 750 ticket_histories**, bao gồm 5 tài khoản demo:

| Email | Role | Department |
|---|---|---|
| admin@example.com | admin | - |
| it.staff@example.com | staff | IT |
| hr.staff@example.com | staff | HR |
| it.user@example.com | user | IT |
| hr.user@example.com | user | HR |

## Test
```bash
# tạo trước database rỗng `helpdesk_test` (phpunit.xml dùng DB này, tránh xóa dữ liệu dev)
DB_USERNAME=root DB_PASSWORD=... php artisan test
# hoặc xem chi tiết từng case:
./vendor/bin/phpunit --testdox
```

## Quy tắc
- Workflow: `open -> in_progress -> resolved -> closed` (không nhảy bước, không quay lại; ticket `closed` không sửa/assign/comment).
- Đổi trạng thái yêu cầu ticket đã có assignee. Assignee phải là user `active` cùng department với ticket.
- Quyền: mọi user `active` có thể xem danh sách/chi tiết/comment và dashboard; `admin` toàn quyền; `staff` tạo/cập nhật/phân công/đổi trạng thái ticket cùng department; `user` sửa ticket mình tạo khi chưa assign và còn `open`, hoặc sửa/đổi trạng thái ticket được giao cho mình. Chỉ `admin` xóa (soft delete) và chỉ khi ticket `open`.
- Mọi thao tác ghi assign/đổi trạng thái/xóa ghi `ticket_histories`.
- Lỗi trả JSON thống nhất: `{success:false, message, error_code, errors?}`.
- Log (`storage/logs`) chỉ ghi id, không ghi password/token.

### Permission Matrix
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

## Kết quả kiểm thử tự động
- **Tổng quan:** `OK (45 tests, 143 assertions)` — **Pass 45/45** (PHPUnit 12.5.48, PHP 8.6.0).

| #  | Route                                | Body / Query                                                            | Expected                                          | Result                                  | Pass / Not Pass |
| -- | ------------------------------------ | ----------------------------------------------------------------------- | ------------------------------------------------- | --------------------------------------- | --------------- |
| 1  | `POST /api/login`                    | `{"email":"a@example.com","password":"password"}`                       | `200`, có `token`, `Bearer`, ẩn `password`        | `200`, đúng token & ẩn `password`       | Pass            |
| 2  | `POST /api/login`                    | `{"email":"a@example.com","password":"wrong"}`                          | `401`, `INVALID_CREDENTIALS`                      | `401 INVALID_CREDENTIALS`               | Pass            |
| 3  | `POST /api/login`                    | `{}`                                                                    | `422`, `VALIDATION_ERROR`                         | `422 VALIDATION_ERROR`                  | Pass            |
| 4  | `POST /api/login`                    | `{"email":"a@example.com","password":"password"}` (`inactive`)          | `403`, `USER_INACTIVE`                            | `403 USER_INACTIVE`                     | Pass            |
| 5  | `GET /api/me`                        | `-` (Bearer token hợp lệ)                                               | `200`, đúng `data.id`, ẩn `password`, `remember`  | `200`, đúng user & ẩn dữ liệu nhạy cảm  | Pass            |
| 6  | `GET /api/me`                        | `-` (không token)                                                       | `401`, `UNAUTHENTICATED`                          | `401 UNAUTHENTICATED`                   | Pass            |
| 7  | `POST /api/logout`                   | `-` (Bearer token hợp lệ)                                               | `200`, xóa token trong DB                         | `200`, `personal_access_tokens = 0`     | Pass            |
| 8  | `POST /api/tickets`                  | `{"title":"...","description":"...","priority":"high","department_id"}` | `201`, `status: open`, đúng `creator.id`, lưu DB  | `201`, lưu DB đúng                      | Pass            |
| 9  | `POST /api/tickets`                  | `{"title":"","priority":"urgent","description":"short"}`                | `422`, lỗi `title`, `priority`, `description`     | `422`, đúng 3 field lỗi                 | Pass            |
| 10 | `POST /api/tickets`                  | Payload tạo ticket + `{"assignee_id": staff.id}`                        | `201`, ghi `ticket_histories` (`assigned`)        | `201`, có history `assigned`            | Pass            |
| 11 | `POST /api/tickets`                  | Payload department khác (login `staff`)                                 | `403`                                             | `403`                                   | Pass            |
| 12 | `GET /api/tickets`                   | `-` (không token)                                                       | `401`                                             | `401`                                   | Pass            |
| 13 | `GET /api/tickets?per_page=2`        | Query `per_page=2` (5 tickets)                                          | `200`, 2 item, `meta.total=5`, `meta.last_page=3` | `200`, đúng 2 item & `meta`             | Pass            |
| 14 | `GET /api/tickets?per_page=10`       | Query `per_page=10` (10 tickets)                                        | `200`, số SQL query `<= 10` (không N+1)           | `200`, số query `<= 10`                 | Pass            |
| 15 | `GET /api/tickets?keyword=printer`   | Query `keyword=printer`                                                 | `200`, 1 item khớp `Printer jammed`               | `200`, trả đúng 1 item                  | Pass            |
| 16 | `GET /api/tickets`                   | `status`, `priority`, `assignee_id`, `department_id`, `status=bogus`    | `200` (1 item/filter); `422` với `bogus`          | Đúng 1 item/filter & `422` với `bogus`  | Pass            |
| 17 | `GET /api/tickets/{id}`              | `-`                                                                     | `200`, đúng `data.id`, có `data.histories`        | `200`, đầy đủ `histories`               | Pass            |
| 18 | `GET /api/tickets/9999`              | `-`                                                                     | `404`, `NOT_FOUND`                                | `404 NOT_FOUND`                         | Pass            |
| 19 | `PATCH /api/tickets/{id}`            | `{"title":"New title"}` (creator, `open` chưa assign)                   | `200`, `data.title = New title`                   | `200`, cập nhật thành công              | Pass            |
| 20 | `PATCH /api/tickets/{id}`            | `{"title":"Hacked"}` (user không liên quan)                             | `403`, DB không đổi                               | `403`, DB giữ nguyên                    | Pass            |
| 21 | `PATCH /api/tickets/{id}`            | `{"title":"x"}` (`admin`, ticket `closed`)                              | `422`, `TICKET_CLOSED`                            | `422 TICKET_CLOSED`                     | Pass            |
| 22 | `DELETE /api/tickets/{id}`           | `-` (`user` rồi `admin`, ticket `open`)                                 | `user`: `403`; `admin`: `200`, soft delete + log  | `403` / `200`, soft delete + history    | Pass            |
| 23 | `DELETE /api/tickets/{id}`           | `-` (`admin`, ticket `in_progress`)                                     | `422`, `TICKET_NOT_DELETABLE`                     | `422 TICKET_NOT_DELETABLE`              | Pass            |
| 24 | `GET /api/dashboard/tickets`         | `-` (2 `open/high`, 1 `closed/low`)                                     | `200`, `total=3`, đúng `by_status` & `by_priority`| `200`, thống kê khớp                    | Pass            |
| 25 | `PATCH /api/tickets/{id}/assignment` | `{"assignee_id": staff.id}` (`staff` cùng dept)                         | `200`, gán `assignee`, ghi history `assigned`     | `200`, có history `assigned`            | Pass            |
| 26 | `PATCH /api/tickets/{id}/assignment` | `{"assignee_id": outsider.id}` (`staff` khác dept)                      | `422`, lỗi validation `assignee_id`               | `422`, lỗi `assignee_id`                | Pass            |
| 27 | `PATCH /api/tickets/{id}/assignment` | `{"assignee_id": inactive.id}` (`inactive`)                             | `422`                                             | `422`                                   | Pass            |
| 28 | `PATCH /api/tickets/{id}/assignment` | `{"assignee_id": staff.id}` (`user` thường)                             | `403`                                             | `403`                                   | Pass            |
| 29 | `PATCH /api/tickets/{id}/status`     | `{"status":"in_progress"}` → `resolved` → `closed`                      | `200` mỗi bước, 3 histories, có `resolved_at`     | `200` cả 3 bước, đủ 3 histories         | Pass            |
| 30 | `PATCH /api/tickets/{id}/status`     | `{"status":"resolved"}` (từ `open`)                                     | `422`, `INVALID_TRANSITION`, giữ `open`, 0 log    | `422 INVALID_TRANSITION`                | Pass            |
| 31 | `PATCH /api/tickets/{id}/status`     | `{"status":"open"}` (ticket `closed`)                                   | `422`, `TICKET_CLOSED`                            | `422 TICKET_CLOSED`                     | Pass            |
| 32 | `PATCH /api/tickets/{id}/status`     | `{"status":"in_progress"}` (chưa assign)                                | `422`, `TICKET_NOT_ASSIGNED`                      | `422 TICKET_NOT_ASSIGNED`               | Pass            |
| 33 | `PATCH /api/tickets/{id}/status`     | `{"status":"in_progress"}` (user không liên quan)                       | `403`                                             | `403`                                   | Pass            |
| 34 | `PATCH /api/tickets/{id}/status`     | `{"status":"done"}`                                                     | `422`, lỗi validation `status`                    | `422`, lỗi `status`                     | Pass            |
| 35 | `POST` & `GET .../comments`          | `{"content":"Any update?"}` rồi `GET`                                   | `POST 201`, `GET 200` (1 comment)                 | `201` & `200` (1 comment)               | Pass            |
| 36 | `POST /api/tickets/{id}/comments`    | `{"content":"  "}`                                                      | `422`, lỗi validation `content`                   | `422`, lỗi `content`                    | Pass            |
| 37 | `POST /api/tickets/{id}/comments`    | `{"content":"late"}` (ticket `closed`)                                  | `422`, `TICKET_CLOSED`, 0 comment được lưu        | `422 TICKET_CLOSED`                     | Pass            |
| 38 | `GET /api/me`                        | `-` (token hợp lệ nhưng user đổi `inactive`)                            | `403`, `USER_INACTIVE`                            | `403 USER_INACTIVE`                     | Pass            |
| 39 | `PATCH /api/tickets/{id}/assignment` | `{"assignee_id": staff.id}` (ticket `closed`)                           | `422`, `TICKET_CLOSED`                            | `422 TICKET_CLOSED`                     | Pass            |
| 40 | `TicketService::assignTicket()`      | `ticket` (IT), `assignee` (HR), `admin`                                 | Ném `InvalidAssigneeException`                    | Đúng `InvalidAssigneeException`         | Pass            |
| 41 | `PATCH /api/tickets/{id}`            | `{"status":"closed"}`                                                   | `422`, `VALIDATION_ERROR`, lỗi `status` & `fields`| `422 VALIDATION_ERROR`                  | Pass            |
| 42 | `GET /api/tickets/{id}`              | `-` (ticket đã soft delete)                                             | `404`, `NOT_FOUND`                                | `404 NOT_FOUND`                         | Pass            |
| 43 | `POST /api/me`                       | `-` (sai HTTP method)                                                   | `405`, `METHOD_NOT_ALLOWED`                       | `405 METHOD_NOT_ALLOWED`                | Pass            |
| 44 | `POST /api/login`                    | `{"email":user.email,"password":"wrong-password"}` (lần 6/phút)         | `429`, `TOO_MANY_REQUESTS`                        | `429 TOO_MANY_REQUESTS`                 | Pass            |
| 45 | `GET /api/dashboard/tickets`         | `-` (mock `TicketService` ném `RuntimeException`)                       | `500`, `SERVER_ERROR`, không lộ `secret`          | `500 SERVER_ERROR`, ẩn chi tiết lỗi     | Pass            |