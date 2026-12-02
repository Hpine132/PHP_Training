# Helpdesk Query Results

Kết quả chạy các câu query trong `Helpdesk_Query.sql` trên dữ liệu từ `schema.sql` + `seed.sql`.

## Query 1: List all tickets with requester assignee and department names

```sql
SELECT t.id, req.full_name AS requester, d.name AS department, ass.full_name AS assignee, 
t.title, t.status, t.priority, t.created_at, t.updated_at
FROM tickets t
inner join departments d on t.department_id = d.id
inner join users req on t.requester_id = req.id
left join users ass on t.assignee_id = ass.id;
```

**Rows returned:** 50

| id | requester | department | assignee | title | status | priority | created_at | updated_at |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Ngô Thị Khánh | Infrastructure & Network | Hoàng Đức Em | Không kết nối được VPN công ty | closed | HIGH | 2026-11-01 08:30:00 | 2026-11-01 16:05:00 |
| 2 | Đặng Quốc Gia | IT Support | Trần Thị Bình | Xin cấp lại mật khẩu email công ty | closed | MEDIUM | 2026-11-01 09:00:00 | 2026-11-01 11:30:00 |
| 3 | Dương Văn Lâm | IT Support | Lê Hoàng Cường | Máy tính chạy chậm và hay treo khi mở Excel | resolved | HIGH | 2026-11-02 08:45:00 | 2026-11-02 15:20:00 |
| 4 | Bùi Ngọc Hân | Operations | Phan Thị Oanh | Điều hòa phòng họp tầng 3 không mát | closed | MEDIUM | 2026-11-02 10:15:00 | 2026-11-03 09:00:00 |
| 5 | Lý Minh Ngọc | Software Engineering | Võ Thị Quỳnh | Lỗi xuất báo cáo PDF trên hệ thống ERP | in_progress | HIGH | 2026-11-03 09:10:00 | 2026-11-04 10:30:00 |
| 6 | Trịnh Quang Phúc | IT Support | Nguyễn Văn An | Cài đặt bộ công cụ Microsoft Office 365 | closed | LOW | 2026-11-03 13:20:00 | 2026-11-03 16:00:00 |
| 7 | Mai Xuân Quân | Infrastructure & Network | Phạm Minh Dũng | Wifi khu vực dev tầng 4 bị rớt liên tục | resolved | HIGH | 2026-11-04 08:20:00 | 2026-11-04 14:40:00 |
| 8 | Hồ Anh Tuấn | Human Resources | Bùi Ngọc Hân | Cập nhật thông tin người phụ thuộc giảm trừ gia cảnh | closed | LOW | 2026-11-04 11:00:00 | 2026-11-05 10:00:00 |
| 9 | Võ Thị Quỳnh | Finance & Accounting | Ngô Thị Khánh | Kiểm tra trạng thái thanh toán công tác phí tháng 10 | in_progress | MEDIUM | 2026-11-05 09:00:00 | 2026-11-05 14:00:00 |
| 10 | Đỗ Tuấn Hùng | IT Support | NULL | Màn hình phụ bị nhấp nháy tín hiệu | open | LOW | 2026-11-05 15:10:00 | 2026-11-05 15:10:00 |
| 11 | Võ Thị Quỳnh | Infrastructure & Network | Vũ Thị Phương | Mở port 8080 cho server staging | closed | HIGH | 2026-11-06 08:30:00 | 2026-11-06 11:45:00 |
| 12 | Ngô Thị Khánh | Software Engineering | Mai Xuân Quân | Sai số liệu tổng hợp công nợ trên dashboard | in_progress | HIGH | 2026-11-06 10:00:00 | 2026-11-07 09:30:00 |
| 13 | Nguyễn Văn An | Operations | Trịnh Quang Phúc | Đăng ký thẻ từ ra vào cho nhân viên mới | closed | MEDIUM | 2026-11-07 08:15:00 | 2026-11-07 13:30:00 |
| 14 | Đinh Bảo Uyên | IT Support | Trần Thị Bình | Không truy cập được thư mục chia sẻ nội bộ | resolved | MEDIUM | 2026-11-07 14:00:00 | 2026-11-08 09:45:00 |
| 15 | Lê Hoàng Cường | Human Resources | Đặng Quốc Gia | Xin xác nhận bảng lương 3 tháng gần nhất | closed | LOW | 2026-11-08 09:20:00 | 2026-11-09 11:00:00 |
| 16 | Hồ Anh Tuấn | Infrastructure & Network | Hoàng Đức Em | Tài khoản GitLab nội bộ bị khóa do nhập sai mật khẩu | closed | HIGH | 2026-11-08 13:45:00 | 2026-11-08 14:15:00 |
| 17 | Lý Minh Ngọc | IT Support | NULL | Máy in tầng 2 bị kẹt giấy liên tục | open | MEDIUM | 2026-11-09 08:50:00 | 2026-11-09 08:50:00 |
| 18 | Phan Thị Oanh | Finance & Accounting | Dương Văn Lâm | Xuất hóa đơn VAT cho khách hàng ABC | resolved | HIGH | 2026-11-09 10:30:00 | 2026-11-09 16:20:00 |
| 19 | Bùi Ngọc Hân | Software Engineering | Hồ Anh Tuấn | Thêm trường lọc theo phòng ban ở trang danh sách nhân viên | in_progress | LOW | 2026-11-10 09:00:00 | 2026-11-11 10:00:00 |
| 20 | Phạm Minh Dũng | Operations | Phan Thị Oanh | Đặt phòng họp lớn cho buổi đào tạo ngày 15/11 | closed | LOW | 2026-11-10 11:20:00 | 2026-11-10 15:00:00 |
| 21 | Mai Xuân Quân | IT Support | Lê Hoàng Cường | Nâng cấp RAM laptop từ 8GB lên 16GB | in_progress | MEDIUM | 2026-11-11 08:40:00 | 2026-11-12 09:15:00 |
| 22 | Nguyễn Văn An | Infrastructure & Network | Phạm Minh Dũng | Cảnh báo dung lượng ổ đĩa server backup đạt 92% | closed | HIGH | 2026-11-11 10:05:00 | 2026-11-11 17:30:00 |
| 23 | Võ Thị Quỳnh | Human Resources | Đỗ Tuấn Hùng | Chỉnh sửa ngày nghỉ phép bị trừ nhầm | resolved | MEDIUM | 2026-11-12 09:15:00 | 2026-11-12 14:50:00 |
| 24 | Ngô Thị Khánh | IT Support | NULL | Bàn phím laptop bị liệt phím Enter | open | HIGH | 2026-11-12 13:30:00 | 2026-11-12 13:30:00 |
| 25 | Dương Văn Lâm | Software Engineering | Mai Xuân Quân | Lỗi không gửi được email thông báo duyệt chi | closed | HIGH | 2026-11-13 08:10:00 | 2026-11-13 11:20:00 |
| 26 | Đặng Quốc Gia | Operations | Trịnh Quang Phúc | Bóng đèn hành lang tầng 3 bị cháy | closed | LOW | 2026-11-13 15:00:00 | 2026-11-14 09:30:00 |
| 27 | Đinh Bảo Uyên | Infrastructure & Network | Vũ Thị Phương | Xin cấp quyền truy cập database staging | in_progress | MEDIUM | 2026-11-14 09:30:00 | 2026-11-14 14:00:00 |
| 28 | Trịnh Quang Phúc | Finance & Accounting | Lý Minh Ngọc | Tạm ứng chi phí mua văn phòng phẩm tháng 11 | closed | MEDIUM | 2026-11-14 11:00:00 | 2026-11-15 10:15:00 |
| 29 | Đỗ Tuấn Hùng | IT Support | Nguyễn Văn An | Cài đặt phần mềm chấm công trên điện thoại mới | closed | LOW | 2026-11-15 08:45:00 | 2026-11-15 10:00:00 |
| 30 | Lê Hoàng Cường | Software Engineering | NULL | API đăng nhập trả về chậm bất thường | open | HIGH | 2026-11-15 14:20:00 | 2026-11-15 14:20:00 |
| 31 | Mai Xuân Quân | Infrastructure & Network | Hoàng Đức Em | Gia hạn chứng chỉ SSL cho domain nội bộ | resolved | HIGH | 2026-11-16 09:00:00 | 2026-11-16 16:40:00 |
| 32 | Lý Minh Ngọc | Human Resources | Bùi Ngọc Hân | Đăng ký bảo hiểm sức khỏe bổ sung cho nhân sự mới | in_progress | MEDIUM | 2026-11-16 10:30:00 | 2026-11-17 09:00:00 |
| 33 | Phan Thị Oanh | IT Support | Trần Thị Bình | Micro khi họp Google Meet bị rè | closed | MEDIUM | 2026-11-17 08:30:00 | 2026-11-17 11:10:00 |
| 34 | Ngô Thị Khánh | Operations | NULL | Bổ sung ghế làm việc cho thực tập sinh mới | open | LOW | 2026-11-17 14:15:00 | 2026-11-17 14:15:00 |
| 35 | Mai Xuân Quân | Finance & Accounting | Ngô Thị Khánh | Đối chiếu hóa đơn dịch vụ cloud tháng 10 | resolved | HIGH | 2026-11-18 09:10:00 | 2026-11-18 15:45:00 |
| 36 | Đặng Quốc Gia | Software Engineering | Võ Thị Quỳnh | Sửa lỗi hiển thị sai định dạng ngày tháng ở trang xuất Excel | closed | MEDIUM | 2026-11-18 11:00:00 | 2026-11-19 10:30:00 |
| 37 | Hồ Anh Tuấn | IT Support | Lê Hoàng Cường | Cài đặt môi trường PHP 8.2 và MySQL trên Ubuntu | in_progress | HIGH | 2026-11-19 08:50:00 | 2026-11-19 13:20:00 |
| 38 | Dương Văn Lâm | Infrastructure & Network | Phạm Minh Dũng | Chặn IP lạ có dấu hiệu dò quét cổng SSH | closed | HIGH | 2026-11-19 14:00:00 | 2026-11-19 16:00:00 |
| 39 | Trần Thị Bình | Human Resources | NULL | Hỏi về lịch khám sức khỏe định kỳ năm nay | open | LOW | 2026-11-20 09:30:00 | 2026-11-20 09:30:00 |
| 40 | Võ Thị Quỳnh | Operations | Phan Thị Oanh | Sửa khóa cửa phòng server tầng 4 | in_progress | HIGH | 2026-11-20 10:45:00 | 2026-11-21 08:30:00 |
| 41 | Bùi Ngọc Hân | IT Support | Nguyễn Văn An | Tạo nhóm email chung cho bộ phận Tuyển dụng | closed | MEDIUM | 2026-11-21 09:00:00 | 2026-11-21 14:20:00 |
| 42 | Hoàng Đức Em | Finance & Accounting | Dương Văn Lâm | Thanh toán hóa đơn gia hạn tên miền công ty | resolved | HIGH | 2026-11-21 11:30:00 | 2026-11-22 10:00:00 |
| 43 | Trịnh Quang Phúc | Software Engineering | Hồ Anh Tuấn | Tối ưu tốc độ tải trang danh sách tài sản | in_progress | MEDIUM | 2026-11-22 08:40:00 | 2026-11-23 09:15:00 |
| 44 | Lý Minh Ngọc | Infrastructure & Network | NULL | Không vào được hệ thống kế toán qua mạng nội bộ | open | HIGH | 2026-11-23 09:05:00 | 2026-11-23 09:05:00 |
| 45 | Đinh Bảo Uyên | IT Support | Trần Thị Bình | Xin cấp chuột không dây mới | closed | LOW | 2026-11-23 13:50:00 | 2026-11-24 09:40:00 |
| 46 | Phạm Minh Dũng | Human Resources | Đỗ Tuấn Hùng | Cập nhật bằng cấp mới lên hồ sơ nhân sự | closed | LOW | 2026-11-24 10:00:00 | 2026-11-24 15:30:00 |
| 47 | Vũ Thị Phương | Operations | Trịnh Quang Phúc | Kiểm tra hệ thống điện khu vực phòng kỹ thuật | resolved | HIGH | 2026-11-25 08:30:00 | 2026-11-25 11:45:00 |
| 48 | Đỗ Tuấn Hùng | Software Engineering | NULL | Thêm tính năng xuất báo cáo chấm công theo tháng | open | MEDIUM | 2026-11-25 14:10:00 | 2026-11-25 14:10:00 |
| 49 | Ngô Thị Khánh | Infrastructure & Network | Hoàng Đức Em | Mở quyền truy cập folder lưu trữ chứng từ năm 2025 | closed | HIGH | 2026-11-26 09:00:00 | 2026-11-26 16:00:00 |
| 50 | Dương Văn Lâm | IT Support | Lê Hoàng Cường | Lỗi font tiếng Việt khi mở file CSV từ hệ thống | in_progress | MEDIUM | 2026-11-27 08:45:00 | 2026-11-27 11:30:00 |

