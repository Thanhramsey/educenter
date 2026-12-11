# Kiến trúc đề xuất

Bản 0.7: QuickScheduleService tạo nhiều ca trong transaction qua TrainingService hiện có, có request_key/hash ở schedule_batches. ScheduleService cung cấp occurrence/available theo ngày, ưu tiên snapshot buổi đã mở. TrainingService.bookDates tái dùng enrollment một ngày, kiểm chỗ/trùng ngày thực tế và xử lý đổi/hủy nguyên tử; không tạo nguồn roster thứ hai hoặc chạm sổ buổi. JS scheduling.js dùng cùng modal/Fetch/Tom Select; preview đặt text/value qua DOM, không ghép HTML từ tên nhập. GET lựa chọn ca chỉ cho owner qua students.manage; tạo hàng loạt dùng classes.manage, service tự kiểm owner.

Bản 0.6 bổ sung PackageService (mẫu/snapshot/cấp quyền học), ScheduleService (lịch tuần/kiểm trùng/mở buổi), AttendanceService (roster/điểm danh/tính lại sổ buổi), StudentImportService (PhpSpreadsheet 5.12.0, xem trước và nhập nguyên lô). Controller mỏng, dùng layout/modal hiện có và permission nền. SQL InnoDB/khóa user theo cùng thứ tự rồi khóa gói; không thêm worker hoặc dịch vụ ngoài. Mỗi ca/ngày có tối đa một buổi, các ca khác giờ tạo bản ghi ca riêng. Lịch hiện tại là danh sách theo ngày; lịch kéo thả FullCalendar, học bù và sổ tiền vẫn là phần phát triển tiếp.

