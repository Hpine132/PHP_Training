# Helpdesk Ticket API (Laravel)

Dự án RESTful API quản lý Ticket cho hệ thống Helpdesk, xây dựng bằng **Laravel 13** và **MySQL**, áp dụng mô hình **MVC kết hợp Service Layer**, **Form Request Validation** và **Dependency Injection**.

---

## 1. Yêu cầu môi trường

- **PHP**: >= 8.3 (bật extension `pdo_mysql`, `mbstring`, `xml`, `dom`)
- **Composer**: >= 2.x
- **MySQL**: >= 8.0

---

## 2. Hướng dẫn cài đặt & chạy dự án

### Bước 1: Cài đặt thư viện
```bash
composer install
```

### Bước 2: Cấu hình môi trường & kết nối MySQL
Tạo file `.env` từ file mẫu và sinh `APP_KEY`:
```bash
cp .env.example .env
php artisan key:generate
```

Cập nhật thông tin kết nối MySQL trong `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk_laravel
DB_USERNAME=root
DB_PASSWORD=your_password
```
*(Đảm bảo đã tạo sẵn database `helpdesk_laravel` trong MySQL trước khi chạy migration.)*

### Bước 3: Chạy Migration
```bash
php artisan migrate
```

### Bước 4: Khởi chạy Server Local
```bash
php artisan serve
```
API sẽ chạy mặc định tại: `http://127.0.0.1:8000`

### Bước 5: Chạy kiểm thử (Tests)
```bash
# Chạy Unit test
php artisan test --testsuite=Unit

# Chạy toàn bộ Unit + Feature test trên MySQL (dùng transaction tự rollback, không làm mất dữ liệu)
DB_CONNECTION=mysql DB_DATABASE=helpdesk_laravel php artisan test
```

---

## 3. Cấu trúc thư mục chính

```text
├── app/
│   ├── Enums/
│   │   ├── TicketPriority.php          # Enum mức độ ưu tiên (low, medium, high)
│   │   └── TicketStatus.php            # Enum trạng thái & quy tắc chuyển trạng thái
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── TicketController.php    # Tiếp nhận HTTP Request & trả JSON Response
│   │   ├── Middleware/
│   │   │   └── ValidateJsonPayload.php # Kiểm tra cú pháp JSON đầu vào (trả 400 nếu lỗi)
│   │   └── Requests/
│   │       ├── StoreTicketRequest.php  # Validate dữ liệu khi tạo Ticket
│   │       └── UpdateTicketRequest.php # Validate dữ liệu & luồng trạng thái khi cập nhật
│   ├── Models/
│   │   └── Ticket.php                  # Eloquent Model ánh xạ bảng tickets
│   └── Services/
│       └── TicketService.php           # Xử lý logic nghiệp vụ & thao tác dữ liệu Ticket
├── bootstrap/
│   └── app.php                         # Cấu hình routing, middleware và chuẩn hóa JSON exception
├── database/
│   └── migrations/
│       └── 2026_12_04_074655_create_tickets_table.php
├── public/
│   └── index.php                       # Entry point của mọi HTTP request
├── routes/
│   └── api.php                         # Định nghĩa các endpoint API (/api/tickets)
└── tests/                              # Unit test & Feature test
```

---

## 4. Danh sách Route API

Kiểm tra danh sách route bằng lệnh:
```bash
php artisan route:list --path=api
```

Kết quả:
```text
GET|HEAD   api/tickets ............ TicketController@index
POST       api/tickets ............ TicketController@store
GET|HEAD   api/tickets/{id} ....... TicketController@show
PUT        api/tickets/{id} ....... TicketController@update
DELETE     api/tickets/{id} ....... TicketController@destroy
```

| HTTP Method | Endpoint | Controller Action | Mô tả | Status Code |
|---|---|---|---|---|
| `GET` | `/api/tickets` | `TicketController@index` | Lấy danh sách toàn bộ ticket (mới nhất trước) | `200` |
| `GET` | `/api/tickets/{id}` | `TicketController@show` | Xem chi tiết 1 ticket theo `id` | `200`, `404` |
| `POST` | `/api/tickets` | `TicketController@store` | Tạo mới ticket | `201`, `400`, `422` |
| `PUT` | `/api/tickets/{id}` | `TicketController@update` | Cập nhật thông tin / trạng thái ticket | `200`, `400`, `404`, `422` |
| `DELETE` | `/api/tickets/{id}` | `TicketController@destroy` | Xóa ticket theo `id` | `200`, `404` |

*(Tham số `{id}` được ràng buộc số nguyên dương hợp lệ `[1-9][0-9]{0,17}`.)*

---

