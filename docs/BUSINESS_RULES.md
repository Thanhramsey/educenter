# Quy tắc nghiệp vụ và học phí

## Bổ sung lịch tự chọn R18 — bản 0.7

- Ca là khung mở theo thứ/giờ. Tạo nhanh nhiều thứ × nhiều khung giờ sinh từng ca độc lập; có tên gợi ý, chủ sửa được; kiểm thời gian và trùng GV. Một ca lỗi hủy toàn bộ lượt tạo, giữ mã/sequence; gửi lại cùng request_key/nội dung trả cùng kết quả.
- Mặc định Xếp ca theo ngày: mỗi đăng ký chỉ áp dụng ngày được chọn, không lặp tuần sau. Có thể chọn nhiều ngày và nhiều ca/ngày. Chế độ lặp tuần riêng vẫn dùng quy tắc đã có.
- Chỉ đặt từ hôm nay, không trước ngày bắt đầu học hoặc sau giờ ca bắt đầu; đúng thứ và khoảng hoạt động. Gửi lại ca/ngày đã đăng ký không tạo trùng. Kiểm chỗ và trùng giờ trên ngày thực tế, gồm cả snapshot buổi đã mở; không biến thành mua gói.
- Đổi/hủy lịch một ngày cần lý do/version, trước giờ ca bắt đầu và chưa có điểm danh. Hủy và đặt ca mới cùng transaction; nếu ca mới đầy/lỗi thì giữ lịch cũ. Hủy giữ lịch sử với khoảng hiệu lực rỗng, không xóa vật lý, không tiêu hao/hoàn gói. Muốn học lại có thể đăng ký mới.
- Điểm danh chỉ lấy roster hiệu lực của đúng ngày; không tự đánh vắng tuần sau nếu HS chưa đặt lịch. Các quy tắc nghỉ có phép/không phép của gói vẫn áp dụng khi đã lưu điểm danh. Lịch hết hiệu lực không chặn xóa mềm master nhưng vẫn giữ lịch sử.

Thiết kế 0.2 đã được người dùng cho triển khai; D01–D08 là mặc định cấu hình, R15/R16 là yêu cầu bổ sung bắt buộc. Xem [REQUIREMENTS.md](REQUIREMENTS.md). Phần tài chính/gói chưa có code ở GĐ1.

## 1. Thuật ngữ và bất biến

- **Ghi danh**: một đợt HS học một lớp, có khoảng ngày hiệu lực; tái học tạo đợt mới.
- **Lịch định kỳ**: mẫu thứ/giờ theo tuần. **Buổi**: sự kiện thực tế có ngày giờ/trạng thái riêng.
- **Đơn vị học** (`learning_units`): một quyền tính phí/tiêu hao gói của một HS tại buổi gốc. Các lần học bù cùng tham chiếu đơn vị này, kể cả bù sang lớp khác.
- **Khoản phải thu**: nghĩa vụ của một HS, có dòng phí, điều chỉnh và hạn đóng. Không đồng nghĩa tiền đã nhận.
- **Giao dịch tiền**: thu hoặc hoàn đã được chủ xác nhận thực tế. **Phân bổ**: gán một phần tiền thu vào một khoản phải thu của cùng HS.
- **Ứng trước**: tiền thu chưa phân bổ; là số dư của HS, không là khoản phải thu âm. Hai anh/chị/em dùng hai sổ độc lập.
- **Gói**: số buổi mua và sổ tăng/giảm quyền buổi; không đồng nghĩa một khoản tiền tùy ý.

Tiền VNĐ nguyên; mọi phép chia dùng số nguyên và làm tròn half-up tại tổng dòng, không cộng các đơn giá đã làm tròn. Đơn giá phân số giữ tử/mẫu để giải thích. Giảm tiền không vượt nghĩa vụ; không tự làm tròn theo nghìn. Giao diện truyền tiền dạng chuỗi số nguyên, server giới hạn số tiền hợp lệ và tràn số trước khi nhân.

## 2. Ghi danh, giá và trạng thái

Mỗi lớp có phiên bản chính sách phí với ngày hiệu lực: phương thức, mức tháng/buổi/khóa hoặc giá và số buổi gói, quy tắc vắng/bù, hạn đóng, hạn gói. Khi ghi danh chọn mặc định lớp hoặc giá riêng và lưu phiên bản riêng; giá riêng bằng 0 là miễn phí hợp lệ, không dùng điều kiện truthy để bỏ qua.

Đổi giá/chính sách chỉ tác động kỳ chưa ghi sổ và ngày tương lai. Dòng khoản thu chụp giá/chính sách, tên lớp, kỳ, cách tính; thay tên/cấu hình không đổi lịch sử. Phiếu thu chụp thông tin trung tâm/ngân hàng/người nộp lúc thu.

Ngày hiệu lực dùng khoảng `[bắt đầu, kết thúc)` để chuyển lớp không tính cùng ngày hai lần. Ngày kết thúc hiển thị là ngày học cuối; UI chuyển sang mốc loại trừ ngày kế tiếp. Hủy/rút không xóa ghi danh. Các trạng thái:

