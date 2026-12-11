# EduCenter — đặc tả yêu cầu Giai đoạn 0

## R18 — Tạo ca nhanh và lịch tự chọn (08/12/2026)

Người dùng yêu cầu tạo nhiều ca, ví dụ thứ 2 07:30–09:00, thứ 2 09:30–11:00, và gợi ý tên để giảm nhập tay. Học sinh chọn giờ linh động theo từng ngày, không bắt buộc cố định mỗi tuần. Bản 0.7 có tạo ca theo tổ hợp thứ × khung giờ, sửa tên ở preview; chọn nhiều ca/ngày cho HS, xem số chỗ, đổi/hủy trước giờ bắt đầu, lịch lặp tuần là tùy chọn riêng. Xếp ca không tạo gói/tiêu hao; điểm danh mới tính buổi. Đây là thao tác admin theo lịch HS chọn, chưa phải cổng HS tự đăng nhập đặt lịch.

Ngày: 07/12/2026 · Thiết kế 0.2 đã được duyệt để triển khai; bản code 0.3 hoàn thành nền tảng GĐ1, xem PROGRESS.md.

## 1. Mục tiêu và hiện trạng

Phần mềm tiếng Việt cho giáo viên/chủ trung tâm nhỏ tại Gia Lai: thay Excel, sổ và trao đổi Zalo bằng quy trình ngắn cho học sinh, lịch học, điểm danh, học phí và phụ huynh. Chủ trung tâm có thể đồng thời đứng lớp; không bắt buộc thêm giáo viên, khóa học, giáo trình hay phòng học.

Nguồn yêu cầu: tệp `Pasted text.txt` người dùng đính kèm; bản sao đầy đủ tại [SOURCE_REQUEST.txt](SOURCE_REQUEST.txt). Mục 11 chỉ yêu cầu phân tích, thiết kế trước khi phê duyệt.

Kiểm tra workspace ngày 07/12/2026:

- Bộ phân phối CodeIgniter 4.7.7 (`system/CodeIgniter.php`), PHP `^8.2` trong composer.json; không phải một ứng dụng EduCenter đã triển khai.
- Chỉ có route `/` → Home → welcome_message; thư mục migrations/seeds chưa có nghiệp vụ.
- Chưa có Shield, PhpSpreadsheet, mPDF trong composer.json; không có vendor, composer.lock hoặc Git metadata trong thư mục gốc tại thời điểm khảo sát.
- Cấu hình App còn `en`/`UTC`, database mặc định đã dùng utf8mb4. Giai đoạn 0 không sửa các cấu hình này.
- PHP và Composer chưa có trên PATH của phiên khảo sát; chưa kiểm tra runtime Laragon, kết nối database hoặc khả năng khởi động ứng dụng.

## 2. Phạm vi theo mã yêu cầu

