# Thiết kế database logic và ràng buộc

## Bản 0.7 — tạo ca nhanh và đăng ký từng ngày

Migration CreateScheduleBatches thêm bảng schedule_batches: id BIGINT PK, request_key CHAR(32) unique, payload_hash SHA-256, class_ids JSON lưu dạng TEXT, actor_id FK users, created_at UTC. Dùng chống tạo hàng loạt trùng khi submit/retry; hash khác trên khóa đã dùng bị từ chối. Các ca vẫn ghi classes/class_schedules/class_teachers và dùng xóa mềm/khôi phục hiện có.

Đăng ký từng ngày tái dùng enrollments với starts_on=ngày học, ends_on=ngày kế tiếp (mốc cuối loại trừ), status=active. Hủy trước giờ học giữ bản ghi, status=withdrawn và ends_on=starts_on; audit lưu trước/sau/lý do. Khoảng rỗng không tính vào capacity, overlap hoặc roster; có thể đặt lại bằng bản ghi mới. Không có booking trùng hiệu lực cho cùng HS/ca/ngày vì transaction và kiểm khoảng. Lịch lặp tuần giữ khoảng hiệu lực dài cũ; phân biệt qua khoảng ngày, không thêm hai nguồn roster độc lập. Sau này phát sinh tài chính phải bỏ qua khoảng đã hủy và không suy diễn có khoản phải thu chỉ vì có đăng ký lịch.

## Schema chạy thật bản 0.6 — gói, ca, điểm danh, import

Điều chỉnh 0.6.2 không đổi schema: expected_sessions ở classes là trường cũ, không còn xuất hiện trên form/hồ sơ ca; update không gửi trường này giữ nguyên giá trị đã lưu. Xếp nhiều ca chỉ ghi enrollments/audit trong transaction, không ghi student_packages/package_entries hoặc giả lập mua thêm gói. Mỗi ca vẫn dùng các bảng classes/class_schedules hiện có.

Migration additive `CreateSessionPackages` giữ dữ liệu hiện có; không sửa bảng Shield. Các bảng dưới đây là triển khai hiện tại, phần thiết kế mở rộng phía sau chưa phải toàn bộ schema đã chạy:

| Bảng | Nguồn sự thật / ràng buộc |
|---|---|
| course_packages | Mã KH bằng sequence khóa, tên, giá BIGINT nguyên, tổng buổi, excused_allowance/unexcused_allowance; version, actor, xóa mềm/khôi phục; mã vẫn unique khi xóa |
| student_packages | Thuộc student_id, không phụ thuộc một enrollment; FK mẫu, snapshot tên/giá/tổng buổi/hạn mức, starts_on, lý do chủ phê duyệt quyền học; request_key unique chống cấp trùng. Chưa phải khoản phải thu/phiếu thu |
| class_schedules | FK classes, weekday 1–7, giờ địa phương trong ngày, effective_from bao gồm/effective_to loại trừ. Thay lịch đóng phiên bản cũ và thêm mới; giữ toàn bộ lịch sử |
| teaching_sessions | Snapshot giờ UTC, ngày ca địa phương, unique(class_id,session_date); scheduled/cancelled, version, actor/lý do hủy. Chủ mở buổi theo lịch bằng POST |
| attendance_records | Unique(session_id,student_id); FK gói nguồn bắt buộc cả lượt vắng miễn; trạng thái gốc, charged là kết quả tính lại, version/actor/lý do sửa |
| package_entries | Sổ delta tiêu hao (+1) / hoàn lại (-1), FK attendance và gói, actor/thời điểm/lý do; chỉ thêm, không sửa/xóa. Còn = student_packages.total_sessions − SUM(delta) |
| student_imports | Token 256 bit unique, actor sở hữu, payload xem trước trong DB riêng tư, created_at/completed_at; xác nhận trong 60 phút, đánh dấu hoàn tất cùng transaction nhập |

Mọi thay đổi khóa users theo id cùng thứ tự với nền tài khoản, sau đó khóa gói; transaction InnoDB kiểm số dư không âm. Sửa điểm danh tính lại toàn bộ gói theo teaching_sessions.starts_at/id; vượt một hạn mức bật vi phạm cho mọi lần vắng sau, hủy buổi bỏ khỏi cả bộ đếm và tiêu hao. Đổi gói điểm danh ghi hoàn gói cũ và tính gói mới cùng transaction.

