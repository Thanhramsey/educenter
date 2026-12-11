# Ma trận phân quyền và giới hạn dữ liệu

Bản 0.7: GET/POST admin/classes/quick dùng classes.manage; GET admin/slot-options dùng students.manage; đặt/đổi/hủy lịch ngày qua POST students/:id/slots dùng students.manage. Cả QuickScheduleService và TrainingService.bookDates kiểm owner ở service và dùng khóa/transaction chung. GV không có quyền tạo batch hoặc đặt lịch HS qua các endpoint này; vẫn chỉ điểm danh ca được giao. Phụ huynh/HS chưa có giao diện tự đặt lịch.

Bổ sung 0.6: quản lý mẫu gói/cấp gói/import dùng students.manage (chỉ owner); lịch/buổi dùng classes.view, mở buổi dùng classes.manage. Service tự kiểm owner khi sửa gói/lịch/hủy/import. AttendanceService kiểm lớp thuộc phạm vi actor ở cả đọc và ghi, giáo viên được điểm danh ca đang được giao, không mở/hủy buổi/cấp gói/import hoặc xem giá gói tại màn hình điểm danh. Phụ huynh không truy cập các route admin này. Token import gắn user, không thể xác nhận lô của người khác.

Thiết kế 0.2 đã duyệt. Ba group Shield `owner`, `teacher`, `parent` đã cấu hình ở GĐ1; các permission nền có code và test. Quyền/scope HS/lớp/tiền sẽ bổ sung đúng phân hệ GĐ2–5. Không có đăng ký công khai. Quyền group là điều kiện cần; scope dữ liệu là điều kiện bắt buộc bổ sung.

GĐ2a đã triển khai students.view/manage, guardians.manage, classes.view/manage; TrainingAccess scope GV theo phân công có hiệu lực và enrollment đang hiệu lực. Owner quản lý; GV chỉ đọc tập lớp/HS được giao và không có contact/ghi chú nội bộ. PH không có quyền vào các route admin đào tạo; portal con ở GĐ4 sẽ kiểm guardian links hiện hành. Hủy phân công/đổi role chấm dứt truy cập theo dữ liệu server, không dựa vào ẩn nút.

## 1. Ma trận chức năng

`Tất cả`: trong website trung tâm này; `Được giao`: lớp/buổi được phân công hợp lệ; `Con`: học sinh qua guardian có liên kết chưa revoked; `—`: từ chối.

| Chức năng | Permission dự kiến | Chủ | GV | PH |
|---|---|---|---|---|
| Dashboard quản trị và tài chính | dashboard.view | Tất cả | Chỉ lịch/tác vụ được giao qua teacher.dashboard | — |
| Hồ sơ, tìm kiếm/autocomplete HS | students.view | Tất cả | HS trong lớp được giao, trường tối thiểu cần dạy | Con, qua portal.student.view |
| Tạo/sửa/xóa mềm HS | students.manage | Tất cả | — | — |
| Hồ sơ/liên kết giám hộ | guardians.manage | Tất cả | — | — |
| Liên hệ giám hộ | guardians.contact | Tất cả | Chỉ HS được giao, nếu chủ bật quyền | Chỉ liên hệ GV công bố |
| Tạo/sửa lớp/ghi danh/chuyển/bảo lưu | classes.manage / enrollments.manage | Tất cả | — | — |
| Xem lớp và roster | classes.view | Tất cả | Được giao | Không xem roster; chỉ lớp của con |
| Xem lịch | schedule.view | Tất cả | Được giao | Lịch con qua portal.schedule.view |
| Sinh/đổi/hủy/bù, override trùng | schedule.manage | Tất cả | — | — |
| Xem/ghi điểm danh | attendance.view / attendance.mark | Tất cả | Buổi được giao | Lịch sử con qua portal.attendance.view |
| Sửa điểm danh buổi đã chốt | attendance.correct | Tất cả | Gửi đề nghị cho chủ nếu ảnh hưởng phí; không tự điều chỉnh tài chính | — |
| Tạo/sửa/công bố bài và nhận xét | learning.manage / learning.publish | Tất cả | Được giao, theo HS/buổi | — |
| Xem bài/nhận xét | learning.view | Tất cả | Được giao | Nội dung published của con |
| Quản lý tiêu chí/mẫu nhận xét | learning.settings | Tất cả | Dùng mẫu, không sửa mẫu chung | — |
| Xem học phí/công nợ/gói | finance.view | Tất cả | — | Nghĩa vụ/số dư/gói của con qua portal.finance.view |
| Tạo khoản/giảm/điều chỉnh | finance.receivables.manage | Tất cả | — | — |
| Cấu hình mẫu gói/giá/tổng buổi/hai hạn mức nghỉ | finance.packages.manage | Tất cả | — | Chỉ xem cấu hình gói của con |
| Xem Đã xóa/xóa mềm/khôi phục | trash.view / records.delete / records.restore | Tất cả trong module có quyền tương ứng | — | — |
| Thu/phân bổ/ứng trước | finance.payments.post | Tất cả | — | — |
| Hoàn/đảo phiếu/quy đổi gói | finance.refunds.post | Tất cả | — | — |
| In/PDF phiếu | finance.receipts.view | Tất cả | — | Phiếu con qua portal.receipts.view |
| Xem QR/sao chép nhắc phí | finance.reminders | Tất cả | — | QR/nghĩa vụ con, không phải nhắc nợ người khác |
| Xin nghỉ | portal.leave.create | Có thể ghi hộ có audit | Duyệt lớp được giao qua leave.decide | Chỉ con, buổi hợp lệ |
| Xem/duyệt xin nghỉ | leave.view / leave.decide | Tất cả | Được giao, không tự miễn phí trái chính sách | Yêu cầu con, chỉ hủy trước khi chốt |
| Tạo/công bố thông báo | notifications.manage | Tất cả | — | — |
| Đọc/đánh dấu thông báo | notifications.read | Tất cả | Thông báo được cấp | Con, recipient và liên kết hợp lệ |
| Báo cáo, Excel/PDF tài chính/toàn trung tâm | reports.view / reports.export | Tất cả | — | — |
| Báo cáo điểm danh lớp | reports.teaching | Tất cả | Được giao, không có tiền | — |
| Import HS/ghi danh | imports.manage | Tất cả | — | — |
| Quản tài khoản/quyền/khóa/reset | users.manage / roles.manage | Tất cả | — | — |
| Đổi mật khẩu bản thân | account.password | Bản thân | Bản thân | Bản thân |
| Cài đặt/ngân hàng/audit/backup | settings.manage / audit.view / backups.manage | Tất cả | — | — |
| Thu chi tùy chọn | cashbook.manage | Tất cả khi bật | — | — |