| Mã | Phân hệ và hành vi phải có | Giai đoạn nghiệm thu |
|---|---|---|
| R01 | Dashboard: HS đang học, lớp hoạt động, HS mới tháng, lịch/số buổi hôm nay, phải thu/đã thu/nợ, HS chưa đóng, tiền thu theo tháng, HS nghỉ nhiều; thêm HS/điểm danh/thu phí nhanh | 1; dữ liệu thật bổ sung 2–5 |
| R02 | Cấu hình tên/logo/địa chỉ/điện thoại/liên hệ/ngân hàng/màu/mẫu phiếu/phí/hạn đóng/tiêu chí/cờ chức năng | 1, 3, 4 |
| R03 | HS: mã tự sinh, thông tin cá nhân, trường/khối tùy chọn, avatar, ngày vào học, giám hộ, nhiều lớp, trạng thái, ghi chú; hồ sơ tab và toàn bộ lịch sử; tìm tên/điện thoại; Excel | 2, 5 |
| R04 | Giám hộ nhiều–nhiều HS, quan hệ trên từng liên kết, tài khoản tùy chọn; tạo cùng HS, khóa/mở, đặt lại mật khẩu | 2, 4 |
| R05 | Lớp cá nhân/nhóm, môn dạng tên tự nhập, giáo viên tùy chọn, ngày bắt đầu/kết thúc tùy chọn, phí mặc định, số buổi dự kiến; thêm/chuyển/rút HS, trạng thái và thống kê | 2, 3 |
| R06 | Ca giờ, lịch tuần lặp, sinh buổi, buổi lẻ, đổi/hủy/bù, ngày nghỉ, lịch ngày/tuần/tháng, cảnh báo trùng GV/HS; bảo toàn buổi đã điểm danh | 2 |
| R07 | Điểm danh mobile: có mặt/muộn/vắng phép/vắng không phép, ghi chú, tất cả có mặt, sửa có lịch sử; tổng hợp chuyên cần, nghỉ và bù | 2, 4 |
| R08 | Phí tháng/buổi/gói/khóa; giá riêng; tạo khoản thu tay/tự động; kỳ phí, thu một phần/nhiều kỳ/trước, giảm, điều chỉnh, hoàn, ứng trước, nợ/quá hạn, gói còn lại, bảo lưu/nghỉ/chuyển; phiếu in/PDF, QR, nhắc Zalo | 3 |
| R09 | Nội dung buổi/tiếp theo/bài tập, nhận xét lớp/cá nhân, điểm tùy chọn, tiêu chí tùy chỉnh, tệp riêng tư, tiến độ khóa, nhận xét tháng, mẫu nhận xét | 4 |
| R10 | Cổng phụ huynh mobile, chọn con, lịch/điểm danh/gói/bài học/bài tập/đánh giá/phí/nợ/phiếu/QR/thông báo/liên hệ; gửi xin nghỉ | 4 |
| R11 | Thông báo toàn trung tâm/lớp/HS, các mẫu nghỉ/đổi/bù/phí/nhận xét, trạng thái đọc, sao chép để gửi Zalo | 4 |
| R12 | Báo cáo HS/lớp/mới/nghỉ/điểm danh/chuyên cần/phí/nợ/tiền thu/buổi GV/tiến trình; lọc ngày/lớp/HS, Excel/PDF | 3, 5 |
| R13 | Shield, tài khoản, ba vai trò, phân quyền, đổi/reset mật khẩu, khóa/mở, audit, cấu hình, import ban đầu, sao lưu/khôi phục | 1–5 |
| R14 | Thu khác/chi/danh mục/chênh lệch tháng, bật theo cấu hình; tổng hợp học phí từ sổ tiền, không chép thêm khoản thu | 5, tùy chọn |

Toàn bộ R01–R13 thuộc phiên bản đầu tiên nhưng triển khai tuần tự. Không coi bản Giai đoạn 1 là sản phẩm hoàn chỉnh. R14 chỉ triển khai khi được bật trong phạm vi phê duyệt.

Ngoài phiên bản đầu: CRM phức tạp, phòng học, đa chi nhánh, kho/tài sản/lương/kế toán chuyên nghiệp/chứng chỉ/thi online, ngân hàng tự đối soát, Zalo OA/SMS trả phí, app native. PWA để sau.

## 3. Vai trò và tác vụ chính

- Chủ: toàn bộ nghiệp vụ, đồng thời có thể điểm danh như giáo viên; không phải tạo tài khoản GV riêng cho chính mình.
- Giáo viên: lịch/lớp được giao, danh sách HS cần thiết, điểm danh, bài học, nhận xét. Không xem tài chính hoặc liên hệ giám hộ ngoài lớp được giao.
- Phụ huynh: chỉ dữ liệu đã công bố của con có liên kết đang hiệu lực; không xem danh sách bạn học, nhật ký nội bộ hoặc số tiền của người khác.
- Chưa đăng nhập: chỉ đăng nhập/quên mật khẩu; không tự đăng ký tài khoản phụ huynh bằng số điện thoại để nhận quyền xem con.

[Ma trận quyền](PERMISSIONS.md) là cơ sở kiểm thử mọi endpoint.

## 4. Luồng nghiệp vụ

