# Kế hoạch kiểm thử và nghiệm thu

## Bằng chứng bản 0.7

**78 tests / 300 assertions đạt** trên MySQL test, **138 PHP lint đạt**, JS syntax đạt. FlexibleSchedulesTest kiểm gợi ý/tên tùy chọn/tạo nhiều ca, hash/retry, lỗi trùng thời gian rollback cả mã và batch, đúng thứ/ngày, roster chỉ đúng ngày, capacity tách từng ngày, đổi sang ca đầy giữ lịch cũ, đổi thành công/retry/đặt lại, không tạo gói/entries, từ chối lịch quá khứ/đã bắt đầu, hủy sai thời điểm, lịch hết hiệu lực không chặn xóa mềm, owner-only, API chọn ca và snapshot buổi đã mở sau khi đổi lịch tuần.

Chromium quick-schedules.cjs dùng fixture riêng: tạo 4 ca từ 2 thứ × 2 giờ, sửa tên gợi ý không bị ghi đè, form ca đơn gợi ý tên, chọn 2 ngày, đổi một ca có lịch sử hủy, giữ gói 24/24, roster không lặp tuần sau, modal desktop/360px, không lỗi JS/server. Screenshots build/browser-quick-schedules. Không chạy đồng thời PHPUnit và browser vì dùng chung DB test. Chưa kiểm tải lớn/concurrency nhiều tiến trình hoặc cổng HS tự đặt.

## Bằng chứng bản 0.6.2

**67 tests / 253 assertions đạt** trên MySQL test; 132 PHP lint đạt. Bốn test mới kiểm xếp nhiều ca không tạo gói/bút toán và gửi lại không trùng; một ca đầy hủy toàn lượt xếp; bỏ trường số buổi khỏi form không làm mất dữ liệu cũ; modal xếp ca không có trường mua gói/giá và service chỉ cho owner. Script packages.cjs bổ sung kiểm ca không có trường giá/tổng buổi, khối duyệt gói ẩn lúc chưa chọn, xếp thêm ca cho HS đang có gói và gửi lại vẫn một gói, ba ca, giữ số dư 23/24. Các script nền/đào tạo/modal được cập nhật theo nhãn mới và kiểm hồi quy.

## Bằng chứng bản 0.6

**63 tests / 242 assertions đạt** (`phpunit --no-coverage`, MySQL educenter_test), 130 PHP lint đạt. PackagesTest kiểm: hạn mức chéo loại/cận 0, thứ tự thời gian, sửa hồi tố và delta hoàn, gói độc lập/snapshot, retry/version, hết gói rollback cả audit, hủy buổi, đổi gói nguồn, phê duyệt kích hoạt, soft-delete/restore, ca sát giờ/trùng GV/trùng HS, snapshot lịch và trùng buổi đã mở, quyền GV, chặn rút lùi/biểu mẫu thiếu, Excel công thức/trùng/preview/confirm/replay/toàn lô rollback khi thiếu sĩ số. Các test nền/đào tạo hiện có cũng đạt.

Chromium `packages.cjs`: tạo gói và hai ca bằng modal, tạo HS kèm gói/hai ca, chuỗi KP1/KP2/KP3/CP1 còn 22/24; sửa KP1 thành có mặt còn 23/24; tải mẫu và nhập XLSX xem trước/xác nhận; desktop/360px không tràn trang, không lỗi JS/server. Ba script foundation/training/list-modals hồi quy đạt. Screenshots build/browser-packages; chỉ dùng dữ liệu giả ở DB test.

Chưa chạy tải lớn hoặc concurrency bằng nhiều tiến trình, deploy hosting/khôi phục backup; học bù, lịch hàng loạt, hạn gói, công nợ/thu tiền và portal vẫn là kế hoạch. Các ca FIN/CON rộng bên dưới chưa được coi là đã nghiệm thu. Các mục phiên bản cũ dưới đây là lịch sử kiểm tra, không thay kết quả 0.6.

