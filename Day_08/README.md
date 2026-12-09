# Helpdesk Ticket Workflow API (Day 08)

Dự án REST API quản lý **Ticket Helpdesk Workflow** xây dựng trên Laravel 13, tập trung vào việc tách bạch rõ ràng giữa **Validation**, **Authorization** và **Business Logic**, đảm bảo tính nhất quán dữ liệu bằng DB Transaction.

---

## 1. Công nghệ & Yêu cầu môi trường

- **PHP:** `>= 8.3`
- **Framework:** Laravel 13
- **Authentication:** Laravel Sanctum (Personal Access Token — Bearer)
- **Database:** MySQL / MariaDB

---

## 2. Kiến trúc phân tách lớp

| Tầng | Thành phần | Trách nhiệm |
|---|---|---|
| **Auth & Active Check** | `AuthController`, `EnsureUserIsActive` | Đăng nhập/xuất bằng Sanctum token; chặn tài khoản `inactive` ở cả lúc login lẫn khi dùng token cũ |
| **Validation** | `StoreTicketRequest`, `AssignTicketRequest`, `ChangeTicketStatusRequest`, `StoreCommentRequest`, `LoginRequest` | Chuẩn hóa và kiểm tra định dạng/ràng buộc dữ liệu đầu vào
| **Authorization** | `TicketPolicy`, route middleware `can:...` | Kiểm tra quyền xem và quyền thao tác trên ticket
| **Business Logic** | `TicketService`, `TicketStatus` | Thực thi quy tắc workflow, khóa dòng `lockForUpdate()`, bọc `DB::transaction`, cập nhật `resolved_at`, ghi `ticket_histories` |
| **Response & Exception** | `ApiResponse`, `ApiExceptionHandler`, `BusinessException` | Chuẩn hóa toàn bộ JSON response thành công & lỗi (`401`, `403`, `404`, `422`) |
| **Async Notification** | `TicketAssigned`, `TicketStatusChanged`, `TicketCommented`, `SendTicketNotification` (`ShouldQueue`), `TicketWorkflowNotification` | Chỉ dispatch event sau khi DB transaction commit xong; listener chạy qua Queue |

---

## 3. Cấu trúc Database

### Các bảng chính
- `departments`: `id`, `name`, `code` (unique), `description`, timestamps
- `users`: `id`, `department_id` (`nullOnDelete`), `name`, `email` (unique), `password`, `role` (`user` | `staff` | `admin`), `status` (`active` | `inactive`), timestamps
- `tickets`: `id`, `title`, `description`, `status` (mặc định `open`), `priority` (mặc định `medium`), `creator_id`, `assignee_id` (`nullOnDelete`), `department_id`, `resolved_at` (nullable), timestamps
  - Index tối ưu: `(status, priority, created_at, id)`, `(priority)`, `(created_at, id)`
- `comments`: `id`, `ticket_id`, `user_id`, `content`, timestamps
- `ticket_histories`: `id`, `ticket_id`, `user_id` (`nullOnDelete`), `action`, `field`, `old_value`, `new_value`, timestamps
- `personal_access_tokens`: lưu token Sanctum
- `jobs`: hàng đợi xử lý bất đồng bộ (`QUEUE_CONNECTION=database`)

---

## 4. Business Rules
### 4.1. Tài khoản & Xác thực
- User có trạng thái `active` hoặc `inactive`.
- Chỉ user `active` mới được đăng nhập (`POST /api/login`) và nhận Sanctum Bearer token.
- User `inactive` bị chặn đăng nhập (`403 USER_INACTIVE`); nếu tài khoản bị chuyển sang `inactive` sau khi đã có token, mọi request tiếp theo dùng token cũ đều bị middleware `active` chặn ngay với `403 USER_INACTIVE`.

### 4.2. Ma trận Phân quyền (Authorization)