## Query 2: Analysis of tickets by status, priority and department

```sql
SELECT
    d.name as department_name,
    sum(case when t.status = 'open' then 1 else 0 end) as open,
    sum(case when t.status = 'in_progress' then 1 else 0 end) as in_progress,
    sum(case when t.status = 'resolved' then 1 else 0 end) as resolved,
    sum(case when t.status = 'closed' then 1 else 0 end) as closed,
    sum(case when t.priority = 'urgent' then 1 else 0 end) as urgent,
    sum(case when t.priority = 'high' then 1 else 0 end) as high,
    count(t.id) as total
FROM departments d
left join tickets t on d.id = t.department_id
GROUP BY d.id, d.name;
```

**Rows returned:** 6

| department_name | open | in_progress | resolved | closed | urgent | high | total |
| --- | --- | --- | --- | --- | --- | --- | --- |
| IT Support | 3 | 3 | 2 | 6 | 0 | 0 | 14 |
| Infrastructure & Network | 1 | 1 | 2 | 6 | 0 | 0 | 10 |
| Human Resources | 1 | 1 | 1 | 3 | 0 | 0 | 6 |
| Finance & Accounting | 0 | 1 | 3 | 1 | 0 | 0 | 5 |
| Operations | 1 | 1 | 1 | 4 | 0 | 0 | 7 |
| Software Engineering | 2 | 4 | 0 | 2 | 0 | 0 | 8 |