R17 — giao diện thống nhất đã kiểm tra: toàn suite hiện tại **45 tests / 182 assertions đạt**. Bốn tests bổ sung kiểm fragment modal có quyền, JSON validation 422/CSRF mới, sửa tài khoản qua HTTP có version/bảo vệ chủ cuối, và lọc danh sách khôi phục đúng phân hệ. Chromium `tests/browser/list-modals.cjs` kiểm thêm/sửa/xóa/khôi phục của cả bốn danh sách, giữ bộ lọc/URL và dữ liệu khi lỗi, footer cố định/360px; đã đạt cùng hai script hồi quy nền/đào tạo. Các ca lịch/điểm danh/tài chính vẫn chưa được nghiệm thu.

Thiết kế 0.2. Danh mục 116 ca dưới đây là **kế hoạch theo nghiệp vụ**. GĐ1 đã có 18 tests tự động nền tại tests/Foundation (cộng 5 test mẫu: 23 tests/105 assertions đạt) và script Chromium tests/browser/foundation.cjs. Các ca đào tạo/tài chính chưa có code; không coi toàn bộ danh mục là đã pass. Kết quả từng giai đoạn xem [PROGRESS.md](PROGRESS.md).

GĐ2a bổ sung TrainingTest với 18 tests: mã/tối thiểu, tạo HS+PH+ghi danh nguyên tử, rollback user/mã khi lỗi, quan hệ nhiều–nhiều, duplicate phone, trùng ghi danh, sĩ số theo khoảng, rút/tái học, soft delete/restore giữ lịch sử, chặn xóa phụ thuộc, teacher scope/hidden private fields, từ chối mutation, hết phân công/đổi role, render/search phone, version/actor, ngày/phone/scalar validation. Tổng hiện tại **41 tests / 158 assertions đạt**; Chromium training.cjs kiểm workflow và 360px. Chưa chạy các ca lịch/điểm danh/tài chính hoặc load test, không coi toàn bộ 116 ca là đã nghiệm thu.

## 1. Môi trường, fixture và mức kiểm tra

- Unit cho tính VNĐ nguyên, phí tháng/buổi/gói/khóa, chuyển trạng thái; clock được cố định ở UTC và timezone nghiệp vụ Việt Nam.
- Integration trên MySQL/MariaDB InnoDB đúng loại hosting: FK/unique/transaction/rollback, hai connection cho concurrency. Không dùng SQLite thay thế kiểm khóa hoặc sự khác biệt SQL khi nghiệm thu tài chính.
- Feature HTTP cho login/CSRF/permission/scope/JSON/file/export. Browser/manual cho mobile/print/calendar/form và toàn luồng.
- Fixture giả: owner O; GV TA/TB; PH PA/PB; HS A/B; PA có thêm con C; A có hai giám hộ; một guardian bị revoked; lớp LA/LB, lớp cá nhân không ngày kết thúc. Dùng tên `Học sinh thử A`, số điện thoại giả được đánh dấu, không người thật.
- Seed các mức phí 1.200.000/tháng, 150.000/buổi, 12 buổi/1.800.000, khóa 3.000.000, miễn phí 0 và ngày cuối tháng/năm nhuận. Fixture luôn ghi rõ D01–D08 đã chọn.
- Các ví dụ FIN gói cũ dùng hai hạn mức=0 nếu không ghi khác; PKG01–08 khai báo hạn mức riêng để thử R15, không suy diễn hạn mức từ loại có phép/không phép.
- Mỗi test transaction xác nhận cả kết quả thành công và “không có dữ liệu ghi dở” khi lỗi. Tiền so sánh integer tuyệt đối, không tolerance số thực.

## 2. Truy vết theo nhóm

| Yêu cầu | Ca kiểm chính | GĐ |
|---|---|---|
| R01–R02 | UI01–05, REP01–04, OPS01 | 1–5 |
| R03–R05 | EDU01–08, SEC01–10, IMP01–06 | 2, 4, 5 |
| R06–R07 | SCH01–08, ATT01–07 | 2 |
| R08 | FIN01–24, CON01–06, REC01–04 | 3 |
| R09–R11 | PAR01–08, SEC05–10, UI03–05 | 4 |
| R12–R14 | REP01–06, IMP01–06, OPS01–07 | 3, 5 |
| N01–N10 | SEC/CON/OPS/UI và đối soát FIN24 | Mỗi giai đoạn liên quan |
| R15 | PKG01–PKG08, FIN09–11, CON04 | 3 |
| R16 | DEL01–DEL08, SEC03–05, REP02 | 1–5 theo module |

