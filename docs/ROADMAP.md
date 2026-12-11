# Lộ trình triển khai và điểm nghiệm thu

R18 bản 0.7 đã bổ sung theo ưu tiên người dùng: tạo ca hàng loạt/tên gợi ý và xếp HS theo ngày linh động, đổi/hủy lịch nguyên tử. Đây là lịch do admin quản lý, chưa là cổng HS tự đặt hoặc chức năng học bù. Không đổi phạm vi các phần ngày nghỉ hàng loạt/tiền/portal còn lại.

Ưu tiên mới đã được người dùng yêu cầu ở bản 0.6: hoàn thành lát gói số buổi → lịch ca tự chọn → đăng ký nhiều ca → điểm danh trừ/hoàn → import HS Excel trước các phân hệ tài chính. Đã triển khai các phần này, xem PROGRESS.md; không coi là hoàn tất toàn GĐ2/GĐ3/GĐ5. Tiếp theo vẫn cần ngày nghỉ hàng loạt, học bù và bảo lưu có quyết toán; sổ phải thu/thu tiền/phân bổ/PDF thuộc GĐ3, import công nợ và báo cáo rộng thuộc GĐ5. Gói hiện kích hoạt bằng ngoại lệ chủ duyệt quyền học, không tự phát sinh paid.

Thiết kế 0.2 đã duyệt. GĐ1 và GĐ2a (HS/giám hộ/lớp/ghi danh) đã triển khai local; tiếp theo GĐ2b lịch/buổi, GĐ2c điểm danh/bù và GĐ3–5. Kết quả tại PROGRESS.md. Yêu cầu nhiều trung tâm đã dừng trước thay đổi; mô hình hiện tại vẫn một trung tâm.

## 1. Phương án thực hiện

Triển khai theo lát nghiệp vụ dùng được: login/cấu hình → HS/lớp/lịch/điểm danh → tiền → phụ huynh/tiến trình → báo cáo/import. Trong từng giai đoạn làm đủ validation, quyền, migration, seed giả, kiểm thử và hướng dẫn; không dồn bảo mật/tài chính tới cuối.

| GĐ | Đầu vào/phụ thuộc | Công việc và đầu ra | Điều kiện hoàn thành |
|---|---|---|---|
| 0 | Yêu cầu người dùng + workspace | AGENTS và 12 tài liệu, schema/ERD, quy tắc D01–D08, quyền/màn hình/test/deploy | Kiểm tra tài liệu nhất quán; người dùng phê duyệt trước GĐ1 |
| 1 | Thiết kế được duyệt | Kiểm runtime/Composer/framework; lock dependency; Shield/login/3 role; Tabler layout; cấu hình trung tâm; audit nền; Dashboard cấu trúc thật | Auth/CSRF/throttle/quyền và cấu hình pass; các phần chưa có dữ liệu hiển thị đúng trạng thái chưa sẵn sàng; không seed giả như dữ liệu vận hành |
| 2 | GĐ1 ổn định | HS/giám hộ/lớp/GV/ghi danh/holds; lịch mẫu và buổi; điểm danh/revisions; unit/quyền bù, dashboard đào tạo | R03–R07 đào tạo pass; không trùng lịch không kiểm soát/điểm danh; sửa mẫu không mất lịch sử; kiểm quyền GV |
| 3 | GĐ2 + D01–D07 đã chốt | Cài mPDF; policies/snapshot, bốn cách phí, kỳ, khoản thu, allocation, tiền/ứng trước/hoàn, gói, quyết toán chuyển/bảo lưu, QR, nhắc Zalo, báo cáo tiền và dashboard | Toàn bộ test tài chính/concurrency/đối soát pass; in/PDF đúng; QR không tự đánh dấu paid; không mất tiền khi retry |
| 4 | GĐ2–3 | Bài/feedback/criteria/file, portal PH mobile, thông báo/đọc, xin nghỉ, account PH, dashboard học tập | Test PH con A/B và GV lớp A/B không lộ dữ liệu; publish/draft/file đúng; mobile thao tác được |
| 5 | GĐ1–4 | PhpSpreadsheet/import ban đầu/export, báo cáo đủ loại/bộ lọc, tùy chọn thu chi nếu duyệt; kiểm thử toàn luồng/bảo mật/tải/UI; backup/restore; hướng dẫn sử dụng và hosting | Tất cả R01–R13 có bằng chứng nghiệm thu; R14 theo phạm vi; dry run upgrade/restore pass; không nút giả; chủ chạy kịch bản UAT |

Trong GĐ2, chuyển/bảo lưu chỉ ghi trạng thái đào tạo khi chưa có chứng từ; khi có tài chính ở GĐ3 phải qua service quyết toán hoàn chỉnh. Không phát hành GĐ2 cho dữ liệu thu tiền thật rồi hứa xử lý tài chính sau.