| Đối tượng | Chuyển trạng thái |
|---|---|
| HS | active ↔ reserved; active/reserved → withdrawn; tái học có nhật ký |
| Ghi danh | active → reserved → active; active/reserved → withdrawn/completed |
| Lớp | active ↔ paused; active/paused → completed |
| Buổi | scheduled → completed/cancelled; đổi lịch lưu thời gian cũ; completed đã có điểm danh không đổi lịch trực tiếp |
| Xin nghỉ | pending → approved/rejected/cancelled; không tự tạo điểm danh |
| Quyền bù | eligible → scheduled → fulfilled; eligible/scheduled → expired/cancelled theo điều kiện |

Trạng thái HS toàn trung tâm chỉ “bảo lưu/nghỉ” khi chủ chọn áp dụng tất cả ghi danh; bảo lưu riêng một lớp không làm mất lịch lớp khác. Preview phải liệt kê từng lớp, kỳ phí, gói, lịch bù bị ảnh hưởng.

## 3. Lịch, điểm danh và chuyên cần

- Sinh buổi trong khoảng hữu hạn (đề xuất 8 tuần); unique theo phiên bản mẫu và thời điểm gốc. Giữ `occurrence_key` bất biến khi đổi giờ để cron không tạo lại buổi cũ.
- Đổi mẫu: kết thúc hiệu lực mẫu cũ, tạo phiên bản mới; preview buổi tương lai chưa có điểm danh/nội dung/phí/quyền bù liên quan. Chỉ cập nhật các buổi an toàn, còn lại xử lý từng buổi có audit; không tái tạo buổi đã chỉnh tay, đã hủy hoặc buổi quá khứ có điểm danh.
- Trùng thời gian khi `startA < endB AND endA > startB`; hai buổi sát nhau không trùng. Kiểm GV và HS có ghi danh hiệu lực, kể cả bù; cảnh báo yêu cầu chủ xác nhận ngoại lệ có lý do. GV không tự vượt cảnh báo.
- Ngày nghỉ toàn trung tâm hoặc lớp chặn sinh buổi; nghỉ mới thêm phải preview hủy buổi đã sinh, không xóa buổi.
- Roster chụp theo ghi danh ngày học, HS mới sau buổi không bị thêm vào lịch sử. HS học bù sang lớp khác là người tham gia riêng, không cần ghi danh giả vào lớp bù.
- Một attendance cho `(session_id, student_id)`; null/chưa ghi nhận không phải vắng. Buổi đã hoàn tất cần xử lý các hàng còn trống trước khi chốt.
- Đưa một học sinh về “Chưa điểm danh” chỉ xóa trạng thái nghiệp vụ; giữ hàng/audit và hoàn lại phần buổi đã trừ bằng tính lại sổ gói, không xóa vật lý.
- Có mặt hoặc muộn là “đã tham dự”; vắng phép/vắng không phép là “nghỉ”. Tỷ lệ chuyên cần = (có mặt + muộn) / số lượt được điểm danh ở buổi không hủy ×100. Buổi chưa chốt không vào mẫu số; hiển thị số liệu gốc. Học bù báo riêng; không thay tỷ lệ buổi gốc để che việc vắng.
- Sửa điểm danh cần reason + version và lưu trước/sau/actor. Nếu đã ảnh hưởng phí/gói, preview bút toán điều chỉnh; không ghi đè số tiền hoặc trừ thêm một gói.

## 4. Ma trận vắng và hủy đề xuất (D02)

| Kết quả buổi | Tháng/buổi | Gói | Quyền bù |
|---|---|---|---|
| Có mặt, muộn | Tính 1 đơn vị | Trừ 1 buổi | Không |
| Vắng có phép | Mặc định tính; có thể cấu hình miễn | Trong hạn mức có phép: không trừ; vượt hạn mức: trừ 1 theo mục 7.1 | Mặc định có nếu đã tính/trừ |
| Vắng không phép | Mặc định tính; có thể cấu hình miễn | Trong hạn mức không phép: không trừ; vượt hạn mức: trừ 1 theo mục 7.1 | Mặc định không |
| Trung tâm hủy/ngày nghỉ | Không tính phần buổi bị hủy | Không trừ | Được xếp buổi thay thế, chỉ tính lần học thực tế |
| Bảo lưu/nghỉ có hiệu lực trước buổi | Không tạo nghĩa vụ mới cho buổi | Không trừ | Theo quyết định quyền cũ |
| Chưa điểm danh/buổi chưa diễn ra | Phí tháng có thể thu trước; phí buổi chưa chốt | Chưa trừ | Chưa kết luận |

Nếu cấu hình vắng được miễn phí thì không tự sinh quyền bù miễn phí; muốn xếp buổi mới là quyền tính phí mới hoặc miễn có lý do do chủ duyệt. Mỗi đơn vị chụp `chargeable`, `makeup_allowed`, `policy_snapshot`; không đọc cấu hình hiện tại để tính lại lịch sử.

