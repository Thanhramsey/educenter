# Tiến độ EduCenter

Cập nhật: 08/12/2026 (Asia/Ho_Chi_Minh).

Sắp xếp sidebar theo nhóm Tổng quan/Đào tạo/Gia đình/Quản trị/Tài khoản, giữ lọc quyền cho từng mục và nhận diện menu đang mở cả ở trang con. Thêm nút thu gọn/mở rộng sidebar (lưu lựa chọn trên trình duyệt) và nút giao diện sáng/tối (lưu lựa chọn, áp dụng cho bảng, modal, điểm danh, bộ chọn ngày và dropdown). Chưa kiểm tra trực tiếp trên trình duyệt.

Danh sách học sinh của chủ trung tâm nay hiển thị ca đang học và tiến độ từng gói (đã dùng/tổng, còn lại) ngay trong bảng. Dữ liệu bổ sung chỉ tải cho 20 hồ sơ của trang hiện tại; học sinh/ca/gói không thuộc trang hiện tại không bị truy vấn thêm. Đã kiểm tra PHP lint; chưa kiểm tra trực tiếp trên trình duyệt.

Làm mới trang hồ sơ học sinh: phần nhận diện có mã và trạng thái, thao tác chỉnh sửa/đăng ký gói/xếp ca, ba chỉ số nhanh; thông tin cá nhân chuyển thành lưới gọn, các phần gói học, điểm danh, ca học và người giám hộ có thứ bậc và điều hướng neo. Tối ưu responsive cho điện thoại. PHP lint ba view đạt; chưa kiểm tra trực tiếp trên trình duyệt.

Đổi font toàn website sang Be Vietnam Pro, tự host các bộ glyph Latin/Latin mở rộng/tiếng Việt và các nét 400–800 để chữ có dấu và chữ số nhất quán. Áp dụng cho trang quản trị và đăng nhập; giấy phép OFL lưu cạnh font. Kiểm tra cú pháp layout/CSS và checksum tài nguyên sau khi tích hợp.

Điều chỉnh giao diện theo yêu cầu: chuẩn hóa nền, thẻ, nút và trường nhập; thiết kế lại điểm danh theo danh sách thẻ học sinh, thao tác trạng thái lớn phù hợp điện thoại, tìm nhanh tên, xem tiến độ có mặt và nút lưu ghim cuối màn hình có hỗ trợ safe area. Kiểm tra PHP lint và JavaScript syntax đạt; chưa kiểm tra trực tiếp trên trình duyệt di động.

Tiếp tục tinh chỉnh giao diện: thêm phân trang có vùng bấm rõ, trạng thái trang, nút trước/sau và số kết quả; trên mobile rút còn điều hướng trước/sau cùng chỉ báo trang. Thêm sắc độ nhấn thống nhất cho điều hướng, tiêu đề, bảng và trạng thái hồ sơ để giảm cảm giác đơn điệu. PHP lint đạt; chưa kiểm tra trực tiếp trên trình duyệt.

Sửa dropdown Tom Select bị khung thẻ/bảng cắt: mọi select tìm kiếm (kể cả select được tạo theo lịch linh động và select tải trong modal) nay gắn menu vào `body` và dùng lớp z-index chung. Đã rà toàn bộ select trong view và hai chỗ khởi tạo Tom Select; PHP/JavaScript lint đạt, chưa kiểm tra trực tiếp trình duyệt.

Điểm danh: chọn ca tự tải danh sách ngay, bỏ bước bấm nút “Xem lớp”; vẫn có nút dự phòng khi tắt JavaScript.

Thanh lọc điểm danh: bỏ nút “Xem ngày” và nút “Hôm nay” riêng. Chọn ngày trong lịch hoặc chọn ca đều tự gửi bộ lọc và tải lại danh sách; giữ nút “Hôm nay” ngay trong lịch để nhảy về ngày hiện tại. Tinh chỉnh phần đầu lịch với tiêu đề tương phản và bỏ viền focus đen.

Sửa ô ngày sau phản hồi: Flatpickr không kế thừa đủ class trên input hiển thị, làm ô ngày thấp và hẹp hơn ô ca; thêm `form-control` rõ ràng và đặt cùng chiều cao 42px cho hai ô lọc.

Tinh gọn vùng lọc sau phản hồi: bỏ trợ giúp phụ và ngày lặp trong nhãn ca, cân lại tỷ lệ rộng giữa ngày/ca; nhãn ca tránh lặp khoảng giờ đã nằm sẵn trong tên ca.

Sửa nền menu Tom Select bị trong suốt do biến theme Bootstrap chưa được khai báo: dropdown và nhóm có nền trắng đặc, viền/đổ bóng rõ, trạng thái hover có màu nhấn.

Đồng nhất toàn bộ chọn ngày/giờ bằng Flatpickr 4.6.13, locale tiếng Việt, ngày hiển thị dd/mm/yyyy nhưng dữ liệu gửi vẫn giữ Y-m-d, giờ giữ H:i. Tắt picker native trên mobile để dùng cùng giao diện; khởi tạo/hủy picker cho cả modal và các dòng lịch được thêm động. Đã rà mọi input date/time ở hồ sơ HS, ca, gói, điểm danh, xếp lịch và form động. Chưa xác nhận trực tiếp trên browser.

Điều chỉnh điểm danh theo tham khảo Tempo: cùng màn hình chọn ngày/ca, danh sách học sinh có nút trạng thái trực tiếp, đánh dấu hàng loạt và lưu chung; lần đầu lưu tự mở buổi, không cần mở buổi ở trang trước. Tự chọn gói khi chỉ có một gói; đổi điểm danh đã lưu cần lý do. Có thể đưa trạng thái đã lưu về “Chưa điểm danh” bằng cập nhật/audit và tính lại số buổi, không xóa vật lý.

Ngày 08/12: thêm cấu hình ngưỡng “Cảnh báo từ buổi” cho mẫu gói và bản chụp gói học sinh; 0 là tắt, khi đã dùng đạt ngưỡng thì hồ sơ hiện cảnh báo. Đã nhập bốn mẫu gói Tempo theo yêu cầu và cấp cho 36 học sinh theo CSV: 11 gói 24 buổi, 20 gói 8 buổi, 2 gói Học 1b/tuần, 3 gói 3 buổi/tuần. Giá/quy tắc được chụp vào từng gói; không nhập giao dịch thu tiền hoặc điểm danh. Giữ mẫu “Piano 24 buổi” có sẵn và 79 ghi danh ca học.

Điều chỉnh UI: gộp Đã xóa tài khoản, Đã xóa hồ sơ và thùng rác gói học vào một trang `/admin/trash`, có bộ lọc Tất cả/Tài khoản/Học sinh/Phụ huynh/Ca học/Gói học. Các nút Khôi phục tại từng danh sách mở đúng bộ lọc; URL cũ vẫn hoạt động. Giữ nguyên endpoint, quyền và kiểm tra nghiệp vụ khôi phục của từng loại dữ liệu.

Điều chỉnh UI ngày 08/12: nút Nhập Excel ở cùng nhóm toolbar với Thêm học sinh và Khôi phục, màu xanh lá và icon tài liệu Excel; giữ quyền owner và đường dẫn import hiện có.

Kiểm tra điều chỉnh toolbar: PHP lint đạt; Chromium xác nhận ba nút cùng hàng desktop, icon SVG/màu xanh, mobile 360px không tràn trang và liên kết import hoạt động. Không chạy lại bộ test nghiệp vụ cho thay đổi giao diện này.

## Trạng thái

Điều chỉnh 0.7.1 theo yêu cầu mới: Xếp ca mặc định Lặp hằng tuần; Chọn từng ngày là lựa chọn riêng. Giữ chế độ đã chọn khi biểu mẫu có lỗi. Thay đổi này thay mặc định lịch ngày của bản 0.7, không chuyển đổi lịch đã lưu.