Ca có nhiều ngày cùng giờ; giờ khác nhau tạo ca riêng. Kiểm trùng GV/HS theo hiệu lực và giờ; hai ca sát giờ không trùng. Khi mở buổi kiểm thêm snapshot các buổi đã mở. Roster theo ghi danh tại ngày buổi; không tự đánh vắng dòng chưa điểm danh. Chưa có learning_unit/học bù, ngày nghỉ hàng loạt, hạn dùng gói hoặc sổ thu tiền; không suy diễn các tính năng này từ phần thiết kế phía dưới.

Thiết kế 0.2 đã duyệt. GĐ1 đã migrate Shield/settings và các bảng nền files/center_settings/staff_profiles/audit_logs/user_security, thêm metadata xóa mềm user. Các bảng đào tạo/tài chính bên dưới vẫn là thiết kế cho GĐ2–5; không hiểu là toàn bộ schema đã triển khai. Schema chạy thật lấy từ migration tương ứng.

GĐ2a đã có migration CreateTrainingDirectory cho document_sequences/students/guardians/student_guardians/classes/class_teachers/enrollments. Metadata actor/version/deleted áp dụng các master; assignment/link/enrollment có lịch sử đóng hiệu lực và audit, không DELETE. avatar_file_id, giá/phí, terms/holds, lịch/điểm danh chưa tạo ở bước này, sẽ bổ sung bằng migration sau; không suy ra các cột thiết kế dưới đây đều đã chạy. Các ngày hiệu lực enrollment/assignment lưu mốc cuối loại trừ; UI nhập ngày cuối bao gồm được đổi sang ngày kế tiếp ở Service.

Bổ sung triển khai nền: user_security có PK/FK user_id INT UNSIGNED→users và version INT mặc định 1 để thu hồi phiên. staff_profiles ở GĐ1 dùng user_id làm PK/FK thay id riêng; lưu tên hiển thị cho mọi tài khoản, thay đổi quan trọng được audit. Chưa có điểm chạm sử dụng PK khác nên giữ cấu trúc tối giản này. Các trường/nghiệp vụ mở rộng sẽ bổ sung bằng migration phiên bản sau, không sửa system/ hoặc migration của gói.

## 1. Quy ước chung

- MySQL/MariaDB, InnoDB; utf8mb4/utf8mb4_unicode_ci để dùng chung hai hệ. Mức phiên bản cụ thể kiểm tra tại Giai đoạn 1; không dựa vào tính năng chỉ có một engine.
- PK `id BIGINT UNSIGNED AUTO_INCREMENT` trừ bảng Shield và bảng ghi rõ PK khác. FK sang Shield phải đúng kiểu PK `users.id` của phiên bản cài thực tế, không ép BIGINT nếu Shield dùng INT.
- Ký hiệu: `id` theo quy ước PK; `ref→table` là FK NOT NULL, `ref?→table` nullable; `str(n)` VARCHAR(n); `text` TEXT; `json` là JSON logic (native JSON hoặc LONGTEXT được validate); `date` DATE; `dt` DATETIME; `int` INT có dấu; `money` BIGINT có dấu (VNĐ nguyên); `bool` TINYINT 0/1. Trường không có `?` là NOT NULL; trường `text?` có thể rỗng/null. Giá trị mặc định phải khai báo rõ khi viết migration, không dùng chuỗi rỗng thay ngày.
- Bảng master có `created_at dt, updated_at dt, created_by?→users, updated_by?→users, version int=1`. Bảng sự kiện/sổ có `created_at dt, created_by→users` và không updated_at; actor từ session, tác vụ CLI dùng user kỹ thuật vô hiệu hóa đăng nhập. `audit_logs.actor_id` nullable chỉ cho sự kiện đăng nhập chưa xác định user.
- Thời điểm dt lưu UTC trong ứng dụng và DB connection, không trông chờ timezone hệ điều hành. Lịch mẫu dùng thứ/giờ địa phương Asia/Ho_Chi_Minh; buổi được đổi sang UTC khi sinh. DATE (kỳ, sinh nhật, ngày hiệu lực/hạn đóng) là ngày nghiệp vụ Việt Nam, không chuyển timezone. UTC→local trước lọc “hôm nay”.
- Trạng thái dùng VARCHAR(24) với allowlist ở Service; CHECK được dùng nếu engine hỗ trợ/enforce nhưng không thay validation. Chỉ timestamp không thay thế lịch sử nghiệp vụ.
- FK ON DELETE RESTRICT cho user, học sinh, lớp, tài chính và audit; không cascade làm mất lịch sử. Mọi thao tác Xóa trên web (kể cả draft) là xóa mềm và có khôi phục, không DELETE vật lý. Bảng đối tượng có chức năng Xóa thêm `deleted_at? dt, deleted_by?→users, delete_reason? text`; khôi phục ghi audit và xóa dấu deleted, không thay id hoặc trạng thái nghiệp vụ. Index(deleted_at,id) cho danh sách/thùng rác. Thay `archived_at` ở students/guardians/classes bằng bộ trường deleted chung, không giữ hai cờ ẩn trùng chức năng.
- Model danh sách/chọn mặc định loại deleted; truy vấn lịch sử, công nợ và sổ đã ghi nhận phải chủ động bao gồm deleted để không mất số tiền/quyền buổi. Unique/FK vẫn giữ nguyên với bản xóa mềm. Không soft-delete độc lập audit, allocations, adjustments, package_entries hoặc revision; chúng là sổ bất biến và được giữ khi đối tượng cha bị ẩn. Bảng Shield dùng cơ chế tương thích phiên bản gói, không chỉnh vendor; user xóa mềm phải khóa và thu hồi session, khôi phục được kiểm quyền/trạng thái riêng.
- UQ = unique index; IX = index thường. Tất cả FK đều có index. Chuỗi key/mã nghiệp vụ ASCII có collation phân biệt khi cần; mã được chuẩn hóa uppercase. Không dùng số điện thoại làm PK hoặc tự nhận dạng quan hệ gia đình.