## 5. Phí tháng (D01)

Tháng là lịch Việt Nam từ ngày 1 tới ngày cuối, không gộp bốn tuần thành tháng. `N` là số buổi theo lịch chuẩn cả tháng, trừ ngày nghỉ đã công bố trước lúc lập kỳ; chụp danh sách và mẫu lịch làm căn cứ. `E` là số buổi thuộc khoảng ghi danh hoạt động, có tính phí theo chính sách; `0 ≤ E ≤ N` với kế hoạch tháng gốc. Tiền cơ bản `round_half_up(M × E / N)`, M là mức tháng đã chụp. Không chia khi N=0: không tự tạo phí, báo chủ rà soát.

Đầu tháng E dự kiến gồm các buổi đủ điều kiện chưa biết kết quả; lập khoản phải thu có snapshot. Sau hủy/vắng được miễn/bảo lưu, tính **lại tổng mục tiêu** trên cùng N và ghi chênh lệch điều chỉnh, tránh sai số cộng từng buổi. Thêm buổi ngoài kế hoạch tháng phải preview: thay thế thì giữ đơn vị cũ; buổi bổ sung có phí riêng chỉ sau chủ duyệt, không tự tăng phí tháng.

Ví dụ M=1.200.000, N=8:

- Học đủ 8 buổi: 1.200.000; vào giữa tháng còn 3 buổi: 450.000.
- Trung tâm hủy 1 buổi không có buổi thay thế đã hoàn thành: tổng còn 1.050.000; nếu đã nhận 1.200.000 thì giảm nghĩa vụ 150.000 và giải phân bổ 150.000 thành ứng trước hoặc hoàn theo chủ duyệt.
- Nếu buổi hủy được thay lịch trước khi phát hành kỳ: dùng lịch thay thế, chỉ tính 1 lần. Nếu đã giảm phí rồi mới học thay thế, phục hồi nghĩa vụ của đơn vị đó bằng điều chỉnh tối đa phần đã giảm; không tạo dòng phí buổi lần hai.
- Vắng phép 1 buổi theo mặc định có phí: vẫn 1.200.000, được bù trong hạn. Nếu chính sách miễn phí: 1.050.000, không tự có bù miễn phí.
- M=1.000.000, N=3, E=2 → 666.667, E=1 →333.333; tổng tháng được đối chiếu từ số tiền mục tiêu, không lấy 333.333 ×3.

Đổi giá giữa tháng mặc định hiệu lực tháng sau. Nếu chủ cần ngay, chia các đoạn chính sách cùng mẫu số tháng, cộng tử số từng đoạn rồi làm tròn tổng một lần, lưu cách tính rõ ràng; không tự sửa dòng đã ghi sổ.

## 6. Phí theo buổi

Phát sinh khi chốt điểm danh/buổi theo ma trận, số tiền = đơn giá snapshot × số đơn vị tính phí. Kỳ mặc định là tháng, có thể lập tay sớm hơn cho các đơn vị chưa ghi sổ. Mỗi learning_unit chỉ liên kết một dòng phải thu, unique ở DB; chạy lại không tạo nợ trùng. Buổi chưa chốt hoặc trung tâm hủy không tự thu.

Ví dụ 150.000/buổi; 6 có mặt, 1 vắng phép có phí, 1 trung tâm hủy → 7 ×150.000 =1.050.000. Học bù cho vắng phép không tăng thành 8 lượt phí. Đổi điểm danh vắng có phí sang miễn sau ghi sổ tạo điều chỉnh −150.000; nếu đã thu phải giải phân bổ trước.

## 7. Gói số buổi (D03)

- Bán gói tạo khoản phải thu độc lập và `session_package` với tổng buổi, giá, ngày hiệu lực/hết hạn. Không tự coi “đã ghi khoản phải thu” là “đã đóng tiền”.
- Theo D03, chỉ active khi phân bổ đủ tiền; cho học trước cần chủ bật ngoại lệ trên gói có audit. Gói tặng 0 đồng kích hoạt bằng quyết định miễn đã ghi nhận.
- Sổ gói ghi grant/use/restore/expire/transfer_out; mỗi thay đổi là delta nguyên, không sửa đè `remaining_sessions`. Gói dùng theo hạn gần hết trước, rồi id; chủ có thể chọn gói hợp lệ khác trước khi chốt.
- Gói còn = tổng delta. Không âm; không tự bán thêm khi hết. Cho học tiếp phải chọn phí buổi hoặc mua gói mới với xác nhận, không bỏ mất lượt tham dự.
- Ví dụ 12 buổi giá 1.800.000, hạn mức có phép=0, 6 có mặt +1 vắng phép → đã dùng 7, còn 5. Nếu hạn mức có phép=1 và đây là lần nghỉ có phép đầu tiên thì chỉ dùng 6, còn 6. Học bù cho lượt đã trừ không trừ lần hai; sửa lượt gốc cần tính lại hạn mức theo mục 7.1.
- Mỗi learning_unit tiêu hao tối đa 1 buổi ròng, kể cả bù khác lớp. Nếu buổi gốc do trung tâm hủy: chưa use; buổi thay thế hoàn thành mới use đúng 1.
- Gói hết hạn: phần quyền còn lại được đánh dấu hết hạn có log, không tự tịch thu/hoàn tiền hay tạo doanh thu mới. Cách xử lý tiền chưa dùng cần chủ duyệt theo D04/D05; báo cáo phân biệt “còn khả dụng” và “đã hết hạn”.

