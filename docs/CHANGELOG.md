# Nhật ký thay đổi EduCenter

## Chưa phát hành — Icon menu

- Gán 18 icon riêng đúng chức năng; bổ sung icon thiếu và thay các icon bị dùng trùng.
- Đồng nhất kích thước/nét vẽ, giữ màu theo giao diện và trạng thái menu.

## Chưa phát hành — Phụ huynh, nhận xét, nhắc phí và sao lưu (10/12/2026)

- Cổng phụ huynh mobile: chọn con, lịch/điểm danh/gói, nhận xét đã công bố, học phí/phiếu/QR và xin nghỉ; quyền truy cập kiểm tra theo liên kết giám hộ hiện hành.
- Nhận xét cá nhân có Nháp/Công bố, bài tập, nội dung tiếp theo, điểm tùy chọn và ghi chú nội bộ; sửa/xóa mềm/khôi phục trong modal, giới hạn giáo viên theo ca.
- Soạn lời nhắc theo nợ và tiền dư hiện tại, công bố lên cổng PH, sao chép gửi Zalo thủ công, ghi đã gửi và theo dõi đã đọc riêng; không tự gửi tin hoặc ghi tiền.
- Cấp tài khoản phụ huynh ngay tại hồ sơ giám hộ, mật khẩu tạm sinh tự động và bắt buộc đổi.
- Sao lưu database/tệp dưới dạng mã hóa, tải về, xóa mềm/khôi phục bản sao. Phục hồi có xem trước, xác thực lại, bản sao an toàn tự động, kiểm dữ liệu và thu hồi phiên bằng phiên bản cao hơn cả trạng thái hiện tại/bản sao.
- Bổ sung kiểm thử quyền phụ huynh/giáo viên, tính riêng tư, lời nhắc và diễn tập khôi phục database/tệp trên môi trường riêng.

## Chưa phát hành — Vòng đời gói, học phí và lịch nghỉ (10/12/2026)

- Thêm học tiếp khóa mới, chuyển gói, điều chỉnh tổng học phí/hạn đóng, dùng tiền dư và hoàn tiền thực tế; giữ lịch sử, tách giảm phí với tiền hoàn.
- Quản lý bảo lưu/trở lại học và học bù có liên kết buổi gốc; không tính vắng trong bảo lưu, không trừ buổi lần hai khi học bù.
- Ngày nghỉ toàn trung tâm/từng ca, xóa mềm và khôi phục; đồng bộ với đặt lịch và điểm danh.
- Modal có bước xem trước/xác nhận, kiểm tra dữ liệu đã đổi và chống gửi lặp. Cập nhật bảng học phí, hồ sơ, phiếu xuất và Tổng quan theo trạng thái gói mới.
- Bổ sung kiểm thử nghiệp vụ và trình duyệt desktop/mobile trên cơ sở dữ liệu riêng.

## Chưa phát hành — Font Be Vietnam Pro

- Đổi font quản trị và đăng nhập sang Be Vietnam Pro; tự host các nét 400–800 cùng glyph Latin/Latin-ext/tiếng Việt, giấy phép OFL kèm theo.

## Chưa phát hành — Sidebar và giao diện sáng/tối

- Gom điều hướng theo nhóm công việc; giữ kiểm tra quyền và nhận diện mục đang mở ở trang con.
- Thêm nút thu gọn/mở rộng menu trái và nút chuyển giao diện sáng/tối; lưu lựa chọn trong trình duyệt và đồng bộ màu thành phần tùy chỉnh.

## Chưa phát hành — Tối ưu giao diện và điểm danh trên điện thoại