## 2. Xác thực và cấu hình

| Bảng | Trường riêng ngoài quy ước | Ràng buộc/chỉ mục |
|---|---|---|
| users, auth_* (Shield) | user/identity/group/permission/session/token theo gói thực tế | Không tự tạo lại schema auth; app không lưu password ở guardians/teachers; đối chiếu FK sau cài |
| staff_profiles | user_id→users, display_name str(150), phone? str(20), status str(24) | UQ(user_id); chủ có thể là GV đứng lớp; không cần bản ghi GV tách biệt |
| user_security | user_id→users (PK thay id riêng), version int=1 | Bổ sung GĐ1; mỗi tài khoản một version phiên, tăng khi khóa/xóa/reset/đổi quyền/password; so với session ở mọi request bảo vệ |
| center_settings | id=1, name str(200), address? text, phone? str(20), contact? text, logo_file_id?→files, brand_color str(7), bank_code? str(20), bank_account? str(40), bank_holder? str(150), receipt_template json, defaults json, feature_flags json | PK cố định 1; Service cấm bản ghi thứ hai; cấu hình JSON có schema/allowlist, không nhét mật khẩu/API key vào đây |
| document_sequences | key str(50), next_value BIGINT UNSIGNED | UQ(key); khóa FOR UPDATE để sinh mã HS/lớp/phiếu; không SELECT MAX+1; số đã cấp không tái sử dụng |
| files | storage_key str(200), original_name str(200), mime str(100), size_bytes BIGINT UNSIGNED, sha256 str(64), visibility str(24), uploaded_by→users, created_at dt | UQ(storage_key); owner được xác định bằng quan hệ bảng tham chiếu, không tin owner từ client |
| operation_requests | actor_id→users, operation str(60), request_key str(64), payload_hash str(64), result_type str(40), result_id BIGINT UNSIGNED, created_at dt | UQ(actor_id,operation,request_key); kết quả ghi cùng transaction, retry trả cùng resource; bảng này không có actor chung trùng lặp |
| audit_logs | actor_id?→users, action str(80), target_type str(60), target_id? BIGINT UNSIGNED, before_data? json, after_data? json, reason? text, request_id str(64), created_at dt | IX(target_type,target_id,created_at), IX(actor_id,created_at); không FK polymorphic; allowlist loại đích tại Service; dữ liệu nhạy cảm được che/lược |

## 3. Học sinh, gia đình và ghi danh

