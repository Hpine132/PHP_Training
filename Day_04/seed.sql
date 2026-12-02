USE Helpdesk;

-- Xóa sạch dữ liệu cũ để có thể chạy lại file seed nhiều lần không bị lỗi trùng ID
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE ticket_histories;
TRUNCATE TABLE comments;
TRUNCATE TABLE tickets;
TRUNCATE TABLE users;
TRUNCATE TABLE departments;
SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- 1. SEED DEPARTMENTS (6 phòng ban)
-- =========================================================
INSERT INTO departments (id, name, description) VALUES
(1, 'IT Support', 'Hỗ trợ kỹ thuật máy tính, phần mềm và tài khoản nội bộ'),
(2, 'Infrastructure & Network', 'Quản trị hệ thống mạng, VPN, server và bảo mật'),
(3, 'Human Resources', 'Nhân sự, chấm công, hợp đồng và phúc lợi'),
(4, 'Finance & Accounting', 'Kế toán, thanh toán, hóa đơn và tạm ứng'),
(5, 'Operations', 'Vận hành văn phòng, cơ sở vật chất và thiết bị'),
(6, 'Software Engineering', 'Phát triển và bảo trì hệ thống phần mềm nội bộ');

-- =========================================================
-- 2. SEED USERS (18 người dùng)
-- =========================================================
INSERT INTO users (id, department_id, full_name) VALUES
(1, 1, 'Nguyễn Văn An'),
(2, 1, 'Trần Thị Bình'),
(3, 1, 'Lê Hoàng Cường'),
(4, 2, 'Phạm Minh Dũng'),
(5, 2, 'Hoàng Đức Em'),
(6, 2, 'Vũ Thị Phương'),
(7, 3, 'Đặng Quốc Gia'),
(8, 3, 'Bùi Ngọc Hân'),
(9, 3, 'Đỗ Tuấn Hùng'),
(10, 4, 'Ngô Thị Khánh'),
(11, 4, 'Dương Văn Lâm'),
(12, 4, 'Lý Minh Ngọc'),
(13, 5, 'Phan Thị Oanh'),
(14, 5, 'Trịnh Quang Phúc'),
(15, 6, 'Mai Xuân Quân'),
(16, 6, 'Võ Thị Quỳnh'),
(17, 6, 'Hồ Anh Tuấn'),
(18, NULL, 'Đinh Bảo Uyên');