## Query 3: List 10 users Resolve/Close most Tickets

```sql
SELECT
    u.id AS user_id,
    u.full_name,
    d.name AS department_name,
    COUNT(DISTINCT th.ticket_id) AS total_tickets,
    SUM(CASE WHEN th.old_value = 'in_progress' AND th.new_value = 'resolved' THEN 1 ELSE 0 END) AS resolved,
    SUM(CASE WHEN th.old_value = 'resolved' AND th.new_value = 'closed' THEN 1 ELSE 0 END) AS closed
FROM users u
INNER JOIN ticket_histories th ON u.id = th.changed_by
LEFT JOIN departments d ON u.department_id = d.id
WHERE th.field_name = 'status'
  AND (
      (th.old_value = 'in_progress' AND th.new_value = 'resolved')
      OR (th.old_value = 'resolved' AND th.new_value = 'closed')
  )
GROUP BY u.id, u.full_name, d.name
ORDER BY total_tickets DESC, (resolved + closed) DESC
LIMIT 10;
```

**Rows returned:** 10

| user_id | full_name | department_name | total_tickets | resolved | closed |
| --- | --- | --- | --- | --- | --- |
| 1 | Nguyễn Văn An | IT Support | 4 | 2 | 2 |
| 4 | Phạm Minh Dũng | Infrastructure & Network | 4 | 2 | 2 |
| 7 | Đặng Quốc Gia | Human Resources | 4 | 1 | 3 |
| 14 | Trịnh Quang Phúc | Operations | 4 | 3 | 1 |
| 2 | Trần Thị Bình | IT Support | 3 | 3 | 0 |
| 5 | Hoàng Đức Em | Infrastructure & Network | 3 | 3 | 0 |
| 9 | Đỗ Tuấn Hùng | Human Resources | 3 | 2 | 1 |
| 11 | Dương Văn Lâm | Finance & Accounting | 3 | 2 | 1 |
| 13 | Phan Thị Oanh | Operations | 3 | 2 | 1 |
| 3 | Lê Hoàng Cường | IT Support | 2 | 1 | 1 |

## Query 4: Average time taken to resolve/close tickets

```sql
SELECT
    COUNT(*) AS total_completed_tickets,
    ROUND(AVG(TIMESTAMPDIFF(SECOND, h.start_time, h.end_time))/3600, 2) AS avg_hours
FROM tickets t
INNER JOIN (
    SELECT
        ticket_id,
        MIN(CASE WHEN field_name = 'status' AND new_value = 'in_progress' THEN changed_at END) AS start_time,
        COALESCE(
            MIN(CASE WHEN field_name = 'status' AND new_value = 'resolved' THEN changed_at END),
            MIN(CASE WHEN field_name = 'status' AND new_value = 'closed' THEN changed_at END)
        ) AS end_time
    FROM ticket_histories
    GROUP BY ticket_id
) h ON t.id = h.ticket_id
WHERE t.status IN ('resolved', 'closed')
  AND h.start_time IS NOT NULL
  AND h.end_time IS NOT NULL;
```

**Rows returned:** 1

| total_completed_tickets | avg_hours |
| --- | --- |
| 31 | 8.87 |