```mermaid
flowchart LR
  A[Thêm học sinh và giám hộ] --> B[Ghi danh lớp và chốt chính sách phí]
  B --> C[Lịch tuần hoặc buổi lẻ]
  C --> D[Buổi thực tế và điểm danh]
  D --> E[Nội dung bài và nhận xét]
  B --> F[Kỳ tháng / gói / khóa]
  D --> G[Quyền tính phí buổi]
  F --> H[Xem trước rồi ghi khoản phải thu]
  G --> H
  H --> I[Nhận tiền và phân bổ]
  I --> J[Phiếu thu và công nợ]
  E --> K[Phụ huynh xem dữ liệu đã công bố]
  J --> K
```

Luồng ngoại lệ: xin nghỉ → chủ/GV duyệt → điểm danh thực tế → áp chính sách phí → tạo quyền học bù nếu đủ điều kiện. Bảo lưu/chuyển/nghỉ cần ngày hiệu lực, xem trước ảnh hưởng tài chính và xác nhận của chủ. Chi tiết [BUSINESS_RULES.md](BUSINESS_RULES.md).

## 5. Yêu cầu phi chức năng và tiêu chí chấp nhận

| Mã | Tiêu chí |
|---|---|
| N01 | Một bản ứng dụng/database/trung tâm, InnoDB, shared hosting; không đòi server chạy nền |
| N02 | PHP/CI/Shield tương thích, phiên bản được khóa và kiểm tra ở Giai đoạn 1; không tự đổi công nghệ |
| N03 | Server kiểm tra quyền và dữ liệu mọi request; CSRF, XSS/SQL injection, throttle đăng nhập; file riêng tư; không lộ .env/app/writable |
| N04 | Tiền nguyên VNĐ, transaction/khóa hàng/idempotency; không mất lịch sử; các bất biến đối soát bằng 0 |
| N05 | UTF-8/utf8mb4, vi, Asia/Ho_Chi_Minh; tiền `1.200.000 ₫`, ngày `dd/mm/yyyy` |
| N06 | Ở rộng 360px không cuộn ngang form điểm danh/cổng phụ huynh; trạng thái có chữ, điều khiển bàn phím, loading/empty/error |
| N07 | Mục tiêu thử tải: 1.000 HS, 100 lớp, 50.000 điểm danh, 10 người dùng đồng thời; trang thường p95 ≤2 giây, lưu điểm danh 30 HS ≤3 giây trên hosting thử nghiệm. Đây là ngân sách đo, chưa phải cam kết đã kiểm chứng |
| N08 | Migration có phiên bản, seed giả lập, backup DB+file; diễn tập phục hồi. Không đưa dữ liệu thật vào demo/log |
| N09 | Không nút giả; dữ liệu demo tách rõ; không hiển thị 0 như số liệu thật nếu phân hệ chưa sẵn sàng |
| N10 | Lưu tác giả/thời điểm/lý do thay đổi quan trọng; thống kê dùng cùng định nghĩa với màn hình chi tiết |

## 6. Bổ sung đã được người dùng yêu cầu

Ngày 07/12/2026, người dùng bổ sung hai quy tắc bắt buộc:

- **R15 — Cấu hình khóa học/gói:** mẫu tên, giá, tổng buổi và hai hạn mức nghỉ; gói riêng thuộc HS, dùng chung qua nhiều ca. Theo xác nhận mới nhất: vượt một hạn mức thì lần vắng vượt ngưỡng và mọi lần vắng sau đều trừ buổi, kể cả loại kia còn hạn mức; giữ trạng thái vắng. Chi tiết tại BUSINESS_RULES 7.1; phần quyền buổi triển khai ở bản 0.6, sổ thu tiền vẫn thuộc GĐ3.
- **R16 — Xóa mềm/khôi phục:** mọi chức năng Xóa trên web phải xóa mềm và có Khôi phục theo quyền; không có nút xóa vĩnh viễn. Xóa mềm không thay thế hủy nghiệp vụ, không làm mất công nợ/sổ tiền/điểm danh; chi tiết tại BUSINESS_RULES mục 14. Áp dụng từ GĐ1 đến mọi phân hệ.