## 3. Đào tạo, lịch và điểm danh

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| EDU01 | Thêm HS tối thiểu + guardian, tùy chọn login | Lưu quan hệ đúng; không bắt email/trường/ảnh; lỗi rollback cả form |
| EDU02 | Một HS nhiều lớp, nhiều guardian; guardian nhiều con | Quan hệ nhiều–nhiều đúng, quan hệ mẹ/cha theo từng con |
| EDU03 | Hai HS cùng tên, hai guardian cùng phone | Không gộp hoặc tự cấp quyền; tìm phone trả đúng scope |
| EDU04 | Hai request ghi danh cùng HS/lớp/khoảng | Chỉ một đợt hợp lệ; tái học khoảng khác được phép |
| EDU05 | Tạo lớp không khóa/phòng/giáo trình, ends=null | Hợp lệ; chủ làm GV mà không tạo tài khoản thứ hai |
| EDU06 | Bảo lưu riêng LA trong khi học LB | LB và HS active không bị dừng nhầm; holds không chồng |
| EDU07 | Chuyển/rút giữa tháng, tái học | Lưu ghi danh cũ; khoảng hiệu lực không tính trùng ngày |
| EDU08 | Giá riêng 0 hoặc null, đổi giá tương lai | 0 miễn đúng; null dùng lớp; snapshot lịch sử giữ nguyên |
| SCH01 | Sinh cùng khoảng 8 tuần hai lần | Số buổi không tăng lần hai; key gốc giữ nguyên |
| SCH02 | Đổi một buổi rồi chạy sinh lại | Không sinh lại buổi tại giờ cũ |
| SCH03 | Sửa mẫu khi có buổi đã điểm danh/thu phí | Buổi lịch sử không đổi; tương lai có ràng buộc được preview/chặn |
| SCH04 | Thêm ngày nghỉ sau khi đã sinh buổi | Preview hủy, không xóa; học phí giảm đúng hoặc chưa phát sinh |
| SCH05 | GV/HS có interval chồng và hai buổi sát nhau | Chồng báo; sát nhau không báo; override chủ phải có lý do |
| SCH06 | Hai request đồng thời đặt buổi trùng | Kiểm lại sau khóa, không bỏ qua cảnh báo do race |
| SCH07 | Buổi sát nửa đêm UTC, tháng/năm nhuận | Local date, thứ và lịch đúng Asia/Ho_Chi_Minh |
| SCH08 | Lớp liên tục không ends, cron không chạy | Chỉ sinh hữu hạn; chạy tay được, không yêu cầu worker |
| ATT01 | Tất cả có mặt rồi đổi 2 ngoại lệ | Trạng thái và ghi chú đúng, chưa lưu không tính vắng |
| ATT02 | Submit điểm danh lặp/cạnh tranh cùng HS/buổi | Chỉ một row; form cũ bị conflict version |
| ATT03 | Sửa điểm danh đã chốt | Có revision/actor/reason, preview tiền/gói, không mất lịch sử |
| ATT04 | Bù đã tính tiền gốc | Không thêm khoản thu/không trừ gói lần hai |
| ATT05 | Hủy buổi gốc, bù thực học về sau | Không tính lúc hủy; tính/tiêu hao đúng một lần khi thay thế |
| ATT06 | Hẹn bù hủy, bù lần khác, hai lần cùng hoàn thành | Quyền còn một; chỉ một fulfilled; hết hạn cần quyết định gia hạn |
| ATT07 | 6 có mặt, 1 muộn, 1 vắng trên 8 đã chốt | Chuyên cần 87,5%; bù tách riêng, buổi hủy/chưa chốt không vào mẫu số |