| Bảng | Trường riêng | Ràng buộc/chỉ mục |
|---|---|---|
| students | code str(30), full_name str(150), birth_date? date, avatar_file_id?→files, school_name? str(200), grade? str(30), started_on date, status str(24), notes? text | UQ(code); IX(status,started_on), IX(full_name); tên có thể trùng |
| guardians | user_id?→users, full_name str(150), phone str(20), notes? text | UQ(user_id); IX(phone), không unique phone vì số liên hệ chung; chuẩn hóa số khi tìm |
| student_guardians | student_id→students, guardian_id→guardians, relationship str(50), is_primary bool, linked_at dt, revoked_at? dt | UQ(student_id,guardian_id); IX(guardian_id,revoked_at); relink cập nhật trạng thái và audit, không mất lịch sử thu hồi |
| classes | code str(30), name str(150), subject_name str(100), learning_mode str(24), starts_on date, ends_on? date, expected_sessions? int, capacity? int, status str(24), notes? text | UQ(code); IX(status,starts_on); cuối≥đầu; mode individual/group; không FK khóa/phòng bắt buộc |
| class_teachers | class_id→classes, user_id→users, starts_on date, ends_on? date, is_primary bool | UQ(class_id,user_id,starts_on); chỉ staff hợp lệ; Service ngăn khoảng phân công chồng dư thừa |
| package_templates | code str(30), name str(150), price money, total_sessions int, valid_days? int, excused_absence_allowance int, unexcused_absence_allowance int, active bool | UQ(code); price≥0, total_sessions>0, hai hạn mức≥0, 0=không miễn; cấu hình dùng lại nhiều lớp; có xóa mềm/khôi phục |
| fee_policies | class_id→classes, package_template_id?→package_templates, effective_from date, effective_until? date, method str(24), amount money, package_sessions? int, package_valid_days? int, due_day? int, absence_rules json, proration_rule str(40), makeup_days int, notes? text | IX(class_id,effective_from); method monthly/per_session/package/course; amount≥0, gói cần số buổi>0; phiên bản đã dùng không sửa; template chỉ nguồn cấu hình, snapshot giữ giá/hạn mức |
| enrollments | student_id→students, class_id→classes, starts_on date, ends_on? date, status str(24), previous_enrollment_id?→enrollments, notes? text | IX(student_id,class_id,starts_on), IX(class_id,status); Service khóa student và kiểm không chồng ghi danh cùng lớp; tái học tạo đợt mới, không UQ(student,class) |
| enrollment_terms | enrollment_id→enrollments, fee_policy_id→fee_policies, effective_from date, effective_until? date, price_override? money, policy_snapshot json | UQ(enrollment_id,effective_from); không chồng khoảng; snapshot đủ phương thức/giá/quy tắc; null override dùng mặc định, 0 là miễn |
| enrollment_holds | enrollment_id→enrollments, starts_on date, ends_on date, status str(24), reason text, approved_by?→users, approved_at? dt, resumed_on? date | IX(enrollment_id,starts_on,ends_on); ngày kết thúc loại trừ, ends>starts; Service khóa ghi danh ngăn chồng |

Lịch sử chuyển/trạng thái ở enrollments + holds + audit. Điện thoại phụ huynh hiển thị từ guardians qua liên kết, không sao chép vào students rồi cập nhật lệch.

## 4. Lịch, buổi thực tế và học bù