### 7.1. Giá gói và hạn mức nghỉ (R15 — yêu cầu bổ sung)

Mẫu cấu hình **khóa học/gói số buổi** gồm mã/tên, giá VNĐ, tổng buổi, hạn sử dụng tùy chọn, `excused_absence_allowance` (nghỉ có phép được miễn trừ buổi), `unexcused_absence_allowance` (nghỉ không phép được miễn trừ buổi). Hai hạn mức là số nguyên ≥0, bắt buộc chọn rõ; 0 nghĩa là vắng loại đó bị trừ ngay từ lần đầu, không mang nghĩa không giới hạn. Giá ≥0, tổng buổi >0. Cơ chế hạn mức áp dụng gói đếm buổi; phương thức phí khóa cố định ở mục 8 giữ cách tính tiền theo khóa.

Mẫu gói dùng lại được cho nhiều lớp. Khi HS mua, chụp giá, tổng buổi, hai hạn mức và chính sách vào gói riêng; chủ có thể cấu hình riêng trước khi phát hành. Đổi mẫu chỉ áp dụng lần mua mới, không tự đổi gói đang học. Mỗi lần mua là một gói/hạn mức mới, không cộng dồn hạn mức miễn phí giữa các gói, không tự reset theo tháng và không chuyển hạn mức chưa dùng sang gói khác.

Mẫu gói có ngưỡng `warning_from_session`: số buổi đã dùng để bắt đầu cảnh báo; 0 nghĩa là tắt. Ngưỡng được chụp vào gói học sinh lúc cấp gói. Khi số buổi đã dùng đạt ngưỡng, hồ sơ học sinh hiển thị trạng thái đã đến ngưỡng cảnh báo.

**Xác nhận mới nhất của người dùng ngày 07/12/2026 thay thế cách miễn riêng từng loại trước đây:** xếp tất cả điểm danh của gói theo ngày giờ buổi học rồi id. Đếm số nghỉ có phép và không phép; khi một bộ đếm vượt hạn mức tương ứng, bật trạng thái vi phạm. Ngay lần vắng vượt ngưỡng và mọi lần vắng sau đó đều trừ 1 buổi, kể cả loại nghỉ kia còn hạn mức. Đi học/đi muộn luôn trừ 1. Trạng thái vi phạm chỉ thuộc gói đó, không tự đặt lại theo tháng. Sửa điểm danh hồi tố hoặc hủy buổi phải tính lại toàn chuỗi, có thể làm mất trạng thái vi phạm nếu không còn vượt ngưỡng. Gắn gói nguồn rõ ràng ngay cả với lượt được miễn.

Ví dụ gói 24 buổi/2.400.000, cho nghỉ có phép 3 và không phép 2. Theo thứ tự: không phép lần 1 và 2 miễn; không phép lần 3 trừ 1 và bật vi phạm; có phép lần 1 sau đó vẫn trừ 1. Còn 22 buổi. Nếu sửa lần không phép đầu thành có mặt: buổi đó trừ 1, hai lần không phép còn lại và có phép lần 1 được miễn, còn 23. Điểm danh vẫn ghi **vắng**, không đổi thành có mặt hoặc tăng chuyên cần.

Buổi trung tâm hủy/ngày nghỉ/bảo lưu hợp lệ/buổi chưa chốt không dùng hạn mức và không trừ gói. Các lần hẹn học bù không làm tăng thêm bộ đếm vắng của buổi gốc. Nghỉ trong hạn mức không tự tạo quyền học bù miễn phí; HS còn quyền gói có thể học các buổi tiếp theo trong hạn gói, mỗi buổi có mặt trừ 1. Với lần vắng vượt hạn mức đã trừ, quyền bù nếu có vẫn theo chính sách đã chụp và không trừ lần hai.

Sửa điểm danh hoặc chốt bổ sung một buổi quá khứ phải tính lại thứ tự của **cả hai loại vắng trong gói**. Preview các lượt được/chưa được miễn thay đổi; ghi quyết định hạn mức và bút toán use/restore bù trừ, không sửa đè lịch sử. Khóa gói/unit trong transaction, kiểm số dư không âm; nếu không đủ buổi thì chặn chốt và yêu cầu chủ xử lý học trước/mua thêm/chọn cách tính khác theo quy tắc hết gói. Gói đã đóng/chuyển/hết hạn có ảnh hưởng liên quan phải được chủ xử lý quyết toán, không tự mở lại hoặc chỉnh gói mới.