| Vai trò / Quan hệ với Ticket | Tạo Ticket | Xem List (`GET /tickets`) | Xem Chi tiết (`show`) | Phân công (`assign`) | Đổi trạng thái (`status`) | Comment | Dashboard |
|---|---|---|---|---|---|---|---|
| **`admin`** (`active`) | Mọi phòng ban | Tất cả | Có | Mọi ticket, cho người nhận cùng phòng ban với ticket | Có | Có | Có |
| **`staff` cùng phòng ban với ticket** (`active`) | Phòng ban của mình | Tất cả | Có | Cho người nhận cùng phòng ban | Có | Có | Có |
| **`staff` khác phòng ban với ticket** (`active`) | `403` khi chọn phòng ban khác | Tất cả | Có | `403` | `403` | Có | Có |
| **`user` là `creator` hoặc `assignee`** (`active`) | Có | Tất cả | Có | `403` | Có | Có | Có |
| **`user` không liên quan** (`active`) | Có | Tất cả | Có | `403` | `403` | Có | Có |
| **User `inactive`** | `403` | `403` | `403` | `403` | `403` | `403` | `403` |

- Mọi tài khoản `active` đã đăng nhập đều xem được danh sách và chi tiết của mọi ticket, kể cả ticket ở phòng ban khác.
- Staff chỉ được xem và comment trên ticket khác phòng ban, kể cả với ticket cũ mà Staff là creator hoặc assignee. Thao tác ghi trái quyền trả `403 FORBIDDEN`.
- `GET /api/tickets/dashboard` cho phép mọi user `active` đã đăng nhập xem thống kê toàn hệ thống.

### 4.3. Tạo Ticket (`POST /api/tickets`)
- `title`: bắt buộc, sau `trim` không được rỗng, tối đa `200` ký tự.
- `description`: bắt buộc, sau `trim` tối thiểu `20` ký tự.
- `priority`: chuẩn hóa `strtolower()`, chỉ chấp nhận `low`, `medium`, `high`.
- `department_id`: bắt buộc, phải tồn tại trong bảng `departments`. Staff chỉ được chọn phòng ban của mình. Admin và user thường được chọn bất kỳ phòng ban hợp lệ nào.
- `creator_id`: luôn lấy từ user đang đăng nhập (không nhận từ payload để tránh giả mạo).
- Ticket mới mặc định có `status = open` và tự động ghi 1 bản ghi `ticket_histories` (`action = created`, `field = status`, `new_value = open`) trong cùng transaction.

### 4.4. Phân công Ticket (`PATCH /api/tickets/{ticket}/assign`)
- Chỉ `admin` hoặc `staff` cùng `department_id` với ticket mới được phân công (`user` thường hoặc `staff` khác department → `403 FORBIDDEN`).
- `assignee_id` phải là user đang `active` và thuộc cùng phòng ban với ticket. Điều kiện cùng phòng ban áp dụng cả khi Admin phân công. Người nhận khác phòng ban hoặc chưa có phòng ban trả `403 FORBIDDEN`. Người nhận không tồn tại hoặc inactive trả `422 VALIDATION_ERROR`.
- Không cho phép phân công khi ticket đã ở trạng thái `closed` (`422 TICKET_CLOSED`).
- Khi hợp lệ: cập nhật `assignee_id`, ghi `ticket_histories` (`action = assigned`, `field = assignee_id`, `old_value`, `new_value`) trong cùng transaction, sau đó dispatch `TicketAssigned`.

### 4.5. Chuyển trạng thái (`PATCH /api/tickets/{ticket}/status`)
- Chỉ cho phép chuyển đổi một chiều theo đúng workflow:
  `open` → `in_progress` → `resolved` → `closed`
- Mọi chuyển đổi khác (nhảy cóc `open -> resolved`, đi ngược `resolved -> in_progress`, giữ nguyên trạng thái, hoặc chuyển từ `closed`) đều bị từ chối với `422 INVALID_STATUS_TRANSITION`.
- Admin được đổi trạng thái mọi ticket. Staff chỉ được đổi trạng thái ticket cùng phòng ban. User thường được đổi trạng thái ticket do mình tạo hoặc được giao cho mình.
- Khi chuyển sang `resolved`: tự động ghi nhận `resolved_at = now()`.
- Không tồn tại endpoint sửa tự do cột `status`, đảm bảo không thể bỏ qua quy tắc chuyển trạng thái qua API.
- **Tính nhất quán dữ liệu:** dùng `DB::transaction` kết hợp khóa dòng `lockForUpdate()` để đọc trạng thái mới nhất, cập nhật `tickets` và tạo `ticket_histories` (`action = status_changed`, `field = status`, `old_value`, `new_value`) trong cùng transaction; nếu tạo history thất bại sẽ rollback toàn bộ.