- Bảng học sinh của chủ trung tâm hiển thị các ca đang xếp cùng tiến độ từng gói: số buổi đã dùng/tổng và số còn lại.
- Làm mới trang hồ sơ học sinh với nhận diện, trạng thái, thao tác nhanh, chỉ số gọn và các phần thông tin/gói/điểm danh/lịch học có phân cấp rõ; bổ sung điều hướng nhanh và bố cục phù hợp mobile.
- Làm mới màu nền, thẻ, nút và trường nhập để giao diện quản trị nhất quán hơn.
- Chuyển danh sách điểm danh sang thẻ học sinh; nút trạng thái lớn dễ chạm, có tìm kiếm nhanh, tiến độ chuyên cần và thanh lưu ghim có hỗ trợ vùng an toàn điện thoại.
- Gộp hai cụm chọn ngày/ca vào một vùng lọc, rút gọn thao tác điểm danh hàng loạt.
- Làm lại phân trang dùng chung: trang hiện tại, trước/sau, kết quả đang xem; giao diện mobile dùng nút chạm lớn và chỉ báo trang gọn. Thêm màu nhấn cho điều hướng, tiêu đề, bảng và nhãn trạng thái.
- Sửa dropdown Tom Select bị cắt trong card/modal: chuyển menu ra body, đồng bộ z-index; áp dụng cho select thường, modal và danh sách ca tạo động.
- Màn hình điểm danh tự tải danh sách khi chọn ca.
- Chuẩn hóa bộ chọn ngày và giờ trên toàn ứng dụng bằng Flatpickr 4.6.13 + locale tiếng Việt; giữ nguyên định dạng dữ liệu backend, áp dụng cho form tĩnh, modal và lịch thêm động.
- Điểm danh tự tải danh sách khi chọn ngày; bỏ hai nút lọc ngày riêng và làm rõ phần đầu của lịch.
- Đồng bộ lại chiều cao/viền ô chọn ngày với ô chọn ca sau khi Flatpickr thay input hiển thị.
- Tinh gọn nhãn vùng lọc, cân lại độ rộng ngày/ca và tránh lặp giờ trong tên ca ở danh sách chọn.
- Menu Tom Select dùng nền trắng đục, viền và trạng thái hover rõ để không lộ nền nội dung phía dưới.

## 0.7.4 — 08/12/2026 — Điểm danh nhanh trên một màn hình

- Gộp chọn ngày/ca và danh sách học sinh vào màn hình điểm danh; chọn trạng thái trực tiếp, đánh dấu nhanh hàng loạt, lưu chung. Buổi được mở khi lưu lần đầu.
- Tự chọn gói nếu học sinh chỉ có một gói; khi sửa điểm danh đã lưu mới hiện ô lý do bắt buộc.
- Cho phép đưa lượt đã lưu về “Chưa điểm danh”; giữ hàng lịch sử/audit và tính lại số buổi thay vì xóa vật lý.

## 0.7.3 — 08/12/2026 — Ngưỡng cảnh báo gói và nhập dữ liệu Tempo

- Thêm cấu hình “Cảnh báo từ buổi” cho mẫu gói, chụp ngưỡng vào gói của học sinh; hồ sơ học sinh báo khi số buổi dùng chạm ngưỡng. 0 tắt cảnh báo.
- Danh sách gói hiển thị ngưỡng cảnh báo và số học sinh đang dùng.
- Tạo bốn mẫu gói theo ảnh và gán gói theo CSV cho 36 học sinh; giữ nguyên mẫu và ghi danh đã có, không tạo khoản thu hoặc điểm danh.

## 0.7.2 — 08/12/2026 — Gộp danh sách đã xóa

- Gộp menu và trang khôi phục tài khoản, hồ sơ và mẫu gói vào `/admin/trash`, có bộ lọc theo loại dữ liệu.
- Nút Khôi phục từ từng phân hệ mở đúng bộ lọc; giữ endpoint khôi phục, quyền và guard nghiệp vụ cũ. URL `/admin/training-trash` và `admin/packages?trash=1` chuyển sang giao diện chung.

## 0.7.1 — 08/12/2026 — Mặc định lặp tuần

- Theo yêu cầu mới, Xếp ca mặc định Lặp hằng tuần, đưa lựa chọn này lên trước. Chọn từng ngày vẫn có sẵn; lỗi validation giữ chế độ người dùng đã chọn.

## 0.7 — 08/12/2026 — Tạo ca nhanh và chọn lịch linh động