## 8. Theo khóa

Lớp có tổng phí khóa và số buổi dự kiến tùy chọn; một nghĩa vụ cho một đợt ghi danh. Có thể chia nhiều hạn đóng bằng nhiều khoản phải thu installment có tổng bằng phí khóa; thu từng phần vẫn được. Không vừa lập cả phí khóa đầy đủ vừa lập các đợt chồng nhau.

Điểm danh không sinh thêm học phí theo buổi. Trung tâm hủy mà không dạy thay thế: giảm phần tương ứng trên tổng số buổi cam kết trong snapshot; chưa có số buổi cam kết thì chặn chốt điều chỉnh tự động, yêu cầu chủ xác định số tiền và lý do. Rút giữa khóa không tự hoàn toàn bộ; quyết toán phần đã học/chưa học và phí đã thỏa thuận bằng preview.

## 9. Khoản phải thu, thanh toán, ứng trước, công nợ

Gọi `D = tổng dòng phí + tổng điều chỉnh`, `A = tổng phân bổ có dấu`, `B = D − A`.

- `D ≥ 0`, `0 ≤ A ≤ D`, `B ≥ 0`. B là công nợ; không dùng max(0, ...) để che lỗi dữ liệu.
- Theo từng phiếu thu: `C = tiền thu − tổng hoàn liên kết phiếu − tổng phân bổ ròng từ phiếu ≥ 0`. Tổng C là ứng trước HS. Phần đã phân bổ chỉ hoàn sau khi được giải phân bổ.
- Tổng tiền ròng HS = tổng thu − tổng hoàn = tổng A + tổng C. Nợ gộp HS = tổng B; hiển thị C riêng, không tự bù nợ bằng số dư nếu chưa có phân bổ.
- Khoản thu draft được sửa/xóa mềm và khôi phục trước ghi sổ; posted không sửa tiền/dòng gốc. Void tạo điều chỉnh đưa D về 0, giải phân bổ về C, lưu reason; không xóa sổ. Có tiền thu thì chưa được kết luận đã hoàn tiền.
- Trạng thái dẫn xuất: unpaid (A=0,D>0), partial (0<A<D), paid (A=D,D>0), settled_zero (D=0); quá hạn khi B>0 và ngày địa phương hiện tại >due_date. Voided có dấu vết hủy riêng.
- Hạn đóng là ngày, hết ngày đó mới quá hạn; không thu phạt tự động.
- Thanh toán chọn HS → khoản/kỳ và số tiền → phương thức/người nộp/tham chiếu → preview phân bổ → xác nhận → phiếu. Một lần thu nhiều kỳ cùng HS là một phiếu và nhiều allocation. Tiền dư thành C sau xác nhận; không tự phát sinh nghĩa vụ mới.
- Thu cho nhiều con: thao tác giao diện có thể mở lần lượt, nhưng v1 lập phiếu riêng từng HS; nội dung chuyển khoản chung cần chủ chia số tiền thực nhận, tổng không vượt ngân hàng.
- Ưu tiên nợ cũ nhất chỉ là gợi ý, người thu xem trước và chốt. Mọi allocation phải cùng HS và tiền VNĐ.

Ví dụ: hai kỳ 800.000 và 1.000.000. Nhận 1.200.000 → phân bổ 800.000 +400.000, nợ 600.000, ứng trước 0. Nhận tiếp 1.000.000 →600.000 phân bổ, ứng trước 400.000. Khoản tháng sau 900.000 → dùng 400.000 ứng trước sau xác nhận, còn nợ 500.000; không tạo phiếu tiền mặt mới cho việc dùng ứng trước.

## 10. Giảm, điều chỉnh, hoàn và hủy giao dịch

Giảm là adjustment âm có lý do (số tiền hoặc % quy đổi thành VNĐ bằng half-up, chụp cơ sở tính), tăng là adjustment dương. Nếu D mới < A thì giải phân bổ đủ trước trong cùng transaction. Chỉ được giảm theo số tiền hợp lệ; không xóa khoản thu để “sửa sai”.

Ví dụ khoản 1.000.000 đã thu đủ, giảm 100.000: giải phân bổ ròng 100.000 và ghi adjustment −100.000 → D=A=900.000; C=100.000. Với schema đảo toàn dòng, allocation gốc +1.000.000 được đảo bằng −1.000.000 rồi lập allocation mới +900.000 trong cùng transaction, thay vì đảo một phần dòng gốc. Hoàn thực tế 100.000 → ghi refund liên kết phiếu thu, C=0. Nếu chưa chuyển tiền ra chỉ còn C, chưa phải đã hoàn.

