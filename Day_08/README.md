# Helpdesk Ticket API (Day 08)

Dự án API quản lý Ticket Helpdesk, khởi tạo từ base **Day_07**, dùng cho nhánh `feat/day-08-ticketWorkflow`.

Nền tảng hiện tại (Day_07): Laravel 13, quan hệ Eloquent, lọc & phân trang trên tập dữ liệu lớn (10.000+ tickets), thống kê tại database và xử lý **N+1 Query** bằng Eager Loading. Phần Ticket Workflow sẽ được bổ sung trên codebase này.

---

## 1. Công nghệ & Yêu cầu môi trường

- **PHP:** `>= 8.3` (đang chạy kiểm thử trên PHP 8.6 với `pdo_mysql`)
- **Framework:** Laravel 13 
- **Database:** MySQL / MariaDB

---

## 2. Cấu trúc Database & Relationships

### Các bảng & Khóa ngoại
- `departments`: `id`, `name`, `code` (unique), `description`, timestamps
- `users`: bổ sung `department_id` -> `departments.id` (`nullOnDelete`)
- `tickets`: `id`, `title`, `description`, `status` (default `open`), `priority` (default `medium`), `creator_id` -> `users.id` (`cascadeOnDelete`), `assignee_id` -> `users.id` (`nullOnDelete`), `department_id` -> `departments.id` (`cascadeOnDelete`), timestamps
- `comments`: `id`, `ticket_id` -> `tickets.id` (`cascadeOnDelete`), `user_id` -> `users.id` (`cascadeOnDelete`), `content`, timestamps
- `ticket_histories`: `id`, `ticket_id` -> `tickets.id` (`cascadeOnDelete`), `user_id` -> `users.id` (`nullOnDelete`), `action`, `field`, `old_value`, `new_value`, timestamps

### Index tối ưu trên bảng `tickets`
Được định nghĩa trong `database/migrations/2026_12_07_092938_add_indexes_to_tickets_table.php`:
- `tickets_status_priority_created_id_index` (`status`, `priority`, `created_at`, `id`): tối ưu lọc theo `status`/`priority` kết hợp sắp xếp mới nhất và `GROUP BY status`.
- `tickets_priority_index` (`priority`): tối ưu lọc theo `priority` đơn lẻ và `GROUP BY priority`.
- `tickets_created_id_index` (`created_at`, `id`): tối ưu danh sách mặc định `ORDER BY created_at DESC, id DESC`.

### Eloquent Models & Enums
- **Enums:**
  - `App\Enums\TicketStatus`: `open`, `in_progress`, `resolved`, `closed`
  - `App\Enums\TicketPriority`: `low`, `medium`, `high`
- **Relationships:**
  - `Ticket`: `belongsTo(User, 'creator_id')`, `belongsTo(User, 'assignee_id')`, `belongsTo(Department)`, `hasMany(Comment)`, `hasMany(TicketHistory)`
  - `User`: `belongsTo(Department)`, `hasMany(Ticket, 'creator_id')`, `hasMany(Ticket, 'assignee_id')`
  - `Department`: `hasMany(User)`, `hasMany(Ticket)`
  - `Comment` & `TicketHistory`: `belongsTo(Ticket)`, `belongsTo(User)`

---

## 3. Cài đặt & Khởi chạy

```bash
# 1. Cài dependencies
composer install

# 2. Tạo file .env và sinh APP_KEY
cp .env.example .env
php artisan key:generate
```

Cập nhật cấu hình MySQL trong `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk_day08
DB_USERNAME=root
DB_PASSWORD=your_password
```

Chạy migration và seed dữ liệu mẫu (`HelpdeskSeeder` tạo 8 departments, 100 users, 10.000 tickets, 10.000 comments, 10.000 ticket_histories):

```bash
php artisan migrate --seed
php artisan serve
```

---

## 4. Tài liệu API

### 4.1. Danh sách Ticket (Filter + Pagination)

`GET /api/tickets`

**Query Parameters:**