- Tạo nhiều ca theo thứ × khung giờ trong modal, preview và chỉnh tên; gợi ý tên cho form ca đơn. Batch có idempotency/hash, transaction và chặn trùng giờ GV.
- Xếp HS theo từng ngày, nhiều ngày/ca trong một lượt, hiển thị số chỗ; lặp tuần là chế độ riêng, không tự lặp lịch ngày sang tuần sau.
- Đổi/hủy lịch trước giờ bắt đầu có version/lý do và rollback nguyên tử; dùng enrollment một ngày, hủy giữ lịch sử/khoảng rỗng, không chạm quyền gói/tiền. Lịch hết hiệu lực không chặn xóa mềm master.
- Migration additive CreateScheduleBatches; thêm FlexibleSchedulesTest và browser quick-schedules.cjs. 78 tests/300 assertions và 138 PHP lint đạt; Chromium luồng mới/360px đạt, chưa kiểm tải lớn hoặc cổng HS tự đặt.

## 0.6.2 — 08/12/2026 — Phân biệt gói học và ca học

- Thống nhất thuật ngữ, bỏ số buổi dự kiến khỏi màn hình ca nhưng giữ dữ liệu cũ; chú thích rõ gói là quyền buổi/học phí, ca là khung lịch/GV/sĩ số.
- Tách Đăng ký gói / Xếp ca tại HS; modal xếp nhiều ca không yêu cầu mua gói, không tăng/giảm số dư, chống trùng và rollback toàn bộ nếu có ca lỗi.
- Hồ sơ dùng cùng modal Xếp ca, Ngừng ca giữ lịch sử; chỉ hiện phần phê duyệt quyền học khi chọn gói. Cập nhật Dashboard và kiểm thử liên quan.

## 0.6.1 — 08/12/2026 — Nút nhập Excel

- Đưa Nhập Excel vào cùng toolbar Thêm học sinh/Khôi phục, dùng màu xanh lá và icon tài liệu Excel; giữ luồng import và quyền hiện có.

## 0.6 — 07/12/2026 — Gói số buổi, ca và điểm danh

- Gói theo HS dùng chung nhiều ca; snapshot giá/tổng buổi/hạn mức; xác nhận mới thay quy tắc miễn độc lập: vượt một hạn mức thì mọi lần vắng từ đó đều trừ. Mẫu gói có modal/xóa mềm/khôi phục.
- Lịch tuần thứ 2–CN/giờ tự nhập, phiên bản lịch và snapshot buổi, kiểm trùng GV/HS; chọn nhiều ca cùng gói khi tạo HS hoặc đăng ký bổ sung.
- Điểm danh theo roster, sổ trừ/hoàn buổi, sửa hồi tố/hủy buổi tính lại toàn chuỗi; quyền GV theo ca, không âm số dư, idempotency/version/audit/transaction.
- Import XLSX bằng PhpSpreadsheet 5.12.0: tải mẫu, xem trước lỗi, xác nhận nguyên lô, gắn gói và nhiều ca; giới hạn upload/giải nén/dòng, không công thức, chống replay.
- Thêm migration additive, PackagesTest và script browser packages; 63 tests/242 assertions, 130 PHP lint, kiểm Composer và Chromium đạt. Chưa có sổ thu tiền/học bù/import công nợ.

## 0.5 — 07/12/2026 — Giao diện danh sách thống nhất

- R17: Thêm/Sửa bằng modal, Sửa/Xóa trực tiếp cuối mỗi dòng, Khôi phục cạnh Thêm dẫn đúng danh sách soft-deleted.
- Áp dụng HS, giám hộ, lớp, tài khoản; dùng chung modal/partial form/Fetch, giữ input khi lỗi, CSRF/version/quyền, giữ URL/bộ lọc sau thao tác; footer cố định, fullscreen mobile.
- Sửa tài khoản hỗ trợ tên hiển thị/vai trò; giữ username, audit/thu hồi phiên/bảo vệ chủ cuối; khóa/mở/reset ở Khác.
- Bổ sung kiểm tra modal/HTTP và script Chromium list-modals.cjs; không đổi database hoặc phát triển phân hệ mới.
- Kết quả: 45 tests/182 assertions đạt, 102 tệp PHP lint và JS syntax đạt; ba script Chromium đạt, đã xem modal desktop/mobile và footer cố định.