Excel dùng [Xlsx reader chính thức](https://phpspreadsheet.readthedocs.io/en/stable/topics/reading-files/), không tính công thức; giới hạn tệp/giải nén/sheet/dòng/cột trước load, kiểm kiểu ô và ngày Excel. Payload riêng tư nằm trong DB, token gắn actor và hết hạn 60 phút; confirm kiểm lại nghiệp vụ và hoàn tất cùng transaction, không nhập một phần hoặc replay.

Thiết kế 0.2 đã được duyệt để triển khai ngày 07/12/2026. Nền tảng GĐ1 đã có code và kiểm tra cục bộ; GĐ2–5 còn theo kế hoạch. Kết quả thực tế tại PROGRESS.md.

## 1. Giải pháp tối giản

Một ứng dụng monolith CodeIgniter 4, render HTML trên server, một MySQL/MariaDB database cho một trung tâm. Không tenant_id, API riêng cho mobile, SPA, microservice, hàng đợi hay Redis. Cổng phụ huynh dùng chung đăng nhập/database nhưng layout, route và phạm vi truy vấn riêng.

```mermaid
flowchart TD
  Browser[Trình duyệt - HTML Tabler + Fetch] --> Web[public/index.php - HTTPS]
  Web --> Filter[Shield session - CSRF - throttle - permission]
  Filter --> Controller[Controllers + validation]
  Controller --> Service[Services + kiểm tra quyền đối tượng]
  Service --> Model[Models / Query Builder]
  Model --> DB[(InnoDB)]
  Service --> Storage[Upload và PDF trong writable riêng tư]
  Controller --> View[Views + layout/component + escape]
  CLI[Spark / cron tùy chọn] --> Service
```

## 2. Cấu trúc dự kiến sau khi duyệt

| Khu vực | Trách nhiệm |
|---|---|
| app/Controllers/Admin, Teacher, ParentPortal | Request/response, validate DTO đơn giản, không tự tính công nợ |
| app/Models | Bảng và truy vấn có scope; allowedFields; không mass assign actor/user/group từ request |
| app/Entities | Kiểu dữ liệu/hiển thị khi cần; không bắt buộc tạo entity cho mọi bảng |
| app/Services | Student, Enrollment, Scheduling, Attendance, Billing, Payment, Package, Notification, Report; tách theo nghiệp vụ thực tế |
| app/Policies | StudentAccess, ClassAccess, FinanceAccess dùng lại cho HTML/JSON/export/file |
| app/Filters | Shield session, permission, login throttle; deny mặc định |
| app/Views | layouts/admin, layouts/parent; components/form, table, money, state, empty, errors |
| app/Database/Migrations, Seeds | Schema có phiên bản; seed demo tách khỏi seed chủ trung tâm |
| app/Commands | Sinh buổi/kỳ có tham số giới hạn, idempotent; backup theo môi trường |
| tests/unit, integration, feature | Tiền, transaction, quyền, luồng request theo TEST_PLAN |
| public/assets | CSS/JS/fonts/icons đã khóa phiên bản, không cần build Node trên hosting |
| writable/uploads, receipts, cache, logs | Ngoài web root; tải file qua controller |

Không tạo lớp repository bọc Model hoặc event bus khi chưa có nhu cầu. Request từ cron và giao diện gọi chung Service; không có hai cách tính phí khác nhau.

Bổ sung R15–R16: Billing/Package Service áp dụng mẫu gói có giá/tổng buổi/hai hạn mức nghỉ chụp riêng từng lần mua; hạn mức và tiêu hao được kiểm trong cùng transaction. Model đối tượng dùng xóa mềm/khôi phục (cơ chế CI Model phù hợp), còn scope của truy vấn báo cáo tài chính/lịch sử bao gồm bản đã xóa. Không bật bộ lọc deleted toàn cục lên các sổ bất biến; xóa mềm không có tác dụng đảo tiền. Phục hồi kiểm quyền/dependency và audit, không có endpoint xóa vĩnh viễn.

## 3. Tương thích bộ khung hiện có

Workspace là bộ phân phối framework có `system/` tại gốc, namespace Composer đang trỏ vào đó. Giai đoạn 1 cần kiểm tra PHP Laragon, dependencies và boot hiện tại, sau đó cấu hình PSR-4 cho App/Config và cài Shield bằng Composer trên bản làm việc có backup. Giữ nguyên cách bố trí `system/` nếu hoạt động; chỉ chuyển sang AppStarter/vendor khi có phương án nâng cấp được duyệt. Không khởi tạo chồng/xóa framework trong Giai đoạn 0.

Đầu ra của Giai đoạn 1 phải có composer.lock và hướng dẫn build artifact. PHP tối thiểu của workspace hiện tại là 8.2; phiên bản thực tế dùng phải tương thích toàn bộ gói đã khóa. Không chọn PHP chỉ theo yêu cầu tối thiểu riêng của Shield.

## 4. Luồng ghi dữ liệu và đồng thời

1. Xác thực session, kiểm tra quyền chức năng và đối tượng trên server.
2. Validate kiểu dữ liệu, ngày hiệu lực, trạng thái chuyển tiếp; nhận request key và version.
3. Bắt đầu transaction; khóa bản ghi gốc theo thứ tự cố định (HS → ghi danh/quyền học → khoản thu theo id → nguồn tiền theo id).
4. Kiểm tra lại quyền/trạng thái/số dư sau khi khóa; ghi dữ liệu và audit cùng transaction.
5. Commit; trả kết quả duy nhất cho request lặp. Nếu lỗi rollback toàn bộ; không để phiếu thu “thành công” khi phân bổ thất bại.
6. PDF/thông báo chạy sau commit; lỗi tạo PDF chỉ báo thử lại, không tạo lại giao dịch tiền.

Unique constraint chống lặp request/kỳ/điểm danh là lớp bảo vệ cuối. Deadlock retry có giới hạn với cùng key; không retry mù thao tác ghi tiền. Version cho form chống ghi đè dữ liệu người khác. Kiểm tra trùng lịch phải khóa nguồn GV/HS và kiểm tra interval lại trong transaction, vì SELECT đơn thuần không ngăn hai request cùng đặt lịch.

## 5. Thư viện và vận hành

- Tabler OSS/Bootstrap 5 và Tabler Icons; DataTables core với giao diện Bootstrap. Không dùng Editor/Plus trả phí.
- FullCalendar Standard cho dayGrid/timeGrid/list; không dùng resource/timeline Premium. ECharts cho biểu đồ, Tom Select cho tìm chọn, SweetAlert2 cho xác nhận, Fetch cho AJAX. Chỉ tải script trên màn hình cần dùng.
- PhpSpreadsheet đọc/ghi xlsx có giới hạn kích thước/dòng và xử lý công thức an toàn; mPDF với font tiếng Việt và mẫu phiếu nội bộ, không render HTML người dùng tùy ý.
- Tại triển khai khóa phiên bản, lưu license đi kèm asset; kiểm tra license/transitive dependency thực tế trước phát hành. Không coi mọi sản phẩm mang tên Tabler/DataTables/FullCalendar đều miễn phí.
- Cron tùy chọn sinh lịch trong 8 tuần tới và kỳ phí theo lô; nếu hosting không có cron, chủ bấm chạy có preview, cùng service và checkpoint. Không làm tác vụ tài chính trong GET hoặc phụ thuộc vào người mở Dashboard.
- Backup hằng ngày là mục tiêu vận hành, phục hồi mục tiêu RPO 24h/RTO 4h cần diễn tập trên hosting chọn. Log kỹ thuật khác audit nghiệp vụ; không ghi mật khẩu/token/nội dung nhạy cảm đầy đủ.

## 6. Phân lớp bảo mật

Shield session dùng cho web, không tự xây hash mật khẩu hoặc token. Tắt đăng ký công khai; login throttle theo tài khoản và IP, thông báo lỗi không tiết lộ tài khoản tồn tại. CSRF cho mọi request thay đổi, cookie Secure/HttpOnly/SameSite phù hợp HTTPS, rotate session sau đăng nhập/reset/quyền đổi. Khóa user phải chấm dứt hoặc từ chối các session đang tồn tại.

Permission chỉ là bước đầu: query phải scope bằng liên kết giám hộ/GV; sửa id trong URL/body, tải PDF, export, autocomplete và file vẫn phải thất bại. Tệp tiến trình gắn HS chỉ phụ huynh HS đó thấy; file bài chung chỉ hiện cho HS đủ quyền tại buổi. JSON nội bộ và ghi chú riêng không đẩy xuống client rồi ẩn bằng CSS.

Upload allowlist JPEG/PNG/PDF theo chức năng, kiểm MIME thực + size + đuôi; avatar decode/re-encode, tên file ngẫu nhiên, cấm PHP/HTML/SVG từ người dùng; kích thước đề xuất 5MB/file, cấu hình theo hosting. Quyền tải được tính theo đối tượng chủ quản, không theo việc biết storage key. Logo là ảnh đã làm sạch, tách khỏi tài liệu học sinh riêng tư.

## 7. Quyết định triển khai Giai đoạn 1

Giữ system/ tại gốc và framework version 4.7.7; Composer root cùng version để đáp ứng dependency Shield mà không cài framework chồng. Cài Shield 1.5.0, tạo lock/autoload. Alias email nội bộ @accounts.invalid bảo đảm identity duy nhất khi người dùng chỉ có username; tắt gửi thư/magic link/đăng ký. Bổ sung user_security.version để thu hồi phiên khi đổi quyền/reset/khóa/xóa. Controller/Service/Filter/Model/View đã phân tách; migration nền và tests chạy MySQL thật. Chi tiết chạy, phiên bản và giới hạn ở README.

GĐ1 dùng DataTables client cho danh sách tài khoản nhỏ, audit phân trang server; chưa cần DataTables server-side cho HS vì chưa có phân hệ HS. Auth_* giữ cơ chế timestamp của Shield, dữ liệu ứng dụng/audit dùng UTC; không dùng thời gian auth cho kỳ phí. Các thư viện lịch/biểu đồ/select nâng cao/Excel/PDF chỉ cài khi triển khai phân hệ tương ứng.

## 8. Nguồn kỹ thuật đã đối chiếu

Đối chiếu ngày 07/12/2026; phiên bản cuối phải xác minh lại khi cài đặt.

- [Shield installation](https://shield.codeigniter.com/latest/getting_started/install/): cài Composer và sử dụng InnoDB khi chạy MySQL.
- [Shield authorization](https://shield.codeigniter.com/latest/quick_start_guide/using_authorization/): group/permission trong AuthGroups; quyền đối tượng là phần ứng dụng phải bổ sung.
- [CodeIgniter deployment](https://codeigniter4.github.io/userguide/installation/deployment.html): cấu trúc deploy shared hosting và public root.
- [Tabler OSS](https://tabler.io/repositories), [Tabler Icons](https://github.com/tabler/tabler-icons): các gói OSS dùng MIT.
- [Be Vietnam Pro](https://fontsource.org/fonts/be-vietnam-pro/about): package Fontsource 5.3.0, giấy phép OFL-1.1; font được tự host để không phụ thuộc CDN.
- [Flatpickr](https://flatpickr.js.org/): bộ chọn ngày/giờ nhẹ, không cần dependency, MIT; đang vendored bản 4.6.13 tại `public/assets/vendor/flatpickr`.
- [FullCalendar license](https://fullcalendar.io/license), [DataTables license](https://datatables.net/license/): phân biệt core/Standard và phần mở rộng thương mại.