Kiểm tra 0.7.1: PHP lint/JS syntax đạt; Chromium xác nhận mặc định lặp tuần, đúng khối trường được bật và đổi qua lịch ngày rồi trở lại được. Không chạy lại toàn bộ test nghiệp vụ cho thay đổi mặc định giao diện.

Đã triển khai tới bản 0.7: nền quản trị, HS/gói/ca, tạo ca nhanh, xếp lịch linh động theo ngày, điểm danh trừ buổi và import HS. Các phần tài chính, học bù, portal và kiểm tải lớn vẫn chưa hoàn tất.

## Bản 0.7 — Tạo nhiều ca và lịch HS theo ngày (R18, 08/12/2026)

- Ca học có Tạo nhiều ca: chọn các thứ và nhiều khung giờ, xem trước tổ hợp ca, sửa từng tên gợi ý, dùng chung môn/GV/sĩ số/ngày hoạt động. Tạo một ca cũng tự gợi ý tên khi chưa nhập tay và có nút áp dụng lại. Tối đa 100 ca/lượt, transaction/sequence/kiểm trùng GV, request_key/hash chống tạo trùng khi retry.
- Xếp ca mặc định Chọn từng ngày: mỗi ngày chỉ tải ca mở đúng thứ, giờ và số chỗ; thêm nhiều ngày/nhiều ca linh động. Lặp tuần vẫn là chế độ riêng. Chọn ca trong form tạo HS/đăng ký gói được ghi rõ là lặp tuần; học linh động để trống rồi dùng Xếp ca.
- Đổi/hủy lịch một ngày trước giờ bắt đầu, có lý do/version; lưu bỏ lịch và đặt ca mới cùng transaction. Ca mới lỗi/đầy giữ nguyên chỗ cũ; đã điểm danh/đã bắt đầu không được hủy để né tính buổi. Tái dùng enrollment một ngày và khoảng rỗng khi hủy, giữ toàn bộ lịch sử, không thêm nguồn roster, không thay gói/ledger.
- Migration CreateScheduleBatches đã chạy trên dev, chỉ thêm bảng idempotency; không seed dữ liệu giả vào dev hoặc sửa lịch cũ. Tính sĩ số/roster theo ngày, không tự lặp tuần sau; dùng snapshot giờ buổi đã mở khi kiểm lịch thực tế.
- **78 tests / 300 assertions đạt**, **138 PHP lint đạt**, JS syntax đạt. Test mới bao gồm batch/đặt ngày/đổi lịch/capacity/hết hạn lịch/xóa mềm/quyền/rollback/retry/snapshot. Chromium quick-schedules.cjs đã đạt tạo nhiều ca/tên chỉnh tay/gợi ý tên đơn/lịch linh động/đổi lịch/giữ 24 buổi/không có roster tuần sau/360px; screenshots build/browser-quick-schedules.

Giới hạn: hiện admin xếp theo lựa chọn của HS, chưa có cổng HS tự đặt; một lượt tối đa 30 ngày/100 ca. Chưa kiểm tải lớn hoặc concurrency nhiều tiến trình. Ngày nghỉ hàng loạt/học bù/tài chính vẫn ở các giai đoạn sau; không suy diễn hủy đăng ký thành nghỉ phép hoặc bút toán tiền.

Hồi quy cuối: cả năm script Chromium nền/đào tạo/list-modals/packages/quick-schedules đạt; đã xem ảnh desktop/mobile, giữ số dư gói khi đổi lịch, không tràn trang 360px. Kiểm liên kết/UTF-8/hash vendor đạt, dev login 8088 trả 200. Fixture chỉ ở DB test; test server dừng sau kiểm tra, server dev 8088 tiếp tục phục vụ.

## Bản 0.6.2 — Phân biệt gói và ca (08/12/2026)

Điều chỉnh 08/12 — phân biệt gói và ca: thống nhất tên Gói học / Ca học, bỏ trường “Số buổi dự kiến” khỏi form/hồ sơ ca (giữ dữ liệu cũ trong DB). Gói quản lý giá/tổng buổi/hạn mức; ca quản lý môn/thứ/giờ/GV/sĩ số và khoảng hoạt động. Danh sách HS tách Đăng ký gói và Xếp ca. Modal Xếp ca hỗ trợ thêm nhiều ca độc lập, kiểm ngày/sĩ số/trùng giờ, rollback cả lượt nếu lỗi, gửi lại không tạo ghi danh trùng; không tạo gói hoặc bút toán tiêu hao. Hồ sơ có nút Xếp thêm ca và lịch sử Ngừng ca. Khối phê duyệt cấp gói chỉ xuất hiện khi chọn gói; xếp ca lúc đăng ký gói vẫn là tùy chọn.

Kiểm tra 0.6.2: **67 tests / 253 assertions đạt**, **132 PHP lint đạt**, JS syntax và tài liệu UTF-8/liên kết đạt. Bốn script Chromium nền/đào tạo/modal/gói đạt; thêm ca rồi gửi lại giữ một gói, ba ghi danh và số dư 23/24. Đã xem modal ca mobile và modal xếp ca desktop; không lỗi JS/server hoặc tràn trang 360px. Không chạy tải lớn; DB dev không có fixture, không đổi schema. Test server đã dừng, dev 8088 tiếp tục phục vụ.

**Đã có nền GĐ1, danh mục GĐ2a và lát nghiệp vụ bản 0.6: gói số buổi, lịch ca tuần, đăng ký nhiều ca, điểm danh, import HS Excel. Chưa hoàn tất toàn bộ GĐ2–5; tài chính/thu tiền, học bù và portal đầy đủ chưa có.**

## Bản 0.6 — Gói theo học sinh, ca linh hoạt, điểm danh và Excel

Theo yêu cầu mới của người dùng, ưu tiên luồng trung tâm bán gói 8/12/24 buổi thay vì gói gắn một lớp. Người dùng đã chọn rõ: vượt một hạn mức thì mọi lần vắng từ đó về sau đều trừ, kể cả loại nghỉ còn hạn mức. Lần vắng vượt ngưỡng cũng trừ; không đổi trạng thái vắng thành có mặt.

- Mẫu gói cấu hình giá nguyên VNĐ, tổng buổi và hai hạn mức; thêm/sửa modal, xóa mềm/khôi phục cùng mẫu danh sách hiện có. Đăng ký chụp thông tin vào gói HS dùng chung qua nhiều ca, không đổi theo mẫu về sau. Chủ phải phê duyệt quyền học có lý do; chưa ghi thu tiền hoặc paid.
- Ca/lớp có thứ 2–CN, giờ tự nhập, phiên bản ngày hiệu lực. Tạo HS hoặc Gói & Ca trên danh sách/hồ sơ chọn gói và nhiều ca trong một lượt; kiểm ngày/sĩ số/trùng giờ GV–HS. Không tạo trùng ghi danh đang hiệu lực.
- Lịch theo ngày và mở buổi đúng lịch; unique ca/ngày, snapshot UTC giữ lịch sử dù sửa lịch tuần. Chặn trùng với buổi thực tế đã mở. GV chỉ xem/điểm danh ca được giao, chủ mở/hủy buổi.
- Điểm danh gắn gói nguồn kể cả vắng miễn; sổ tiêu hao/hoàn chỉ thêm. Sửa hồi tố tính lại toàn chuỗi theo ngày học, hủy buổi hoàn và tính lại hạn mức; không âm gói, retry không trừ hai lần, lỗi rollback toàn bộ. Hồ sơ HS có số dư/đã nghỉ/hạn mức và điểm danh gần nhất. Rút lùi trước ngày đã điểm danh bị chặn.
- PhpSpreadsheet 5.12.0: mẫu XLSX, 200 HS/2 MB, ngày Excel hoặc YYYY-MM-DD, giám hộ tùy chọn, mã gói và nhiều mã ca. Xem trước lỗi từng dòng, token gắn actor/hạn 60 phút, xác nhận nguyên lô có kiểm lại nghiệp vụ; không gộp người theo điện thoại, không tính công thức, retry không nhập trùng.
- Migration additive CreateSessionPackages đã chạy dev, giữ dữ liệu/tài khoản hiện có; fixture và kiểm thử chỉ trên educenter_test. Không thay mô hình một trung tâm.