### 4.6. Comment (`POST /api/tickets/{ticket}/comments`)
- Mọi tài khoản `active` đã đăng nhập đều được comment, kể cả người ngoài phòng ban hoặc không liên quan tới ticket.
- `content`: bắt buộc, không được rỗng sau `trim()`.
- Không cho phép comment khi ticket đã `closed` (`422 TICKET_CLOSED`).
- Lưu comment thành công sẽ dispatch `TicketCommented`.

### 4.7. Thứ tự kiểm tra lỗi & Xử lý Notification sau commit
- **Thứ tự ưu tiên kiểm tra mỗi request:**
  1. **Authentication (`401` / `403 USER_INACTIVE`)**: kiểm tra token Sanctum và trạng thái `active`.
  2. **Quyền trên route (`403 FORBIDDEN`)**: áp dụng `TicketPolicy` cho các route có kiểm tra quyền. Ví dụ, user thường bị chặn trước bước kiểm tra dữ liệu phân công.
  3. **Validation (`422 VALIDATION_ERROR`)**: Form Request kiểm tra định dạng và ràng buộc đầu vào.
  4. **Quyền theo dữ liệu đã kiểm tra (`403 FORBIDDEN`)**: kiểm tra phòng ban chọn khi tạo ticket và phòng ban của người nhận khi phân công.
  5. **Business Rule (`422`)**: Service kiểm tra luồng trạng thái và các giới hạn của ticket đã đóng.
- **Notification sau khi commit:** không gửi email trực tiếp bên trong `DB::transaction`. Các event (`TicketAssigned`, `TicketStatusChanged`, `TicketCommented`) chỉ được dispatch sau khi transaction commit thành công và được xử lý bất đồng bộ qua Queue listener `SendTicketNotification` (`ShouldQueue`), gửi `TicketWorkflowNotification` tới `creator` / `assignee` đang `active` (loại trừ người vừa thực hiện thao tác).

---

## 5. Cài đặt & Khởi chạy

```bash
# 1. Cài dependencies
composer install

# 2. Tạo file .env và sinh APP_KEY
cp .env.example .env
php artisan key:generate
```

Cấu hình MySQL trong `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticket_workflow
DB_USERNAME=root
DB_PASSWORD=your_password

QUEUE_CONNECTION=database
MAIL_MAILER=log
```

Tạo database `ticket_workflow` trong MySQL bằng tài khoản có quyền tạo database:

```sql
CREATE DATABASE IF NOT EXISTS ticket_workflow
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Từ thư mục `Day_08`, chạy migration để tạo bảng.

```bash
php artisan migrate
```

### Dữ liệu mẫu cho môi trường local và testing

Chạy các lệnh sau trên database dùng để phát triển hoặc kiểm thử.

```bash
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`DemoSeeder` tạo phòng ban, tài khoản mẫu và gọi `TicketSeeder` để tạo ticket mẫu. Seeder chỉ chạy khi `APP_ENV` là `local` hoặc `testing`. Seeder mặc định `DatabaseSeeder` hiện không tạo dữ liệu.

*(Tùy chọn)* Chạy queue worker để xử lý gửi notification từ bảng `jobs` (với `MAIL_MAILER=log`, nội dung mail được ghi vào `storage/logs/laravel.log`):

```bash
php artisan queue:work
```

### Tài khoản mẫu (`DemoSeeder`)
Mật khẩu của các tài khoản mẫu là `password`. `staff.hr@example.com` thuộc phòng HR, các tài khoản còn lại thuộc IT Support.

| Email | Role | Status |
|---|---|---|
| `user@example.com` | `user` | `active` |
| `staff@example.com` | `staff` | `active` |
| `staff.hr@example.com` | `staff` | `active` |
| `admin@example.com` | `admin` | `active` |
| `inactive@example.com` | `user` | `inactive` |

### Tạo Admin khi triển khai

Cấu hình `APP_ENV=production` và `APP_DEBUG=false` rồi chạy migration. Người vận hành có quyền truy cập terminal của môi trường triển khai chạy lệnh sau.

```bash
php artisan app:create-admin
```