## 4. Học phí và tài chính

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| FIN01 | M=1.200.000,N=8,E=8 và E=3 | D=1.200.000 và 450.000 |
| FIN02 | M=1.000.000,N=3,E=2 | 666.667, không tính bằng float hoặc đơn giá làm tròn nhân lại |
| FIN03 | Tháng không có buổi N=0 | Không chia 0/không tự lập phí, báo cần rà soát |
| FIN04 | Hủy 1/8 buổi tháng đã thu đủ 1.200.000 | D=A=1.050.000, C=150.000; chưa tự ghi refund |
| FIN05 | Sau FIN04 dạy thay buổi đã giảm | Phục hồi nghĩa vụ tối đa 150.000 bằng adjustment, không dòng phí buổi mới trùng |
| FIN06 | 6 có mặt+1 vắng phép có phí+1 hủy, giá 150.000 | D=1.050.000; bù không tăng phí |
| FIN07 | Chính sách vắng có phí/miễn, có bù/không | Các nhánh đúng snapshot; thay mặc định không đổi quá khứ |
| FIN08 | Tạo lại kỳ tháng/buổi/gói, retry batch giữa lỗi | Không trùng generation_key/unit; lỗi rollback hoặc checkpoint rõ |
| FIN09 | Gói 12/1.800.000, dùng 7, bù 1 lượt đã trừ | Còn 5, không 4; sửa miễn có restore khi chưa bù xong |
| FIN10 | Gói thu một phần/chưa thu/giá 0 | pending theo D03; ngoại lệ chủ có audit; miễn phí kích hoạt có quyết định |
| FIN11 | Hết gói/hết hạn/2 gói cùng hợp lệ | Không âm/tự mua; chọn hạn gần trước; không dùng quyền hết hạn |
| FIN12 | Khóa 3.000.000 chia 3 đợt | Tổng nghĩa vụ 3.000.000; điểm danh không sinh thêm nợ |
| FIN13 | Khóa hủy buổi không có số buổi cam kết | Chặn tính tự động, cần số tiền/lý do chủ duyệt |
| FIN14 | Hai kỳ 800.000+1.000.000, nhận 1.200.000 | A=1.200.000, B=600.000, C=0; một phiếu nhiều allocations |
| FIN15 | FIN14 nhận thêm 1.000.000 rồi dùng 400.000 cho kỳ mới 900.000 | Sau nhận C=400.000; sau dùng C=0, nợ kỳ mới 500.000, không tạo receipt mới |
| FIN16 | Khoản 1.000.000 đã đủ, giảm 100.000 rồi hoàn 100.000 | Sau giảm D=A=900.000,C=100.000; sau hoàn C=0; sum cash net=900.000 |
| FIN17 | Hoàn phần tiền đã phân bổ nhưng không giảm nghĩa vụ | Đảo phân bổ trước, B tăng; hoàn không tự xóa nợ |
| FIN18 | Đảo toàn phiếu chưa hoàn; phiếu đã hoàn một phần | Trường hợp đầu giữ chứng từ cũ và refund reversal; trường hợp sau chỉ hoàn số còn, không đảo lần hai |
| FIN19 | Bảo lưu giữa tháng/gói trong 20 ngày | Nợ cũ còn; E giảm đúng, gói không trừ, hạn kéo dài 20 ngày khi duyệt |
| FIN20 | Chuyển gói 12/1.800.000 còn 5 sang gói 10/2.000.000 | Giá trị cũ 750.000 được duyệt, gói cũ đóng quyền, gói mới nợ 1.250.000 |
| FIN21 | Chuyển gói chưa thu đủ/đã giảm | Không sinh C từ nợ chưa thu, không hoàn vượt tiền; số tiền ròng quyết toán khớp |
| FIN22 | Nghỉ học còn nợ và ứng trước; ngày hết hạn đóng 05 | Không xóa lịch sử/nợ; không phát sinh phí mới sau hiệu lực; quá hạn từ ngày 06 local |
| FIN23 | Số âm/chuỗi thập phân/tràn số/giảm vượt D | Server từ chối trước ghi; số 0 chỉ hợp lệ với khoản miễn, receipt phải >0 |
| FIN24 | Đối soát mọi fixture sau thu/hoàn/đảo/chuyển | D≥A≥0, B=D−A≥0, C≥0, thu−hoàn=A+C, gói không âm, unit không dùng hai lần |

