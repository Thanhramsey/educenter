# EduCenter — hướng dẫn làm việc

## Phạm vi và điểm dừng

- Đọc [tiến độ](docs/PROGRESS.md), [yêu cầu](docs/REQUIREMENTS.md) và tài liệu liên quan trước khi sửa.
- Người dùng đã duyệt thiết kế 0.2 và cho triển khai trong hội thoại ngày 07/12/2026: “Okie , giờ thì triển khai code đi”; sau GĐ1 tiếp tục yêu cầu “giờ qua nhiệm vụ tiếp theo đi”. GĐ1 và phần GĐ2a (HS/giám hộ/lớp/ghi danh) đã triển khai; tiếp theo GĐ2b (lịch/buổi). Có thể viết code, migration và kiểm thử trong phạm vi đã duyệt.
- Phê duyệt trong hội thoại có giá trị; ghi lại phạm vi đã duyệt vào PROGRESS.md. Không hỏi lại phần đã được duyệt.
- D01–D08 trong thiết kế 0.2 được chấp thuận làm mặc định có thể cấu hình; R15/R16 đã được yêu cầu rõ. Không xin lại phê duyệt bước kỹ thuật thường lệ trong phạm vi đã duyệt.

## Công nghệ và kiến trúc

- CodeIgniter 4 MVC, MySQL/MariaDB InnoDB, utf8mb4; một website/database độc lập cho mỗi trung tâm.
- Người dùng từng nêu mô hình nhiều trung tâm rồi yêu cầu dừng trước khi có thay đổi. Hiện vẫn triển khai mô hình một trung tâm; chưa có superadmin/tenant. Không tự áp dụng yêu cầu nhiều trung tâm đã dừng.
- CI Views + Tabler UI + Bootstrap 5, Tabler Icons, DataTables, FullCalendar Standard, ECharts, Tom Select, SweetAlert2, Fetch API.
- Shield cho xác thực/phân quyền; PhpSpreadsheet cho Excel; mPDF cho PDF. Không React/Vue độc lập, không ERP, không tự thêm tính năng ngoài yêu cầu.
- Controller nhận request và trả response; Service giữ nghiệp vụ và transaction; Model truy cập dữ liệu; Filter xác thực; policy kiểm tra quyền trên đối tượng.
- Không sửa `system/` để triển khai tính năng. Không thay bộ khung hiện có một cách âm thầm; lập phương án nâng cấp trước khi chuyển cách quản lý framework.

## Bất biến bắt buộc

- Mọi request, export, download, AJAX phải kiểm tra quyền; phụ huynh chỉ xem con đang được liên kết, giáo viên chỉ truy cập lớp được giao.
- Tất cả thay đổi dùng server-side validation, CSRF; escape output. Upload riêng tư, tải qua endpoint kiểm tra quyền.
- Tiền VNĐ nguyên, BIGINT có dấu; không FLOAT/DOUBLE và không tính tiền bằng số thực PHP/JavaScript.
- Tách khoản phải thu, giao dịch tiền, phân bổ. Ghi sổ tài chính trong transaction, khóa hàng, chống lặp request; không xóa vật lý chứng từ đã ghi sổ.
- Điều chỉnh tài chính ghi thêm bút toán có lý do/người thực hiện. Không sửa đè số tiền lịch sử.
- Một điểm danh/học sinh/buổi. Một quyền tính phí/tiêu hao gói cho chuỗi buổi gốc–học bù.
- Gói thuộc học sinh, dùng chung qua nhiều ca; chụp giá, tổng buổi và hạn mức tại lúc đăng ký. Theo xác nhận mới nhất: ngay khi vượt một trong hai hạn mức nghỉ, lần vắng vượt ngưỡng và mọi lần vắng sau đều trừ 1 buổi, kể cả loại kia còn hạn mức. Sửa lịch sử phải tính lại theo ngày buổi học. Điểm danh vẫn là vắng. Xem BUSINESS_RULES mục 7.1.
- Mọi thao tác Xóa trên web là xóa mềm, có khôi phục; không có xóa vĩnh viễn. Không loại chứng từ đã ghi sổ khỏi đối soát khi xóa mềm; hủy/hoàn vẫn dùng bút toán. Xem BUSINESS_RULES mục 14.
- Quy ước UI đã được người dùng yêu cầu: thanh công cụ danh sách có Thêm và Khôi phục cạnh nhau; cuối mỗi dòng có Sửa và Xóa trực tiếp. Thêm/Sửa mở modal dùng chung, có Lưu/Đóng cố định, giữ dữ liệu khi lỗi và ở lại danh sách/bộ lọc sau khi lưu. Khôi phục mở đúng danh sách đã xóa mềm của phân hệ. Áp dụng cả các phân hệ phát triển tiếp theo, không quay về form thêm/sửa toàn trang làm luồng chính.
- Không thay lịch sử điểm danh khi sửa lịch định kỳ. Không tự xóa nợ khi nghỉ học/bảo lưu/chuyển lớp.
- Ngôn ngữ vi, hiển thị VNĐ; múi giờ nghiệp vụ Asia/Ho_Chi_Minh. Quy ước lưu thời gian theo DATABASE.md.
- Không hardcode tên, ngân hàng, liên hệ trung tâm; không dùng dữ liệu cá nhân thật cho demo; không commit bí mật.

## Kiểm tra và bàn giao

- Thực hiện từng giai đoạn theo ROADMAP.md; không lập trình toàn dự án trong một lần.
- Mỗi giai đoạn chạy kiểm tra phù hợp TEST_PLAN.md, sửa lỗi, cập nhật PROGRESS.md và CHANGELOG.md. Nêu rõ kiểm tra nào chưa chạy.
- Không tạo nút hoặc chức năng giả trong bản hoàn thiện. Không ghi “đã hoàn thành” khi chỉ có tài liệu hoặc mockup.
- Giữ giải pháp nhỏ, dễ triển khai shared hosting; không yêu cầu Redis, worker thường trực, container hoặc dịch vụ trả phí.
- Tệp tài liệu UTF-8. Liên kết tương đối, thuật ngữ và công thức phải thống nhất giữa các tài liệu.