Lệnh hỏi tên, email và mật khẩu tương tác. Mật khẩu được nhập ẩn, phải có ít nhất 16 ký tự, tối đa 72 byte và phải nhập lại để xác nhận. Lệnh tạo tài khoản `admin` ở trạng thái `active` với mật khẩu đã băm. Email đã tồn tại bị từ chối và tài khoản hiện có giữ nguyên. Admin được tạo không cần phòng ban. Hãy thiết lập các phòng ban thật trước khi tạo ticket.

Nếu database triển khai từng được seed bằng phiên bản cũ, hãy vô hiệu hóa các tài khoản mẫu còn tồn tại và thu hồi token đã cấp cho các tài khoản đó.

---

## 6. Tài liệu API

Base URL: `http://127.0.0.1:8000/api`  
Headers chung:
- `Accept: application/json`
- `Content-Type: application/json` *(với POST/PATCH)*
- `Authorization: Bearer <token>` *(với các route yêu cầu đăng nhập)*

### Danh sách Endpoints

| Method | Endpoint | Quyền truy cập | Mô tả |
|---|---|---|---|
| `POST` | `/api/login` | Public | Đăng nhập, trả Sanctum Bearer token (chặn `inactive`) |
| `POST` | `/api/logout` | `auth:sanctum`, `active` | Thu hồi token hiện tại |
| `GET` | `/api/tickets/dashboard` | `auth:sanctum`, `active` | Thống kê toàn hệ thống (`COUNT` + `GROUP BY`) |
| `GET` | `/api/tickets` | `auth:sanctum`, `active`, `viewAny` | Danh sách ticket theo phạm vi quyền + filter + pagination |
| `POST` | `/api/tickets` | `auth:sanctum`, `active`, `create` | Tạo ticket mới |
| `GET` | `/api/tickets/{ticket}` | `auth:sanctum`, `active`, `view` | Chi tiết ticket kèm `comments` và `histories` |
| `PATCH` | `/api/tickets/{ticket}/assign` | `auth:sanctum`, `active`, `assign` | Phân công ticket cho user `active` |
| `PATCH` | `/api/tickets/{ticket}/status` | `auth:sanctum`, `active`, `changeStatus` | Chuyển trạng thái theo workflow |
| `POST` | `/api/tickets/{ticket}/comments` | `auth:sanctum`, `active`, `comment` | Thêm bình luận vào ticket chưa đóng |

### Định dạng JSON chuẩn (`ApiResponse`)

**Thành công (`200` / `201`):**
```json
{
  "success": true,
  "message": "Ticket created successfully.",
  "data": { ... }
}
```
*(Endpoint danh sách `GET /api/tickets` có thêm object `"meta"` gồm `current_page`, `per_page`, `has_more_pages`, `next_page_url`, `prev_page_url`.)*

**Lỗi (`401` / `403` / `404` / `422`):**
```json
{
  "success": false,
  "message": "Cannot transition ticket status from [open] to [resolved].",
  "error_code": "INVALID_STATUS_TRANSITION"
}
```

| HTTP Status | `error_code` | Ý nghĩa |
|---|---|---|
| `401` | `UNAUTHENTICATED` | Thiếu hoặc sai Bearer token |
| `401` | `INVALID_CREDENTIALS` | Sai email hoặc mật khẩu khi login |
| `403` | `USER_INACTIVE` | Tài khoản đang ở trạng thái `inactive` |
| `403` | `FORBIDDEN` | Không có quyền phân công hoặc đổi trạng thái |
| `404` | `NOT_FOUND` | Không tìm thấy tài nguyên |
| `422` | `VALIDATION_ERROR` | Dữ liệu đầu vào sai (kèm object `errors`) |
| `422` | `INVALID_STATUS_TRANSITION` | Chuyển trạng thái sai quy trình |
| `422` | `TICKET_CLOSED` | Thao tác `assign` hoặc `comment` trên ticket đã `closed` |
| `422` | `INACTIVE_ASSIGNEE` | Assignee không ở trạng thái `active` |
| `422` | `EMPTY_COMMENT` | Nội dung comment rỗng khi gọi trực tiếp Service |

### Ví dụ Request / Response