Kiểm thử: **63 tests / 242 assertions đạt** trên MySQL; **130 PHP lint đạt**, Composer platform/validate đạt (cảnh báo root version đã giải thích trong README). Kiểm tra Chromium và ảnh mới tại build/browser-packages: tạo gói/ca bằng modal, đa ca, miễn/vượt ngưỡng chéo loại, sửa buổi cũ, xem trước/nhập/tải mẫu Excel, desktop/360px; ba script nền/đào tạo/modal cũng đã đạt. Kết quả cụ thể và giới hạn tại TEST_PLAN.

Giới hạn hiện tại: lịch danh sách theo ngày, chưa kéo thả FullCalendar; ca nhiều ngày dùng chung giờ, các giờ khác tạo ca riêng. Chủ mở từng buổi, chưa sinh/hủy lịch hàng loạt; chưa học bù/holds/ngày nghỉ trung tâm, hạn dùng gói, tài chính/PDF/import công nợ, deploy hosting hoặc kiểm tải/concurrency bằng nhiều tiến trình.

## Bản 0.5 — Thống nhất danh sách và modal (R17)

Theo yêu cầu người dùng trước bước triển khai tiếp theo, đã chỉnh các danh sách HS/giám hộ/lớp/tài khoản:

- Toolbar Thêm + Khôi phục cạnh nhau; cuối dòng Sửa/Xóa trực tiếp, giữ Xem hồ sơ và tác vụ tài khoản Khác. Khôi phục lọc đúng phân hệ và giữ trang đã xóa khi phục hồi.
- Form thêm/sửa dùng modal chung và partial hiện có; body cuộn, footer Lưu/Đóng cố định, fullscreen mobile; Dashboard/hồ sơ có cùng cách mở modal. Lưu thành công giữ URL/bộ lọc hiện tại; form toàn trang chỉ là fallback.
- Lỗi validation giữ input và modal mở, JSON trả CSRF mới để sửa/lưu tiếp; loading/error rõ, chống submit trùng. Kiểm quyền/version và toàn bộ guard xóa/phụ thuộc giữ nguyên.
- Tài khoản bổ sung sửa tên hiển thị/vai trò ngay modal, giữ username, audit và bảo vệ chủ cuối; các phiên tài khoản bị sửa vẫn được thu hồi theo quy tắc nền.
- Không đổi schema/database; không triển khai thêm lịch/điểm danh/tài chính. Các thay đổi chỉ ở giao diện, response AJAX và thao tác sửa tài khoản.

Kiểm tra hoàn tất: **45 tests / 182 assertions đạt** trên MySQL test; **102 tệp PHP và JavaScript liên quan kiểm tra cú pháp đạt**. Cả ba script Chromium nền/đào tạo/list-modals đạt: cả bốn danh sách tạo/sửa bằng modal, xóa/khôi phục, lọc đúng phân hệ, giữ URL/bộ lọc, lỗi giữ input/CSRF, tài khoản sửa tên/vai trò và bảo vệ chủ cuối. Đã xem ảnh desktop/360px, footer luôn thấy và body cuộn đúng; không lỗi JS/server. Screenshots tại build/browser-modals. Không thay database dev bằng fixture; test server dừng sau kiểm tra.

## Bản 0.4 — Học sinh, gia đình, lớp và ghi danh (GĐ2a)

Phạm vi: bước tiếp theo trong ROADMAP sau khi người dùng xác nhận đã thấy đăng nhập và yêu cầu tiếp tục. Yêu cầu đổi sang nhiều trung tâm trước đó đã được dừng khi chỉ mới đọc code; **không có chuyển đổi nhiều trung tâm**, vẫn mô hình một trung tâm hiện có.

Đã làm:

- Migration additive CreateTrainingDirectory: students, guardians, student_guardians, classes, class_teachers, enrollments, document_sequences; FK InnoDB/unique/index, version và metadata xóa mềm. Giữ nguyên tài khoản/cấu hình đã có, không seed dữ liệu giả vào dev.
- Học sinh: mã tự sinh bằng sequence khóa trong transaction, CRUD/thông tin trường/ngày sinh/trạng thái/ghi chú; tìm tên/mã/điện thoại giám hộ, lọc/phân trang server; hồ sơ thông tin/lớp/giám hộ.
- Giám hộ: CRUD, chuẩn hóa phone, không tự gộp người trùng tên/số điện thoại; nhiều–nhiều HS, liên kết/hủy/relink có audit; liên kết user PH hợp lệ. Thêm HS có thể đồng thời tạo giám hộ, tài khoản PH với mật khẩu tạm, ghi danh lớp; lỗi rollback toàn bộ, gồm mã và user mới.
- Lớp: CRUD mã tự sinh, môn tự nhập, nhóm/cá nhân, không bắt khóa/phòng/ngày kết thúc; giới hạn sĩ số, giáo viên/chủ trực tiếp dạy; thêm/kết thúc phân công theo khoảng ngày và giữ lịch sử.
- Ghi danh nhiều lớp, ngày hiệu lực `[starts_on, ends_on)`, ngày học cuối UI được đổi sang mốc loại trừ ngày sau; chống trùng cùng HS/lớp/khoảng, kiểm sĩ số theo các khoảng giao nhau; rút giữ lịch sử và tái học được sau ngày cuối. Thay ngày bắt đầu/giảm sĩ số không làm sai lịch sử.
- Giáo viên có quyền xem lớp/học sinh đang được giao; query scope trước đọc, không lộ giám hộ/phone/ghi chú nội bộ hoặc lớp khác của HS. Không có quyền thêm/sửa/xóa hoặc tài chính. PH chưa có cổng dữ liệu HS đầy đủ, vẫn bị chặn admin.
- Xóa mềm/khôi phục HS/giám hộ/lớp có lý do/audit/version và thùng rác riêng. Chặn xóa khi ghi danh/liên kết còn hoạt động, không cascade hoặc hard delete, restore giữ mã/id và trạng thái nghiệp vụ.
- Dashboard có số HS đang học, lớp hoạt động và HS mới tháng theo ngày bắt đầu thật; thao tác nhanh thêm HS/tạo lớp. Tom Select 2.4.3 cục bộ cho chọn/tìm hồ sơ, LICENSE/hash đã ghi manifest. Chỉ hiện các menu/chức năng đã hoạt động.

Kiểm tra hoàn tất: **41 tests / 158 assertions đạt trên MySQL test**, gồm 18 tests mới TrainingTest, 18 tests nền và 5 test mẫu; **97 tệp PHP lint đạt**. Script Chromium nền và training đều đạt trên desktop/360px: tạo lớp/HS/giám hộ/login PH, Tom Select, tìm phone, guard xóa khi còn ghi danh, rút/soft delete/restore giữ lịch sử, đổi mật khẩu bắt buộc và PH bị chặn admin; không lỗi JS/server. Đã xem screenshots, nằm tại build/browser-training. Kiểm UTF-8/link tài liệu/hash assets và dev login 200 đạt; test server 8089 dừng sau kiểm tra, server dev 8088 giữ để dùng thử.