| Bảng | Trường riêng | Ràng buộc/chỉ mục |
|---|---|---|
| time_slots | name str(80), start_time TIME, end_time TIME, active bool | end>start; v1 không có ca qua đêm |
| schedule_rules | class_id→classes, time_slot_id?→time_slots, weekday int, start_time TIME, end_time TIME, effective_from date, effective_until? date, timezone str(64), retired_at? dt | IX(class_id,effective_from); weekday 1–7; chụp giờ để sửa ca không đổi mẫu đã có |
| holidays | class_id?→classes, starts_on date, ends_on date, title str(150) | IX(starts_on,ends_on); class null là toàn trung tâm; ngày cuối loại trừ |
| sessions | class_id→classes, schedule_rule_id?→schedule_rules, occurrence_key str(100), starts_at dt, ends_at dt, status str(24), is_manual_override bool, original_starts_at dt, cancelled_reason? text, completed_at? dt | UQ(occurrence_key); IX(class_id,starts_at), IX(status,starts_at); end>start; key mẫu+ngày gốc, buổi lẻ dùng UUID |
| session_teachers | session_id→sessions, user_id→users | UQ(session_id,user_id); chụp GV được giao buổi, hỗ trợ dạy thay có audit |
| learning_units | student_id→students, enrollment_id→enrollments, origin_session_id→sessions, enrollment_term_id→enrollment_terms, billing_method str(24), chargeable bool, makeup_allowed bool, policy_snapshot json, resolved_at? dt | UQ(student_id,origin_session_id); IX(enrollment_id); điểm neo tài chính gốc, không copy khi bù |
| session_participants | session_id→sessions, student_id→students, enrollment_id→enrollments, learning_unit_id→learning_units, makeup_entitlement_id?→makeup_entitlements, participation_type str(24) | UQ(session_id,student_id); IX(learning_unit_id); original/makeup; enrollment có thể là lớp gốc khi bù khác lớp |
| attendances | session_participant_id→session_participants, status str(24), note? text, marked_at dt, marked_by→users | UQ(session_participant_id); UNIQUE participant(session,student) gián tiếp đảm bảo 1 điểm danh/HS/buổi; chưa ghi nhận = chưa có row |
| attendance_revisions | attendance_id→attendances, before_status str(24), after_status str(24), before_note? text, after_note? text, reason text | Sổ bất biến; IX(attendance_id,created_at); lần ghi đầu nằm attendance+audit |
| leave_requests | student_id→students, session_id→sessions, guardian_id→guardians, reason text, status str(24), decided_by?→users, decided_at? dt, decision_note? text | UQ(student_id,session_id); sửa/gửi lại cùng record có audit; kiểm quyền guardian và roster |
| makeup_entitlements | learning_unit_id→learning_units, expires_on date, status str(24), fulfilled_participant_id?→session_participants, reason text | UQ(learning_unit_id), UQ(fulfilled_participant_id); một quyền/gốc/HS; lịch hẹn ở participants; khóa entitlement ngăn bù hoàn thành hai lần |

Vòng FK participants ↔ entitlement: tạo các bảng trước rồi thêm FK nullable bằng migration kế tiếp; tạo unit → entitlement (fulfilled=null) → participant → chỉ set fulfilled khi thực học. Kiểm cùng student và cùng learning_unit ở Service; các composite FK bổ sung khi hữu ích nhưng không thay kiểm tra đa bảng.

Danh sách tháng chụp buổi dự kiến trong snapshot khoản thu; learning_units tạo khi chụp roster/phát hành kỳ cho học sinh, không bắt buộc đợi điểm danh. Việc canceled rồi dạy thay dùng cùng unit và thay đổi tính phí có adjustment.

## 5. Tài chính — sổ độc lập

