# Danh sách màn hình và nguyên tắc UI

Điều chỉnh 0.7.1: Xếp ca mặc định **Lặp hằng tuần**, hiển thị lựa chọn này trước. **Chọn từng ngày** dùng khi người dùng chủ động chuyển chế độ; lỗi biểu mẫu giữ lựa chọn trước đó. Đây là yêu cầu mới thay mặc định bản 0.7 bên dưới.

Điều chỉnh 0.7.2: menu chỉ còn một mục **Đã xóa**. Trang `/admin/trash` lọc Tất cả, Tài khoản, Học sinh, Phụ huynh/Giám hộ, Ca học và Gói học. Nút Khôi phục từng phân hệ mở đúng bộ lọc; URL thùng rác cũ vẫn tương thích.

Bản 0.7: toolbar Ca học có **Tạo nhiều ca** mở modal. Chọn môn/GV/sĩ số/ngày hoạt động chung → chọn các thứ → thêm các khung giờ → bảng preview từng ca với tên gợi ý có thể sửa. Hai khung giờ ban đầu 07:30–09:00 và 09:30–11:00 là gợi ý nhập, không phải giờ bắt buộc; tối đa 100 ca/lượt. Form tạo một ca cũng có gợi ý tên và nút áp dụng lại sau khi nhập tay.

Modal Xếp ca mặc định **Chọn từng ngày (linh động)**: chọn ngày để tải đúng ca/giờ và số chỗ, chọn nhiều ca, thêm ngày khác nếu cần. Khung **Đổi/Hủy lịch đã đặt** cho chọn lịch cần bỏ, lý do và ca mới rồi lưu một lượt; một ca lỗi giữ nguyên cả lượt. **Lặp hằng tuần** là lựa chọn riêng, không tự chuyển lịch cũ. Hồ sơ ghi “Chỉ ngày này”, “Đã hủy lịch” hoặc khoảng lặp; không hiển thị khoảng ngày kết thúc trước ngày bắt đầu cho bản ghi đã hủy.

Điều chỉnh 0.6.2: menu **Gói học** và **Ca học**, tránh gọi ghép Khóa/Gói hoặc Ca/Lớp. Gói chứa giá, tổng buổi và hạn mức nghỉ; ca không có trường tổng buổi/giá, chỉ có môn, lịch tuần, GV, sĩ số và khoảng hoạt động. Nút **Đăng ký gói** cấp quyền học mới; **Xếp ca** mở modal riêng để thêm nhiều ca, không bắt chọn/mua gói hoặc phê duyệt cấp gói. Hồ sơ HS phân mục Gói học và Ca đã xếp/Lịch sử; dùng Ngừng ca có ngày/lý do. Tạo HS vẫn có thể chọn gói và xếp ca tùy chọn trong cùng lượt, với nhãn tách rõ hai việc; khối duyệt cấp quyền chỉ hiện khi đã chọn gói.

Bản 0.6 thêm menu Khóa/Gói học và Lịch ca & Điểm danh. Gói có Thêm/Khôi phục cạnh nhau, Sửa/Xóa cuối dòng, dùng modal chung. Sửa ca có thứ 2–CN, giờ bắt đầu/kết thúc và ngày áp dụng lịch; các giờ khác nhau tạo ca riêng. Tạo HS hoặc nút Gói & Ca trên danh sách/hồ sơ cho chọn một gói và nhiều ca bằng Tom Select; gói và ca có thể bổ sung sau. Hiển thị giá/số buổi/hạn mức khi chọn; chủ xác nhận cấp quyền học và lý do, không biểu diễn thành phiếu thu.

Hồ sơ HS có số dư, hạn mức/đã nghỉ và 100 điểm danh gần nhất. Lịch theo ngày hiển thị ca dự kiến và buổi đã mở; chủ mở buổi bằng POST, GV chỉ điểm danh buổi của ca được giao. Chọn gói nguồn cho từng HS, gợi ý gói cũ còn buổi; chưa điểm danh không tự thành vắng. Sửa cần lý do; hủy buổi hoàn và tính lại hạn mức. Bảng cuộn trong khung trên mobile; modal có footer cố định.

Nút Nhập Excel tại danh sách HS: tải mẫu → xem trước báo lỗi từng dòng → xác nhận toàn lô. Tệp lỗi phải sửa/tải lại; không bỏ qua dòng lỗi âm thầm. Chưa có import công nợ hoặc tự tạo tài khoản phụ huynh trong luồng Excel.