## 5. Quy tắc dữ liệu & Cấu trúc JSON Response

### Quy tắc Validation
- `title`: bắt buộc khi tạo mới, kiểu chuỗi, tối đa `255` ký tự.
- `description`: không bắt buộc (`nullable`), kiểu chuỗi.
- `status`: nhận một trong các giá trị `open`, `in_progress`, `resolved`, `closed` (mặc định: `open`).
- `priority`: nhận một trong các giá trị `low`, `medium`, `high` (mặc định: `medium`).
- `requester_email`: không bắt buộc (`nullable`), đúng định dạng email, tối đa `255` ký tự.
- **Luồng chuyển trạng thái khi cập nhật (`PUT`)**:
  - `open` → `in_progress`
  - `in_progress` → `resolved` hoặc `closed`
  - `resolved` → `closed`
  - `closed` → không chuyển sang trạng thái khác *(cho phép giữ nguyên trạng thái hiện tại khi cập nhật các trường khác)*.

### Cấu trúc JSON Response nhất quán

Mọi phản hồi từ API đều tuân theo cấu trúc chung có `success`, `message`, `data`:

**1. Thành công (`200 OK` / `201 Created`):**
```json
{
  "success": true,
  "message": "Ticket created successfully",
  "data": {
    "id": 1,
    "title": "Không đăng nhập được VPN",
    "description": "Báo lỗi timeout khi kết nối từ nhà",
    "status": "open",
    "priority": "high",
    "requester_email": "user@example.com",
    "created_at": "2026-12-04T09:34:37.000000Z",
    "updated_at": "2026-12-04T09:34:37.000000Z"
  }
}
```

**2. Không tìm thấy tài nguyên (`404 Not Found`):**
```json
{
  "success": false,
  "message": "Ticket not found",
  "data": null
}
```

**3. Lỗi dữ liệu đầu vào / sai luồng trạng thái (`422 Unprocessable Content`):**
```json
{
  "success": false,
  "message": "Cannot transition status from 'open' to 'resolved'. Allowed next status: in_progress.",
  "data": null,
  "errors": {
    "status": [
      "Cannot transition status from 'open' to 'resolved'. Allowed next status: in_progress."
    ]
  }
}
```

**4. JSON sai cú pháp (`400 Bad Request`):**
```json
{
  "success": false,
  "message": "Invalid JSON payload: Syntax error",
  "data": null
}
```

---

## 6. Mô tả Request Lifecycle (Luồng đi của Request trong Laravel)

1. **Entry Point (`public/index.php`)**:
   - Mọi HTTP request từ client đều đi qua file `public/index.php` đầu tiên.
   - File này nạp bộ autoloader của Composer (`vendor/autoload.php`), khởi tạo `Application` từ `bootstrap/app.php` và truyền đối tượng `Request::capture()` vào `handleRequest()`.

2. **Bootstrap, Service Container & Service Providers (`bootstrap/app.php`)**:
   - Laravel khởi tạo **Service Container** (trung tâm quản lý Dependency Injection), nạp cấu hình từ `bootstrap/app.php` (routing, middleware, exception handler) và chạy bootstrap để đăng ký các **Service Providers** (Database, Routing, Validation, `AppServiceProvider`, ...).

3. **Global Middleware**:
   - Trước khi tìm route, request đi qua chuỗi **Global Middleware** của HTTP Kernel để xử lý các tác vụ chung (chuẩn hóa request, trust proxies, xử lý lỗi...).

4. **Routing (`routes/api.php`)**:
   - **Router** đối chiếu HTTP method + URI (ví dụ `PUT /api/tickets/1`) với các route đã đăng ký trong `routes/api.php` (tự động gắn tiền tố `/api`) và kiểm tra ràng buộc tham số `{id}`.
   - Nếu không khớp route hoặc `{id}` sai định dạng số, Router ném `NotFoundHttpException` và Exception Handler tại `bootstrap/app.php` trả về JSON `404`.

5. **API / Route Middleware (`ValidateJsonPayload`)**:
   - Khi đã khớp đúng route thuộc nhóm `api`, request đi qua các middleware gắn cho nhóm/route đó, bao gồm `ValidateJsonPayload` để kiểm tra cú pháp JSON đầu vào (nếu JSON hỏng sẽ trả ngay `400 Bad Request`).

6. **Dependency Injection & Form Request Validation**:
   - **Service Container** khởi tạo `TicketController` và tự động truyền `TicketService` vào `__construct(TicketService $ticketService)` (**Constructor Injection**).
   - Trước khi chạy thân hàm controller (`store`/`update`), Laravel tự động resolve `StoreTicketRequest` hoặc `UpdateTicketRequest` (**Method Injection**): kiểm tra `authorize()` và chạy bộ `rules()` (enum `status`, `priority`, luồng chuyển trạng thái). Nếu dữ liệu không hợp lệ, Laravel ném `ValidationException` và trả về JSON `422` nhất quán.