| Bảng | Trường riêng | Ràng buộc/chỉ mục |
|---|---|---|
| billing_periods | code str(40), starts_on date, ends_on date, status str(24), closed_at? dt, closed_by?→users | UQ(code); monthly YYYY-MM; cuối loại trừ; đóng kỳ chặn phát sinh thông thường, chủ mở lại có audit hoặc điều chỉnh kỳ sau |
| receivables | student_id→students, enrollment_id?→enrollments, billing_period_id?→billing_periods, document_no str(40), generation_key str(150), due_on date, state str(24), posted_at? dt, voided_at? dt, snapshot json | UQ(document_no), UQ(generation_key); IX(student_id,due_on), IX(billing_period_id,state); state draft/posted/voided, tình trạng paid dẫn xuất |
| receivable_lines | receivable_id→receivables, learning_unit_id?→learning_units, description str(250), method str(24), quantity int, unit_price money, amount money, calculation_snapshot json | UQ(learning_unit_id), IX(receivable_id); số tiền không âm; monthly aggregate có unit null và snapshot IDs/căn cứ; per_session dùng một dòng/unit |
| receivable_adjustments | receivable_id→receivables, learning_unit_id?→learning_units, delta money, reason text, adjustment_key str(150), reverses_adjustment_id?→receivable_adjustments | UQ(adjustment_key), UQ(reverses_adjustment_id); delta≠0, reversal đúng −delta gốc; IX(receivable_id,created_at) |
| cash_transactions | student_id→students, receipt_no str(40), kind str(24), amount money, method str(24), occurred_at dt, parent_receipt_id?→cash_transactions, refund_type? str(24), reference? str(150), payer_name str(150), reason? text, receipt_snapshot json | UQ(receipt_no); IX(student_id,occurred_at), IX(parent_receipt_id), IX(method,occurred_at); receipt/refund; amount>0; refund bắt buộc parent là receipt cùng HS, refund_type ordinary/reversal |
| payment_allocations | receipt_id→cash_transactions, receivable_id→receivables, amount_delta money, reverses_allocation_id?→payment_allocations, allocation_key str(150), reason? text | UQ(allocation_key), UQ(reverses_allocation_id); IX(receivable_id), IX(receipt_id); dương phân bổ mới, âm đảo **toàn bộ** row gốc; row gốc lớn cần đảo toàn bộ rồi phân bổ lại phần giữ, tất cả trong transaction |
| session_packages | student_id→students, receivable_line_id→receivable_lines, package_template_id?→package_templates, total_sessions int, price_snapshot money, excused_absence_allowance int, unexcused_absence_allowance int, policy_snapshot json, starts_on date, expires_on? date, status str(24), early_activation_by?→users, early_activation_reason? text | UQ(receivable_line_id); IX(student_id,status,expires_on); hạn mức nguyên≥0 chụp lúc mua, không reset tháng; pending/active/frozen/exhausted/expired/transferred; tổng quyền tính từ entries |
| package_absences | package_id→session_packages, learning_unit_id→learning_units, absence_type str(24), ordinal int, allowance_snapshot int, exempt_from_deduction bool, is_active bool, decision_snapshot json | UQ(learning_unit_id); IX(package_id,absence_type,is_active,ordinal); master có version/audit, không xóa độc lập; lưu cả lượt miễn không có package_entry vì delta=0; sửa thành có mặt đặt is_active=false, chỉ lượt active dùng bộ đếm; sửa attendance tính lại thứ tự trong transaction |
| package_entries | package_id→session_packages, learning_unit_id?→learning_units, entry_type str(24), delta_sessions int, operation_key str(150), reverses_entry_id?→package_entries, reason text | UQ(operation_key), UQ(reverses_entry_id); IX(package_id,created_at), IX(learning_unit_id); grant/use/restore/expire/transfer_out; delta≠0 |

Không có `payments.balance` hoặc `students.debt` là nguồn sự thật thứ hai. Tổng hợp bằng truy vấn sổ; cache về sau chỉ là dữ liệu có thể rebuild. Không có bảng ví độc lập cho ứng trước.

### 5.1. Khóa nghiệp vụ và tính lặp an toàn

- Phí tháng: `monthly:{enrollment}:{YYYY-MM}`; phí khóa: `course:{enrollment}:installment:{n}`; gói: `package:{sale_uuid}`; phí buổi: `session-batch:{enrollment}:{batch_uuid}` và UQ line.learning_unit_id ngăn thu lại từng buổi. Giá riêng/đổi term không tạo kỳ tháng thứ hai, dùng snapshot đoạn và adjustment.
- Batch chuẩn bị preview rồi transaction ghi; lỗi unique trả lại bản đã tạo khi cùng payload, khác nội dung yêu cầu xem lại. `operation_requests` bảo vệ submit, không thay unique business key.
- Các bản ghi đã void vẫn giữ generation_key; không tái sinh khoản phải thu đã hủy bằng cron. Muốn sửa phải điều chỉnh/reopen có log hoặc nghĩa vụ khác được chủ xác nhận.
- Sinh lịch có UQ occurrence_key; khi thay mẫu phải kiểm trùng ở cấp lớp/buổi hiện hữu và cắt hiệu lực mẫu cũ, không chỉ dựa vào rule_id mới.

### 5.2. Các kiểm tra liên bảng bắt buộc trong transaction