## 5. Transaction, đồng thời và chứng từ

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| CON01 | Double-click/same key same payload | Một giao dịch, cùng result; khác payload cùng key bị từ chối |
| CON02 | Hai connection cùng phân bổ số dư cuối | Một thành công, một báo dư không đủ; A không vượt D/C không âm |
| CON03 | Hai connection cùng hoàn/đảo cùng receipt | Tổng hoàn không vượt tiền, không hai reversal |
| CON04 | Hai buổi cùng dùng lượt cuối gói/học bù cùng unit | Không âm gói/không trừ hai lần |
| CON05 | Lỗi ngay sau insert cash, trước allocation/audit | Rollback cả cash/allocations/audit/request marker |
| CON06 | Deadlock hoặc mất response sau commit | Retry giới hạn cùng key; trả chứng từ đã commit, không thu lần hai |
| REC01 | PDF lỗi sau tiền đã commit | Tiền còn đúng, retry PDF không tạo receipt |
| REC02 | Đổi tên/logo/ngân hàng sau phát hành | Phiếu cũ dùng snapshot, tải/in tiếng Việt không lỗi font |
| REC03 | QR chuyển khoản, mở/scan QR | Dữ liệu tài khoản/số tiền đúng; trạng thái chưa paid đến khi chủ xác nhận |
| REC04 | Phiếu người khác qua id/path PDF/static storage key | Bị từ chối, không có file public rò rỉ |

## 6. Quyền, phụ huynh và bảo mật

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| SEC01 | Khách truy cập route quản trị/JSON/file | Yêu cầu login, không trả dữ liệu |
| SEC02 | Teacher gọi thu tiền/quản user/cài đặt | 403, không mutation |
| SEC03 | Parent A thay student_id thành B trong path/query/body | 404/403, không lộ dữ liệu; tương tự nested receipt/file |
| SEC04 | GV A truy lớp B hoặc ghi buổi không được giao | Từ chối, bao gồm autocomplete/export |
| SEC05 | Thu hồi guardian hoặc khóa tài khoản sau login | Request tiếp theo mất quyền, session bị xử lý theo thiết kế |
| SEC06 | Thiếu/sai CSRF, gửi SQL/XSS vào form/lọc | Chặn CSRF; query binding/escape; không thực thi payload |
| SEC07 | Upload .php/.html/.svg, MIME giả, quá size, path traversal | Từ chối; ảnh hợp lệ re-encode, tên ngẫu nhiên |
| SEC08 | Brute force login/reset, user không tồn tại | Rate limit, thông báo không dò user; không log password |
| SEC09 | Sửa created_by/role/guardian_id/amount ở client | Không mass assign; server chọn actor/quan hệ/tiền hợp lệ |
| SEC10 | Truy URL .env/app/writable/backup/storage | Không trả nội dung/file nhạy cảm |
| SEC11 | Chủ cuối cùng tự khóa/rút owner | Bị chặn; thay quyền có audit, session cũ không giữ quyền |
| PAR01 | PH nhiều con đổi con, một con nhiều guardian | Chỉ tập con hợp lệ; không lộ guardian khác |
| PAR02 | Draft bài/nhận xét và internal_note | PH không thấy payload; published đúng HS được thấy |
| PAR03 | Xin nghỉ đúng/sau giờ, approve/reject/cancel | Chuyển trạng thái hợp lệ, không tự miễn phí/đánh dấu vắng |
| PAR04 | Thông báo chung/lớp/cá nhân, read_at | Recipients đúng; không lộ người khác; đọc không đổi quyền |
| PAR05 | PH bị unlink sau thông báo đã publish | Không còn truy cập thông báo con đã unlink |
| PAR06 | Nhận xét không điểm, tiêu chí thay đổi | Hợp lệ; bản đã công bố giữ snapshot tiêu chí |
| PAR07 | Lớp liên tục không expected_sessions | Hiển thị số buổi, không % tiến độ giả |
| PAR08 | Copy nhắc phí/liên hệ | Nội dung đúng; không tự gửi Zalo/email/SMS |