-- =========================================================
-- 3. SEED TICKETS (50 tickets)
-- =========================================================
INSERT INTO tickets (id, department_id, requester_id, assignee_id, title, description, status, priority, created_at, updated_at) VALUES
(1, 2, 10, 5, 'Không kết nối được VPN công ty', 'Báo lỗi timeout khi đăng nhập Cisco AnyConnect từ nhà.', 'closed', 'HIGH', '2026-11-01 08:30:00', '2026-11-01 16:05:00'),
(2, 1, 7, 2, 'Xin cấp lại mật khẩu email công ty', 'Quên mật khẩu tài khoản mail sau khi đổi điện thoại.', 'closed', 'MEDIUM', '2026-11-01 09:00:00', '2026-11-01 11:30:00'),
(3, 1, 11, 3, 'Máy tính chạy chậm và hay treo khi mở Excel', 'File báo cáo tài chính nặng làm máy đứng khoảng 5 phút.', 'resolved', 'HIGH', '2026-11-02 08:45:00', '2026-11-02 15:20:00'),
(4, 5, 8, 13, 'Điều hòa phòng họp tầng 3 không mát', 'Nhiệt độ phòng họp A3 luôn ở mức 28 độ dù đã bật 18 độ.', 'closed', 'MEDIUM', '2026-11-02 10:15:00', '2026-11-03 09:00:00'),
(5, 6, 12, 16, 'Lỗi xuất báo cáo PDF trên hệ thống ERP', 'Bấm nút Export PDF thì trang báo lỗi 500.', 'in_progress', 'HIGH', '2026-11-03 09:10:00', '2026-11-04 10:30:00'),
(6, 1, 14, 1, 'Cài đặt bộ công cụ Microsoft Office 365', 'Máy mới nhận chưa có Word và Excel bản quyền.', 'closed', 'LOW', '2026-11-03 13:20:00', '2026-11-03 16:00:00'),
(7, 2, 15, 4, 'Wifi khu vực dev tầng 4 bị rớt liên tục', 'Cứ 15 phút lại mất kết nối wifi một lần.', 'resolved', 'HIGH', '2026-11-04 08:20:00', '2026-11-04 14:40:00'),
(8, 3, 17, 8, 'Cập nhật thông tin người phụ thuộc giảm trừ gia cảnh', 'Đã nộp hồ sơ bản cứng, nhờ HR cập nhật lên hệ thống.', 'closed', 'LOW', '2026-11-04 11:00:00', '2026-11-05 10:00:00'),
(9, 4, 16, 10, 'Kiểm tra trạng thái thanh toán công tác phí tháng 10', 'Đã duyệt trên hệ thống từ 25/10 nhưng chưa thấy chuyển khoản.', 'in_progress', 'MEDIUM', '2026-11-05 09:00:00', '2026-11-05 14:00:00'),
(10, 1, 9, NULL, 'Màn hình phụ bị nhấp nháy tín hiệu', 'Cáp HDMI có dấu hiệu lỏng, cần kiểm tra hoặc thay mới.', 'open', 'LOW', '2026-11-05 15:10:00', '2026-11-05 15:10:00'),
(11, 2, 16, 6, 'Mở port 8080 cho server staging', 'Cần mở port để team QA test API mới.', 'closed', 'HIGH', '2026-11-06 08:30:00', '2026-11-06 11:45:00'),
(12, 6, 10, 15, 'Sai số liệu tổng hợp công nợ trên dashboard', 'Số tổng cộng lệch 2 triệu so với file chi tiết.', 'in_progress', 'HIGH', '2026-11-06 10:00:00', '2026-11-07 09:30:00'),
(13, 5, 1, 14, 'Đăng ký thẻ từ ra vào cho nhân viên mới', 'Nhân viên mới phòng IT cần thẻ từ tầng 2 và tầng 4.', 'closed', 'MEDIUM', '2026-11-07 08:15:00', '2026-11-07 13:30:00'),
(14, 1, 18, 2, 'Không truy cập được thư mục chia sẻ nội bộ', 'Báo lỗi You do not have permission to access.', 'resolved', 'MEDIUM', '2026-11-07 14:00:00', '2026-11-08 09:45:00'),
(15, 3, 3, 7, 'Xin xác nhận bảng lương 3 tháng gần nhất', 'Cần bản dấu đỏ để làm hồ sơ vay ngân hàng.', 'closed', 'LOW', '2026-11-08 09:20:00', '2026-11-09 11:00:00'),
(16, 2, 17, 5, 'Tài khoản GitLab nội bộ bị khóa do nhập sai mật khẩu', 'Nhờ admin mở khóa giúp tài khoản tuan.ha.', 'closed', 'HIGH', '2026-11-08 13:45:00', '2026-11-08 14:15:00'),
(17, 1, 12, NULL, 'Máy in tầng 2 bị kẹt giấy liên tục', 'In 2 mặt là bị kẹt ở khay sau.', 'open', 'MEDIUM', '2026-11-09 08:50:00', '2026-11-09 08:50:00'),
(18, 4, 13, 11, 'Xuất hóa đơn VAT cho khách hàng ABC', 'Thông tin mã số thuế và địa chỉ đã đính kèm.', 'resolved', 'HIGH', '2026-11-09 10:30:00', '2026-11-09 16:20:00'),
(19, 6, 8, 17, 'Thêm trường lọc theo phòng ban ở trang danh sách nhân viên', 'HR cần lọc nhanh nhân viên theo từng bộ phận.', 'in_progress', 'LOW', '2026-11-10 09:00:00', '2026-11-11 10:00:00'),
(20, 5, 4, 13, 'Đặt phòng họp lớn cho buổi đào tạo ngày 15/11', 'Cần máy chiếu và 2 micro không dây từ 14h-17h.', 'closed', 'LOW', '2026-11-10 11:20:00', '2026-11-10 15:00:00'),
(21, 1, 15, 3, 'Nâng cấp RAM laptop từ 8GB lên 16GB', 'Chạy Docker và IDE cùng lúc bị tràn RAM.', 'in_progress', 'MEDIUM', '2026-11-11 08:40:00', '2026-11-12 09:15:00'),
(22, 2, 1, 4, 'Cảnh báo dung lượng ổ đĩa server backup đạt 92%', 'Cần dọn dẹp log cũ hoặc mở rộng dung lượng.', 'closed', 'HIGH', '2026-11-11 10:05:00', '2026-11-11 17:30:00'),
(23, 3, 16, 9, 'Chỉnh sửa ngày nghỉ phép bị trừ nhầm', 'Ngày 02/11 làm việc bình thường nhưng hệ thống vẫn trừ 1 ngày phép.', 'resolved', 'MEDIUM', '2026-11-12 09:15:00', '2026-11-12 14:50:00'),
(24, 1, 10, NULL, 'Bàn phím laptop bị liệt phím Enter', 'Cần kiểm tra hoặc cấp bàn phím rời tạm thời.', 'open', 'HIGH', '2026-11-12 13:30:00', '2026-11-12 13:30:00'),
(25, 6, 11, 15, 'Lỗi không gửi được email thông báo duyệt chi', 'Từ sáng nay các phiếu duyệt xong không gửi mail về kế toán.', 'closed', 'HIGH', '2026-11-13 08:10:00', '2026-11-13 11:20:00'),
(26, 5, 7, 14, 'Bóng đèn hành lang tầng 3 bị cháy', 'Khu vực gần thang máy bị tối vào buổi chiều.', 'closed', 'LOW', '2026-11-13 15:00:00', '2026-11-14 09:30:00'),
(27, 2, 18, 6, 'Xin cấp quyền truy cập database staging', 'Phục vụ kiểm thử tích hợp dữ liệu.', 'in_progress', 'MEDIUM', '2026-11-14 09:30:00', '2026-11-14 14:00:00'),
(28, 4, 14, 12, 'Tạm ứng chi phí mua văn phòng phẩm tháng 11', 'Dự trù kinh phí 5.000.000 VNĐ.', 'closed', 'MEDIUM', '2026-11-14 11:00:00', '2026-11-15 10:15:00'),
(29, 1, 9, 1, 'Cài đặt phần mềm chấm công trên điện thoại mới', 'Đã đổi sang iPhone mới, cần hướng dẫn kích hoạt lại.', 'closed', 'LOW', '2026-11-15 08:45:00', '2026-11-15 10:00:00'),
(30, 6, 3, NULL, 'API đăng nhập trả về chậm bất thường', 'Thời gian phản hồi lên tới 4-5 giây vào giờ cao điểm.', 'open', 'HIGH', '2026-11-15 14:20:00', '2026-11-15 14:20:00'),
(31, 2, 15, 5, 'Gia hạn chứng chỉ SSL cho domain nội bộ', 'Chứng chỉ sẽ hết hạn vào tuần tới.', 'resolved', 'HIGH', '2026-11-16 09:00:00', '2026-11-16 16:40:00'),
(32, 3, 12, 8, 'Đăng ký bảo hiểm sức khỏe bổ sung cho nhân sự mới', 'Danh sách gồm 3 nhân sự vừa qua thử việc.', 'in_progress', 'MEDIUM', '2026-11-16 10:30:00', '2026-11-17 09:00:00'),
(33, 1, 13, 2, 'Micro khi họp Google Meet bị rè', 'Ngồi ở máy bàn khu vực Hành chính nói bên kia không nghe rõ.', 'closed', 'MEDIUM', '2026-11-17 08:30:00', '2026-11-17 11:10:00'),
(34, 5, 10, NULL, 'Bổ sung ghế làm việc cho thực tập sinh mới', 'Phòng Kế toán tuần sau có thêm 2 thực tập sinh.', 'open', 'LOW', '2026-11-17 14:15:00', '2026-11-17 14:15:00'),
(35, 4, 15, 10, 'Đối chiếu hóa đơn dịch vụ cloud tháng 10', 'Cần xác nhận khoản phí AWS tăng thêm.', 'resolved', 'HIGH', '2026-11-18 09:10:00', '2026-11-18 15:45:00'),
(36, 6, 7, 16, 'Sửa lỗi hiển thị sai định dạng ngày tháng ở trang xuất Excel', 'Đang hiển thị MM/DD/YYYY thay vì DD/MM/YYYY.', 'closed', 'MEDIUM', '2026-11-18 11:00:00', '2026-11-19 10:30:00'),
(37, 1, 17, 3, 'Cài đặt môi trường PHP 8.2 và MySQL trên Ubuntu', 'Cần cấu hình để chạy dự án mới.', 'in_progress', 'HIGH', '2026-11-19 08:50:00', '2026-11-19 13:20:00'),
(38, 2, 11, 4, 'Chặn IP lạ có dấu hiệu dò quét cổng SSH', 'Phát hiện nhiều request bất thường từ dải IP nước ngoài.', 'closed', 'HIGH', '2026-11-19 14:00:00', '2026-11-19 16:00:00'),
(39, 3, 2, NULL, 'Hỏi về lịch khám sức khỏe định kỳ năm nay', 'Nhân viên muốn biết thời gian và địa điểm dự kiến.', 'open', 'LOW', '2026-11-20 09:30:00', '2026-11-20 09:30:00'),
(40, 5, 16, 13, 'Sửa khóa cửa phòng server tầng 4', 'Khóa điện tử thỉnh thoảng không nhận vân tay.', 'in_progress', 'HIGH', '2026-11-20 10:45:00', '2026-11-21 08:30:00'),
(41, 1, 8, 1, 'Tạo nhóm email chung cho bộ phận Tuyển dụng', 'Địa chỉ mong muốn: recruitment@company.vn.', 'closed', 'MEDIUM', '2026-11-21 09:00:00', '2026-11-21 14:20:00'),
(42, 4, 5, 11, 'Thanh toán hóa đơn gia hạn tên miền công ty', 'Hạn chót thanh toán là ngày 25/11.', 'resolved', 'HIGH', '2026-11-21 11:30:00', '2026-11-22 10:00:00'),
(43, 6, 14, 17, 'Tối ưu tốc độ tải trang danh sách tài sản', 'Hiện tại có 5000 bản ghi nên tải mất gần 8 giây.', 'in_progress', 'MEDIUM', '2026-11-22 08:40:00', '2026-11-23 09:15:00'),
(44, 2, 12, NULL, 'Không vào được hệ thống kế toán qua mạng nội bộ', 'Báo lỗi ERR_CONNECTION_TIMED_OUT.', 'open', 'HIGH', '2026-11-23 09:05:00', '2026-11-23 09:05:00'),
(45, 1, 18, 2, 'Xin cấp chuột không dây mới', 'Chuột cũ bị lỗi double-click nút trái.', 'closed', 'LOW', '2026-11-23 13:50:00', '2026-11-24 09:40:00'),
(46, 3, 4, 9, 'Cập nhật bằng cấp mới lên hồ sơ nhân sự', 'Đã có bằng thạc sĩ, nhờ HR lưu hồ sơ.', 'closed', 'LOW', '2026-11-24 10:00:00', '2026-11-24 15:30:00'),
(47, 5, 6, 14, 'Kiểm tra hệ thống điện khu vực phòng kỹ thuật', 'Ổ cắm bàn số 4 bị chập chờn khi cắm sạc laptop.', 'resolved', 'HIGH', '2026-11-25 08:30:00', '2026-11-25 11:45:00'),
(48, 6, 9, NULL, 'Thêm tính năng xuất báo cáo chấm công theo tháng', 'Hiện tại chỉ xuất được theo tuần.', 'open', 'MEDIUM', '2026-11-25 14:10:00', '2026-11-25 14:10:00'),
(49, 2, 10, 5, 'Mở quyền truy cập folder lưu trữ chứng từ năm 2025', 'Cần quyền đọc để phục vụ kiểm toán nội bộ.', 'closed', 'HIGH', '2026-11-26 09:00:00', '2026-11-26 16:00:00'),
(50, 1, 11, 3, 'Lỗi font tiếng Việt khi mở file CSV từ hệ thống', 'Mở bằng Excel bị lỗi toàn bộ ký tự có dấu.', 'in_progress', 'MEDIUM', '2026-11-27 08:45:00', '2026-11-27 11:30:00');