7. **Controller → Service → Eloquent Model → MySQL**:
   - `TicketController` chỉ giữ vai trò điều phối: lấy dữ liệu sạch từ `$request->validated()` và gọi phương thức tương ứng của `TicketService`.
   - `TicketService` thực thi logic nghiệp vụ, tương tác với MySQL thông qua **Eloquent Model** `Ticket` (sử dụng PDO prepared statements chống SQL Injection).
   - Nếu không tìm thấy bản ghi, `TicketService` trả về `null` (hoặc `false`) để Controller trả JSON `404`.

8. **Tạo Response & trả về Client**:
   - `TicketController` đóng gói kết quả thành `Illuminate\Http\JsonResponse` theo cấu trúc `{success, message, data}`.
   - Response đi ngược trở ra qua các lớp Middleware (route middleware → global middleware) để gắn headers/status code cần thiết, sau đó `public/index.php` gửi phản hồi JSON cuối cùng về cho Client.

---

## 7. Báo cáo phần hỗ trợ của AI trong quá trình phát triển

### 1. Code, Validation & Chuẩn hóa API
- **Cấu hình `.gitignore`**: bổ sung các biến thể `.env.*` (giữ `.env.example`), IDE helpers (`_ide_helper_models.php`, `.phpstorm.meta.php`), `/coverage`, cấu hình AI cục bộ và file tạm.
- **Enum & Quy tắc chuyển trạng thái**:
  - `app/Enums/TicketStatus.php`: định nghĩa `open`, `in_progress`, `resolved`, `closed` cùng logic kiểm tra luồng chuyển trạng thái (`open -> in_progress -> resolved/closed`, `resolved -> closed`, cho phép giữ nguyên trạng thái hiện tại).
  - `app/Enums/TicketPriority.php`: định nghĩa `low`, `medium`, `high`.
- **Form Request Validation**:
  - `app/Http/Requests/StoreTicketRequest.php` và `app/Http/Requests/UpdateTicketRequest.php`: tách riêng logic validate đầu vào và luồng chuyển trạng thái khi cập nhật.
- **Model, Service & Controller**:
  - `app/Models/Ticket.php`: cast `status` và `priority` sang Enum.
  - `app/Services/TicketService.php`: gán giá trị mặc định qua Enum và kiểm tra luồng chuyển trạng thái ở tầng Service.
  - `app/Http/Controllers/TicketController.php`: sử dụng `StoreTicketRequest`, `UpdateTicketRequest` và gọi thống nhất qua `TicketService`.
- **Middleware & Chuẩn hóa Exception JSON**:
  - `app/Http/Middleware/ValidateJsonPayload.php`: chặn payload JSON sai cú pháp hoặc không phải JSON object bằng HTTP `400 Bad Request`.
  - `bootstrap/app.php`: gắn `ValidateJsonPayload` vào nhóm middleware `api` và chuẩn hóa JSON trả về (`{success, message, data}`) cho lỗi `422` (kèm `errors`) và `404`.
  - `routes/api.php`: thêm ràng buộc số nguyên dương `[1-9][0-9]{0,17}` cho `{id}` để tránh lỗi `500` khi truyền ID sai định dạng.

### 2. Kiểm thử & Rà soát hệ thống
- **Viết bộ test tự động**:
  - `tests/Unit/TicketStatusTest.php`: kiểm thử ma trận chuyển trạng thái hợp lệ/không hợp lệ và tập giá trị Enum.
  - `tests/Feature/TicketValidationTest.php`: kiểm thử validation đầu vào, luồng chuyển trạng thái, JSON hỏng (`400`), JSON lỗi validation (`422`) và `{id}` sai định dạng (`404`).
- **Rà soát bảo mật, Input & Đối chiếu yêu cầu**:
  - Kiểm tra SQL Injection, Mass Assignment, boundary input và xử lý lỗi `500` ở route `{id}` cũng như đồng nhất format `422`.
  - Hỗ trợ kiểm tra trạng thái Docker MySQL (`mysql-local`), `php artisan route:list`, rà soát lỗi mất `vendor/` khi kiểm tra workspace và đối chiếu đầy đủ các đầu mục bàn giao.

### 3. Tài liệu & Giải thích kiến thức
- Soạn thảo và chuẩn hóa nội dung `README.md` (cài đặt, cấu trúc thư mục, danh sách route, format JSON response và Request Lifecycle 8 bước theo đúng thứ tự thực thi của Laravel).