Đặc tả 0.2 đã duyệt. GĐ1 đã có login/account/Dashboard/settings/users/trash/audit và layout Tabler; kiểm tra Chromium desktop/mobile tại PROGRESS.md. Các màn hình đào tạo/tài chính/PH đầy đủ vẫn là kế hoạch, không phải tính năng đã chạy.

GĐ2a đã có `/admin/students`, `/admin/guardians`, `/admin/classes` với danh sách/tìm/lọc/phân trang, `/new`, `/{id}/edit`, `/{id}` và trang Đã xóa chung `/admin/trash` (URL cũ `/admin/training-trash` vẫn tương thích). Hồ sơ HS chia các mục thông tin/lớp/giám hộ có liên kết cuộn tới phần thật; chưa có tab điểm danh/tiền giả. Tom Select tìm chọn các quan hệ; form giữ input khi lỗi, mutation có CSRF, xóa/rút/hủy liên kết dùng xác nhận SweetAlert2. Dashboard nối dữ liệu HS/lớp; giáo viên thấy menu và tập hồ sơ theo phân công, không thấy thao tác quản lý. Các mục bài học/lịch/điểm danh/học phí/portal vẫn là thiết kế cho bước sau.

## 1. Bố cục và thành phần

### Quy ước danh sách và modal — yêu cầu mới đã áp dụng

- Thanh công cụ phía trên: nút **Thêm** chính và nút **Khôi phục** ngay cạnh; Khôi phục dẫn đến danh sách đã xóa mềm của đúng phân hệ. Trong danh sách đã xóa có Quay lại danh sách và nút Khôi phục từng dòng; không có xóa vĩnh viễn.
- Cột **Thao tác** ở cuối mỗi dòng có **Sửa** và **Xóa** hiển thị trực tiếp, không giấu trong menu. Có thể thêm Xem hồ sơ; các tác vụ tài khoản khóa/mở/reset nằm trong Khác. Người không có quyền chỉ xem hồ sơ được cấp, không hiện nút thay đổi.
- **Thêm/Sửa bằng modal dùng chung**: header có tiêu đề/Đóng; body cuộn, form cũ được tái sử dụng; footer Lưu/Đóng luôn hiện. Desktop tối đa 1080px, mobile toàn màn hình. Không tải layout lồng hoặc thêm modal riêng cho mỗi dòng.
- Fetch GET form fragment có kiểm quyền server; Fetch POST giữ CSRF, validation và version hiện có. Lỗi 422 hiển thị trong modal, giữ input và cập nhật CSRF để sửa/lưu lại; không tự đóng hoặc tự gửi lại. Trong khi lưu khóa nút/đóng modal để tránh thao tác trùng.
- Lưu thành công tải lại **trang đang đứng**, giữ URL/bộ lọc/phân trang của danh sách. Khi mở từ Dashboard/hồ sơ cũng giữ màn hình gốc. Mật khẩu tạm được hiện một lần trên danh sách sau tạo, không đưa vào log.
- Xóa/Khôi phục mở hộp xác nhận có lý do; dùng cùng Service và guard phụ thuộc. Không thay đổi quy tắc xóa mềm, không bỏ qua ghi danh/liên kết còn hoạt động hay bảo vệ chủ cuối cùng.
- Đã áp dụng cho HS, phụ huynh/giám hộ, lớp và tài khoản. URL `/new`/`/{id}/edit` còn là fallback để tái sử dụng form/khả năng truy cập, không phải luồng chính khi bấm nút. Các phân hệ mới bắt buộc theo quy ước này.