-- =========================================================
-- 4. SEED COMMENTS (45 comments)
--    Bao gồm các comment trao đổi trước khi đổi trạng thái
-- =========================================================
INSERT INTO comments (id, ticket_id, user_id, content, created_at) VALUES
-- Ticket 1: comment trước khi đổi open -> in_progress -> resolved -> closed
(1, 1, 4, 'Mình đã tiếp nhận kiểm tra log kết nối VPN của bạn nhé.', '2026-11-01 08:40:00'),
(2, 1, 5, 'Mình nhận xử lý tiếp ca này từ anh Dũng, đang reset lại profile VPN cho chị Khánh.', '2026-11-01 10:15:00'),
(3, 1, 5, 'Đã cấu hình xong chứng chỉ mới, chị thử kết nối lại giúp mình nhé.', '2026-11-01 14:10:00'),
(4, 1, 10, 'Mình đã vào được VPN bình thường rồi, cảm ơn team IT nhiều!', '2026-11-01 16:00:00'),

-- Ticket 2: comment trước khi đổi trạng thái & close
(5, 2, 2, 'Mình đang gửi link đặt lại mật khẩu qua số điện thoại đăng ký của anh.', '2026-11-01 09:15:00'),
(6, 2, 7, 'Mình nhận được mã OTP và đổi mật khẩu thành công rồi nhé.', '2026-11-01 11:25:00'),

