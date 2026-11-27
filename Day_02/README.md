# Day 02 — Ticket Search & Filtering Engine

Engine tìm kiếm, lọc (kết hợp `AND`), sắp xếp (1 hoặc nhiều cột) và phân trang danh sách ticket bằng PHP thuần (in-memory array).

## Cách chạy

- **Chạy CLI tương tác:**
  ```bash
  php Day_02/src/index.php
  ```
- **Chạy bộ test tự động:**
  ```bash
  php Day_02/tests/TicketEngineTest.php
  ```

---

## Quy tắc Validate & Giá trị mặc định

### 1. Giá trị mặc định (khi tham số bị thiếu hoặc để rỗng `''`)

| Tham số | Giá trị mặc định | Ghi chú |
| --- | --- | --- |
| `keyword` | `''` | Không lọc theo tiêu đề |
| `priority` | `''` | Không lọc theo độ ưu tiên |
| `status` | `''` | Không lọc theo trạng thái |
| `sort_by` | `['id']` | Hỗ trợ 1 cột (`created_at`), nhiều cột cách nhau dấu phẩy (`priority,status`) hoặc mảng (`['priority', 'status']`) |
| `sort_direction` | `'ASC'` | Chiều sắp xếp mặc định |
| `page` | `1` | Trang đầu tiên |
| `limit` | `2` | Số bản ghi mỗi trang mặc định |

### 2. Quy tắc xử lý tham số không hợp lệ

**Quyết định thiết kế:** **Trả về lỗi (ném `InvalidArgumentException`)** thay vì âm thầm ép về giá trị mặc định.

- Tất cả các lỗi validate được gom vào mảng `$errors` rồi ném ra trong **1 thông báo lỗi duy nhất**, giúp người gọi thấy hết mọi tham số sai trong một lần.
- Danh sách điều kiện kiểm tra:
  - `priority`: nếu khác rỗng phải thuộc `LOW`, `MEDIUM`, `HIGH` (tự chuẩn hóa chữ hoa).
  - `status`: nếu khác rỗng phải thuộc `OPEN`, `IN_PROGRESS`, `CLOSED` (tự chuẩn hóa chữ hoa).
  - `sort_by`: mỗi cột phải thuộc `id`, `title`, `priority`, `status`, `created_at` (tự chuẩn hóa chữ thường).
  - `sort_direction`: phải thuộc `ASC`, `DESC` (tự chuẩn hóa chữ hoa).
  - `page`: phải là số nguyên `>= 1`.
  - `limit`: phải là số nguyên trong khoảng `1..100`.

### 3. Định dạng dữ liệu trả về

```json
{
  "items": [],
  "total": 0,
  "page": 1,
  "limit": 2,
  "total_pages": 0
}
```

---

## Test Cases & Kết quả

File test: `Day_02/tests/TicketEngineTest.php`

| # | Test Case | Đầu vào / Kịch bản | Kỳ vọng | Kết quả |
| --- | --- | --- | --- | --- |
| 1 | Không truyền tham số | `[]` | Dùng `DEFAULTS`, trả đủ 5 key, `total=10`, `page=1`, `limit=2`, `total_pages=5`, item đầu `id=1` | PASS |
| 2 | Tìm theo `keyword` | `keyword=LoGiN`, `limit=20` | Không phân biệt hoa/thường, trả 5 bản ghi `[1, 2, 5, 8, 10]` | PASS |
| 3 | Kết hợp nhiều filter (`AND`) | `keyword=login`, `priority=HIGH`, `status=OPEN`, `sort_by=created_at`, `sort_direction=DESC` | Trả 3 bản ghi `[10, 5, 1]` | PASS |
| 4 | Lọc `priority` + `status` | `priority=MEDIUM`, `status=OPEN`, `limit=20` | Trả 2 bản ghi `[2, 9]` | PASS |
| 5 | Sắp xếp `ASC` và `DESC` | `sort_by=priority`, `ASC` / `DESC` | `ASC`: `LOW` đầu, `HIGH` cuối; `DESC`: `HIGH` đầu, `LOW` cuối | PASS |
| 6 | Multi-column sort | `sort_by=['priority', 'status']`, `ASC` | Nhóm `LOW` xếp `CLOSED` (`id=4`) trước `OPEN` (`id=7`) | PASS |
| 7 | Phân trang toàn bộ trang | `sort_by=id`, `ASC`, `limit=3`, `page=1..4` | Đủ 10 bản ghi `[1..10]`, không lặp, không mất | PASS |
| 8 | Không có kết quả & `keyword` rỗng | `keyword=nonexistent_xyz` và `keyword=''` | Không khớp: `items=[]`, `total=0`, `total_pages=0`; rỗng: trả đủ 10 | PASS |
| 9 | `limit = -1` *(bắt buộc)* | `limit=-1` | Ném `InvalidArgumentException` | PASS |
| 10 | `limit = 101` | `limit=101` | Ném `InvalidArgumentException` | PASS |
| 11 | `page = 0` *(bắt buộc)* | `page=0` | Ném `InvalidArgumentException` | PASS |
| 12 | `sort_by = unknown_column` *(bắt buộc)* | `sort_by=unknown_column` | Ném `InvalidArgumentException` | PASS |
| 13 | `sort_direction = INVALID` *(bắt buộc)* | `sort_direction=INVALID` | Ném `InvalidArgumentException` | PASS |
| 14 | `priority = SUPER_HIGH` *(bắt buộc)* | `priority=SUPER_HIGH` | Ném `InvalidArgumentException` | PASS |

**Tổng kết:** `14 passed, 0 failed`.