| Bất biến | Cách bảo vệ |
|---|---|
| A cùng student với D và receipt | Kiểm FK chain và khóa receivable/receipt trước ghi; không tin student_id client |
| A≥0, D≥A, C≥0 | Tính tổng có dấu sau khóa; từ chối vượt số dư; khóa HS để tuần tự thao tác tiền cùng HS |
| Refund không vượt tiền receipt còn lại | Khóa receipt; parent không phải refund; không hoàn receipt bị đảo; reversal chưa có refund trước đó |
| Allocation âm không đảo âm/lần hai | self FK, UQ(reverses_allocation_id), amount_delta đúng âm của dòng dương; cần giải một phần thì đảo toàn bộ và ghi dương phần giữ |
| Một buổi gói ròng/unit | Khóa learning_unit và package; tổng use/restore của unit tối đa 1; đổi gói phải đảo use cũ trước; không UNIQUE đơn giản cản restore rồi use lại |
| Hạn mức nghỉ gói R15 | Khóa package; xếp theo ngày giờ gốc/id; vượt một hạn mức bật vi phạm, từ lượt đó mọi lần vắng đều trừ 1 kể cả loại kia còn hạn mức. Không tính hủy/bảo lưu/bù; sửa quá khứ tính lại, use/restore có log, không âm gói |
| Gói kích hoạt đúng D03 | Kiểm allocation của khoản chứa dòng gói; mỗi gói là khoản riêng v1 để không suy diễn phân bổ cấp dòng; miễn phí cần chủ duyệt |
| Đổi attendance/bảo lưu/chuyển giữ tài chính nhất quán | Ghi revision, adjustment, allocation/package entries và audit cùng transaction hoặc chặn chốt đến khi chủ quyết định |
| Phí tháng chỉ có E hợp lệ | Snapshot N và danh sách buổi, tính tổng mục tiêu và delta, khóa receivable; đơn vị bù không tạo E thứ hai |

Tất cả thao tác tiền dùng PHP 64-bit và giới hạn miền tiền tại validation (đề xuất ≤1.000.000.000.000 VNĐ/chứng từ, kiểm tổng/tích không tràn). Frontend không tính nguồn sự thật. Test concurrency bằng hai kết nối InnoDB thật.

### 5.3. Đối soát

Chạy truy vấn rà soát: khoản D<0/A<0/A>D; receipt C<0; tổng thu−hoàn−A−C≠0; gói âm; unit trừ >1; refund trỏ HS khác; học bù hoàn thành >1/unit. Mọi vi phạm phải bằng 0 trước nghiệm thu. Report thu tiền theo cash.occurred_at, công nợ theo nghĩa vụ và phân bổ đến cutoff. Để xem công nợ lịch sử, lọc tất cả dòng/điều chỉnh/phân bổ theo created_at≤cutoff, không chỉ dùng state hiện tại; snapshot giữ ngày phát hành, trạng thái void và audit để tái dựng.

## 6. Tiến trình và truyền thông

| Bảng | Trường riêng | Ràng buộc/chỉ mục |
|---|---|---|
| lesson_records | session_id→sessions, learned_content text, next_content? text, homework? text, class_comment? text, state str(24), published_at? dt | UQ(session_id); draft/published |
| student_feedback | student_id→students, session_id?→sessions, enrollment_id→enrollments, report_month? date, content text, score? DECIMAL(5,2), internal_note? text, state str(24), published_at? dt | IX(student_id,created_at), IX(enrollment_id,session_id); ít nhất session hoặc report_month; nhiều nhận xét được phép, không bắt buộc score |
| evaluation_criteria | name str(100), training_type str(100), scale_type str(24), min_score? DECIMAL(5,2), max_score? DECIMAL(5,2), active bool | Tiêu chí đã dùng được archive, không xóa; v1 dùng scale_type + mức số/văn bản, chưa tạo bảng thang điểm riêng |
| feedback_evaluations | feedback_id→student_feedback, criterion_id→evaluation_criteria, numeric_value? DECIMAL(5,2), text_value? text, criterion_snapshot json | UQ(feedback_id,criterion_id); đúng một kiểu giá trị theo scale |
| feedback_templates | name str(100), training_type? str(100), content text, active bool | Không dùng template làm nguồn nội dung lịch sử |
| lesson_files | lesson_record_id→lesson_records, file_id→files | UQ(lesson_record_id,file_id) |
| feedback_files | feedback_id→student_feedback, file_id→files | UQ(feedback_id,file_id); quyền tải theo HS và trạng thái publish |
| notification_templates | code str(50), title str(200), body text, allowed_variables json, active bool | UQ(code); render escape, không eval template code |
| notifications | title str(200), body text, audience_type str(24), class_id?→classes, student_id?→students, state str(24), published_at? dt | IX(state,published_at); audience center/class/student có target tương ứng, không lộ target khác |
| notification_recipients | notification_id→notifications, user_id→users, student_id→students, read_at? dt | UQ(notification_id,user_id,student_id); IX(user_id,read_at); cùng thông báo nhiều con thì UI gộp theo notification, trạng thái đọc riêng con |