-- Ticket 3: comment trước khi chuyển người xử lý & resolved
(7, 3, 1, 'Ca này liên quan phần cứng/RAM, mình chuyển qua cho Cường kiểm tra trực tiếp máy nhé.', '2026-11-02 09:20:00'),
(8, 3, 3, 'Đã dọn file rác và tắt bớt add-in nặng trong Excel, anh kiểm tra lại tốc độ giúp em.', '2026-11-02 15:10:00'),

-- Ticket 4
(9, 4, 13, 'Kỹ thuật tòa nhà đang lên kiểm tra cục nóng điều hòa tầng 3.', '2026-11-02 11:00:00'),
(10, 4, 13, 'Đã nạp thêm gas và vệ sinh lưới lọc, phòng đã mát trở lại.', '2026-11-03 08:50:00'),

-- Ticket 5: comment trước khi đổi trạng thái & reassign
(11, 5, 15, 'Mình kiểm tra thấy lỗi do thư viện render PDF thiếu font, sẽ chuyển Quỳnh sửa template.', '2026-11-03 10:00:00'),
(12, 5, 16, 'Mình đang fix lại template xuất PDF trên nhánh staging.', '2026-11-04 10:20:00'),

-- Ticket 6
(13, 6, 1, 'Đã cài xong Office 365 và kích hoạt bản quyền theo email công ty.', '2026-11-03 15:50:00'),

-- Ticket 7
(14, 7, 4, 'Đang kiểm tra bộ phát AP-04 ở khu vực tầng 4.', '2026-11-04 09:00:00'),
(15, 7, 4, 'AP-04 bị quá tải kênh 5GHz, mình đã đổi kênh và cập nhật firmware.', '2026-11-04 14:30:00'),

-- Ticket 8
(16, 8, 8, 'HR đã cập nhật thông tin người phụ thuộc lên cổng thuế thành công.', '2026-11-05 09:50:00'),

-- Ticket 9
(17, 9, 10, 'Kế toán đang đối soát chứng từ đợt chi tuần này, dự kiến chuyển khoản chiều thứ 6.', '2026-11-05 13:50:00'),

-- Ticket 11
(18, 11, 6, 'Đã mở rule firewall port 8080 trên server staging.', '2026-11-06 11:10:00'),
(19, 11, 16, 'Team QA đã gọi được API, cảm ơn bạn.', '2026-11-06 11:40:00'),

-- Ticket 12
(20, 12, 15, 'Phát hiện câu SQL đang cộng trùng các phiếu đã hủy, đang viết lại query.', '2026-11-07 09:20:00'),

-- Ticket 13
(21, 13, 14, 'Thẻ từ đã làm xong, mời nhân viên mới xuống lễ tân tầng 1 nhận thẻ.', '2026-11-07 13:20:00'),