Chưa thuộc lần này: lịch/ca/buổi/điểm danh/bù/bảo lưu/chuyển lớp có quyết toán (GĐ2b–3), avatar HS, tài chính/gói R15 (GĐ3), cổng PH/tiến trình (GĐ4), import/export (GĐ5). GĐ2a chỉ ghi danh/rút lớp khi chưa có chứng từ; GĐ3 phải nối preview/quyết toán vào service trước khi vận hành tài chính. Không coi toàn GĐ2 là đã hoàn tất.

## Bản 0.3 — Giai đoạn 1

Người dùng cho phép triển khai ngày 07/12/2026: “Okie , giờ thì triển khai code đi”. Thiết kế 0.2, D01–D08 và bổ sung R15/R16 là phạm vi đã được duyệt; không cần xin lại phê duyệt bước kỹ thuật thường lệ.

Đã làm:

- Xác minh và dùng PHP 8.3.30/MySQL 8.4.3 của Laragon; giữ nguyên system/ của CI 4.7.7. Composer đã cài Shield 1.5.0/settings cùng test runner, tạo lock; không sửa system/.
- Tạo database educenter_dev và educenter_test riêng, user DB có quyền trong hai DB này; secret chỉ trong .env được ignore. Migration chạy trên dev và refresh/rollback trên test.
- Shield username/password, đăng ký và magic link tắt; session CSRF, rate limit IP/tài khoản, ba group, permission ở server, session version thu hồi phiên khi quyền/trạng thái/password đổi. Chủ cuối cùng được bảo vệ.
- Tạo chủ local owner bằng CLI, mật khẩu tạm ngoài public và buộc đổi lần đầu. Không có tài khoản/mật khẩu chung hardcode trong runtime. User test/password giả chỉ ở fixture DB test.
- Tabler/Bootstrap 5, Tabler Icons, DataTables và SweetAlert2 có asset cục bộ/phiên bản/license/hash; layout responsive và thông báo thật. Dashboard có số tài khoản/đã xóa/audit thật, phần đào tạo/tài chính ghi rõ chưa triển khai.
- Cấu hình tên/liên hệ/logo/màu/ngân hàng/lời nhắn phiếu và mặc định ngày hạn/bảo lưu/bù; kiểm version, validate server, logo PNG/JPEG re-encode và lưu ngoài public. Cấu hình cho phân hệ sau chưa phát sinh nghiệp vụ giả.
- Tạo tài khoản, đổi vai trò, khóa/mở, reset mật khẩu, xóa mềm/khôi phục, thùng rác; giữ unique/id/lịch sử, khôi phục vẫn khóa cho tới thao tác mở riêng. Audit có actor/lý do/thời điểm; không log password.
- README, .env.example, .gitignore và bảo vệ web root; production tự bật HTTPS/secure cookie/tắt lỗi DB chi tiết. Giữ các module chưa triển khai ngoài menu thao tác.

Kiểm tra hoàn tất:

| Kiểm tra | Kết quả |
|---|---|
| PHPUnit trên MySQL test, gồm fixture mẫu framework | **23 tests / 105 assertions đạt**; 18 tests mới tại tests/Foundation |
| Browser Chromium | Đăng nhập, đọc các trang, tạo user, SweetAlert2, xóa/khôi phục vẫn khóa, DataTables (kể cả danh sách rỗng), lưu settings, CSRF 403 đạt; không lỗi JS/server |
| Responsive | Chụp/kiểm desktop 1366 và mobile 390; lượt cuối kiểm 360px Dashboard/settings/users/trash/account không tràn trang |
| PHP lint | **84 tệp PHP app/test kiểm tra đạt** |
| Composer | validate đạt, platform requirements đạt, audit không có advisory tại lần chạy; có cảnh báo version root được giải thích trong README |
| HTTP local | Dev login 200; .env qua Apache root bị 403; .env và file bàn giao qua server public bị 404 |

Screenshots hiện tại: build/browser; kết quả PHPUnit: build/logs. Test server 8089 chỉ dùng fixture rồi dừng; dev server 8088 phục vụ dùng thử. Thông tin chạy và nhận mật khẩu tạm tại [README](../README.md).

Giới hạn: chưa deploy hosting, thử tải, PDF/Excel, dữ liệu HS/lớp/lịch/tiền hoặc cổng PH đầy đủ; các ca nghiệp vụ ở TEST_PLAN vẫn là kế hoạch cho GĐ2–5. R15 hạn mức nghỉ/giá gói mới ở thiết kế, sẽ code GĐ3. Xóa mềm GĐ1 áp dụng tài khoản; các đối tượng phát sinh về sau phải theo cùng R16.

## Bổ sung 0.2 đã được yêu cầu

- R15: mẫu khóa học/gói có giá, tổng buổi, hạn mức nghỉ có phép/không phép. Trong hạn mức không trừ, vượt thì trừ buổi; đếm riêng từng loại trong từng gói, giữ trạng thái vắng. Có snapshot và quy tắc sửa điểm danh hồi tố.
- R16: mọi Xóa trên web là xóa mềm có khôi phục; thêm thùng rác/quyền/metadata. Xóa mềm không đảo tiền hoặc bỏ chứng từ khỏi công nợ/đối soát; không xóa vĩnh viễn trên web.
- Đồng bộ quy tắc, schema/ERD, quyền, màn hình, kiến trúc, triển khai và lộ trình; thêm PKG01–08/DEL01–08. Hai bổ sung này đã được người dùng chỉ định, không cần xin lại xác nhận; chưa đồng nghĩa phê duyệt toàn bộ thiết kế hoặc bắt đầu code.
- Kiểm tra tài liệu bản 0.2 đạt: 13 Markdown đọc UTF-8, khối mã/liên kết hợp lệ; bản nguồn giữ nguyên; 116 mã ca kiểm thử không trùng; 41 thực thể ERD khớp 48 bảng ứng dụng đặc tả (cộng Shield). Kiểm số học ví dụ hạn mức, đúng/vượt ngưỡng, ngưỡng 0, hai loại nghỉ độc lập và hai gói riêng đều đạt. Đây là kiểm tra thiết kế, chưa phải test ứng dụng.

## Đã thực hiện

- Đọc toàn bộ yêu cầu, khảo sát cấu trúc workspace và bộ khung CI 4.7.7; kiểm composer.json, Home/Routes, locale/timezone và vị trí migrations/seeds.
- Tạo AGENTS.md và đủ 12 tài liệu yêu cầu; lưu bản nguồn nguyên vẹn ở SOURCE_REQUEST.txt.
- Phân tích phạm vi/luồng chính; thiết kế monolith/shared hosting, schema có PK/FK/unique/index và ERD theo miền.
- Đề xuất chính sách D01–D08; có ví dụ tháng/buổi/gói/khóa, thu thiếu/dư/ứng trước/hoàn, hủy/bù, bảo lưu/chuyển lớp.
- Liệt kê màn hình, ma trận quyền chức năng + scope dữ liệu, lộ trình theo giai đoạn và kế hoạch kiểm thử/triển khai.
- Đối chiếu tài liệu chính thức CI/Shield và phạm vi license Tabler/DataTables/FullCalendar; link tại ARCHITECTURE.md.

## Kiểm tra Giai đoạn 0

Đã chạy kiểm tra tài liệu bằng Python 3.12 trong phiên làm việc, kết quả đạt:

- Đủ 12 tài liệu bắt buộc + AGENTS.md (13 Markdown), đọc được UTF-8, không ký tự thay thế lỗi, code fence đóng đủ, liên kết tệp nội bộ tồn tại.
- SOURCE_REQUEST.txt khớp SHA-256 với tệp đính kèm gốc.
- Bản 0.1 có đủ R01–R14 và D01–D08; 100 mã ca kiểm thử dự kiến không trùng; 39 thực thể ERD có đặc tả schema (46 bảng ứng dụng dự kiến, cộng Shield). Số lượng hiện tại sau bổ sung 0.2 xem mục trên.
- Kiểm tra độc lập số học của ví dụ tháng/buổi/gói/chuyển, đảo toàn dòng phân bổ, giảm/hoàn, thu nhiều kỳ và dùng ứng trước đều khớp; không có chỗ trống đánh dấu cần bổ sung.
- Rà soát điều chỉnh một phần: đặc tả thống nhất cách đảo toàn allocation gốc rồi lập lại phần giữ; bổ sung đóng băng quyền gói khi hoàn/giải phân bổ khiến gói thiếu tiền.

Đây là kiểm tra tính toàn vẹn tài liệu và ví dụ thiết kế, **không phải kiểm thử code nghiệp vụ**. Các ca TEST_PLAN chưa triển khai; chưa chạy PHPUnit, browser, MySQL, migration hoặc thử tải. Mermaid đã kiểm tên thực thể và khối mã, chưa render sơ đồ bằng công cụ riêng.

Giới hạn môi trường khảo sát: không thấy PHP/Composer trên PATH, vendor/composer.lock hay .git tại gốc. Chưa xác minh PHP trong Laragon hoặc kết nối DB. Không cần cài thêm để lập thiết kế; kiểm runtime là việc Giai đoạn 1 khi được duyệt.

## Bước tiếp theo

Giai đoạn 2b: lịch mẫu/ca/buổi/ngày nghỉ và cảnh báo trùng; sau đó GĐ2c điểm danh/sửa/bù. HS/giám hộ/lớp/ghi danh đã có ở GĐ2a. Giữ xóa mềm/khôi phục và kiểm quyền đối tượng; không tự phát sinh tài chính khi chưa hoàn thiện GĐ3. Không cần hỏi lại yêu cầu đã duyệt.
# Bản 0.8 — Thu chi và công nợ (GĐ3 khởi đầu)

Đã thêm các sổ khoản phải thu, phiếu thu học sinh/phân bổ tiền vào khoản phải thu, số dư chưa phân bổ theo phiếu thu, danh sách công nợ và sổ thu chi vận hành tách khỏi học phí. Giao dịch ghi qua transaction, kiểm tra số tiền/phân bổ cùng học sinh và ghi audit. Chủ trung tâm được cấp quyền tài chính; menu có các mục Thu chi & Công nợ, Khoản phải thu, Phiếu thu, Công nợ học sinh và Sổ thu chi khác.

Migration `2026-12-08-000003_CreateFinanceLedgers` đã chạy trên database phát triển. PHP lint các controller/service/routes/migration/views đạt. Chưa chạy tests theo hướng dẫn phiên này, chưa kiểm thử trình duyệt.

Phạm vi chưa hoàn tất: điều chỉnh/huỷ khoản phải thu đã ghi sổ, hoàn tiền và thao tác đảo phân bổ, đảo giao dịch sổ thu chi, báo cáo/lọc theo kỳ, in phiếu, và tự tạo khoản phải thu từ ghi danh gói. Chưa ghi nhận khoản thu/chi nghiệp vụ nào trong database; chỉ cài schema.

# Điều chỉnh giao diện theo yêu cầu — gộp học phí theo học sinh

Menu sidebar tài chính được rút còn một mục “Học phí & Công nợ”. Trang chính hiển thị từng học sinh/gói cùng giá, số buổi đã dùng, tiền đã phân bổ và số còn phải đóng; thao tác thanh toán tự phân bổ theo khoản cũ đến trước. Đăng ký gói có giá từ nay tự tạo khoản phải thu cùng transaction. Sổ thu chi vận hành đặt thành liên kết phụ trong trang.

Migration bổ sung liên kết dòng khoản phải thu với gói của học sinh. Gói đăng ký trước thời điểm có sổ tài chính không tự nhận là chưa thanh toán; hiển thị “Chưa ghi sổ” do lịch sử đóng tiền chưa có.


## Phiếu học phí gửi phụ huynh
Thêm nút Tạo phiếu thu theo học sinh, mở modal xem trước và tùy chọn tiêu đề, gói, các phần thông tin, ghi chú và màu chủ đạo. Lấy dữ liệu gói, điểm danh, số lần vắng, học phí và phiếu thu còn hiệu lực. Xuất PNG/PDF bằng html2canvas 1.4.1 và jsPDF 2.5.2 tự host; PDF nhiều trang A4. Không tạo giao dịch thu tiền khi xuất báo cáo. PHP lint và JS syntax đạt; chưa kiểm tra xuất file trực tiếp trên trình duyệt.