#### 1. Đăng nhập (`POST /api/login`)
**Request:**
```json
{
  "email": "user@example.com",
  "password": "password",
  "device_name": "postman"
}
```
**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Logged in successfully.",
  "data": {
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Regular User",
      "email": "user@example.com",
      "role": "user",
      "status": "active",
      "department_id": 1
    }
  }
}
```
**Response tài khoản bị khóa (`403 Forbidden`):**
```json
{
  "success": false,
  "message": "Your account is inactive.",
  "error_code": "USER_INACTIVE"
}
```

#### 2. Tạo Ticket (`POST /api/tickets`)
**Request:**
```json
{
  "title": "Printer on floor 3 is offline",
  "description": "The shared network printer stops responding after 10 AM every day.",
  "priority": "HIGH",
  "department_id": 1
}
```
**Response (`201 Created`):**
```json
{
  "success": true,
  "message": "Ticket created successfully.",
  "data": {
    "id": 1,
    "title": "Printer on floor 3 is offline",
    "description": "The shared network printer stops responding after 10 AM every day.",
    "status": "open",
    "priority": "high",
    "creator": {
      "id": 1,
      "name": "Regular User"
    },
    "assignee_id": null,
    "assignee": null,
    "department": {
      "id": 1,
      "name": "IT Support",
      "code": "IT"
    },
    "resolved_at": null,
    "created_at": "2026-12-09T04:00:00.000000Z"
  }
}
```
**Response validation lỗi (`422 Unprocessable Entity`):**
```json
{
  "success": false,
  "message": "The description field must be at least 20 characters.",
  "error_code": "VALIDATION_ERROR",
  "errors": {
    "description": [
      "The description field must be at least 20 characters."
    ]
  }
}
```

#### 3. Danh sách & Chi tiết Ticket (`GET /api/tickets`, `GET /api/tickets/{ticket}`)
**Response danh sách (`200 OK`):**
```json
{
  "success": true,
  "message": "Success",
  "data": [
    {
      "id": 1,
      "title": "Printer on floor 3 is offline",
      "description": "The shared network printer stops responding after 10 AM every day.",
      "status": "open",
      "priority": "high",
      "creator": { "id": 1, "name": "Regular User" },
      "assignee_id": null,
      "assignee": null,
      "department": { "id": 1, "name": "IT Support", "code": "IT" },
      "resolved_at": null,
      "created_at": "2026-12-09T04:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "has_more_pages": false,
    "next_page_url": null,
    "prev_page_url": null
  }
}
```
**Response khi tài khoản inactive xem ticket (`403 Forbidden`):**
```json
{
  "success": false,
  "message": "Your account is inactive.",
  "error_code": "USER_INACTIVE"
}
```

#### 4. Phân công Ticket (`PATCH /api/tickets/{ticket}/assign`)
**Request:**
```json
{
  "assignee_id": 2
}
```
**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Ticket assigned successfully.",
  "data": {
    "id": 1,
    "title": "Printer on floor 3 is offline",
    "description": "The shared network printer stops responding after 10 AM every day.",
    "status": "open",
    "priority": "high",
    "creator": { "id": 1, "name": "Regular User" },
    "assignee_id": 2,
    "assignee": { "id": 2, "name": "Staff User" },
    "department": { "id": 1, "name": "IT Support", "code": "IT" },
    "resolved_at": null,
    "created_at": "2026-12-09T04:00:00.000000Z"
  }
}
```

#### 5. Chuyển trạng thái (`PATCH /api/tickets/{ticket}/status`)
**Request (`in_progress` → `resolved`):**
```json
{
  "status": "resolved"
}
```
**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Ticket status updated successfully.",
  "data": {
    "id": 1,
    "title": "Printer on floor 3 is offline",
    "description": "The shared network printer stops responding after 10 AM every day.",
    "status": "resolved",
    "priority": "high",
    "creator": { "id": 1, "name": "Regular User" },
    "assignee_id": 2,
    "assignee": { "id": 2, "name": "Staff User" },
    "department": { "id": 1, "name": "IT Support", "code": "IT" },
    "resolved_at": "2026-12-09T04:10:00.000000Z",
    "created_at": "2026-12-09T04:00:00.000000Z"
  }
}
```
**Response nhảy bước hoặc đi ngược (`422 Unprocessable Entity`):**
```json
{
  "success": false,
  "message": "Cannot transition ticket status from [open] to [resolved].",
  "error_code": "INVALID_STATUS_TRANSITION"
}
```

#### 6. Thêm Comment (`POST /api/tickets/{ticket}/comments`)
**Request:**
```json
{
  "content": "Investigating the issue now."
}
```
**Response (`201 Created`):**
```json
{
  "success": true,
  "message": "Comment added successfully.",
  "data": {
    "id": 1,
    "ticket_id": 1,
    "content": "Investigating the issue now.",
    "user": {
      "id": 1,
      "name": "Regular User"
    },
    "created_at": "2026-12-09T04:12:00.000000Z"
  }
}
```
**Response khi Ticket đã đóng (`422 Unprocessable Entity`):**
```json
{
  "success": false,
  "message": "Cannot comment on a closed ticket.",
  "error_code": "TICKET_CLOSED"
}
```

---

## 7. Kịch bản Test Thủ Công (Manual Test Cases)

Sử dụng Postman / Insomnia / `curl` với Base URL `http://127.0.0.1:8000/api` và dữ liệu seed từ `DemoSeeder` (mật khẩu `password`).