-- Ticket 14
(22, 14, 2, 'Mình đã cấp quyền Read/Write thư mục chung cho tài khoản của bạn.', '2026-11-08 09:40:00'),

-- Ticket 16
(23, 16, 5, 'Đã mở khóa tài khoản GitLab và reset số lần đăng nhập sai.', '2026-11-08 14:05:00'),
(24, 16, 17, 'Mình đã đăng nhập lại được rồi, thanks!', '2026-11-08 14:12:00'),

-- Ticket 18
(25, 18, 11, 'Đã phát hành hóa đơn điện tử và gửi bản PDF qua email khách hàng.', '2026-11-09 16:15:00'),

-- Ticket 21
(26, 21, 3, 'Đã kiểm tra kho có sẵn thanh RAM 8GB DDR4, chiều nay sẽ lắp cho bạn.', '2026-11-12 09:10:00'),

-- Ticket 22: comment trước khi resolved và close
(27, 22, 4, 'Đang xóa các bản snapshot cũ hơn 90 ngày để giải phóng dung lượng.', '2026-11-11 11:00:00'),
(28, 22, 4, 'Dung lượng ổ đĩa đã giảm xuống còn 58%, hệ thống backup an toàn.', '2026-11-11 15:00:00'),
(29, 22, 1, 'Đã xác nhận trên dashboard giám sát, đóng ticket.', '2026-11-11 17:25:00'),

-- Ticket 23
(30, 23, 9, 'HR đã kiểm tra log máy chấm công và hoàn trả lại 1 ngày phép cho bạn.', '2026-11-12 14:40:00'),

-- Ticket 25
(31, 25, 15, 'SMTP server bị hết hạn token gửi mail, mình đã cập nhật lại cấu hình.', '2026-11-13 10:30:00'),
(32, 25, 11, 'Kế toán đã nhận lại được email thông báo bình thường.', '2026-11-13 11:15:00'),

-- Ticket 27
(33, 27, 6, 'Đang chờ trưởng bộ phận phê duyệt quyền đọc bảng tài chính trên staging.', '2026-11-14 13:55:00'),

-- Ticket 31
(34, 31, 5, 'Đã gia hạn SSL thành công đến tháng 11/2027.', '2026-11-16 16:30:00'),

-- Ticket 33
(35, 33, 2, 'Đã thay tai nghe kèm micro mới cho anh Phúc.', '2026-11-17 11:05:00'),

-- Ticket 35
(36, 35, 10, 'Đã đối chiếu xong, khoản tăng thêm do bật thêm 2 server test từ 15/10.', '2026-11-18 15:40:00'),

-- Ticket 36
(37, 36, 16, 'Đã sửa format ngày DD/MM/YYYY và deploy lên production.', '2026-11-19 10:20:00'),

-- Ticket 37
(38, 37, 3, 'Đang hỗ trợ cài PHP 8.2, MySQL và cấu hình extension php-mysql.', '2026-11-19 13:15:00'),

-- Ticket 38
(39, 38, 4, 'Đã chặn dải IP tấn công trên firewall và giới hạn chỉ cho phép qua VPN.', '2026-11-19 15:50:00'),

-- Ticket 41
(40, 41, 1, 'Đã tạo mailing list recruitment@company.vn gồm 3 thành viên HR.', '2026-11-21 14:15:00'),

-- Ticket 42
(41, 42, 11, 'Kế toán đã hoàn tất chuyển khoản gia hạn tên miền 2 năm.', '2026-11-22 09:50:00'),

-- Ticket 45
(42, 45, 2, 'Đã bàn giao chuột không dây mới cho bạn Uyên.', '2026-11-24 09:35:00'),

-- Ticket 47
(43, 47, 14, 'Đã thay ổ cắm mới và kiểm tra lại đường dây tiếp địa.', '2026-11-25 11:40:00'),

-- Ticket 49
(44, 49, 5, 'Đã cấp quyền Read-Only cho thư mục chứng từ 2025.', '2026-11-26 15:50:00'),

-- Ticket 50
(45, 50, 3, 'Nguyên nhân do file CSV thiếu BOM UTF-8, đang báo team dev bổ sung.', '2026-11-27 11:25:00');

-- =========================================================
-- 5. SEED TICKET_HISTORIES
--    Đầy đủ lịch sử cho tất cả 42 ticket đã xử lý/đang xử lý:
--    assign ban đầu, assign sang người khác, đổi trạng thái
--    (sau khi comment), và close ticket
-- =========================================================
INSERT INTO ticket_histories (ticket_id, changed_by, field_name, old_value, new_value, changed_at) VALUES
-- Ticket 1: Giao cho user 4 -> comment -> in_progress -> assign sang user 5 -> comment -> resolved -> comment -> closed
(1, 1, 'assignee_id', NULL, '4', '2026-11-01 08:35:00'),
(1, 4, 'status', 'open', 'in_progress', '2026-11-01 08:42:00'),
(1, 4, 'assignee_id', '4', '5', '2026-11-01 10:10:00'),
(1, 5, 'status', 'in_progress', 'resolved', '2026-11-01 14:12:00'),
(1, 10, 'status', 'resolved', 'closed', '2026-11-01 16:05:00'),