Thành phần thực tế: `components/record_modal.php`, các partial `_form`, `record-modal.js`, JSON response chung trong BaseController. Tài liệu Bootstrap về modal scrollable/fullscreen: [Bootstrap modal](https://getbootstrap.com/docs/5.3/components/modal/); triển khai dùng `tabler.Modal` từ bundle Tabler 1.4 đã khóa, không cài Bootstrap lần hai.

CI View + Tabler OSS/Bootstrap 5; nền sáng, khoảng trắng vừa đủ, màu thương hiệu cấu hình. Sidebar nhóm “Đào tạo” (HS/lớp/lịch/điểm danh/tiến trình), “Học phí” (học phí/công nợ), “Quản lý” (báo cáo/thông báo/tài khoản/cài đặt); Tổng quan đứng đầu. Giám hộ truy cập từ hồ sơ HS và mục phụ trong Học sinh để menu chính đúng 12 mục yêu cầu.

Header có tên trung tâm, thông báo, tài khoản; sidebar trên mobile thu thành drawer. Component chung: field/error, money/date, status badge có chữ, bảng/bộ lọc, empty/loading/error, modal xác nhận, pagination. Chỉ dùng icon Tabler, nút có nhãn hoặc accessible name. Không lạm dụng gradient/animation.

DataTables tìm kiếm/lọc/phân trang ở server khi dữ liệu tăng; giữ bộ lọc trên URL. Autocomplete Tom Select trả dữ liệu theo quyền, không tải toàn bộ người dùng/HS xuống client. FullCalendar Standard có ngày/tuần/tháng và list mobile. ECharts có bảng dữ liệu thay thế. SweetAlert2 xác nhận thao tác hủy/hoàn/chuyển; lỗi form hiện ngay tại field, không chỉ toast.

Tiền hiển thị `1.200.000 ₫`, nhập chuỗi chữ số không dấu phân cách khi gửi; ngày `dd/mm/yyyy`, gửi ISO date. Không yêu cầu nhập lại thông tin lớp/người nộp có thể gợi ý hợp lệ. Trạng thái disabled/loading ngăn click lặp ở UI, backend vẫn có idempotency.

## 2. Danh sách màn hình quản trị

Path dưới đây là quy ước dự kiến, không phải route đã có. Mutation chỉ POST/PATCH/DELETE theo thiết kế và CSRF; không ghi dữ liệu bằng GET.

| Mã | Màn hình / path dự kiến | Nội dung và thao tác chính | GĐ |
|---|---|---|---|
| A01 | Đăng nhập `/login` | Username/password, lỗi an toàn, throttle, đổi mật khẩu tạm | 1 |
| A02 | Tài khoản `/account` | Đổi mật khẩu, đăng xuất, phiên làm việc | 1 |
| A03 | Tổng quan `/admin` | KPI có kỳ/thời điểm; lịch hôm nay, nợ, HS nghỉ nhiều, chart tiền thu, thao tác nhanh | 1–5 |
| A04 | HS `/admin/students` | Tìm tên/mã/điện thoại, trạng thái/lớp, phân trang, thêm nhanh, import/export | 2, 5 |
| A05 | Thêm/sửa HS | Form ngắn: tên, ngày vào học, giám hộ, lớp; phần mở rộng trường/ảnh/ghi chú; tùy chọn tạo login PH | 2 |
| A06 | Hồ sơ HS `/admin/students/{id}` | Tabs: chung, lớp, điểm danh, học phí, tiến trình/nhận xét; nút Thu phí vào đúng HS | 2–4 |
| A07 | Giám hộ | Tìm/chọn liên kết nhiều con, quan hệ/ưu tiên, tạo/khóa/reset tài khoản; không tự link bằng phone | 2, 4 |
| A08 | Lớp `/admin/classes` | Danh sách/lọc active/paused/completed, tạo lớp không bắt buộc khóa/phòng | 2 |
| A09 | Chi tiết lớp | Thông tin, roster, giáo viên, lịch mẫu, buổi thực tế, giá/phương thức, số buổi | 2, 3 |
| A10 | Ghi danh/chuyển/bảo lưu/rút | Modal/trang có ngày hiệu lực, ảnh hưởng lịch/phí/gói, preview trước xác nhận | 2, 3 |
| A11 | Lịch `/admin/calendar` | FullCalendar + bộ lọc lớp/GV, ngày/tuần/tháng/list, mở buổi | 2 |
| A12 | Mẫu lịch/ca/ngày nghỉ | Thứ/giờ/hiệu lực, preview buổi bị ảnh hưởng, sinh lô có kết quả | 2 |
| A13 | Chi tiết buổi | GV/giờ/roster, đổi/hủy/thay thế/bù, cảnh báo trùng có thông tin liên quan | 2 |
| A14 | Điểm danh `/admin/attendance/{session}` | Card HS mobile, 4 trạng thái, ghi chú, tất cả có mặt, chưa ghi, lưu/chốt, lịch sử sửa | 2 |
| A15 | Quyền bù/xin nghỉ | Pending/đã duyệt/hết hạn, buổi gốc, chọn buổi bù, lý do và hạn | 2, 4 |
| A16 | Tiến trình `/admin/learning` | Theo lớp/buổi, nội dung đã học/tiếp theo/bài tập/nhận xét, draft/publish | 4 |
| A17 | Nhận xét HS | Nhập sau điểm danh, mẫu nhận xét, tiêu chí/điểm tùy chọn, tệp, nhận xét tháng | 4 |
| A18 | Kỳ/khoản thu `/admin/receivables` | Lọc kỳ/lớp/HS/trạng thái, preview tạo lô, mức riêng/giảm/hạn, không tạo lại kỳ | 3 |
| A19 | Chi tiết khoản thu | Cách tính N/E, dòng phí, D/A/B, điều chỉnh, phân bổ và audit; nút thu | 3 |
| A20 | Thu tiền `/admin/payments/new` | Chọn HS/kỳ, tiền/phương thức/người nộp; dùng ứng trước, preview phân bổ và dư | 3 |
| A21 | Phiếu thu/hoàn | Mã phiếu, bản in/PDF, lịch sử phân bổ/hoàn/đảo; xóa mềm chỉ ẩn danh sách làm việc, không thay sổ tiền | 3 |
| A22 | Công nợ `/admin/debts` | Nợ/quá hạn theo thời điểm, lọc kỳ/lớp/HS, xem chi tiết, sao chép nhắc phí/QR | 3 |
| A23 | Gói HS | Đã mua/đã dùng/còn/hết hạn/đóng băng; giá/hai hạn mức đã chụp, số nghỉ từng loại/miễn/vượt, sổ quyền/liên kết phí, cấp ngoại lệ học trước | 3 |
| A24 | Hoàn/điều chỉnh | Bắt buộc lý do, tiền khả dụng, ảnh hưởng D/A/B/C, xác nhận chủ, mã chứng từ | 3 |
| A25 | Báo cáo `/admin/reports` | Danh sách báo cáo yêu cầu, lọc và tổng đối chiếu, Excel/PDF có ngày lập | 3, 5 |
| A26 | Thông báo `/admin/notifications` | Target chung/lớp/HS, mẫu, draft/preview/publish, recipients và đọc, copy Zalo | 4 |
| A27 | Tài khoản `/admin/users` | Danh sách, gán vai trò, khóa/mở/reset, bảo vệ chủ cuối | 1, 4 |
| A28 | Cài đặt `/admin/settings` | Trung tâm/logo/màu/liên hệ/ngân hàng/mẫu phiếu; phí/tiêu chí/chức năng theo giai đoạn | 1–4 |
| A29 | Nhật ký `/admin/audit` | Lọc actor/đối tượng/ngày, xem thay đổi đã lược dữ liệu nhạy cảm | 1–5 |
| A30 | Import/xuất và sao lưu | Preview/mapping/lỗi dòng import; chủ thao tác backup, hướng dẫn restore vận hành | 5 |
| A31 | Thu chi khác | Danh mục/thu/chi/chênh lệch, bật tùy chọn; tách rõ dòng học phí tổng hợp | 5 tùy chọn |
| A32 | Mẫu khóa học/gói | Mã/tên/giá/tổng buổi/hạn dùng/hạn mức nghỉ có phép và không phép; preview giá trị khi bán, đổi mẫu không đổi gói cũ | 3 |
| A33 | Đã xóa `/admin/trash` | Lọc module/người/ngày xóa, xem phụ thuộc, khôi phục có xác nhận; không xóa vĩnh viễn | 1–5 theo module |
| T01 | Trang GV `/teacher` | Lịch/lớp được giao, vào A14/A16/A17 đã scope; không KPI tài chính | 2, 4 |

## 3. Cổng phụ huynh mobile

Thanh dưới 5 mục: Trang chủ, Lịch học, Học tập, Học phí, Thông báo. Chọn con ở đầu trang, giữ lựa chọn bằng id nhưng server luôn kiểm tra lại. Account/liên hệ/xin nghỉ mở từ nút phù hợp.

| Mã | Màn hình | Nội dung |
|---|---|---|
| P01 | `/parent` Trang chủ | Con đang chọn, buổi tiếp theo, thông báo mới, nợ đến hạn, gói còn, nút xin nghỉ/liên hệ |
| P02 | `/parent/schedule` | Lịch ngày/tuần/tháng hoặc list; ghi rõ hủy/đổi/bù |
| P03 | `/parent/attendance` | Lịch sử gốc và bù, tổng đã học/nghỉ, chuyên cần với mẫu số |
| P04 | `/parent/learning` | Bài đã công bố, bài tập, nhận xét/tiêu chí/điểm, tiến độ có căn cứ, tệp được phép tải |
| P05 | `/parent/fees` | D/A/B/C riêng, quá hạn, lịch sử tiền, phiếu PDF, gói; không nút xác nhận đã chuyển tiền |
| P06 | QR chi tiết khoản thu | Tên ngân hàng/tài khoản/chủ TK/nội dung/số tiền; copy, nhắc “Trung tâm xác nhận sau khi nhận tiền” |
| P07 | Xin nghỉ | Chọn buổi con đủ điều kiện, lý do, pending/approved/rejected; không hứa tự miễn phí |
| P08 | Thông báo | Chung/lớp/cá nhân con, trạng thái đọc; không lộ người nhận khác |
| P09 | Tài khoản/liên hệ | Đổi mật khẩu, thông tin trung tâm/GV được công bố, đăng xuất |

Gói trên P05 hiển thị rõ “Nghỉ có phép: đã nghỉ X, được miễn Y/L, vượt Z buổi bị trừ” và tương tự cho không phép; số buổi bị trừ vì vắng tách khỏi số buổi có mặt, không gọi là đã tham dự.

Không có con liên kết: empty state hướng dẫn liên hệ trung tâm; không đưa danh sách HS để tự nhận con.

## 4. Các luồng ngắn bắt buộc

1. Dashboard → “Thêm học sinh” → nhập tên/giám hộ → lưu và chọn lớp; trường phụ mở rộng, không bắt khai đủ trước.
2. Dashboard → buổi hôm nay → điểm danh → tất cả có mặt → sửa ngoại lệ → lưu/chốt → nhập bài/nhận xét tùy chọn.
3. Hồ sơ HS → Học phí → Thu tiền → xem trước D/A/B/C → xác nhận → in/PDF.
4. Công nợ → HS → sao chép nhắc phí có tên/kỳ/số tiền/ngân hàng; người dùng tự gửi Zalo.
5. Chuyển/bảo lưu → chọn ngày → preview lớp/lịch/gói/phí → chủ xác nhận; lỗi phải giữ input và không ghi một nửa.

## 5. Khung bố cục tham chiếu

```text
Desktop Dashboard
[Sidebar] [Tên trung tâm                  Thông báo | Tài khoản]
          [Tổng quan | Khoảng ngày] [+ Học sinh] [Thu học phí]
          [HS đang học] [Lớp hoạt động] [Phải thu kỳ] [Nợ còn]
          [Lịch hôm nay + Điểm danh] [Tiền thực thu theo tháng]
          [HS chưa đóng / quá hạn]  [HS nghỉ nhiều]

Mobile điểm danh
[< Lịch] [Tên lớp — ngày giờ]
[Đã ghi 18/20] [Tất cả có mặt]
[HS 01 — tên]
[Có mặt] [Muộn] [Vắng phép] [Vắng không phép]
[Ghi chú...]
...
[Lưu điểm danh] [Chốt buổi]
```

## 6. Trạng thái và nghiệm thu UI

Mọi nút Xóa giải thích “Chuyển vào Đã xóa, có thể khôi phục”, yêu cầu lý do; báo rõ phụ thuộc cần xử lý. Với chứng từ có tiền, nhắc “Chỉ ẩn danh sách; không hoàn tiền hoặc xóa công nợ”. Khôi phục có kết quả/xung đột rõ ràng, không tự phục hồi trạng thái đã hủy. Danh sách có bộ lọc đang dùng/đã xóa; không đưa dữ liệu deleted vào lựa chọn tạo nghiệp vụ mới.

Loading có spinner/text và chống submit lặp; empty có giải thích và thao tác thực sự sẵn sàng; error giữ input và cho thử lại an toàn; save thành công có mã chứng từ/kết quả. Hết session thông báo đăng nhập lại, không tự gửi lại giao dịch tiền.

Thiết kế cho 360/390/768/1366px; target chạm khoảng 44px, label gắn input, focus rõ, tương phản chữ mục tiêu WCAG AA, không chỉ đỏ/xanh để diễn đạt trạng thái. Bảng desktop có thể cuộn trong vùng riêng, còn điểm danh/portal chuyển card không cuộn ngang. In phiếu ẩn sidebar/nút và có chữ tiếng Việt đầy đủ.

Giai đoạn chưa có module thì ẩn mục hoặc ghi rõ “chưa triển khai” trong môi trường phát triển; không đặt nút thành công giả. Wireframe trên là đặc tả, chưa phải kết quả kiểm thử UI.