### 7.1. Authentication (`POST /api/login`, `POST /api/logout`)
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-01 | Đăng nhập sai mật khẩu | `user@example.com` + mật khẩu sai | `401` (`INVALID_CREDENTIALS`) |
| TC-02 | User `inactive` đăng nhập | `inactive@example.com` + `password` | `403` (`USER_INACTIVE`), không cấp token |
| TC-03 | Đăng nhập thành công | `user@example.com`, `staff@example.com`, `admin@example.com` | `200`, nhận `data.token` |
| TC-04 | Gọi API không có token | `GET /api/tickets` không có header `Authorization` | `401` (`UNAUTHENTICATED`) |
| TC-05 | Token cũ của user bị chuyển `inactive` | Đổi `status = inactive` trong DB rồi gọi API bằng token cũ | `403` (`USER_INACTIVE`) |
| TC-06 | Đăng xuất & dùng lại token | `POST /api/logout`, sau đó gọi lại `GET /api/tickets` | `200`, sau đó token cũ bị `401` (`UNAUTHENTICATED`) |

### 7.2. Tạo Ticket (`POST /api/tickets`)
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-07 | Tạo ticket hợp lệ | `title` <= 200, `description` >= 20, `priority: "HIGH"`, `department_id: 1` | `201`, `status = open`, `priority = high`, `creator.id` đúng user login, có `ticket_histories` (`created`) |
| TC-08 | `title` rỗng hoặc > 200 ký tự | `title: "   "` hoặc chuỗi 201 ký tự | `422` (`VALIDATION_ERROR`) |
| TC-09 | `description` < 20 ký tự | `description: "qua ngan"` hoặc toàn khoảng trắng | `422` (`VALIDATION_ERROR`) |
| TC-10 | `priority` hoặc `department_id` sai | `priority: "urgent"` hoặc `department_id: 9999` | `422` (`VALIDATION_ERROR`) |
| TC-30 | Staff tạo ticket theo phòng ban | Gửi lần lượt `department_id` của mình và của phòng ban khác | Cùng phòng ban trả `201`, khác phòng ban trả `403` và không tạo ticket |

### 7.3. Quyền xem, Danh sách & Dashboard (`GET /api/tickets`, `GET /api/tickets/{ticket}`, `GET /api/tickets/dashboard`)
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-11 | Creator / Assignee xem chi tiết | `GET /api/tickets/{id}` bằng token creator hoặc assignee | `200`, trả chi tiết + `comments` + `histories` |
| TC-12 | User active không liên quan xem chi tiết | Gọi `GET /api/tickets/{id}` | `200`, xem được chi tiết ticket |
| TC-13 | Danh sách cho mọi user active | User thường hoặc Staff gọi `GET /api/tickets` | `200`, có ticket ở các phòng ban khác nhau |
| TC-14 | Staff khác phòng ban xem ticket | Staff dept 1 gọi `GET /api/tickets/{id_dept_2}` | `200`, xem được chi tiết ticket |
| TC-15 | Admin xem tất cả | Admin gọi `GET /api/tickets` và `GET /api/tickets/{id}` | `200`, xem được toàn bộ |
| TC-16 | Dashboard toàn hệ thống | User `active` bất kỳ gọi `GET /api/tickets/dashboard` | `200`, trả thống kê toàn hệ thống |

