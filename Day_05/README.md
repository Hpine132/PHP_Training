# Day 05 — Helpdesk REST API (Pure PHP + PDO + PSR-4)

Phiên bản Helpdesk REST API viết bằng PHP thuần (không dùng Laravel), kết nối MySQL qua PDO Prepared Statement, quản lý dependency và PSR-4 autoload bằng Composer.

---

## 1. Yêu cầu môi trường

- **PHP >= 8.1** (cần các extension: `pdo`, `pdo_mysql`, `json`, `mbstring`).
  - Kiểm tra trên Ubuntu/Debian:
    ```bash
    php -v
    php -m | grep -i pdo_mysql
    ```
  - Nếu chưa có `pdo_mysql`:
    ```bash
    sudo apt update && sudo apt install -y php-mysql
    ```
- **Composer** (`composer -V`)
- **MySQL 8.0+** (hoặc MariaDB tương thích)

---

## 2. Cài đặt Database & Dữ liệu mẫu

Project sử dụng schema và dữ liệu mẫu từ `Day_04/` (`schema.sql` và `seed.sql`).

### Bước 1: Import schema và dữ liệu mẫu
Chạy từ thư mục gốc `PHP_Training/`:

```bash
mysql -u root -p < Day_04/schema.sql
mysql -u root -p < Day_04/seed.sql
```

*(Hoặc mở MySQL Client / DBeaver / VS Code Database Client và chạy lần lượt `Day_04/schema.sql` rồi `Day_04/seed.sql`.)*

### Bước 2: Kiểm tra dữ liệu đã nạp
```sql
USE Helpdesk;
SHOW TABLES;
SELECT COUNT(*) AS total_tickets FROM tickets;
```
Kết quả mong đợi gồm 5 bảng: `departments`, `users`, `tickets`, `comments`, `ticket_histories`.

*(Tùy chọn) Tạo user riêng cho ứng dụng thay vì dùng `root`:*
```sql
CREATE USER 'helpdesk_user'@'127.0.0.1' IDENTIFIED BY 'your_strong_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON Helpdesk.* TO 'helpdesk_user'@'127.0.0.1';
FLUSH PRIVILEGES;
```

---

## 3. Cài đặt & Cấu hình ứng dụng (từ môi trường sạch)

```bash
cd Day_05

# 1. Cài đặt dependency và tạo PSR-4 autoload
composer install

# 2. Tạo file cấu hình môi trường từ file mẫu
cp .env.example .env
```

Mở file `Day_05/.env` (file này đã nằm trong `.gitignore`, **không commit lên Git**) và điền thông tin kết nối MySQL của bạn:

```dotenv
DB_HOST=127.0.0.1
DB_DATABASE=Helpdesk
DB_USERNAME=root
DB_PASSWORD=your_password
```

---

## 4. Cách chạy chương trình

Khởi động PHP built-in server từ thư mục `Day_05/`:

```bash
cd Day_05
php -S 127.0.0.1:8000 -t public
```

API sẽ lắng nghe tại `http://127.0.0.1:8000`.

### Danh sách Endpoint & Ví dụ gọi API (`curl`)

| Method | Endpoint | Mô tả |
| --- | --- | --- |
| `GET` | `/tickets` | Lấy danh sách / lọc / tìm kiếm ticket (`status`, `priority`, `department_id`, `assignee_id`, `search`, `limit`, `offset`) |
| `GET` | `/tickets/{id}` | Xem chi tiết 1 ticket |
| `POST` | `/tickets` | Tạo ticket mới |
| `PATCH` / `PUT` | `/tickets/{id}` | Cập nhật `title`, `description`, `priority` |
| `PATCH` / `PUT` | `/tickets/{id}/status` | Chuyển trạng thái theo quy trình (`open → in_progress → resolved → closed`) + ghi `ticket_histories` |
| `PATCH` / `PUT` | `/tickets/{id}/assign` | Phân công ticket cho user + ghi `ticket_histories` |

#### Ví dụ `curl`:

```bash
# 1. Xem danh sách & lọc ticket
curl "http://127.0.0.1:8000/tickets?status=open&priority=high&limit=10&offset=0"

# 2. Xem chi tiết ticket #1
curl "http://127.0.0.1:8000/tickets/1"

# 3. Tạo ticket mới
curl -X POST http://127.0.0.1:8000/tickets \
  -H "Content-Type: application/json" \
  -d '{
    "department_id": 1,
    "requester_id": 1,
    "title": "Cannot access VPN",
    "description": "Timeout when connecting from home",
    "priority": "high"
  }'

# 4. Cập nhật thông tin ticket
curl -X PATCH http://127.0.0.1:8000/tickets/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "Updated title", "priority": "medium"}'

# 5. Phân công ticket
curl -X PATCH http://127.0.0.1:8000/tickets/1/assign \
  -H "Content-Type: application/json" \
  -d '{"assignee_id": 2, "changed_by": 1}'

# 6. Chuyển trạng thái ticket (open -> in_progress -> resolved -> closed)
curl -X PATCH http://127.0.0.1:8000/tickets/1/status \
  -H "Content-Type: application/json" \
  -d '{"status": "in_progress", "changed_by": 2}'
```

### Mã lỗi HTTP trả về
- `200` / `201`: Thành công.
- `404`: Không tìm thấy ticket hoặc route không hợp lệ (`TicketNotFoundException`).
- `422`: Dữ liệu đầu vào sai, sai chuyển trạng thái, hoặc ID tham chiếu không tồn tại (`InvalidTicketDataException`, `InvalidTicketStatusTransitionException`, `InvalidAssigneeException`).
- `500`: Lỗi kết nối/truy vấn DB (`DatabaseException` — chi tiết lỗi PDO được ghi vào `error_log`, không lộ ra response).

---

## 5. Chạy Unit Test

Bộ unit test nằm tại `Day_05/tests/TicketSystemTest.php`, dùng fake repository và fake PDO nên **chạy độc lập không cần MySQL**:

```bash
php Day_05/tests/TicketSystemTest.php
```

---

## 6. Cấu trúc thư mục

```text
Day_05/
├── app/
│   ├── Controllers/   # TicketController (nhận request, trả status + payload)
│   ├── Enums/         # Status, Priority (lowercase backed enums)
│   ├── Exceptions/    # Exception nghiệp vụ & DatabaseException
│   ├── Models/        # Ticket, User, Department, Comment
│   ├── Repositories/  # TicketRepositoryInterface, PdoTicketRepository, Database
│   ├── Services/      # TicketService (chỉ phụ thuộc Interface, không dính PDO)
│   └── Validators/    # TicketValidator (validate & chuẩn hóa input tập trung)
├── config/
│   └── database.php   # Đọc cấu hình PDO từ $_ENV
├── public/
│   └── index.php      # Entry point, nạp Dotenv, wire DI, map exception -> HTTP code
├── routes/
│   └── api.php        # Điều hướng route REST API
├── tests/
│   └── TicketSystemTest.php
├── .env.example
├── .gitignore
├── composer.json
└── composer.lock
```
