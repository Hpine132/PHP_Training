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
```
Feature test bao phủ: auth, CRUD ticket, phân quyền, validation, search/filter/pagination, N+1, assign, workflow, history, comment, dashboard.

## Quy tắc nghiệp vụ
- Workflow: `open -> in_progress -> resolved -> closed` (không nhảy bước, không quay lại; ticket `closed` không sửa/assign/comment).
- Đổi trạng thái yêu cầu ticket đã có assignee. Assignee phải là user `active` cùng department với ticket.
- Quyền: admin toàn quyền; staff quản lý ticket cùng department; user chỉ sửa ticket mình tạo khi chưa assign và còn `open`, hoặc ticket được giao cho mình. Chỉ admin xóa (soft delete) và chỉ khi ticket `open`.
- Mọi thao tác ghi dùng `DB::transaction` + `lockForUpdate`; assign/đổi trạng thái/xóa ghi `ticket_histories`.
- Lỗi trả JSON thống nhất: `{success:false, message, error_code, errors?}`.
- Log (`storage/logs`) chỉ ghi id, không ghi password/token.

## API
Base `/api`; header `Authorization: Bearer <token>`. Response thành công: `{success, message, data, meta?}`.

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

## ERD
```mermaid
erDiagram
    departments ||--o{ users : has
    departments ||--o{ tickets : owns
    users ||--o{ tickets : creates
    users |o--o{ tickets : "assigned to"
    tickets ||--o{ comments : has
    users ||--o{ comments : writes
    tickets ||--o{ ticket_histories : logs
    users ||--o{ ticket_histories : acts
    departments { bigint id PK; string code UK; string name }
    users { bigint id PK; string name; string email UK; string password; bigint department_id FK; string role; string status }
    tickets { bigint id PK; bigint department_id FK; bigint creator_id FK; bigint assignee_id FK; string title; text description; string priority; string status; timestamp resolved_at; timestamp deleted_at }
    comments { bigint id PK; bigint ticket_id FK; bigint user_id FK; text content }
    ticket_histories { bigint id PK; bigint ticket_id FK; bigint actor_id FK; string action; text old_value; text new_value; timestamp created_at }
```