## 7. Báo cáo, import, vận hành và UI

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| REP01 | Dashboard so chi tiết D/A/B cùng kỳ | Tổng khớp; tiền thực thu theo ngày giao dịch được ghi nhãn riêng |
| REP02 | Report cutoff trước/sau hoàn/void | Tái dựng đúng trạng thái lịch sử, không dùng state hiện tại thay quá khứ |
| REP03 | Báo cáo HS/mới/nghỉ/lớp/chuyên cần/GV/tiến trình | Bộ lọc ngày/lớp/HS đúng, tổng khớp dữ liệu nguồn |
| REP04 | Học sinh nghỉ nhiều, chưa điểm danh | Chỉ đếm vắng thực; ngưỡng hiển thị/cấu hình rõ, không coi null là nghỉ |
| REP05 | Xuất Excel/PDF và UI cùng bộ lọc | Cùng số dòng/tổng, tiếng Việt/VNĐ/ngày đúng, quyền không bị nới |
| REP06 | Thu chi tùy chọn có học phí/thu khác/chi/hoàn | Học phí tính một lần; giao dịch đảo không nhân đôi |
| IMP01 | XLSX đúng/sai cột/ngày/phone | Preview mapping và lỗi dòng, chưa ghi trước xác nhận |
| IMP02 | Import trùng mã/chạy lại | Không nhân HS/ghi danh/nợ; key import được lưu audit |
| IMP03 | Trùng phone/tên HS không trùng mã | Đưa nghi vấn cho chủ chọn, không tự gộp/link login |
| IMP04 | Công thức/macro/file zip quá lớn | Không thực thi macro/công thức; giới hạn file/dòng/bộ nhớ; export text không formula injection |
| IMP05 | Dữ liệu cũ có nợ/ứng trước | Chứng từ mở đầu rõ, đối soát chủ xác nhận, không viết tay balance |
| IMP06 | Lỗi dòng giữa batch | Không ghi dở không báo; policy all-or-nothing từng batch và kết quả/checkpoint rõ |
| OPS01 | Deploy máy sạch đúng hosting, không Composer/cron ở host | Artifact đầy đủ boot được, sinh lô tay được |
| OPS02 | Migration trống và upgrade từ bản trước | FK/index/unique đúng, không mất dữ liệu |
| OPS03 | Restore DB+file từ backup và kiểm checksum | D/A/B/C/gói/file/session quyền đúng; đo RPO/RTO |
| OPS04 | Thử tải theo N07 | Ghi host/dataset/p95/lỗi/truy vấn; chưa đạt thì sửa trước bàn giao |
| OPS05 | Mất disk/DB khi ghi và PDF/export | Không báo thành công sai, log an toàn, retry không nhân tiền |
| OPS06 | Production error/debug/secret | Không toolbar/stack trace/secret; log không có PII thừa |
| OPS07 | Không có dữ liệu, mới cài | Empty state thật, không tự tạo số liệu demo trong production |
| UI01 | 360/390/768/1366px | Sidebar/drawer/card/form dùng được, không tràn điểm danh/portal |
| UI02 | Bàn phím/focus/label/màu/trạng thái | Dùng được không chuột; trạng thái không chỉ dùng màu |
| UI03 | Loading/error/session hết hạn | Không mất input, không tự submit lại tiền sau login |
| UI04 | In/PDF phiếu dài/tiếng Việt | Không cắt tiền/mã/tên, không sidebar, font đúng |
| UI05 | Không dữ liệu/chưa triển khai/sự cố API | Phân biệt rõ; không nút giả hoặc số 0 giả |

## 8. Bổ sung kiểm thử hạn mức gói và xóa mềm