### 7.4. Phân công (`PATCH /api/tickets/{ticket}/assign`)
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-17 | User thường hoặc Staff khác dept phân công | Gọi `PATCH /api/tickets/{id}/assign` | `403` (`FORBIDDEN`) |
| TC-18 | Assignee `inactive` hoặc không tồn tại | `assignee_id` của `inactive@example.com` hoặc `9999` | `422` (`VALIDATION_ERROR`) |
| TC-19 | Staff cùng phòng ban hoặc Admin phân công hợp lệ | `assignee_id` của user active cùng phòng ban với ticket | `200`, cập nhật `assignee_id` và ghi History `assigned` |
| TC-29 | Người nhận ở phòng ban khác hoặc chưa có phòng ban | Admin hoặc Staff chọn người nhận active ngoài phòng ban của ticket | `403` (`FORBIDDEN`), assignee và History giữ nguyên |
| TC-20 | Phân công ticket đã `closed` | Ticket đang ở `closed` | `422` (`TICKET_CLOSED`) |

### 7.5. Chuyển trạng thái (`PATCH /api/tickets/{ticket}/status`)
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-21 | User không có quyền đổi trạng thái | User ngoài gọi `PATCH /api/tickets/{id}/status` | `403` (`FORBIDDEN`) |
| TC-22 | Chuyển đúng workflow | `open` → `in_progress` → `resolved` → `closed` bởi Admin, Staff cùng phòng ban hoặc user thường là creator / assignee | `200` mỗi bước, ghi `ticket_histories` (`status_changed`), sang `resolved` ghi `resolved_at` |
| TC-23 | Nhảy bước hoặc đi ngược | `open` → `resolved`, `resolved` → `in_progress`, `closed` → `open` | `422` (`INVALID_STATUS_TRANSITION`), không đổi DB & không tạo history |
| TC-31 | User thường đổi trạng thái ticket được giao | Dùng cùng token để đổi trạng thái ticket được giao và ticket không liên quan | Ticket được giao trả `200` và ghi History. Ticket không liên quan trả `403` |
| TC-32 | Staff khác phòng ban đổi trạng thái ticket cũ do mình tạo hoặc từng được giao | Gọi `PATCH /api/tickets/{id}/status` | `403`, trạng thái và History giữ nguyên |

### 7.6. Comment (`POST /api/tickets/{ticket}/comments`) & Notification Queue
| ID | Kịch bản | Đầu vào / Điều kiện | Kết quả mong đợi |
|---|---|---|---|
| TC-24 | User inactive bị chặn comment | Gọi API comment bằng token cấp trước khi tài khoản bị chuyển sang inactive | `403` (`USER_INACTIVE`) |
| TC-25 | Comment rỗng / toàn khoảng trắng | `content: "   "` | `422` (`VALIDATION_ERROR`) |
| TC-26 | Comment hợp lệ trên ticket chưa đóng | User active bất kỳ, kể cả người ngoài phòng ban | `201`, lưu comment đã trim |
| TC-27 | Comment trên ticket đã `closed` | User có quyền comment khi ticket `closed` | `422` (`TICKET_CLOSED`) |
| TC-28 | Notification sau commit (Queue) | Sau TC-19 / TC-22 / TC-26 kiểm tra bảng `jobs`, chạy `php artisan queue:work --once` | Job được đẩy vào `jobs` và ghi log mail trong `storage/logs/laravel.log` |

---

## 8. Kiểm thử tự động với MySQL riêng

Tạo database và tài khoản test một lần bằng tài khoản quản trị MySQL. Thay `MAT_KHAU_TEST` bằng mật khẩu riêng.

```sql
CREATE DATABASE IF NOT EXISTS ticket_workflow_test
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
CREATE USER 'ticket_workflow_test'@'127.0.0.1' IDENTIFIED BY 'MAT_KHAU_TEST';
GRANT ALL PRIVILEGES ON ticket_workflow_test.* TO 'ticket_workflow_test'@'127.0.0.1';
```