## 0.4 — 07/12/2026 — Giai đoạn 2a

- Thêm HS/giám hộ/lớp/ghi danh và phân công GV; migration additive có FK/unique/index, mã tự sinh bằng khóa sequence, soft delete/restore/version/audit.
- Thêm màn hình danh sách/tìm/lọc/form/hồ sơ, quan hệ giám hộ nhiều–nhiều và tạo login PH cùng HS; ghi danh/rút/tái học, kiểm khoảng ngày/sĩ số; giữ lịch sử và rollback toàn bộ khi lỗi.
- Thêm policy GV theo lớp/ngày phân công, không lộ liên hệ/ghi chú nội bộ hoặc HS lớp khác; PH bị chặn admin.
- Dashboard dùng số liệu HS/lớp thật; Tom Select cục bộ cho chọn/tìm; thùng rác hồ sơ riêng, không hard delete.
- Bổ sung 18 tests TrainingTest và script Chromium training.cjs; toàn suite 41 tests/158 assertions đạt, 97 tệp PHP lint đạt, hai script browser nền/đào tạo đạt. Lịch/điểm danh/tiền vẫn thuộc bước tiếp theo. Mô hình nhiều trung tâm chưa áp dụng sau yêu cầu dừng.

## 0.3 — 07/12/2026 — Giai đoạn 1

- Ghi nhận người dùng phê duyệt thiết kế 0.2 và cho triển khai code; cập nhật AGENTS/tiến độ.
- Cài Shield/settings, Composer lock; giữ framework 4.7.7 hiện có, bổ sung autoload App/Config và test dependencies cần dùng.
- Migration nền trên MySQL: cấu hình/files/staff profiles/user security/audit, metadata xóa mềm user; DB dev/test độc lập.
- Login/logout/đổi mật khẩu bắt buộc, ba role, kiểm quyền, CSRF, throttle, thu hồi phiên, bảo vệ chủ cuối; CLI tạo chủ đầu tiên.
- Cấu hình trung tâm/logo/ngân hàng/mặc định; Tabler layout/Dashboard, quản tài khoản/xóa mềm/khôi phục/thùng rác/audit. Assets cục bộ có license/version/hash, DataTables và SweetAlert2 thật.
- 18 tests mới + 5 test mẫu = 23 tests/105 assertions đạt trên MySQL; Chromium kiểm luồng chính và mobile, PHP lint/platform/audit đạt. Chưa triển khai GĐ2–5 hoặc deploy production.

## 0.2 — 07/12/2026 — Bổ sung theo yêu cầu người dùng

- R15: cấu hình mẫu khóa học/gói với giá/tổng buổi và hạn mức nghỉ có phép, không phép; vượt hạn mức trừ 1 buổi, không đổi điểm danh thành có mặt. Hạn mức riêng mỗi gói, snapshot lúc bán, điều chỉnh hồi tố có preview/audit.
- R16: mọi thao tác Xóa trên web là xóa mềm, có Đã xóa/Khôi phục theo quyền; giữ id/unique/FK/file. Chứng từ đã ghi sổ vẫn tham gia công nợ/đối soát, hủy/hoàn xử lý riêng.
- Thêm package_templates và package_absences, bổ sung trường snapshot hạn mức gói, metadata xóa mềm, ERD/quyền/màn hình và 16 ca kiểm thử dự kiến.
- Chỉ sửa tài liệu/AGENTS; chưa triển khai code, migration hoặc kiểm thử ứng dụng. Yêu cầu bổ sung đã được ghi nhận, thiết kế tổng thể vẫn chờ duyệt.
- Kiểm tra tài liệu/liên kết/ERD, 116 mã ca kiểm thử dự kiến và số học các ví dụ hạn mức đạt; nguồn yêu cầu gốc không thay đổi.

## 0.1 — 07/12/2026 — Giai đoạn 0, dự thảo chờ duyệt

