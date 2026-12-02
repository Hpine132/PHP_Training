USE Helpdesk;

-- Kiểm tra trạng thái trước khi cập nhật (ví dụ ticket id = 1)
SELECT id, title, status, updated_at FROM tickets WHERE id = 1;

START TRANSACTION;

UPDATE tickets
SET status = 'in_progress'
WHERE id = 1;

INSERT INTO ticket_histories (ticket_id, changed_by, field_name, old_value, new_value)
VALUES (1, 1, 'status', 'open', 'in_progress');

COMMIT;

-- Kiểm tra lại sau COMMIT: cả tickets và ticket_histories đều đã được cập nhật
SELECT id, title, status, updated_at FROM tickets WHERE id = 1;
SELECT * FROM ticket_histories WHERE ticket_id = 1 ORDER BY id DESC LIMIT 3;

-- Tạo tình huống lỗi giữa Transaction và chứng minh ROLLBACK

-- Kiểm tra trạng thái hiện tại của ticket id = 1 trước khi thử nghiệm
SELECT id, title, status FROM tickets WHERE id = 1;

START TRANSACTION;

-- Bước 1: Cập nhật trạng thái ticket (thành công tạm thời trong transaction)
UPDATE tickets
SET status = 'resolved'
WHERE id = 1;

-- Trong nội bộ transaction, status đã đổi sang 'resolved'
SELECT id, title, status FROM tickets WHERE id = 1;

-- Bước 2: Cố tình gây lỗi Foreign Key (changed_by = 999999 không tồn tại trong bảng users)
-- Lệnh này sẽ báo lỗi: Cannot add or update a child row: a foreign key constraint fails
INSERT INTO ticket_histories (ticket_id, changed_by, field_name, old_value, new_value)
VALUES (1, 999999, 'status', 'in_progress', 'resolved');

-- Khi gặp lỗi ở Bước 2 -> thực hiện ROLLBACK để hoàn tác Bước 1
ROLLBACK;

-- Chứng minh sau ROLLBACK: ticket id = 1 quay về trạng thái cũ ('in_progress'), không bị đổi thành 'resolved'
SELECT id, title, status FROM tickets WHERE id = 1;
SELECT * FROM ticket_histories WHERE ticket_id = 1 ORDER BY id DESC LIMIT 3;