Từ thư mục `Day_08`, tạo `.env.testing` và điền mật khẩu vừa đặt.

```bash
cp -n .env.testing.example .env.testing
php artisan key:generate --env=testing
php artisan migrate --env=testing
```

Chạy `php artisan test` mỗi lần kiểm thử. Chỉ chạy lại `php artisan migrate --env=testing` khi có migration mới. Các test tạo dữ liệu cần thiết trong transaction rồi rollback, riêng test kiểm tra commit thật tự xóa các bản ghi fixture sau khi xác minh. Schema được giữ lại giữa các lần chạy và không cần seed. PHPUnit cố định tên database là `ticket_workflow_test` và kiểm tra kết nối trước khi tạo fixture. Tài khoản test chỉ có quyền trên schema này.

### Kết quả trước và sau thao tác

Kết quả dưới đây được xác nhận bằng bộ test trên MySQL 8.4. Hai lần chạy liên tiếp trên cùng schema đều đạt **38 test, 468 assertions**. Sau khi chạy, database test vẫn có 9 migration đã áp dụng và 0 bản ghi trong các bảng users, departments, tickets, ticket_histories, comments và jobs.

| Kịch bản | Trước thao tác | Sau thao tác |
|---|---|---|
| Seeder mặc định hoặc DemoSeeder chạy ở production | Ghi nhận số phòng ban, tài khoản và ticket | Seeder mặc định không tạo dữ liệu. DemoSeeder từ chối chạy và số bản ghi giữ nguyên |
| Tạo Admin từ terminal | Chưa có tài khoản với email đã nhập | Có tài khoản Admin active, mật khẩu được băm. Email trùng bị từ chối và tài khoản cũ giữ nguyên |
| Tạo ticket hợp lệ | Chưa có ticket tương ứng | HTTP 201, ticket ở `open`, creator là user đăng nhập và có History `created` |
| Tạo ticket với dữ liệu sai | Ghi nhận số ticket và History hiện tại | HTTP 422, cả hai số lượng giữ nguyên |
| Staff rồi Admin phân công | Assignee trống, chưa có History phân công | Chọn người nhận cùng phòng ban hai lần, History ghi đúng giá trị cũ và mới cho mỗi lần |
| Admin chọn người nhận khác phòng ban | Ticket có assignee hợp lệ và 2 History phân công | HTTP 403, assignee và 2 bản ghi History giữ nguyên |
| User được giao đổi trạng thái | Ticket được giao ở `open` | HTTP 200, ticket sang `in_progress` và ghi History với ID của người được giao |
| Phân công bị từ chối | Assignee trống, chưa có History phân công | HTTP 403 hoặc 422 theo từng ca, assignee và History giữ nguyên |
| Chuyển trạng thái hợp lệ | `open`, `resolved_at` rỗng, 0 History | Qua `in_progress`, `resolved`, `closed` có lần lượt 1, 2, 3 History. `resolved_at` được ghi khi sang `resolved` và giữ nguyên khi đóng |
| Chuyển trạng thái sai | Ghi nhận trạng thái và toàn bộ bản ghi ticket | HTTP 422, ticket giữ nguyên và không thêm History |
| Comment hợp lệ rồi bị từ chối | Ticket mở, 0 comment | Comment hợp lệ được lưu sau khi trim. Comment rỗng, từ tài khoản inactive hoặc trên ticket đã đóng đều bị từ chối, số comment giữ ở 1 |
| MySQL từ chối ghi History khi Resolve | `in_progress`, `resolved_at` rỗng, 0 History | MySQL báo lỗi khóa ngoại 1452. Ticket giữ nguyên, 0 History, 0 event và 0 job |
| Commit transaction ngoài | Khi transaction còn mở, 0 event và 0 job | Sau commit có 3 event và 3 job, ticket đã Resolve và được phân công, lưu 2 History và 1 comment |
| Rollback transaction ngoài | Khi transaction còn mở, 0 event và 0 job | Sau rollback ticket trở về `in_progress`, assignee và `resolved_at` rỗng, 0 History, 0 comment, 0 event và 0 job |

## 9. Format code (Laravel Pint)
```bash
./vendor/bin/pint --dirty
```