## 2. Gói công việc nhỏ và thứ tự ưu tiên

- GĐ1a: xác nhận runtime/hosting, chiến lược dependency hiện có, Git/backup, CI boot và test runner. GĐ1b: Shield + permission/filter + cấu hình + layout. GĐ1c: Dashboard nối dữ liệu hiện có và ghi nhận giới hạn.
- GĐ2a: HS–giám hộ–lớp–ghi danh. GĐ2b: lịch mẫu/buổi/ngày nghỉ/cảnh báo. GĐ2c: roster/điểm danh/sửa/bù, quyền và dashboard.
- GĐ3a: schema tài chính + công thức tháng/buổi/gói/khóa và test unit. GĐ3b: transaction/khóa/idempotency/phân bổ/hoàn và test tích hợp. GĐ3c: quyết toán/bảo lưu/chuyển, phiếu/QR/report và UAT bằng số cụ thể.
- GĐ4a: nội dung và file riêng tư. GĐ4b: portal/xin nghỉ/thông báo, thử trên điện thoại.
- GĐ5a: import preview và báo cáo. GĐ5b: hardening, thử tải, diễn tập hosting/restore và hướng dẫn.

Không cam kết lịch ngày cố định khi chưa biết runtime, hosting, dữ liệu đầu vào và thay đổi D01–D08. Mỗi gói có thể review riêng; dự toán công sức sau khi chốt thiết kế và chạy khảo sát GĐ1a.

## 3. Kiểm soát thay đổi

R17 đã áp dụng trước GĐ2b theo yêu cầu mới: các danh sách dùng Thêm/Sửa modal, Sửa/Xóa trực tiếp cuối dòng và Khôi phục cạnh Thêm. Giữ quy ước này cho mọi module tiếp theo; không quay lại luồng thêm/sửa chuyển trang làm mặc định. Kết quả và ảnh UI tại PROGRESS.md.

Bổ sung người dùng ngày 07/12/2026 đã đưa vào phạm vi: R15 mẫu gói có giá/tổng buổi/hạn mức nghỉ riêng (GĐ3), R16 mọi thao tác Xóa trên web là xóa mềm có khôi phục (từ GĐ1, theo từng module). Nghiệm thu thêm PKG01–PKG08 và DEL01–DEL08 ở TEST_PLAN. Hai yêu cầu và phương án tổng thể đã được cho triển khai; GĐ1 đã có xóa mềm/khôi phục tài khoản.

Thay chính sách ghi mã quyết định, giá trị cũ/mới, ngày hiệu lực và tác động schema/test; cập nhật BUSINESS_RULES, DATABASE, TEST_PLAN cùng lần. Không sửa lại snapshot lịch sử. Tính năng ngoài phiên bản đầu đưa vào mục để sau, không tự cài.

Đầu mỗi giai đoạn đọc PROGRESS; cuối giai đoạn cập nhật việc hoàn tất/chưa làm, lệnh kiểm tra và kết quả, rủi ro còn lại, phạm vi tiếp theo. Được phép sửa lỗi cần thiết trong phạm vi đã duyệt, không hỏi xác nhận lặp lại cho bước kỹ thuật thông thường.

## 4. Rủi ro cần giải quyết đúng thời điểm

| Rủi ro | Cách xử lý / thời điểm |
|---|---|
| Bộ khung là framework distribution, chưa lock/vendor | Khảo sát boot và Composer GĐ1a, không init chồng project |
| Hosting thiếu PHP/ext/cron/đổi document root | Kiểm DEPLOYMENT trước cài; artifact build cục bộ, thao tác sinh lô tay thay cron |
| Chính sách phí chưa được chốt | D01–D08 duyệt trước code; ví dụ UAT thành test hồi quy |
| Sửa điểm danh ảnh hưởng tiền/gói | Dùng preview + bút toán, test đồng thời GĐ3 |
| Phụ huynh/GV xem chéo dữ liệu | Policy dùng chung cho list/detail/file/export, test âm mọi phase |
| Import dữ liệu cũ nợ/ứng trước sai | Preview + đối soát chủ xác nhận; nhập số dư mở đầu có chứng từ, không sửa balance |
| Dữ liệu tài chính thực bị mất khi nâng cấp | Backup DB+file, maintenance, migration dry run và restore |

## 5. Điểm phê duyệt hiện tại

Người dùng đã cho triển khai sau khi đọc thiết kế và bổ sung R15/R16: “Okie , giờ thì triển khai code đi”. D01–D08 là các mặc định đã chấp thuận, có thể cấu hình theo thiết kế. Không xin lại phê duyệt tổng thể hoặc bước kỹ thuật trong phạm vi này. GĐ1 đã hoàn tất kiểm tra cục bộ, chưa phải hoàn thành toàn sản phẩm hoặc nghiệm thu shared hosting.