## Thống kê tài chính trung tâm
Thêm tổng quan trên trang Học phí & Công nợ: khoảng ngày (tối đa 2 năm), chọn nhanh tháng này/tháng trước/năm nay, tiền thu còn hiệu lực, tiền hoàn thực tế, thu ròng, công nợ hiện tại và quá hạn, biểu đồ tháng, tiến độ phân bổ và số học sinh đóng đủ/còn nợ/chưa đủ dữ liệu/chưa có gói. Công nợ lấy toàn bộ khoản phải thu đã ghi sổ, gồm khoản lập thủ công; số học sinh đóng đủ chỉ tính em có gói và toàn bộ gói đã có dữ liệu thanh toán. Phiếu hủy/thay thế và bút toán đảo nội bộ không tính là tiền thu/hoàn thực tế. Gói chưa ghi sổ được cảnh báo riêng.
Kiểm tra PHP lint và truy vấn/render view trên DB dev đạt; kiểm tra công thức dư nợ = phải thu - đã phân bổ đạt. Không ghi thay đổi dữ liệu nghiệp vụ khi kiểm tra. Chưa xem trực tiếp biểu đồ trong trình duyệt.
## Nhập lịch sử Tempo — chỉ các lượt matched (08/12/2026)
Theo yêu cầu tiếp tục và chỉ nhập bản ghi khớp: đã nhập 468 lượt của 36 học sinh (402 có mặt, 61 vắng có phép, 5 vắng không phép) từ attendances-export.json vào tempo_attendance_history. Bỏ qua 1.729 lượt thiếu danh mục học sinh/ca. Mapping học sinh bằng tên chuẩn hóa duy nhất; mapping ca bằng môn/thứ/giờ duy nhất trên dữ liệu hiện tại. Giữ source ID, payload, ghi chú và trạng thái gốc; unique source_id và kiểm tra hash chống nhập trùng/thay thế âm thầm. Toàn bộ lô chạy transaction và ghi audit.
Hiển thị trong Hồ sơ học sinh → Lịch sử điểm danh Tempo (chủ trung tâm). Chưa gán lượt cũ vào gói hiện tại. Migration 000005 đã áp dụng. Kiểm tra sau nhập: 468 bản ghi hiện hữu, chạy preview lại không còn bản ghi mới; checksum các sổ điểm danh, gói và tiền trước/sau không đổi. View hồ sơ Tempo render đạt, PHP lint đạt. Kết quả tại writable/tempo-import-preview/import-result.json; backup trước nhập tại pre-import-ledgers.json trong cùng thư mục. Chưa kiểm tra trực tiếp trình duyệt.
## Đưa lịch sử Tempo phù hợp vào tiến độ gói
Theo yêu cầu hiển thị số buổi đã học/còn lại: bỏ nhãn Đã nhập N lượt Tempo ở danh sách và banner hồ sơ. Thêm migration 000006 liên kết lịch sử gốc với attendance_records. Đối chiếu gói theo ngày áp dụng gần nhất, ghi buổi/điểm danh lịch sử, tính package_entries bằng quy tắc hiện có. Transaction theo học sinh; khác điểm danh hiện tại, buổi đã hủy hoặc vượt tổng buổi thì rollback toàn bộ học sinh đó. Không thêm gói hay khoản phải thu. Nguồn ngày/giờ từ Tempo được giữ cho buổi cũ.
Đã liên kết 118 lượt của 27 học sinh; 1 lượt trước ngày bắt đầu gói được giữ trong lịch sử. 9 học sinh vượt gói được giữ nguyên, cần bổ sung thông tin các gói cũ: Khánh Ngân, Thuỳ An, Phong, Oanh(Hà Lan), Hoài Anh Tempo, Thanh Tempo, Khang(Khuê) Tempo, Bảo Ngân Tempo, Thảo. Backup trước thao tác: writable/tempo-import-preview/before-package-link.json; kết quả package-link-result.json. Xác nhận học phí, đăng ký gói và tiền thu không đổi; PHP lint đạt. Ví dụ Tiểu My/Gôn/Vy dùng 2/8 còn 6; Hà/Long dùng 1/8 còn 7 (miễn trừ nghỉ).
## Cảnh báo tiến độ gói trên danh sách học sinh
Cột Gói học · Tiến độ thêm số nghỉ có phép/không phép so với hạn mức của từng đăng ký gói. Bằng hạn mức (đã có nghỉ) báo chạm hạn mức; vượt báo đỏ; buổi hủy không tính. Sắp hết gói lấy warning_from_session (0=tắt), nhãn nhấp nháy nhẹ và thanh tiến độ vàng; hết buổi báo đỏ tĩnh. Tôn trọng prefers-reduced-motion và theme tối. Chỉ truy vấn số nghỉ cho gói của trang hiện tại, tách tổng hợp để không nhân đôi package_entries. PHP lint và 7 kiểm tra ranh giới/render đạt, xác nhận gói 8 buổi hiện có ngưỡng 6. Chưa kiểm tra trực tiếp trình duyệt.
## Danh sách thu học phí: cột rõ, lọc và Excel
Theo phê duyệt: chia thành Học sinh (kèm liên hệ phụ huynh), Gói (ngày áp dụng), Tiến độ (đã dùng/còn, cảnh báo), Học phí, Thu gần nhất của học sinh, Thao tác. Nhiều gói một học sinh hiển thị các dòng cùng nhóm và không bị chia trang. Tìm tên/mã/điện thoại, lọc còn nợ/đóng đủ/chưa dữ liệu/sắp hết gói, sắp xếp tên/nợ giảm dần/còn buổi tăng dần. Dùng chung FinanceDirectoryService cho trang và Excel, export toàn bộ kết quả lọc với số tiền dạng số và text tường minh chống công thức từ tên/điện thoại. Vẫn 10 học sinh/trang, modal thao tác, giữ bộ lọc qua phân trang.
Kiểm tra PHP lint, grouping/lọc/tìm mã/sắp xếp trên dữ liệu dev đạt; xuất XLSX rồi đọc lại xác nhận đúng học sinh và số dòng gói đạt. Không thay dữ liệu nghiệp vụ. Chưa xem trực tiếp trình duyệt.
## Giao diện sáng và Tổng quan vận hành
Giao diện sáng dùng nền xanh xám rõ, sidebar/topbar phủ màu nhẹ, viền và nền tiêu đề bảng đậm hơn; bảng dữ liệu xen kẽ rõ. Chỉ đổi theme sáng, mẫu phiếu xuất độc lập vẫn giữ màu do người dùng chọn.
Thiết kế lại Tổng quan: banner ngày hiện tại, liên kết điểm danh, bốn KPI học sinh/ca hôm nay/thu học phí tháng/công nợ, thao tác nhanh, ca hôm nay kèm số chưa điểm danh, việc cần chú ý, gói sắp hết/hết, top công nợ, biểu đồ thu 6 tháng và vi phạm nghỉ. Không hiển thị raw audit/log trên Tổng quan. Dữ liệu lấy từ ScheduleService, FinanceService, FinanceDirectoryService; bỏ phiếu hủy/thay thế trong thu tiền, tách gói chưa có dữ liệu thanh toán khỏi công nợ. Lượt điểm danh đối chiếu roster đúng ngày và ca; buổi hủy không tính.
PHP lint đạt; kiểm tra truy vấn với dữ liệu dev, 6 tháng biểu đồ và bất biến số điểm danh/roster đạt; render toàn trang có xác thực trong ngữ cảnh HTTP giả lập đạt. Chưa kiểm tra trực quan trong trình duyệt.
## Dự tính học phí theo học sinh hiện tại
Thêm thẻ nổi bật trong tab Thống kê: tổng giá gói gần nhất đã áp dụng của mỗi học sinh active/chưa xóa, chỉ tính một gói mỗi em (ưu tiên ngày áp dụng rồi ID), không nhân các chu kỳ cũ, không tính gói tương lai. Hiển thị số học sinh đã tính/chưa có gói. Ghi rõ là giá trị một chu kỳ mỗi em, gồm cả đã thanh toán, độc lập khoảng ngày thu và không phải doanh thu tháng hoặc công nợ. Truy vấn dev hiện tại: 43.700.000 đ/36 học sinh; đối chiếu bằng phép cộng độc lập trên danh sách đăng ký đạt, render view và PHP lint đạt.
## Học phí Tempo — đã đối soát và nhập
Đã tải CSV từ tab Ghi Học Phí qua trình duyệt và nhập chu kỳ hiện tại của 36 học sinh. Tổng phải thu theo các gói 43.700.000 đ; đã đóng 20.500.000 đ; còn thiếu 23.200.000 đ; 11 học sinh đóng đủ. Tạo 35 khoản phải thu còn thiếu, dùng lại khoản gói An Nhiên có sẵn; tạo 11 phiếu tổng hợp theo Ngày Đóng, hình thức Khác vì nguồn không cung cấp hình thức/từng lần nộp. Lưu payload và số chu kỳ nguồn, không thay đổi gói hoặc số buổi. Migration 000007 và TempoFeeImportService chống lặp theo học sinh/chu kỳ/hash; nhập lại thêm 0 chứng từ. Đã backup trước thao tác, lưu nguồn/preview/kết quả trong writable/tempo-fee-import. Khoản phải thu thủ công 2.400.000 đ của An Nhiên không có trong Tempo được giữ riêng; tổng nợ toàn sổ khác tổng nợ theo gói vì khoản này. PHP lint, đối soát từng gói/tổng và idempotency đạt.

## Học tiếp, điều chỉnh phí, bảo lưu, học bù, chuyển gói và ngày nghỉ — 10/12/2026

Đã triển khai theo yêu cầu người dùng. Nút **Quản lý gói** trong bảng Học phí & Công nợ và **Quản lý gói & học phí** trong hồ sơ học sinh mở modal chung: học tiếp khóa mới; điều chỉnh tổng phí/hạn đóng; dùng tiền dư; hoàn tiền thực tế; bảo lưu/trở lại học; xếp/hủy học bù; chuyển gói. Mọi thay đổi đi qua bước xem trước, xác nhận lại số liệu, chống lặp request, transaction khóa dùng chung và audit có lý do. Chỉ chủ trung tâm thao tác.

Nhóm Đào tạo có **Ngày nghỉ**: toàn trung tâm hoặc một ca, thêm/sửa/xóa mềm/khôi phục bằng modal. Đồng bộ vào chọn ca, mở ca, đặt lịch một ngày, xếp học bù và lưu điểm danh; không tự mở lại buổi đã hủy khi xóa lịch nghỉ. Bảo lưu không tính vắng, không giảm nợ. Học bù liên kết buổi vắng có phép đã trừ, không ghi danh giả, không trừ lần hai. Học tiếp giữ lịch sử và ca cũ; chuyển gói quy đổi giá trị chưa dùng, tách rõ giảm nợ chưa thu với tiền thực đóng được chuyển. Giá gói snapshot không bị sửa đè khi điều chỉnh.