Hai bổ sung này đã được yêu cầu rõ ràng, không cần xin lại xác nhận. Các giá trị cụ thể của từng gói được cấu hình khi vận hành; không hardcode giá hoặc hạn mức. Người dùng đã cho triển khai thiết kế tổng thể trong hội thoại tiếp theo ngày 07/12/2026.

## 7. Các mặc định đã được chấp thuận để triển khai

Bổ sung UI **R17** theo yêu cầu người dùng: cuối mỗi dòng danh sách có Sửa/Xóa; Thêm/Sửa dùng modal; Khôi phục nằm cạnh Thêm và mở danh sách đã xóa mềm tương ứng. Giữ nguyên quyền/CSRF/version/guard nghiệp vụ. Đây là thay đổi giao diện được chỉ định, không cần phê duyệt lại để áp dụng. Quy ước chi tiết và phạm vi tại UI_GUIDELINES.md.

Các giá trị dưới đây là mặc định cấu hình của phương án đã được người dùng cho triển khai. Thay đổi sau này phải có ngày hiệu lực và giữ snapshot lịch sử.

| Mã | Đề xuất mặc định | Ảnh hưởng |
|---|---|---|
| D01 | Phí tháng chia theo số buổi lịch chuẩn của tháng; vào/rút giữa tháng tính theo buổi đủ điều kiện; hủy bởi trung tâm được giảm tương ứng | Dễ giải thích, không thu buổi bị hủy; cần xác nhận có dùng mức tháng cố định khác hay không |
| D02 | Tháng/buổi: có mặt/muộn tính phí; vắng phép tính phí và có quyền bù; vắng không phép tính phí, không bù. Riêng gói áp dụng hạn mức R15 đã được người dùng yêu cầu | Mặc định đã chấp thuận trong phương án; hạn mức gói chụp riêng khi bán |
| D03 | Gói chỉ kích hoạt khi thu đủ; chủ có thể cho học trước bằng thao tác rõ ràng có audit; không tự gia hạn/mua gói mới | Ngăn tiêu hao gói chưa bán, hỗ trợ ngoại lệ thực tế |
| D04 | Bảo lưu mặc định tối đa 90 ngày, gói đóng băng hạn theo số ngày được duyệt; không thu tháng mới trong thời gian bảo lưu | Chính sách có thể cấu hình; không hứa tự hoàn tiền |
| D05 | Chuyển lớp không tự chuyển gói/giá; chốt quyền cũ, chủ duyệt quy đổi phần chưa dùng theo tiền, trừ vào nghĩa vụ mới | Không mất lịch sử, tránh coi 1 buổi piano bằng 1 buổi nhóm |
| D06 | Hạn đóng mặc định ngày 05 của tháng; tạo muộn thì hạn tối thiểu ngày phát hành; gói/khóa do chủ chọn; buổi lẻ phát hành cuối tháng | Ngày 29–31 rơi vào ngày cuối tháng; không tự phạt chậm |
| D07 | Xin nghỉ trước giờ học; quyền bù mặc định 30 ngày từ buổi gốc, lịch bù cần duyệt và kiểm tra trùng; có thể gia hạn có lý do | Học bù là quyền riêng, không sửa điểm danh gốc |
| D08 | Không bật thu chi tùy chọn trong đợt đầu; không gửi email/SMS/Zalo tự động; tài khoản phụ huynh dùng username, cấp/reset bằng quy trình thủ công an toàn | Không phụ thuộc dịch vụ trả phí hoặc email của mọi phụ huynh |

## 8. Hồ sơ duyệt và truy vết

Thứ tự đọc: [quy tắc nghiệp vụ](BUSINESS_RULES.md) → [ERD](ERD.md) → [database](DATABASE.md) → [màn hình](UI_GUIDELINES.md) → [quyền](PERMISSIONS.md) → [lộ trình](ROADMAP.md). Kế hoạch kiểm thử tại [TEST_PLAN.md](TEST_PLAN.md), kiểm tra triển khai tại [DEPLOYMENT.md](DEPLOYMENT.md).

Phê duyệt ghi nhận trong hội thoại ngày 07/12/2026: “Okie , giờ thì triển khai code đi”. Triển khai tuần tự, kiểm tra và cập nhật tiến độ theo từng giai đoạn.