| ID | Tình huống | Kỳ vọng |
|---|---|---|
| PKG01 | Gói 24 buổi/2.400.000, CP=3, KP=2; theo thứ tự KP1, KP2, KP3, CP1 | Miễn hai lượt đầu; KP3 và CP1 trừ mỗi lượt 1, còn 22; giữ trạng thái vắng |
| PKG02 | Đúng hạn mức L và lần L+1, L=0, input âm/thập phân | Trong L miễn, L+1 trừ; 0 trừ ngay; input không nguyên/âm bị từ chối |
| PKG03 | Một HS mua hai gói hoặc học qua hai tháng | Hạn mức riêng mỗi gói, không cộng dồn, không reset tháng; không tự chuyển gói né hạn mức |
| PKG04 | Đổi mẫu giá/hạn mức sau bán, tạo gói riêng | Gói cũ giữ snapshot, gói mới dùng giá/hạn mức mới, không truy thu hồi tố |
| PKG05 | Hủy/ngày nghỉ/bảo lưu/bù/chưa chốt | Không ăn thêm hạn mức vắng gốc; bù đã trừ không trừ hai lần |
| PKG06 | Sửa KP1 trong PKG01 thành có mặt hoặc chốt bổ sung quá khứ | Tính lại toàn chuỗi theo ngày học; trường hợp sửa KP1: chỉ có mặt trừ 1, các lượt vắng còn lại miễn, còn 23; thêm delta/audit |
| PKG07 | Hai request dùng suất miễn cuối/lượt gói cuối | Khóa gói, không cấp miễn hoặc trừ vượt quyền; lặp request không đổi tổng |
| PKG08 | Gói đóng/chuyển/hết hạn, sửa attendance làm tăng lượt phải trừ | Chặn tự mở/chuyển gói, yêu cầu chủ quyết toán; không âm gói hoặc xóa lượt học |
| DEL01 | Xóa HS/lớp/mẫu gói/draft từ web rồi khôi phục | Chỉ đổi deleted metadata, giữ id/mã/FK/file, có lý do/actor/audit; khôi phục được |
| DEL02 | Xóa master đang hoạt động/có phụ thuộc | Preview/chặn tới khi xử lý nghiệp vụ; không cascade xóa lớp/HS/điểm danh/tiền |
| DEL03 | Xóa mềm khoản/phiếu đã ghi sổ hoặc HS còn nợ | D/A/B/C/sổ tiền/gói/báo cáo không đổi; vẫn truy vết; không tự hoàn hoặc xóa nợ |
| DEL04 | PH/GV/sửa id truy thùng rác hoặc restore | Từ chối; chỉ chủ có quyền module phù hợp, CSRF/version được kiểm |
| DEL05 | Tạo lại mã/user đã xóa rồi restore bản cũ | Unique giữ mã, không tự tạo trùng; cha bị xóa phải xử lý trước, báo xung đột rõ |
| DEL06 | Khôi phục tài khoản/buổi/phiếu đã bị khóa/hủy/đảo | Không tự login/cấp quyền/mở buổi/đảo ngược tiền; trạng thái nghiệp vụ giữ nguyên |
| DEL07 | Double-click xóa/khôi phục và lỗi giữa transaction | Idempotent, không audit/tác động lặp hoặc dữ liệu dở; không có force-delete trên web |
| DEL08 | Backup/restore và tải file deleted | Giữ dấu deleted/file/sổ; không purge tự động, tải file vẫn kiểm quyền, không public hóa thùng rác |

Đây là các ca dự kiến bổ sung, chưa phải kiểm thử ứng dụng đã chạy.

## 9. UAT bắt buộc trước dùng thật

Chủ chạy một luồng với HS giả: tạo gia đình hai con → ghi danh hai loại phí → sinh buổi → điểm danh/vắng → lập kỳ → thu một phần/nhiều kỳ → thu dư → dùng ứng trước → học bù → sửa điểm danh → giảm/hoàn → bảo lưu/chuyển lớp → PH kiểm lịch/phí → xuất và đối soát → backup/restore. Ghi lại số tiền trước/sau và mã chứng từ, không chỉ chụp màn hình “thành công”.

Được nghiệm thu giai đoạn khi test tương ứng pass, không có lỗi mất tiền/lộ dữ liệu, tài liệu và tiến độ cập nhật. Thiếu runtime/hosting phải ghi “chưa chạy”, không ghi pass suy đoán.

## Kiểm tra bàn giao 10/12/2026

Đã chạy toàn bộ PHPUnit trên educenter_test: 98 tests / 427 assertions đạt. PHP lint toàn bộ 194 tệp đạt; cú pháp JS record-modal.js đạt. Chưa kiểm thử trực tiếp trình duyệt menu tài khoản/modal và thao tác UAT trên giao diện.

Chuông thông báo 11/12: CommunicationTest 2 tests/14 assertions đạt; chủ thấy tổng thu/đơn, giáo viên không xem khoản thu và chỉ thấy đơn lớp được giao, phụ huynh chỉ xem con hiện còn liên kết. Ngưỡng gói theo package_entries và hết cảnh báo khi gói ngừng active. Chưa kiểm browser.
