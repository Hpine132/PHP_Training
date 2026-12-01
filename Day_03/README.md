# Day 03 — Ticket Management (PHP OOP)

Hệ thống quản lý Ticket viết bằng PHP OOP (không cần Laravel hay database), áp dụng Dependency Injection, Interface, Enum và Custom Exception.

## Cách chạy

Chạy từ thư mục gốc của workspace (`PHP_Training/`):

- **Chạy entry point (DI Container):**
  ```bash
  php Day_03/public/index.php
  ```
- **Chạy bộ test tự động (12 test cases):**
  ```bash
  php Day_03/test/TicketServiceTest.php
  ```

---

## Sơ đồ quan hệ Class

```mermaid
%%{init: {'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB

    class TicketRepositoryInterface {
        <<interface>>
    }
    class NotificationServiceInterface {
        <<interface>>
    }
    class Status {
        <<enum>>
    }
    class Priority {
        <<enum>>
    }

    TicketService --> TicketRepositoryInterface
    TicketService --> NotificationServiceInterface
    TicketService ..> Ticket
    TicketService ..> User
    TicketService ..> Comment

    InMemoryTicketRepository ..|> TicketRepositoryInterface
    ConsoleNotificationService ..|> NotificationServiceInterface

    Ticket --> Status
    Ticket --> Priority
    Ticket --> Comment
    Ticket ..> ExceptionManagement

    User ..> Department
    Comment ..> ExceptionManagement

    InvalidTicketStatusTransitionException --|> ExceptionManagement
    InvalidAssigneeException --|> ExceptionManagement
    InvalidTicketDataException --|> ExceptionManagement
```

---

## Vai trò từng Class / Interface

### Models (`src/Models/`)
- **`Ticket`**: Đại diện cho 1 ticket (`id`, `title`, `description`, `priority`, `status`, `creatorId`, `assignedId`). Tự kiểm soát dữ liệu hợp lệ khi khởi tạo, quy tắc chuyển trạng thái (`changeStatus()`, `canTransition()`) và kiểm tra người được phân công (`assignTo()`).
- **`User`**: Đại diện cho người dùng (`id`, `name`) — có thể là người tạo hoặc người được phân công xử lý ticket.
- **`Department`**: Đại diện cho phòng ban.
- **`Comment`**: Đại diện cho bình luận gắn với ticket.

### Enums (`src/Enums/`)
- **`Status`**: Định nghĩa các trạng thái hợp lệ của ticket (`OPEN`, `IN_PROGRESS`, `RESOLVED`, `CLOSED`).
- **`Priority`**: Định nghĩa mức độ ưu tiên (`LOW`, `MEDIUM`, `HIGH`).

### Interfaces (`src/Interfaces/`)
- **`TicketRepositoryInterface`**: Hợp đồng lưu trữ/truy vấn ticket (`save`, `findById`, `findAll`, `findByStatus`), giúp tách biệt `TicketService` khỏi cách lưu trữ cụ thể.
- **`NotificationServiceInterface`**: Hợp đồng gửi thông báo khi có sự kiện nghiệp vụ (`notifyTicketCreated`, `notifyTicketAssigned`, `notifyStatusChanged`).

### Repositories (`src/Repositories/`)
- **`InMemoryTicketRepository`**: Implement `TicketRepositoryInterface`, lưu trữ danh sách ticket trong mảng bộ nhớ (có thể thay bằng DB repository khác mà không cần sửa `TicketService`).

### Services (`src/Services/`)
- **`TicketService`**: Điều phối nghiệp vụ (`createTicket`, `assignTicket`, `changeTicketStatus`). Nhận `TicketRepositoryInterface` và `NotificationServiceInterface` qua constructor (Dependency Injection).
- **`ConsoleNotificationService`**: Implement `NotificationServiceInterface`, in thông báo sự kiện ra terminal.

### Exceptions (`src/Exceptions/`)
- **`ExceptionManagement`**: Base exception chung cho các lỗi nghiệp vụ.
- **`InvalidTicketStatusTransitionException`**: Ném khi chuyển trạng thái vi phạm quy tắc.
- **`InvalidAssigneeException`**: Ném khi người được phân công có `id` hoặc `name` rỗng.
- **`InvalidTicketDataException`**: Ném khi dữ liệu bắt buộc của ticket (`id`, `title`, `description`, `creatorId`) bị rỗng.

---

## Quy tắc chuyển trạng thái

| Từ trạng thái | Sang trạng thái | Kết quả |
| --- | --- | --- |
| `OPEN` | `IN_PROGRESS` | Hợp lệ |
| `IN_PROGRESS` | `RESOLVED` | Hợp lệ |
| `RESOLVED` | `CLOSED` | Hợp lệ |
| `OPEN` | `CLOSED` | Không hợp lệ (`InvalidTicketStatusTransitionException`) |
| `CLOSED` | `IN_PROGRESS` | Không hợp lệ (`InvalidTicketStatusTransitionException`) |

---

## Kết quả Test

Chạy `php Day_03/test/TicketServiceTest.php` — **12 passed, 0 failed**:
- Tạo ticket, lưu vào repository và bắn thông báo.
- Chuyển trạng thái hợp lệ (`OPEN → IN_PROGRESS → RESOLVED → CLOSED`) và không hợp lệ (`OPEN → CLOSED`, `CLOSED → IN_PROGRESS`).
- Phân công hợp lệ (`User 1 → User 2`) và không hợp lệ (`id`/`name` rỗng).
- Validate dữ liệu ticket bị thiếu/rỗng (`InvalidTicketDataException`, `ArgumentCountError`).