| Tham số | Kiểu | Mô tả |
| --- | --- | --- |
| `status` | string | `open`, `in_progress`, `resolved`, `closed` |
| `priority` | string | `low`, `medium`, `high` |
| `assignee` | integer | ID của người được giao (`>= 1`) |
| `keyword` | string | Tìm theo `title` hoặc `description` (tối đa 255 ký tự, đã escape wildcard `%`, `_`, `\`) |
| `per_page` | integer | Số bản ghi mỗi trang (`1` – `100`, mặc định `15`) |
| `page` | integer | Trang cần lấy |

**Ví dụ Request:**

```bash
curl -H "Accept: application/json" \
  "http://127.0.0.1:8000/api/tickets?status=open&priority=high&keyword=Timeout&per_page=2"
```

**Ví dụ Response (`200 OK`):**

```json
{
  "data": [
    {
      "id": 3888,
      "title": "[Timeout] Iusto iste magnam id sit.",
      "description": "Quidem veniam tempora tenetur voluptas beatae iste ipsum neque. Minus praesentium mollitia sed. Issue related to Timeout.",
      "status": "open",
      "priority": "high",
      "creator": {
        "id": 31,
        "name": "Omari Weissnat"
      },
      "assignee_id": 36,
      "department": {
        "id": 8,
        "name": "Security",
        "code": "SEC"
      },
      "created_at": "2026-12-07T04:08:29.000000Z"
    },
    {
      "id": 275,
      "title": "[Timeout] In eos veritatis aliquam ut.",
      "description": "Explicabo at a totam et nemo et totam. Cupiditate recusandae sint quidem cumque. Issue related to Timeout.",
      "status": "open",
      "priority": "high",
      "creator": {
        "id": 89,
        "name": "Dr. Agnes Turcotte"
      },
      "assignee_id": 79,
      "department": {
        "id": 2,
        "name": "Human Resources",
        "code": "HR"
      },
      "created_at": "2026-12-06T18:08:29.000000Z"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/tickets?page=1",
    "last": null,
    "prev": null,
    "next": "http://127.0.0.1:8000/api/tickets?page=2"
  },
  "meta": {
    "current_page": 1,
    "current_page_url": "http://127.0.0.1:8000/api/tickets?page=1",
    "from": 1,
    "path": "http://127.0.0.1:8000/api/tickets",
    "per_page": 2,
    "to": 2
  }
}
```

### 4.2. Thống kê Dashboard

`GET /api/tickets/dashboard`

Tính toán trực tiếp tại MySQL bằng `COUNT(*)` và `GROUP BY` (không tải dữ liệu về PHP).

**Ví dụ Response (`200 OK`):**

```json
{
  "data": {
    "total_tickets": 10000,
    "by_status": {
      "open": 2504,
      "in_progress": 2485,
      "resolved": 2592,
      "closed": 2419
    },
    "by_priority": {
      "low": 3368,
      "medium": 3263,
      "high": 3369
    }
  }
}
```

---

## 5. Ghi nhận N+1 Query, Eager Loading

### 5.1. Vấn đề N+1 và cách xử lý
- **Nguyên nhân:** `TicketResource` truy cập `$this->creator` và `$this->department` cho từng ticket trong danh sách. Nếu `TicketService::getTickets()` chỉ gọi `simplePaginate()` mà không eager load, Eloquent sẽ lazy-load lặp lại `2N` câu SQL (`select * from users where id = ?` và `select * from departments where id = ?`) cho mỗi trang.
- **Cách khắc phục:** Sử dụng `with()` giới hạn đúng cột cần thiết trong `app/Services/TicketService.php`:
  ```php
  Ticket::query()
      ->with(['creator:id,name', 'department:id,name,code'])
      ->filter($filters)
      ->latest('created_at')
      ->latest('id')
      ->simplePaginate($perPage);
  ```
- **Giám sát ngoài môi trường production:** `app/Providers/AppServiceProvider.php` bật `Model::preventLazyLoading()` kèm `Model::handleLazyLoadingViolationUsing(...)` để ghi cảnh báo vào log nếu phát sinh lazy loading trên tập nhiều hơn 1 bản ghi.

### 5.2. So sánh số Query trước & sau tối ưu (trên `10.000` tickets)

| Endpoint | Trước (`N+1`) | Sau (`with()` + Index) |
| --- | --- | --- |
| `GET /api/tickets` (`per_page=15`) | **31 queries** (`33.89 ms` SQL / `76.87 ms` total) | **3 queries** (`4.31 ms` SQL / `43.48 ms` total) |
| `GET /api/tickets?status=open&priority=high&keyword=Timeout` | **31 queries** (`19.57 ms` SQL / `32.63 ms` total) | **3 queries** (`1.48 ms` SQL / `8.00 ms` total) |
| `GET /api/tickets?per_page=100` | **201 queries** (`66.97 ms` SQL / `111.66 ms` total) | **3 queries** (`2.47 ms` SQL / `15.03 ms` total) |
| `GET /api/tickets/dashboard` | **2 queries** (`13.74 ms` SQL / `14.93 ms` total) | **2 queries** (`5.45 ms` SQL / `6.64 ms` total) |

### 5.3. Kết quả `EXPLAIN` (truy vấn lọc theo `status` + `priority`)

```sql
EXPLAIN SELECT * FROM tickets
WHERE status = 'open' AND priority = 'high'
ORDER BY created_at DESC, id DESC
LIMIT 16 OFFSET 0;
```

- **Trước khi thêm index:** `type=ALL`, `key=NULL`, `rows=9898`, `filtered=1`, `Extra=Using where; Using filesort`
- **Sau khi thêm index (`tickets_status_priority_created_id_index`):** `type=ref`, `key=tickets_status_priority_created_id_index`, `rows=842`, `filtered=100`, `Extra=Backward index scan`
- **Nhận xét:** Nhờ composite index `(status, priority, created_at, id)`, MySQL thu hẹp phạm vi từ quét toàn bảng (`~9.898` dòng) xuống chỉ đọc đúng nhóm thỏa mãn điều kiện (`~842` dòng ước lượng, `filtered=100%`) và đọc ngược trực tiếp trên index để lấy 16 bản ghi mới nhất, loại bỏ hoàn toàn `Using filesort`.

---

## 6. Kiểm thử & Format code

```bash
# Chạy PHPUnit
php artisan test

# Format code theo chuẩn Laravel Pint
vendor/bin/pint --dirty --format agent
```