Bảng học phí, xuất Excel/phiếu phụ huynh dùng tổng phí sau điều chỉnh; tiền dư trừ phần đã hoàn thực tế. Gói đã chuyển không cộng quyền còn lại, không báo cần mua lại trên Tổng quan. Hồ sơ/phiếu hiển thị trạng thái gói và buổi bù. Danh sách học sinh có nhãn Đang bảo lưu. Chính sách chi tiết tại BUSINESS_RULES mục 18.

Migration 2026-12-10-000001 đã áp dụng vào educenter_dev; không thao tác nghiệp vụ lên học sinh thật để thử tính năng. Sửa rollback migration liên kết khoản thu để gỡ FK trước khi xóa cột, giúp kiểm thử refresh được trên MySQL. PHP lint toàn app (165 tệp tại thời điểm chạy) và kiểm tra cú pháp JS đạt. PHPUnit trên educenter_test: **60 test / 228 assertions đạt** (LearningOperations, Packages, FlexibleSchedules, Training); riêng nghiệp vụ mới 7 test / 45 assertions. Smoke đọc trên dev: quản lý gói, 6 biểu mẫu, ngày nghỉ, toàn bộ số dư gói, danh sách học sinh, học phí, điểm danh, Tổng quan, hồ sơ, phiếu xuất và lịch sử thu render thành công. Kết quả PHPUnit: writable/learning-test-results.txt.

Kiểm thử Chrome headless ở cổng 8089 và DB riêng educenter_test đạt: modal lồng luồng quản lý → nhập → xem trước → xác nhận; học tiếp tạo gói mới; giảm phí; bảo lưu/trở lại học; ngày nghỉ xóa mềm/khôi phục; màn hình 1366px và 390px; không lỗi JS/HTTP 500. Ảnh tại build/browser-learning. Chưa thử trực tiếp trên điện thoại vật lý.


## Cổng phụ huynh, nhận xét, nhắc học phí và sao lưu — 10/12/2026

Người dùng yêu cầu phát triển cả bốn phần. Đã thêm cổng phụ huynh tại /portal, chọn con theo liên kết guardian đang hiệu lực, giao diện riêng tối ưu mobile, lịch 14 ngày (loại nghỉ/bảo lưu, gồm học bù), tiến độ gói, điểm danh, nhận xét công bố, các khoản học phí/tiền thu/hoàn/tiền dư, QR và in/lưu PDF qua trình duyệt. Phụ huynh có thể gửi xin nghỉ cho buổi sắp tới; trung tâm phản hồi trong menu Xin nghỉ học. Phản hồi xin nghỉ không tự sửa điểm danh hoặc miễn phí. Thu hồi liên kết guardian chặn đọc lại mọi nội dung của con; không dựa vào lựa chọn con phía client.

Menu Nhận xét học tập cho chủ trung tâm/giáo viên: theo học sinh, ca, ngày hoặc buổi học, nội dung, bài tập, buổi tiếp theo, điểm tùy chọn 0–10, ghi chú nội bộ, Nháp/Công bố, sửa có version/lý do, xóa mềm/khôi phục. Giáo viên giới hạn theo ca được giao; phụ huynh chỉ nhận phần công bố, không có ghi chú nội bộ. Có liên kết nhanh từ hồ sơ học sinh. Hồ sơ giám hộ có nút Cấp tài khoản phụ huynh, mật khẩu tạm hiện một lần và bắt buộc đổi khi đăng nhập, giữ luồng chọn tài khoản đã có khi sửa giám hộ.

Menu Nhắc học phí và nút Nhắc phí ở bảng thu: soạn nội dung từ công nợ hiện tại, có tính đến tiền dư chờ phân bổ, sửa nội dung/hạn đóng, Nháp/Hiện trên cổng PH, sao chép để người dùng tự gửi Zalo, ghi nhận đã gửi ngoài và thống kê đọc trên cổng tách riêng. Không gửi tin tự động theo mặc định D08. Chụp người nhận khi công bố, kiểm liên kết hiện hành khi đọc; đánh dấu đã đọc có CSRF và idempotency theo user/nội dung/version. Ghi đã gửi ngoài không làm mất trạng thái đọc. Khi tiền/nợ đổi trong lúc soạn phải mở lại biểu mẫu. Lời nhắc không tự ghi tiền hoặc đổi nợ.

Menu Sao lưu & Khôi phục: database InnoDB + toàn bộ tệp trong danh mục files, tệp .ecbackup mã hóa AES-256-GCM bằng mật khẩu do chủ giữ (PBKDF2-SHA256, salt/IV ngẫu nhiên), lưu ngoài public và tải qua kiểm quyền. Danh sách phân trang, xóa mềm/khôi phục bản sao. Phục hồi bằng tải tệp → giải mã/kiểm schema/hash/tệp/cột → xem trước số dòng hiện tại/sau → nhập lại mật khẩu tệp, mật khẩu tài khoản và KHOI PHUC. Kiểm dữ liệu đã đổi sau preview, tự tạo bản sao hiện tại trước phục hồi, thay dữ liệu trong transaction bằng DELETE/INSERT (không TRUNCATE), kiểm FK và cân đối tiền/buổi, luôn bật lại FK. Tệp phục hồi đặt khóa lưu trữ mới, giữ tệp hiện tại; thu hồi phiên đăng nhập/remember tokens sau thành công. Bản sao không chứa mã nguồn/.env; giới hạn web 64 MiB, 500.000 dòng; UI nêu giới hạn upload PHP thực tế. Mật khẩu tệp không lưu trong database/session/log.

Migration 2026-12-10-000002 và 000003 đã áp dụng vào educenter_dev. Mọi lần tạo/khôi phục thử chạy trên educenter_test; không phục hồi hoặc thay số tiền/số buổi của học sinh thật. Các bản sao thử nằm trong writable/backups-testing, tách khỏi bản sao thật. Hướng dẫn: PARENT_COMMUNICATION.md và BACKUP_RESTORE.md.


Nghiệm thu kỹ thuật: PHP lint **192 tệp app** và cú pháp JS đạt. PHPUnit toàn bộ tests/Foundation đạt **92 test / 411 assertions**, kết quả writable/communication-tests.txt. Kiểm thử bổ sung kiểm tra tín dụng chưa phân bổ trong lời nhắc, cấp tài khoản giám hộ, khôi phục có version phiên hiện tại cao hơn bản sao (không trùng lại phiên cũ), rollback khi FK hỏng và luôn bật lại FK. Thử Chrome headless cổng 8089 với database riêng đạt các luồng Nháp/Công bố và ẩn ghi chú nội bộ, gửi nhắc/đọc, xin nghỉ/phản hồi, tải backup mã hóa và khôi phục toàn bộ, yêu cầu đăng nhập lại. Ảnh desktop/mobile tại build/browser-communication; chưa thử trên điện thoại vật lý. Đã cập nhật test điều hướng phụ huynh cũ từ trang giữ chỗ sang redirect /portal. Không thực hiện phục hồi database trung tâm thật.


## Đồng nhất icon menu — 10/12/2026