Để đơn giản, bài chung gắn buổi, bài cá nhân gắn HS; không cần bảng tài liệu LMS. Đánh giá tiêu chí nằm trên feedback; tiến độ khóa = số buổi completed / expected_sessions nếu có số dự kiến; lớp liên tục hiển thị số buổi, không bịa %.

## 7. Thu chi tùy chọn (chỉ tạo khi được duyệt)

| Bảng | Trường riêng | Ràng buộc/chỉ mục |
|---|---|---|
| cash_categories | name str(100), direction str(8), active bool | in/out; cấm dùng làm loại thu học phí |
| other_cash_entries | category_id→cash_categories, amount money, direction str(8), occurred_at dt, method str(24), description text, reverses_entry_id?→other_cash_entries | amount>0; UQ(reverses_entry_id); sự kiện đảo chiều cho hủy, không sửa/xóa ghi sổ; IX(occurred_at,direction) |

## 8. Thứ tự migration và cập nhật

1. Cài Shield migrations đúng phiên bản; ghi nhận kiểu users.id.
2. Files, profiles, cấu hình, sequences, audit, requests; thêm FK logo sau files.
3. Students/guardians/links/classes/teachers/package_templates/policies/enrollments/terms/holds.
4. Slots/rules/holidays/sessions/teachers/units; participants và entitlements tạo bảng trước, thêm FK vòng sau; attendance/revisions/leave.
5. Periods/receivables/lines/adjustments/cash/allocations/packages/package_absences/entries.
6. Lesson/feedback/criteria/evaluations/templates/attachments/notifications/recipients.
7. Thu chi tùy chọn; index cho báo cáo sau đo truy vấn.

Chạy trên database trống và bản nâng cấp có fixture; kiểm FK/unique, encoding tiếng Việt và rollback thử nghiệm. DDL MySQL có thể implicit commit: không hứa transaction bọc toàn migration; backup trước, nâng cấp ở maintenance và có phương án restore. Không chạy down phá dữ liệu production để “quay về phiên bản”. Seed demo có tên/điện thoại giả được đánh dấu, tách khỏi dữ liệu trung tâm thật.


## Bảng giao tiếp phụ huynh đã triển khai (10/12/2026)

Migration 2026-12-10-000002/000003 là cấu trúc thực tế đang chạy:

- student_feedback: student_id/class_id/session_id tùy chọn, report_on, title/content/homework/next_lesson/score/internal_note, draft/published, published_at, metadata/version và xóa mềm. Điểm là chuỗi số 0–10 tối đa hai số lẻ; không dùng để tính tiền.
- fee_reminders: student_id, subject/content, due_on, debt_snapshot nguyên VNĐ, draft/published, published_at, manual_sent_at/by, request_key unique, version/content_version, metadata/xóa mềm. content_version chỉ đổi khi soạn lại; ghi đã gửi/xóa/khôi phục không tự làm mất dấu đã đọc.
- reminder_recipients: reminder_id/user_id, khóa chính ghép, chụp tài khoản phụ huynh khi công bố; vẫn kiểm liên kết hiện hành khi truy cập.
- portal_reads: user_id/kind/record_id/record_version unique, read_at; không suy ra đã đọc từ việc gửi Zalo.
- leave_requests: student_id/class_id/day/reason, pending/approved/rejected, response, requested_by, responded_by/at, version và request_key unique. Không có tác động tự động lên attendance_records/package_entries/tiền.

Danh mục bản sao lưu là metadata JSON bên cạnh tệp .ecbackup ngoài public; không khôi phục đè danh mục này khi phục hồi database. Không lưu mật khẩu sao lưu trong bảng/session. Tệp phục hồi dùng storage_key mới trong uploads/restored; bản cũ giữ nguyên. Phiên user_security sau phục hồi lấy mức cao hơn cả max version hiện tại và max version trong bản sao, rồi tăng thêm một để không khôi phục trùng số phiên cũ.