-- Ticket 2: Assign -> comment -> in_progress -> resolved -> comment -> closed
(2, 2, 'assignee_id', NULL, '2', '2026-11-01 09:10:00'),
(2, 2, 'status', 'open', 'in_progress', '2026-11-01 09:16:00'),
(2, 2, 'status', 'in_progress', 'resolved', '2026-11-01 10:30:00'),
(2, 7, 'status', 'resolved', 'closed', '2026-11-01 11:30:00'),

-- Ticket 3: Ban đầu assign cho user 1 -> in_progress -> comment -> reassign sang user 3 -> comment -> resolved
(3, 1, 'assignee_id', NULL, '1', '2026-11-02 08:50:00'),
(3, 1, 'status', 'open', 'in_progress', '2026-11-02 08:55:00'),
(3, 1, 'assignee_id', '1', '3', '2026-11-02 09:22:00'),
(3, 3, 'status', 'in_progress', 'resolved', '2026-11-02 15:20:00'),

-- Ticket 4: Assign -> comment -> in_progress -> comment -> resolved -> closed
(4, 13, 'assignee_id', NULL, '13', '2026-11-02 10:30:00'),
(4, 13, 'status', 'open', 'in_progress', '2026-11-02 11:05:00'),
(4, 13, 'status', 'in_progress', 'resolved', '2026-11-03 08:55:00'),
(4, 8, 'status', 'resolved', 'closed', '2026-11-03 09:00:00'),

-- Ticket 5: Assign user 15 -> comment -> reassign sang user 16 -> đổi status in_progress
(5, 15, 'assignee_id', NULL, '15', '2026-11-03 09:20:00'),
(5, 15, 'assignee_id', '15', '16', '2026-11-03 10:05:00'),
(5, 16, 'status', 'open', 'in_progress', '2026-11-04 10:30:00'),

-- Ticket 6: Assign -> in_progress -> comment -> closed
(6, 1, 'assignee_id', NULL, '1', '2026-11-03 13:30:00'),
(6, 1, 'status', 'open', 'in_progress', '2026-11-03 13:35:00'),
(6, 1, 'status', 'in_progress', 'closed', '2026-11-03 16:00:00'),

-- Ticket 7: comment -> in_progress -> comment -> resolved
(7, 4, 'assignee_id', NULL, '4', '2026-11-04 08:30:00'),
(7, 4, 'status', 'open', 'in_progress', '2026-11-04 09:05:00'),
(7, 4, 'status', 'in_progress', 'resolved', '2026-11-04 14:40:00'),

-- Ticket 8: Đổi từ user 7 sang user 8 -> comment -> closed
(8, 7, 'assignee_id', NULL, '7', '2026-11-04 11:10:00'),
(8, 7, 'assignee_id', '7', '8', '2026-11-04 14:00:00'),
(8, 8, 'status', 'open', 'in_progress', '2026-11-04 14:05:00'),
(8, 8, 'status', 'in_progress', 'closed', '2026-11-05 10:00:00'),

-- Ticket 9: Assign user 10 -> comment -> in_progress
(9, 10, 'assignee_id', NULL, '10', '2026-11-05 09:15:00'),
(9, 10, 'status', 'open', 'in_progress', '2026-11-05 14:00:00'),

-- Ticket 11: comment -> resolved -> comment -> closed
(11, 6, 'assignee_id', NULL, '6', '2026-11-06 08:40:00'),
(11, 6, 'status', 'open', 'in_progress', '2026-11-06 08:45:00'),
(11, 6, 'status', 'in_progress', 'resolved', '2026-11-06 11:15:00'),
(11, 16, 'status', 'resolved', 'closed', '2026-11-06 11:45:00'),

-- Ticket 12: Assign user 15 -> comment -> in_progress
(12, 15, 'assignee_id', NULL, '15', '2026-11-06 10:15:00'),
(12, 15, 'status', 'open', 'in_progress', '2026-11-07 09:30:00'),

-- Ticket 13: Assign user 14 -> in_progress -> comment -> resolved -> closed
(13, 14, 'assignee_id', NULL, '14', '2026-11-07 08:30:00'),
(13, 14, 'status', 'open', 'in_progress', '2026-11-07 08:35:00'),
(13, 14, 'status', 'in_progress', 'resolved', '2026-11-07 13:25:00'),
(13, 1, 'status', 'resolved', 'closed', '2026-11-07 13:30:00'),

-- Ticket 14: Assign user 2 -> in_progress -> comment -> resolved
(14, 2, 'assignee_id', NULL, '2', '2026-11-07 14:15:00'),
(14, 2, 'status', 'open', 'in_progress', '2026-11-07 14:20:00'),
(14, 2, 'status', 'in_progress', 'resolved', '2026-11-08 09:45:00'),

-- Ticket 15: Assign user 7 -> in_progress -> resolved -> closed
(15, 7, 'assignee_id', NULL, '7', '2026-11-08 09:30:00'),
(15, 7, 'status', 'open', 'in_progress', '2026-11-08 09:35:00'),
(15, 7, 'status', 'in_progress', 'resolved', '2026-11-09 10:30:00'),
(15, 3, 'status', 'resolved', 'closed', '2026-11-09 11:00:00'),