Hoàn có thể nhiều lần; tổng refund không vượt phần còn của phiếu. Nếu hoàn tiền đã dùng trả học phí nhưng nghĩa vụ vẫn còn, phải giải phân bổ trước, B tăng tương ứng và hiển thị rõ. Nếu hủy nghĩa vụ phải thêm adjustment; refund tự nó không xóa nợ.

Nếu giải phân bổ/hoàn làm gói đã active không còn thu đủ, phải preview phần đã dùng và đóng băng quyền dùng tiếp cho tới khi thu đủ hoặc chủ cho ngoại lệ D03. Không xóa lượt học đã dùng để giả lập chưa sử dụng gói. Hoàn phần gói chưa dùng đồng thời giảm nghĩa vụ và đóng quyền tương ứng theo quyết toán, không chỉ trả tiền mà giữ nguyên toàn bộ quyền học.

Hủy phiếu đã ghi sai: giữ nguyên phiếu, ghi refund loại `reversal` cho toàn bộ phần tiền còn chưa hoàn và các allocation âm cần thiết; đánh dấu liên kết phiếu bị đảo, audit lý do. Chỉ cho đảo toàn bộ một phiếu chưa có hoàn trước đó; phiếu đã hoàn một phần xử lý hoàn số còn lại, không gán “hủy toàn bộ” lần nữa. Phiếu mới nếu thu lại có số khác. Không có nút DELETE giao dịch posted, không dùng cập nhật amount=0.

Chống double-click: `operation_requests` có key unique theo actor+operation+key, payload_hash để từ chối dùng lại key với nội dung khác; ghi operation/kết quả cùng transaction tiền. Khóa các khoản/phiếu theo id tăng dần, tính lại D/A/C, ghi sổ rồi commit. PDF lỗi không rollback tiền đã commit và không chạy lại thu.

## 11. Học bù (D07)

Mỗi quyền bù có `learning_unit_id`, deadline, trạng thái; nhiều lần hẹn được lưu nhưng tối đa một lần thực sự hoàn thành. Buổi gốc vẫn lưu vắng/hủy. Người tham gia buổi bù trỏ đơn vị gốc, không sinh learning_unit mới. Không dùng chỉ `makeup_of_session_id` vì mỗi HS trong một lớp có quyền khác nhau.

Nếu đơn vị gốc đã tính phí/trừ gói, hoàn thành bù không tính/trừ lại. Nếu do trung tâm hủy chưa tính, buổi thay thế chỉ ghi nhận đơn vị gốc đúng một lần. Nếu đã được miễn/hoàn phần gốc thì chủ chọn rõ buổi mới có phí hoặc miễn; không dùng quyền bù cũ để vừa nhận hoàn vừa học miễn.

Bù khác lớp kiểm quyền GV, lịch, sĩ số (nếu lớp cấu hình), cùng HS và loại nội dung phù hợp; không âm thầm chuyển gói sang lớp mới. Hủy một lịch bù chưa học trả quyền về eligible trong hạn, không sinh quyền thứ hai. Đã bù xong rồi sửa gốc cần preview tài chính và audit, không tự hoàn lại gói.

## 12. Bảo lưu, nghỉ và chuyển lớp

**Bảo lưu (D04):** ghi yêu cầu, khoảng ngày, lý do; xem trước các buổi/kỳ/gói; chủ duyệt. Đóng băng ghi danh trong khoảng đó, không chạm các lớp khác nếu không chọn. Phí buổi không phát sinh; phí tháng tính lại E rồi điều chỉnh; phí khóa quyết toán theo thỏa thuận snapshot. Gói giữ quyền chưa dùng, gia hạn bằng số ngày bảo lưu hợp lệ (đề xuất tối đa 90 ngày), không trừ buổi. Nợ trước bảo lưu còn nguyên. Quay lại kiểm tra lịch, lớp và hạn gói; bảo lưu chồng khoảng bị từ chối.

**Nghỉ học:** ngày hiệu lực kết thúc ghi danh, hủy tham gia buổi tương lai, dừng tạo phí mới. Liệt kê D/A/B/C và quyền gói; chủ quyết định giữ ứng trước/giảm phần chưa học/hoàn tiền. Không tự xóa nợ, không xóa hồ sơ/điểm danh/phiếu; tài khoản PH chỉ khóa nếu không còn con cần truy cập và chủ chọn.

**Chuyển lớp (D05):** transaction kết thúc ghi danh cũ và mở ghi danh mới cùng ngày hiệu lực, kiểm trùng lịch và lớp đích; giá mới có snapshot mới. Khoản cũ giữ ở lớp cũ, kỳ mới chỉ tính ngày/buổi thuộc lớp mới. Quyền bù cũ vẫn tham chiếu gốc, chủ chọn giữ/đổi lịch/hủy có lý do.