- Thêm AGENTS.md, REQUIREMENTS, ARCHITECTURE, DATABASE, ERD, BUSINESS_RULES, UI_GUIDELINES, PERMISSIONS, ROADMAP, TEST_PLAN, DEPLOYMENT, PROGRESS và CHANGELOG.
- Lưu SOURCE_REQUEST.txt làm nguồn đối chiếu yêu cầu.
- Đề xuất tách nghĩa vụ/tiền/phân bổ và đơn vị học gốc liên kết học bù; mô tả snapshots, bút toán điều chỉnh, gói, bảo lưu/chuyển và đối soát.
- Bổ sung danh sách màn hình, scope chủ/GV/PH, ma trận ca kiểm thử và hướng triển khai shared hosting.
- Không sửa framework/cấu hình ứng dụng, không cài dependency, không chạy migration hoặc tạo database/code nghiệp vụ.
- Chưa có phê duyệt thiết kế; kiểm thử runtime/nghiệp vụ sẽ thực hiện trong giai đoạn triển khai được cấp phép.
- Kiểm tra cấu trúc/UTF-8/liên kết/khối mã, hash nguồn, mã yêu cầu/quyết định/test và tên thực thể ERD đạt; kiểm tra số học các ví dụ đạt. Chi tiết và giới hạn tại PROGRESS.md.
# 0.8.0 — Thu chi và công nợ

- Thêm quyền tài chính cho chủ trung tâm và nhóm menu Thu chi.
- Thêm khoản phải thu, ghi phiếu thu và phân bổ thủ công theo từng khoản; tiền chưa phân bổ vẫn thuộc số dư học sinh.
- Thêm danh sách công nợ và sổ thu chi vận hành tách khỏi học phí.
- Thêm migration các sổ tài chính, số chứng từ, audit và danh mục thu chi mẫu.
- Chưa có hoàn tiền/đảo giao dịch, điều chỉnh khoản phải thu, báo cáo theo kỳ, in phiếu hoặc tự sinh khoản phải thu từ đăng ký gói.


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
- Thay favicon CodeIgniter bằng biểu tượng EduCenter đồng bộ logo trên các trang quản trị và đăng nhập.

- Favicon tự dùng logo của trung tâm và tự cập nhật khi thay logo; giữ biểu tượng EduCenter làm dự phòng.

- Gỡ mục Lịch sử điểm danh Tempo khỏi trang hồ sơ học sinh.

- Thêm phụ huynh và cấp tài khoản ngay từ hồ sơ học sinh bằng một modal, hỗ trợ chọn lại phụ huynh đã có.

- Thiết kế menu tài khoản dạng xổ xuống có icon và mô tả; thông tin tài khoản và đổi mật khẩu mở modal cho cả phụ huynh và nhân viên.

- Thêm chế độ theo tháng ở modal tạo phiếu, tổng buổi được tính và học phí tháng theo đơn giá gói, hỗ trợ xuất PNG/PDF.

- Bỏ hai ghi chú giải thích phép tính và phân bổ tiền khỏi phiếu học phí tháng theo yêu cầu.

- Gom các thao tác phụ ở bảng học phí vào menu ba chấm; giữ Thu tiền là thao tác chính.

- Thêm Lưu & tạo phiếu trong modal thu tiền để mở phiếu xuất ngay sau khi thanh toán, không phải chọn lại học sinh.

- Thu tiền tháng 11 vào tháng 12 vẫn mở phiếu tháng 11; lưu kỳ học phí và hiện đúng khoản vừa nhận.

- Thu tiền hỗ trợ lựa chọn theo tháng hoặc cả khóa, phiếu tự mở đúng phạm vi.

- Tự điền học phí gói khi thu cả khóa, đổi màu nút chỉ lưu và đồng nhất bộ chọn tháng bằng Flatpickr monthSelect.

- Gom phần tùy chỉnh phiếu theo ba nhóm Phạm vi học phí, Nội dung hiển thị và Trình bày, tối ưu bố cục desktop/mobile.

- Thêm chuông thông báo đầu trang: học sinh gần/hết buổi, đơn nghỉ chờ xử lý và học phí đã ghi nhận gần đây; lọc theo quyền, cập nhật mỗi phút, liên kết đến màn hình xử lý.

- Thêm phân trang riêng trong các nhóm thông báo để xem hết mục còn lại ngay tại chuông.