-- Ticket 16: Mở khóa GitLab -> comment -> resolved -> comment -> closed
(16, 5, 'assignee_id', NULL, '5', '2026-11-08 13:50:00'),
(16, 5, 'status', 'open', 'in_progress', '2026-11-08 13:52:00'),
(16, 5, 'status', 'in_progress', 'resolved', '2026-11-08 14:08:00'),
(16, 17, 'status', 'resolved', 'closed', '2026-11-08 14:15:00'),

-- Ticket 18: Assign user 11 -> in_progress -> comment -> resolved
(18, 11, 'assignee_id', NULL, '11', '2026-11-09 10:45:00'),
(18, 11, 'status', 'open', 'in_progress', '2026-11-09 10:50:00'),
(18, 11, 'status', 'in_progress', 'resolved', '2026-11-09 16:20:00'),

-- Ticket 19: Assign user 17 -> in_progress
(19, 17, 'assignee_id', NULL, '17', '2026-11-10 09:20:00'),
(19, 17, 'status', 'open', 'in_progress', '2026-11-11 10:00:00'),

-- Ticket 20: Assign user 13 -> in_progress -> resolved -> closed
(20, 13, 'assignee_id', NULL, '13', '2026-11-10 11:30:00'),
(20, 13, 'status', 'open', 'in_progress', '2026-11-10 11:35:00'),
(20, 13, 'status', 'in_progress', 'resolved', '2026-11-10 14:30:00'),
(20, 4, 'status', 'resolved', 'closed', '2026-11-10 15:00:00'),

-- Ticket 21: Đổi priority + assign sang người khác -> comment -> in_progress
(21, 1, 'assignee_id', NULL, '2', '2026-11-11 08:50:00'),
(21, 2, 'assignee_id', '2', '3', '2026-11-11 10:00:00'),
(21, 3, 'priority', 'LOW', 'MEDIUM', '2026-11-11 10:05:00'),
(21, 3, 'status', 'open', 'in_progress', '2026-11-12 09:15:00'),

-- Ticket 22: comment -> in_progress -> comment -> resolved -> comment -> closed
(22, 4, 'assignee_id', NULL, '4', '2026-11-11 10:15:00'),
(22, 4, 'status', 'open', 'in_progress', '2026-11-11 11:05:00'),
(22, 4, 'status', 'in_progress', 'resolved', '2026-11-11 15:05:00'),
(22, 1, 'status', 'resolved', 'closed', '2026-11-11 17:30:00'),

-- Ticket 23: Assign user 9 -> in_progress -> comment -> resolved
(23, 9, 'assignee_id', NULL, '9', '2026-11-12 09:30:00'),
(23, 9, 'status', 'open', 'in_progress', '2026-11-12 09:35:00'),
(23, 9, 'status', 'in_progress', 'resolved', '2026-11-12 14:50:00'),

-- Ticket 25: comment -> resolved -> comment -> closed
(25, 15, 'assignee_id', NULL, '15', '2026-11-13 08:15:00'),
(25, 15, 'status', 'open', 'in_progress', '2026-11-13 08:20:00'),
(25, 15, 'status', 'in_progress', 'resolved', '2026-11-13 10:35:00'),
(25, 11, 'status', 'resolved', 'closed', '2026-11-13 11:20:00'),

-- Ticket 26: Assign user 14 -> in_progress -> resolved -> closed
(26, 14, 'assignee_id', NULL, '14', '2026-11-13 15:15:00'),
(26, 14, 'status', 'open', 'in_progress', '2026-11-13 15:20:00'),
(26, 14, 'status', 'in_progress', 'resolved', '2026-11-14 09:00:00'),
(26, 7, 'status', 'resolved', 'closed', '2026-11-14 09:30:00'),

-- Ticket 27: Assign user 6 -> comment -> in_progress
(27, 6, 'assignee_id', NULL, '6', '2026-11-14 09:45:00'),
(27, 6, 'status', 'open', 'in_progress', '2026-11-14 14:00:00'),

-- Ticket 28: Assign user 12 -> in_progress -> resolved -> closed
(28, 12, 'assignee_id', NULL, '12', '2026-11-14 11:15:00'),
(28, 12, 'status', 'open', 'in_progress', '2026-11-14 11:20:00'),
(28, 12, 'status', 'in_progress', 'resolved', '2026-11-15 09:45:00'),
(28, 14, 'status', 'resolved', 'closed', '2026-11-15 10:15:00'),

-- Ticket 29: Assign user 1 -> in_progress -> resolved -> closed
(29, 1, 'assignee_id', NULL, '1', '2026-11-15 08:50:00'),
(29, 1, 'status', 'open', 'in_progress', '2026-11-15 08:55:00'),
(29, 1, 'status', 'in_progress', 'resolved', '2026-11-15 09:40:00'),
(29, 9, 'status', 'resolved', 'closed', '2026-11-15 10:00:00'),

-- Ticket 31: Assign user 5 -> in_progress -> comment -> resolved
(31, 5, 'assignee_id', NULL, '5', '2026-11-16 09:15:00'),
(31, 5, 'status', 'open', 'in_progress', '2026-11-16 09:20:00'),
(31, 5, 'status', 'in_progress', 'resolved', '2026-11-16 16:40:00'),