Gói không đổi số buổi ngang giá tự động. Ví dụ gói cũ 12 buổi/1.800.000, đã dùng 7, còn 5: giá trị chưa dùng đề xuất 750.000 (giả định thu đủ và không giảm); chủ duyệt adjustment −750.000 vào khoản cũ, giải phân bổ thành ứng trước, ghi transfer_out 5 buổi. Mua gói mới 10 buổi/2.000.000 và phân bổ 750.000 ứng trước → còn phải thu 1.250.000; kích hoạt theo D03. Nếu gói cũ chưa thu đủ/đã giảm, tính phần giá trị chưa dùng trên giá ròng snapshot, không hoàn vượt thực thu; phần giảm nợ chưa thu không trở thành tiền ứng trước.

Quy đổi tiền chưa dùng dùng tổng phí ròng × số buổi chưa dùng / tổng số buổi, làm tròn một lần; phần đã dùng là số tiền ròng còn lại để tổng không lệch. Hỗ trợ ghi đè số tiền chỉ với lý do/chủ xác nhận. Chuyển lớp không cần cấp hệ thống ví hoặc tỷ giá buổi phức tạp.

## 13. Công bố, thông báo và báo cáo

Bài học/nhận xét có draft/published; PH chỉ xem published của con hoặc bài chung trong buổi con có quyền tham gia. Ghi chú nội bộ không nằm trong payload PH. Không bắt buộc điểm số; mẫu nhận xét sao chép thành nội dung riêng có thể sửa, không đổi lịch sử khi đổi mẫu.

Thông báo chụp recipients tại lúc publish: theo toàn trung tâm/lớp/HS, trạng thái đọc theo từng user. Trước khi đọc lại vẫn kiểm liên kết hiện hành, thu hồi liên kết phải mất quyền; gửi không được hiểu là đã đọc. Sao chép Zalo là đưa văn bản vào clipboard để người dùng tự gửi, không tự gửi tin.

Dashboard ghi nhãn rõ: “phải thu kỳ” = D của khoản phát hành thuộc kỳ; “đã phân bổ” = A của cùng tập khoản; “công nợ” = B tính đến thời điểm chọn; “tiền thực thu” = tổng thu trừ hoàn theo ngày giao dịch. Biểu đồ mặc định là tiền thực thu, không tự gọi là doanh thu kế toán; không so trực tiếp số A theo kỳ với dòng tiền theo ngày như cùng một chỉ số.

Thu chi tùy chọn tổng hợp giao dịch học phí một lần cộng thu khác trừ chi/hoàn; không insert thêm bản sao tiền học phí vào bảng thu khác.

## 14. Xóa mềm và khôi phục trên web (R16 — yêu cầu bổ sung)

Mọi nút/API **Xóa** trên web đều chỉ đánh dấu `deleted_at`, `deleted_by`, `delete_reason`; giữ bản ghi, file và liên kết. Có danh sách **Đã xóa** và nút **Khôi phục**, lưu người/thời điểm/lý do vào audit. Không có xóa vĩnh viễn hoặc dọn thùng rác trên web. Tài khoản dùng cơ chế tương thích Shield, đồng thời khóa đăng nhập/thu hồi session; khôi phục không tự cấp lại quyền hoặc đăng nhập khi chưa kiểm tra trạng thái.

Xóa mềm khác với kết thúc lớp, rút HS, hủy buổi, hủy nghĩa vụ, hoàn/đảo tiền hoặc thu hồi liên kết guardian. Trước khi xóa đối tượng đang hoạt động, phải preview phụ thuộc và yêu cầu hoàn tất chuyển/kết thúc/hủy phù hợp; không cascade xóa hàng loạt HS/điểm danh/tiền theo lớp. HS còn học phải xử lý ghi danh trước; lịch/buổi có điểm danh hoặc tiền phải qua nghiệp vụ hủy/điều chỉnh trước khi ẩn.

Đối tượng đã xóa không xuất hiện trong danh sách chọn cho nghiệp vụ mới. Lịch sử, công nợ, tổng tiền, quyền buổi và báo cáo kiểm toán **vẫn bao gồm dữ liệu đã ghi sổ**, dù chứng từ hoặc master liên quan bị đánh dấu xóa. Phiếu đã ghi sổ không bị biến mất khỏi sổ tiền: nút Xóa chỉ ẩn khỏi danh sách làm việc, không hoàn/giảm/xóa nợ. UI phải giải thích rõ và vẫn cho chủ truy vết chứng từ qua lịch sử/thùng rác; audit và bút toán sổ không có thao tác Xóa độc lập. File đã xóa vẫn giữ để khôi phục nhưng tải phải kiểm quyền; không public hóa file trong thùng rác.

Khôi phục giữ nguyên id/mã/snapshot và liên kết, kiểm cha còn tồn tại/chưa xóa, quyền user và xung đột lịch/nghiệp vụ trước khi thực hiện. Mã/unique vẫn được giữ khi xóa mềm; không tái sử dụng mã hoặc tự tạo tài khoản/quan hệ trùng. Nếu cha đã xóa, phục hồi cha trước hoặc phục hồi một tập phụ thuộc được chủ duyệt, không phục hồi cascade âm thầm. Khôi phục bản ghi không tự hồi sinh buổi đã hủy, ghi danh đã kết thúc, giao dịch đã đảo, thông báo đã thu hồi hoặc quyền gói đã quyết toán; muốn đổi trạng thái nghiệp vụ phải dùng thao tác riêng có audit. Thực hiện trong transaction, submit lặp không tạo tác động hai lần.


