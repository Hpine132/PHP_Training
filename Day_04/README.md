# Day 04 — Helpdesk Database Design & SQL Query Optimization


---

## 1. Quan hệ giữa các bảng

| Quan hệ | Loại | Khóa ngoại & Ràng buộc | Ý nghĩa nghiệp vụ |
| --- | --- | --- | --- |
| `departments` → `users` | `1 : N` | `users.department_id` (`ON DELETE SET NULL`) | Một phòng ban có nhiều nhân viên; xóa phòng ban thì giữ lại user (`department_id = NULL`). |
| `departments` → `tickets` | `1 : N` | `tickets.department_id` (`ON DELETE RESTRICT`) | Phòng ban **phụ trách xử lý** ticket (không cho xóa phòng ban nếu vẫn còn ticket). |
| `users` → `tickets` (Requester) | `1 : N` | `tickets.requester_id` (`ON DELETE RESTRICT`) | Người tạo yêu cầu (bắt buộc tồn tại). |
| `users` → `tickets` (Assignee) | `1 : N` | `tickets.assignee_id` (`ON DELETE SET NULL`) | Người được phân công xử lý (có thể `NULL` khi chưa gán). |
| `tickets` → `comments` | `1 : N` | `comments.ticket_id` (`ON DELETE CASCADE`) | Một ticket có nhiều bình luận; xóa ticket sẽ xóa luôn bình luận đi kèm. |
| `users` → `comments` | `1 : N` | `comments.user_id` (`ON DELETE RESTRICT`) | Người viết bình luận. |
| `tickets` → `ticket_histories` | `1 : N` | `ticket_histories.ticket_id` (`ON DELETE CASCADE`) | Lưu lịch sử thay đổi trạng thái/trường dữ liệu của ticket. |
| `users` → `ticket_histories` | `1 : N` | `ticket_histories.changed_by` (`ON DELETE RESTRICT`) | Người thực hiện thay đổi. |

---

## 2. Index giúp ích gì và tại sao không nên tạo tùy tiện?

### Index giúp ích gì?
1. **Tăng tốc truy vấn đọc (`SELECT`):** Chuyển từ quét toàn bảng (`Full Table Scan`, $O(n)$) sang tìm kiếm trên cây B-Tree ($O(\log n)$).
2. **Tăng tốc `JOIN`, `GROUP BY`, `ORDER BY`:** Giảm hoặc loại bỏ thao tác sắp xếp tạm.
3. **Covering Index:** Khi toàn bộ cột trong `SELECT`/`WHERE` nằm sẵn trong index, MySQL không cần đọc dữ liệu gốc từ bảng.
4. **Đảm bảo tính duy nhất:** `UNIQUE INDEX` ngăn dữ liệu trùng lặp ở tầng database.

### Tại sao không nên tạo Index tùy tiện?
1. **Làm chậm thao tác ghi (`INSERT`, `UPDATE`, `DELETE`):** Mỗi lần thêm/sửa/xóa dòng dữ liệu, database phải cập nhật lại toàn bộ các cây index liên quan. Bảng có quá nhiều index sẽ làm chậm hệ thống khi ghi nhiều (như `ticket_histories`, `comments`).
2. **Tốn dung lượng đĩa và RAM (Buffer Pool):** Index chiếm thêm bộ nhớ; nhiều index thừa sẽ đẩy dữ liệu nóng ra khỏi RAM, làm giảm cache hit rate.
3. **Vô ích trên cột có độ phân biệt thấp (low cardinality):** Ví dụ tạo index đơn trên cột chỉ có vài giá trị như `status` (4 giá trị) khi dữ liệu phân bố đều — optimizer có thể bỏ qua index và vẫn quét toàn bảng.
4. **Dư thừa do trùng lặp prefix:** Nếu đã có index `(a, b, c)` thì không cần tạo thêm index đơn `(a)` hay `(a, b)`.

**Nguyên tắc thực tế:** Chỉ tạo index dựa trên các câu query chạy thực tế (kiểm tra bằng `EXPLAIN` / `EXPLAIN ANALYZE`) và ưu tiên composite index phủ được nhiều query phổ biến nhất.

---


## 3. Đề xuất Index cho các truy vấn phổ biến

