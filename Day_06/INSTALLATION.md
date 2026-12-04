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

Sơ đồ tổng quan khi Client gửi một HTTP Request (ví dụ `PUT /api/tickets/1`) đến hệ thống:

```mermaid
flowchart TD
    A["Client (Postman / Frontend)"] -->|"HTTP Request (PUT /api/tickets/1)"| B["public/index.php (Entry Point)"]
    B --> C["Composer Autoload & bootstrap/app.php"]
    C --> D["Service Container & Service Providers"]
    D --> E["HTTP Kernel & Middleware Pipeline (ValidateJsonPayload, ...)"]
    E --> F["Router (routes/api.php)"]
    F -->|"Khớp route & kiểm tra ràng buộc {id}"| G["Form Request Validation (UpdateTicketRequest)"]
    G -->|"Hợp lệ + Constructor DI"| H["TicketController@update (inject TicketService)"]
    H --> I["TicketService::updateTicket()"]
    I --> J["Ticket Model (Eloquent ORM) <-> MySQL"]
    J --> H
    H -->|"JsonResponse"| K["Middleware chiều về & Chuẩn hóa HTTP Response"]
    G -.->|"Không hợp lệ (ValidationException)"| L["Exception Handler (bootstrap/app.php -> 422 JSON)"]
    F -.->|"Sai URL / {id} (NotFoundHttpException)"| M["Exception Handler (bootstrap/app.php -> 404 JSON)"]
    K --> A
    L --> A
    M --> A
```

### Giải thích chi tiết từng bước

1. **Entry Point (`public/index.php`)**:
   - Mọi HTTP request từ client đều đi qua file `public/index.php` đầu tiên.
   - File này nạp bộ autoloader của Composer (`vendor/autoload.php`) để tự động tải các class PHP, sau đó khởi tạo instance `Application` từ `bootstrap/app.php`.

2. **Khởi tạo Application, Service Container & Service Providers (`bootstrap/app.php`)**:
   - Laravel khởi tạo **Service Container** (trung tâm quản lý Dependency Injection) và đăng ký các **Service Providers** (Database, Routing, Validation, `AppServiceProvider`, ...).
   - Tại `bootstrap/app.php`, ứng dụng nạp cấu hình định tuyến (`routes/api.php` tự động gắn tiền tố `/api`), cấu hình middleware và cách xử lý ngoại lệ (Exception Handling).

3. **HTTP Kernel & Middleware Pipeline**:
   - Request được đóng gói thành đối tượng `Illuminate\Http\Request` và đi qua chuỗi Global Middleware cùng nhóm Middleware `api` (bao gồm `ValidateJsonPayload` để kiểm tra cú pháp JSON hợp lệ trước khi đi sâu vào ứng dụng; nếu JSON lỗi sẽ trả ngay `400 Bad Request`).

4. **Routing (`routes/api.php`)**:
   - **Router** đối chiếu HTTP method + URI (ví dụ `PUT /api/tickets/1`) với danh sách route trong `routes/api.php` và kiểm tra điều kiện ràng buộc tham số `{id}`.
   - Nếu không khớp route hoặc `{id}` sai định dạng số, Router ném `NotFoundHttpException` và Exception Handler trả về JSON `404`.

5. **Dependency Injection & Form Request Validation**:
   - Khi khớp tới `[TicketController::class, 'update']`, **Service Container** tự động khởi tạo `TicketService` và truyền vào `TicketController::__construct(TicketService $ticketService)` (**Constructor Injection**).
   - Trước khi chạy thân hàm `update()`, Laravel tự động resolve `UpdateTicketRequest`: kiểm tra quyền (`authorize()`) và chạy bộ quy tắc `rules()` (kiểm tra enum `status`, `priority` và luồng chuyển trạng thái). Nếu vi phạm, Laravel ném `ValidationException` và trả về JSON `422` nhất quán.

6. **Controller → Service → Eloquent Model → MySQL**:
   - `TicketController` chỉ giữ vai trò điều phối: lấy dữ liệu sạch từ `$request->validated()` và gọi `$this->ticketService->updateTicket($id, $data)`.
   - `TicketService` thực thi logic nghiệp vụ, tương tác với database thông qua **Eloquent Model** `Ticket` (sử dụng PDO prepared statements chống SQL Injection).
   - Nếu không tìm thấy bản ghi trong MySQL, `TicketService` trả về `null` để Controller trả HTTP `404`.

7. **Tạo Response & trả về Client**:
   - `TicketController` đóng gói dữ liệu thành `Illuminate\Http\JsonResponse` theo cấu trúc `{success, message, data}`.
   - Response đi ngược qua các lớp Middleware để gắn HTTP headers/status code cần thiết, sau đó `public/index.php` gửi phản hồi JSON cuối cùng về cho Client.