-- Ticket 32: Assign user 8 -> in_progress
(32, 8, 'assignee_id', NULL, '8', '2026-11-16 10:45:00'),
(32, 8, 'status', 'open', 'in_progress', '2026-11-17 09:00:00'),

-- Ticket 33: Assign user 2 -> in_progress -> comment -> resolved -> closed
(33, 2, 'assignee_id', NULL, '2', '2026-11-17 08:40:00'),
(33, 2, 'status', 'open', 'in_progress', '2026-11-17 08:45:00'),
(33, 2, 'status', 'in_progress', 'resolved', '2026-11-17 11:08:00'),
(33, 13, 'status', 'resolved', 'closed', '2026-11-17 11:10:00'),

-- Ticket 35: Assign user 10 -> in_progress -> comment -> resolved
(35, 10, 'assignee_id', NULL, '10', '2026-11-18 09:20:00'),
(35, 10, 'status', 'open', 'in_progress', '2026-11-18 09:25:00'),
(35, 10, 'status', 'in_progress', 'resolved', '2026-11-18 15:45:00'),

-- Ticket 36: Reassign từ user 17 sang user 16 -> comment -> resolved -> closed
(36, 17, 'assignee_id', NULL, '17', '2026-11-18 11:10:00'),
(36, 17, 'assignee_id', '17', '16', '2026-11-18 14:00:00'),
(36, 16, 'status', 'open', 'in_progress', '2026-11-18 14:05:00'),
(36, 16, 'status', 'in_progress', 'resolved', '2026-11-19 10:25:00'),
(36, 7, 'status', 'resolved', 'closed', '2026-11-19 10:30:00'),

-- Ticket 37: Assign user 3 -> comment -> in_progress
(37, 3, 'assignee_id', NULL, '3', '2026-11-19 09:00:00'),
(37, 3, 'status', 'open', 'in_progress', '2026-11-19 13:20:00'),

-- Ticket 38: Bảo mật khẩn cấp -> comment -> closed
(38, 4, 'assignee_id', NULL, '4', '2026-11-19 14:05:00'),
(38, 4, 'status', 'open', 'in_progress', '2026-11-19 14:06:00'),
(38, 4, 'status', 'in_progress', 'closed', '2026-11-19 16:00:00'),

-- Ticket 40: Assign user 13 -> in_progress
(40, 13, 'assignee_id', NULL, '13', '2026-11-20 11:00:00'),
(40, 13, 'status', 'open', 'in_progress', '2026-11-21 08:30:00'),

-- Ticket 41: Assign user 1 -> in_progress -> comment -> resolved -> closed
(41, 1, 'assignee_id', NULL, '1', '2026-11-21 09:15:00'),
(41, 1, 'status', 'open', 'in_progress', '2026-11-21 09:20:00'),
(41, 1, 'status', 'in_progress', 'resolved', '2026-11-21 14:18:00'),
(41, 8, 'status', 'resolved', 'closed', '2026-11-21 14:20:00'),

-- Ticket 42: Assign user 11 -> in_progress -> comment -> resolved
(42, 11, 'assignee_id', NULL, '11', '2026-11-21 11:45:00'),
(42, 11, 'status', 'open', 'in_progress', '2026-11-21 11:50:00'),
(42, 11, 'status', 'in_progress', 'resolved', '2026-11-22 10:00:00'),

-- Ticket 43: Assign user 17 -> in_progress
(43, 17, 'assignee_id', NULL, '17', '2026-11-22 09:00:00'),
(43, 17, 'status', 'open', 'in_progress', '2026-11-23 09:15:00'),

-- Ticket 45: comment -> closed
(45, 2, 'assignee_id', NULL, '2', '2026-11-23 14:00:00'),
(45, 2, 'status', 'open', 'in_progress', '2026-11-23 14:05:00'),
(45, 2, 'status', 'in_progress', 'closed', '2026-11-24 09:40:00'),

-- Ticket 46: Assign user 9 -> in_progress -> resolved -> closed
(46, 9, 'assignee_id', NULL, '9', '2026-11-24 10:15:00'),
(46, 9, 'status', 'open', 'in_progress', '2026-11-24 10:20:00'),
(46, 9, 'status', 'in_progress', 'resolved', '2026-11-24 15:00:00'),
(46, 4, 'status', 'resolved', 'closed', '2026-11-24 15:30:00'),

-- Ticket 47: Assign user 14 -> in_progress -> comment -> resolved
(47, 14, 'assignee_id', NULL, '14', '2026-11-25 08:45:00'),
(47, 14, 'status', 'open', 'in_progress', '2026-11-25 08:50:00'),
(47, 14, 'status', 'in_progress', 'resolved', '2026-11-25 11:45:00'),

-- Ticket 49: comment -> closed
(49, 5, 'assignee_id', NULL, '5', '2026-11-26 09:10:00'),
(49, 5, 'status', 'open', 'in_progress', '2026-11-26 09:15:00'),
(49, 5, 'status', 'in_progress', 'closed', '2026-11-26 16:00:00'),

-- Ticket 50: Assign user 3 -> comment -> in_progress
(50, 3, 'assignee_id', NULL, '3', '2026-11-27 09:00:00'),
(50, 3, 'status', 'open', 'in_progress', '2026-11-27 11:30:00');