Rà và gán riêng 18 icon cho 18 mục: ca học dùng lịch/giờ, gói dùng hộp, điểm danh dùng clipboard/check, ngày nghỉ dùng lịch gạch, nhận xét dùng hội thoại/sao, xin nghỉ dùng lịch/dấu hỏi, học phí dùng phiếu, nhắc phí dùng chuông, giám hộ dùng người/trái tim, cổng phụ huynh dùng điện thoại/trái tim, nhật ký dùng lịch sử, sao lưu dùng database/mũi tên, tài khoản cá nhân dùng user-circle. Bổ sung các SVG còn thiếu trong ec_icon; đồng nhất sidebar 22px và nét 1.8, dùng currentColor để theo theme/trạng thái. Kiểm tra đủ 18/18 mục, không key trùng/không SVG rỗng, XML SVG hợp lệ; PHP lint hai tệp sửa đạt. Xem trực quan gallery build/menu-icons-preview.png đạt. Không chạy lại bộ test nghiệp vụ vì thay đổi chỉ mapping/SVG/CSS.

Cập nhật favicon dùng dấu E nền xanh đồng bộ logo EduCenter; áp dụng ở layout quản trị, đăng nhập, hỗ trợ SVG/ICO và biểu tượng iOS.

Cập nhật favicon động theo logo trung tâm: trang quản trị và đăng nhập dùng ảnh logo đã cấu hình, gắn phiên bản theo ID tệp để tự làm mới khi đổi logo; nếu chưa có logo thì dùng biểu tượng EduCenter. Endpoint logo cho phép cache revalidate để trình duyệt nhận ảnh mới.

Ẩn và gỡ phần riêng 'Lịch sử điểm danh Tempo' khỏi hồ sơ học sinh; dữ liệu điểm danh đã nhập vẫn giữ trong lịch sử điểm danh chung.

Rút gọn thêm phụ huynh ngay trong hồ sơ học sinh bằng modal: tạo hồ sơ + cấp tài khoản + liên kết trong một transaction; mặc định tên đăng nhập ph.sốđiệnthoại, mật khẩu tạm hiện một lần. Có thể chọn hồ sơ đã có để liên kết anh chị em và dùng chung tài khoản. Chặn tạo trùng số điện thoại, rollback cả tài khoản/hồ sơ khi liên kết lỗi. Kiểm tra riêng trên educenter_test và PHP lint; chưa kiểm tra trực tiếp trình duyệt.

Menu tài khoản trên thanh đầu trang được làm theo mẫu: nhận diện avatar/tên, thông tin tài khoản, giao diện sáng tối, đổi mật khẩu và đăng xuất; các thao tác thông tin/mật khẩu mở modal, dùng chung cho cả phụ huynh. PHP lint đạt; chưa chạy browser.

Kiểm tra bàn giao: PHPUnit 98/427 đạt trên educenter_test; 194 PHP lint và cú pháp JS record-modal.js đạt. Chưa kiểm thử browser trực tiếp.

Phiếu báo cáo học phí có chế độ Theo tháng: chọn tháng, lọc chi tiết buổi và ngày nhận tiền, tổng buổi tính phí theo charged và tính tiền giá gói hiện áp dụng / tổng buổi × buổi tính trong tháng. Làm tròn một lần bằng số nguyên đến đồng; buổi bù miễn trừ không cộng thêm. Không tự tạo khoản phải thu; phiếu ghi rõ tiền tháng chưa khấu trừ tiền nộp vì phân bổ hiện theo gói. Xuất PNG/PDF giữ kỳ tháng. Unit test 1/4 assertions và lint PHP/JS đạt; chưa kiểm browser trực tiếp.

Tinh gọn cột thao tác học phí: giữ Thu tiền trực tiếp, gom Tạo phiếu thu/Lịch sử thu/Nhắc phí/Quản lý gói vào nút ba chấm có icon; thu hẹp cột còn 160px, dropdown dùng fixed positioning để tránh bị khung bảng cắt. PHP lint đạt; chưa kiểm browser trực tiếp.

Gộp luồng thu tiền/xuất phiếu: nút Lưu & tạo phiếu ở modal thu tiền lưu giao dịch rồi tải báo cáo mới trong cùng modal, chọn sẵn gói vừa thu. Có lựa chọn Chỉ lưu khoản thu. Đóng phiếu tải lại bảng; lỗi tải báo cáo sau lưu không hiện lại form thu để tránh ghi lặp. Kiểm thử controller trên educenter_test đạt 1 test/7 assertions: tiền đã ghi, nợ giảm, URL đúng học sinh/gói và báo cáo có tiền vừa thu. PHP/JS lint đạt; chưa kiểm browser.

Sửa luồng thu theo tháng: form thu tiền chọn Tháng học phí riêng với Ngày nhận, lưu tháng trong receipt_snapshot, truyền đúng tháng/gói/phiếu vừa nhận sang báo cáo và chọn sẵn Theo tháng. Báo cáo hiện tiền vừa nhận, không nhầm với giá cả gói; lịch sử thu lọc theo tháng học phí đã lưu (khoản cũ fallback ngày nhận). Kiểm tra controller 1 test/11 assertions đạt, JS syntax đạt; chưa kiểm browser.

Bổ sung lựa chọn Theo tháng/Cả khóa ngay modal thu tiền. Cả khóa bỏ yêu cầu tháng và mở báo cáo toàn gói, không lưu tháng còn sót trên biểu mẫu. Kiểm thử thêm cả khóa thanh toán hết phần còn nợ và snapshot không có tháng.

Tinh chỉnh modal thu tiền: chọn Cả khóa tự điền giá gói, chuyển về tháng khôi phục số tiền đang nhập trước đó; Chỉ lưu khoản thu chuyển sang xanh ngọc. Tích hợp monthSelect chính thức Flatpickr 4.6.13 tự host, chọn 12 tháng theo năm, dùng chung cho tháng thu tiền và tháng xuất phiếu; có theme sáng/tối và dọn picker khi đóng modal. PHP/JS syntax đạt; chưa kiểm browser.

Sắp xếp lại tùy chỉnh phiếu: nhóm Phạm vi học phí (gói/cách tính/tháng) trên cùng; Nội dung hiển thị (tiêu đề, checkbox lưới hai cột, nội dung bổ sung) bên trái; Trình bày (hai màu theo hàng, mô tả ngắn) bên phải. Mobile chuyển một cột, nhãn gắn input để dễ thao tác. Giữ các data attribute xử lý xuất phiếu; PHP lint đạt, chưa kiểm browser.

## Chuông thông báo — 11/12/2026
Thêm chuông cạnh menu tài khoản, badge tổng mục cần chú ý (không gọi là số chưa đọc). Nhóm học sinh gần/hết buổi tính riêng từng học sinh theo ngưỡng cảnh báo gói đang active đã bắt đầu; đơn xin nghỉ chờ xử lý theo lớp được giao; phiếu thu còn hiệu lực được ghi nhận 7 ngày qua, chỉ tài khoản có finance.view xem toàn trung tâm. Mỗi nhóm hiển thị 5 chi tiết và tổng số; cập nhật khi mở chuông/mỗi phút khi tab đang hiển thị. Phụ huynh chỉ thấy con được liên kết hiện tại, phản hồi đơn nghỉ và phiếu thu của con. Dữ liệu read-only, không thêm migration. Kiểm tra educenter_test: 2 tests/14 assertions đạt về ngưỡng cảnh báo, trạng thái gói, phân quyền giáo viên/phụ huynh, thu hồi liên kết và endpoint JSON. PHP/JS lint đạt; chưa kiểm browser trực tiếp. Thông báo thanh toán dựa trên phiếu đã ghi nhận, chưa có kết nối ngân hàng tự động.

Chuông thông báo: thêm Trước/Tiếp cho từng nhóm, 5 mục/trang, chỉ báo khoảng mục và tổng số. Trang từng nhóm độc lập và giữ khi tự cập nhật, số trang bị chặn theo tổng hiện tại. Scope quyền giữ ở mọi truy vấn trang. Kiểm thử testNotificationPaginationReachesRemainingItemsAndKeepsScope đạt 1 test/8 assertions; PHP/JS lint đạt. Chưa kiểm browser.