## 18. Các thao tác gói đang triển khai (10/12/2026)

- Học tiếp: tạo đăng ký độc lập, chụp giá/hạn mức hiện tại và tạo khoản phải thu mới; giữ nguyên ca và lịch sử gói cũ. Mua sớm cần xác nhận gói cũ còn buổi. Không tự sao chép tiền đã đóng. Gói hết buổi được đánh dấu hoàn thành khi học tiếp; quyền bù hợp lệ của gói cũ vẫn có thể sử dụng.
- Điều chỉnh học phí: nhập tổng học phí đúng, lý do và hạn đóng. Chỉ ghi chênh lệch vào receivable_adjustments; giá snapshot gói không thay đổi. Nếu tổng mới thấp hơn tiền đã phân bổ, giải phóng phần thừa thành tiền dư. Có thao tác phân bổ tiền dư vào gói khác của cùng học sinh; không phát sinh tiền thu mới.
- Hoàn tiền thực tế tách với giảm phí và hủy phiếu nhập sai. Hoàn chỉ đến số thực thu chưa hoàn; giải phóng phân bổ nếu cần, ghi chứng từ refund có phiếu gốc. Hoàn không tự giảm nghĩa vụ nên công nợ có thể tăng; biểu mẫu xem trước nêu rõ. Gói hiện tại vốn được chủ duyệt cho học trước tiếp tục theo quyết định kích hoạt đó. Phiếu đã hoàn thực tế không được sửa/xóa theo luồng hủy phiếu sai.
- Bảo lưu áp dụng toàn bộ ca của học sinh, ngày bắt đầu/ngày kết thúc đều tính trong khoảng nghỉ. Chỉ từ hôm nay, theo max_hold_days; không chồng khoảng, không có điểm danh đã ghi hoặc lịch học bù cần xử lý. Không tính vắng, không trừ buổi, không giảm nợ. Gói số buổi hiện không có ngày hết hạn nên giữ số buổi còn lại, không cần sửa ngày hết hạn. Trở lại học từ hôm nay giữ lịch sử bảo lưu đã qua.
- Học bù: chỉ lần vắng có phép đã bị trừ một buổi mới có quyền bù miễn trừ; lần vắng được miễn chưa trừ buổi tiếp tục dùng buổi gói bình thường. Chọn ca/ngày cụ thể còn trong makeup_days tính từ buổi gốc, trước giờ bắt đầu, không bảo lưu/ngày nghỉ, kiểm tra chỗ trống/trùng giờ. Một buổi gốc tối đa một quyền bù đang xếp/hoàn thành. Học bù không cần ghi danh giả, không tăng hạn mức vắng và không trừ thêm buổi. Hủy lịch chưa học cho phép xếp lại trong hạn. Sửa buổi gốc làm mất điều kiện bù bị chặn đến khi xử lý lịch bù.
- Chuyển gói áp dụng hôm nay: giá trị chưa dùng = tổng học phí ròng hiện tại × số buổi chưa dùng / tổng buổi, làm tròn VNĐ. Giảm nghĩa vụ gói cũ bằng phần chưa dùng; chỉ tiền thực đóng vượt nghĩa vụ còn lại trở thành số dư. Tạo gói mới theo giá/hạn mức hiện tại, phân bổ phần tiền vừa giải phóng vào gói mới tối đa học phí mới. Tiền dư có sẵn giữ riêng để chủ chọn sử dụng. Gói cũ đóng quyền dùng tiếp, vẫn giữ điểm danh/công nợ. Không chuyển khi còn quyền bù đã xếp/đã hoàn thành hoặc điểm danh hôm nay/tương lai chưa xử lý.
- Ngày nghỉ: toàn trung tâm hoặc một ca, khoảng ngày bao gồm hai đầu. Xem trước các buổi đã mở sẽ hủy, chặn nếu có điểm danh hoặc lịch bù chưa xử lý. Không mở/điểm danh/xếp bù trong ngày nghỉ. Xóa mềm có Khôi phục; xóa ngày nghỉ không tự mở lại buổi đã hủy. Thêm/sửa chỉ cho khoảng nghỉ từ hôm nay. Khôi phục kiểm tra lại các buổi bị ảnh hưởng và chặn nếu đã có điểm danh/lịch bù, không thay lịch sử điểm danh đã ghi.
- Mỗi thao tác có modal nhập → xem trước → xác nhận, lý do, người thực hiện, audit và mã chống lặp. Xác nhận kiểm tra lại dữ liệu; bản xem trước hết hạn sau 30 phút hoặc khi trạng thái/sổ tiền liên quan đã đổi.