Ở Giai đoạn 1 chỉ cấu hình các permission thực sự cần; không tạo màn hình chỉnh arbitrary permission string. Quản lý vai trò v1 là gán/rút ba group và các quyền tùy chọn được allowlist, chủ xem ma trận cố định. Không cho tài khoản tự nâng quyền hoặc gán quyền ngoài allowlist qua JSON.

Quyền thùng rác luôn kết hợp quyền module và kiểm đối tượng; không có `force_delete` trên web. Endpoint khôi phục là mutation có CSRF/audit, kiểm phụ thuộc/xung đột. Giáo viên/phụ huynh không dùng id của bản đã xóa để vượt scope. Chứng từ deleted vẫn được tính trong sổ/nợ và truy vết bởi chủ; xóa mềm không cấp quyền sửa hoặc đảo bút toán đã ghi sổ.

## 2. Kiểm tra scope tại server

1. Xác thực Shield user hoạt động, session hợp lệ.
2. Kiểm permission chức năng theo method/route, kể cả route JSON/download và API gọi bằng Fetch.
3. Đọc đối tượng từ truy vấn đã giới hạn scope, sau đó kiểm quan hệ phụ thuộc. Không chỉ kiểm id HS trên URL rồi tin receipt_id/file_id trong body.
4. Trả 404 cho đối tượng ngoài phạm vi khi phù hợp để tránh dò tồn tại; 403 cho chức năng rõ ràng không được cấp. JSON không kèm dữ liệu bị từ chối.
5. Mutation kiểm lại scope trong transaction; không tin `created_by`, `guardian_id`, `student_id`, giá hay quyền từ input.

Scope phụ huynh: `users → guardians.user_id → student_guardians(revoked_at IS NULL) → student_id`. Danh sách lựa chọn con, lịch, phiếu, search, QR, file đều dùng cùng scope. Thu hồi liên kết phải có hiệu lực ở request tiếp theo, không giữ danh sách student_ids trong session lâu dài. Một con nhiều giám hộ cùng xem dữ liệu con, không được xem hồ sơ giám hộ khác hoặc mật khẩu của nhau.

Scope GV: xem lớp đang được giao; dữ liệu lịch sử theo phân công có hiệu lực tại buổi hoặc phân công dạy thay session_teachers. Chấm buổi phải có phân công cụ thể; không tự sửa buổi đã chốt sau khi hết phân công. Hồ sơ HS hiện tại chỉ hiển thị phần cần dạy trong lớp đang giao, không lộ tài chính/nhận xét riêng lớp khác. Chủ kiêm GV dùng group owner, không cần gán teacher để dạy.

## 3. Tài khoản và thay đổi quyền

- Tạo guardian không tự tạo login nếu chủ chưa chọn. Login dùng username duy nhất, có thể liên kết email khi đã xác minh; không yêu cầu phụ huynh có email.
- Tạo/reset thủ công cấp mật khẩu ngẫu nhiên tạm thời một lần, buộc đổi ở lần đăng nhập kế tiếp; không lưu bản rõ trong DB/audit/log. Xác minh người nhận qua kênh đã biết trước khi giao thông tin. Không dùng ngày sinh/số điện thoại làm mật khẩu mặc định.
- Bảo vệ chủ cuối cùng: không tự khóa/xóa mềm/rút group owner cuối; tài khoản khác có thể xóa mềm nhưng không xóa vật lý tham chiếu lịch sử. Đổi tài khoản quản trị cần chủ khác hoặc quy trình vận hành đã xác minh.
- Gán/rút role, khóa/mở, reset ghi audit và thu hồi session/token theo khả năng Shield phiên bản thực tế; luôn kiểm active/permission lại ở server.
- Chỉ owner hoặc nhân sự được xác minh thực hiện link guardian; số điện thoại trùng không tự cấp quyền xem con.
- Tải backup chỉ chủ và xác thực lại gần đây; file backup không có public URL. Không mở một trang HTTP công khai để chạy migration/backup.

## 4. Tiêu chí nghiệm thu quyền

Thử mỗi hàng ma trận với owner, GV lớp A/B, PH con A/B, PH nhiều con, giám hộ đã thu hồi, tài khoản khóa và khách. Test thay id ở path/query/body, nested receipt/file, export và autocomplete. Quyền được kiểm ở backend trước khi query nhạy cảm hoặc ghi dữ liệu; ẩn nút chỉ cải thiện UI. Bộ test cụ thể tại [TEST_PLAN.md](TEST_PLAN.md).

Nguồn: [Shield authorization](https://shield.codeigniter.com/latest/quick_start_guide/using_authorization/) mô tả group/permission; các scope quan hệ nêu trên là thiết kế bổ sung của EduCenter.