###  Truy vấn danh sách & lọc ticket theo trạng thái
```sql
CREATE INDEX idx_tickets_status_priority_created
ON tickets (status, priority, created_at DESC);
```
- **Áp dụng cho:** Màn hình danh sách ticket có lọc theo `status`, `priority` và sắp xếp mới nhất (`ORDER BY created_at DESC LIMIT ...`).
- **Lý do:** Lọc nhanh theo `status` (hoặc `status + priority`) và lấy sẵn thứ tự tickets mới nhất mà không cần `sort`.

### So sánh thực tế: KHÔNG có Index vs CÓ Index

Giả sử bảng `tickets` có **1.000.000 dòng**, trong đó có **50.000 dòng** thỏa `status = 'open' AND priority = 'high'`. Xét câu query:

```sql
SELECT id, title, status, priority, created_at
FROM tickets
WHERE status = 'open' AND priority = 'high'
ORDER BY created_at DESC
LIMIT 20;
```

#### Trường hợp A: KHÔNG có Index
1. **Full Table Scan ($O(n)$):** MySQL phải đọc lần lượt toàn bộ **1.000.000 dòng** trong bảng `tickets`.
2. **Lọc (Filter):** Kiểm tra điều kiện `status = 'open' AND priority = 'high'` trên từng dòng → giữ lại 50.000 dòng.
3. **Sắp xếp tạm (`Using filesort`, $O(k \log k)$):** Nạp 50.000 dòng đó vào vùng nhớ `sort_buffer` (nếu lớn hơn RAM cấu hình sẽ phải ghi ra ổ đĩa tạm) để sắp xếp theo `created_at DESC`.
4. **Cắt `LIMIT 20`:** Lấy 20 dòng đầu tiên và vứt bỏ 49.980 dòng vừa mất công sắp xếp.

→ **Hậu quả:** Tốn I/O đọc cả triệu dòng, tốn CPU + RAM để sort 50.000 dòng dù chỉ cần 20 dòng.

#### Trường hợp B: CÓ Index `(status, priority, created_at DESC)`
1. **Tìm kiếm B+Tree ($O(\log n)$):** Từ gốc cây B+Tree, MySQL nhảy thẳng đến đúng vị trí bắt đầu của nhóm `('open', 'high')` chỉ sau khoảng **3–4 lần đọc page**.
2. **Đọc đúng 20 dòng đầu rồi DỪNG NGAY:** Vì các dòng trong nhóm `('open', 'high')` đã được sắp sẵn theo `created_at DESC`, MySQL chỉ đọc tuần tự đúng **20 mục đầu tiên** — **không cần `filesort`**, không cần chạm tới 49.980 dòng còn lại.
3. **Lấy thêm cột `title` (Primary Key Lookup):** Dùng 20 giá trị `id` có sẵn ở leaf node để tra về bảng chính lấy đúng 20 dòng `title`.
   *(Nếu câu `SELECT` chỉ lấy `id, status, priority, created_at` thì không cần bước 3 luôn — đạt **Covering Index** `Using index`).*

| Tiêu chí | Không có Index | Có Index `(status, priority, created_at DESC)` |
| --- | --- | --- |
| Số dòng phải đọc | ~1.000.000 dòng | ~20 dòng |
| Sắp xếp (`ORDER BY`) | `Using filesort` (tốn CPU/RAM) | Không cần sort (đã xếp sẵn trong B+Tree) |
| Độ phức tạp | $O(n + k \log k)$ | $O(\log n + 20)$ |
| `EXPLAIN type` | `ALL` (Full Table Scan) | `ref` |

---

## 4. Ghi chú AI hỗ trợ & Cách kiểm chứng

- **Rà soát Schema & Query:** Kiểm tra khóa ngoại (`ON DELETE RESTRICT / SET NULL / CASCADE`), gợi ý thêm `UNIQUE`, kiểm tra tránh nhân bản bản ghi khi `JOIN`, và kiểm tra kết quả 4 câu truy vấn trong `Helpdesk_Query.sql` (log kết quả vào `Result.md`).
- **Phân tích & Đề xuất Index:** Đề xuất composite index tối ưu cho truy vấn danh sách/lọc/thống kê, giải thích cơ chế B+Tree, Leftmost Prefix, Covering Index và so sánh khi có vs không có Index.
- **Mô phỏng Transaction:** Tạo `transaction_demo.sql` minh họa cập nhật `tickets` + ghi `ticket_histories` trong cùng transaction (`COMMIT`) và tình huống lỗi khóa ngoại dẫn đến `ROLLBACK`.
