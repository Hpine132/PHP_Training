# PHP CLI Ticket Management System

Chương trình quản lý danh sách Ticket chạy trên giao diện dòng lệnh (**PHP CLI**), không sử dụng cơ sở dữ liệu. Dự án áp dụng chế độ kiểm tra kiểu dữ liệu nghiêm ngặt (`declare(strict_types=1);`), kiến trúc tách hàm độc lập (modular) và kiểm soát chặt chẽ các trường hợp dữ liệu đầu vào không hợp lệ.

---

## 1. Môi trường

* **Hệ điều hành:** Linux (Ubuntu), macOS hoặc Windows.
* **Phiên bản PHP:** PHP **8.6**.

Kiểm tra phiên bản PHP trên máy bằng lệnh:
```bash
php -v
```

---

## 2. Cấu trúc thư mục bàn giao

```text
.
├── tickets.php      # Mã nguồn chính của chương trình PHP CLI
├── README.md        # Tài liệu hướng dẫn chạy, mô tả chức năng và ghi chú AI
└── TEST_CASES.md    # Bảng kịch bản kiểm thử thủ công và kết quả thực tế
```

---

## 3. Hướng dẫn chạy chương trình

1. Mở Terminal và di chuyển vào thư mục chứa dự án.
2. Chạy lệnh sau để khởi động giao diện menu tương tác:
   ```bash
   php tickets.php
   ```
3. Nhập số từ `1` đến `7` tương ứng với chức năng muốn sử dụng và nhấn `Enter`. Nhập `0` để thoát chương trình.

---

## 4. Danh sách chức năng & Kiến trúc hàm

| Phím chọn | Chức năng | Hàm xử lý chính | Mô tả hoạt động |
| :---: | :--- | :--- | :--- |
| **1** | Hiển thị danh sách Ticket | `printTicketList()` | In toàn bộ danh sách ticket dưới dạng bảng căn cột thẳng hàng (`ID`, `TITLE`, `PRIORITY`, `STATUS`, `CREATED AT`). Báo `Empty list` nếu mảng rỗng. |
| **2** | Tìm Ticket theo ID | `getTicketById()` | Tìm chính xác ticket theo mã số nguyên `ID`. Yêu cầu nhập lại nếu nhập sai kiểu dữ liệu. |
| **3** | Tìm kiếm theo từ khóa | `searchTicketByTitle()` | Tìm các ticket có tiêu đề chứa từ khóa nhập vào (không phân biệt chữ hoa/thường). Trả về toàn bộ danh sách nếu bỏ trống từ khóa. |
| **4** | Lọc theo Priority & Status | `filterTickets()` | Lọc kết hợp theo mức độ ưu tiên (`LOW`, `MEDIUM`, `HIGH`) và trạng thái (`OPEN`, `IN_PROGRESS`, `RESOLVED`, `CLOSED`). Hỗ trợ nhấn `Enter` để bỏ qua từng tiêu chí lọc. |
| **5** | Sắp xếp mới nhất trước | `sortTicketsByCreatedAtDESC()` | Sắp xếp danh sách ticket giảm dần theo thời gian `created_at` (mới nhất hiển thị lên đầu). |
| **6** | Tính tỷ lệ giải quyết | `calculateResolutionRate()` | Tính `resolution_rate = (RESOLVED + CLOSED) / Tổng số Ticket * 100` (làm tròn 2 chữ số thập phân). Tránh lỗi chia cho `0` khi mảng rỗng. |
| **7** | Thống kê số lượng | `countTicketByCondition()` | Đếm và hiển thị chi tiết số lượng ticket theo từng `status` (`OPEN`, `IN_PROGRESS`, `RESOLVED`, `CLOSED`) và từng `priority` (`HIGH`, `MEDIUM`, `LOW`). |
| **0** | Thoát chương trình | `exit(0)` | Kết thúc phiên làm việc an toàn với mã trạng thái `0`. |

### Kiểm tra tính hợp lệ dữ liệu đầu vào (`isValidTickets`)
Trước khi hiển thị menu, chương trình tự động kiểm tra toàn bộ mảng `$tickets`:
* Đảm bảo mỗi bản ghi đều có đủ 5 trường bắt buộc: `id`, `title`, `priority`, `status`, `created_at`.
* Không chấp nhận giá trị `null`, chuỗi rỗng `''` hoặc chuỗi chỉ chứa khoảng trắng `'   '`.
* Nếu phát hiện dữ liệu không hợp lệ, chương trình in thông báo `Invalid ticket data!` và dừng ngay lập tức với mã lỗi `exit(1)`.

---

## 5. Ghi chú AI (AI Usage & Verification)

### Các phần AI đã hỗ trợ
* **Tư vấn chuẩn hóa mã nguồn:** Gợi ý bật `declare(strict_types=1);`, khai báo kiểu tham số/kiểu trả về rõ ràng.
* **Xử lý dữ liệu biên & kiểm tra đầu vào:** Hỗ trợ thiết kế hàm kiểm tra dữ liệu thiếu key/giá trị rỗng (`isset()`, `trim()`), kiểm tra số nguyên đầu vào từ CLI (`filter_var(..., FILTER_VALIDATE_INT)`).
* **Hỗ trợ định dạng tài liệu:** Gợi ý bố cục hiển thị bảng trên Terminal (`printf`) và cấu trúc khung tài liệu `README.md`, `TEST_CASES.md`.

### Các kết quả đã tự kiểm chứng thực tế
* **Kiểm thử toàn bộ luồng chức năng:** Đã trực tiếp chạy `php tickets.php` trên Terminal và kiểm tra đầy đủ các lựa chọn từ `0` đến `7` trên bộ dữ liệu mẫu 5 tickets.
* **Kiểm chứng các kịch bản lỗi & dữ liệu biên:**
  * Thử nghiệm với mảng rỗng `$tickets = []`: Xác nhận chương trình không phát sinh lỗi chia cho `0` ở chức năng 6 và thông báo rõ ràng ở các chức năng còn lại.
  * Thử nghiệm với danh sách toàn trạng thái `OPEN` / `IN_PROGRESS`: Xác nhận tỷ lệ giải quyết trả về chính xác `0%`.
  * Thử nghiệm với dữ liệu lỗi (thiếu key `created_at` hoặc `title` chỉ chứa khoảng trắng `' '`): Xác nhận chương trình chặn ngay từ đầu, in `Invalid ticket data!` và thoát với mã lỗi `1`.