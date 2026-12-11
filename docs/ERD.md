# ERD EduCenter

Bản 0.7 thêm `users ||--o{ schedule_batches : creates` để chống tạo ca hàng loạt trùng. Đăng ký ngày vẫn là enrollments có khoảng [ngày học, ngày kế tiếp); hủy dùng khoảng rỗng và giữ audit. Không thêm bảng roster/booking thứ hai.

## Quan hệ chạy thật bổ sung ở bản 0.6

Gói thuộc học sinh và dùng qua nhiều ca; không gắn riêng một ghi danh. Schema/cột cụ thể xem đầu [DATABASE.md](DATABASE.md). Các sơ đồ thiết kế mở rộng phía dưới vẫn bao gồm phần chưa triển khai.

```mermaid
erDiagram
    students ||--o{ student_packages : registers
    course_packages ||--o{ student_packages : snapshots
    classes ||--o{ class_schedules : versions
    classes ||--o{ teaching_sessions : opens
    teaching_sessions ||--o{ attendance_records : records
    students ||--o{ attendance_records : attends
    student_packages ||--o{ attendance_records : funds
    student_packages ||--o{ package_entries : ledger
    attendance_records ||--o{ package_entries : adjusts
    users ||--o{ student_imports : owns
```

ERD logic 0.2 đã duyệt. Chia theo miền cho dễ đọc; [DATABASE.md](DATABASE.md) phân biệt schema nền GĐ1 đã triển khai và phần đào tạo/tài chính còn dự kiến. Các bảng cấu hình/file/audit không vẽ hết dưới đây. `users` do Shield quản lý. Quan hệ nét đứt không có nghĩa được phép bỏ kiểm tra FK.

## 1. Người dùng và đào tạo

```mermaid
erDiagram
  users ||--o| staff_profiles : has
  users ||--o| user_security : invalidates_sessions
  users o|--o| guardians : login
  students ||--o{ student_guardians : has
  guardians ||--o{ student_guardians : linked
  students ||--o{ enrollments : joins
  classes ||--o{ enrollments : contains
  classes ||--o{ class_teachers : assigns
  users ||--o{ class_teachers : teaches
  classes ||--o{ fee_policies : versions
  package_templates o|--o{ fee_policies : defaults
  enrollments ||--o{ enrollment_terms : snapshots
  fee_policies ||--o{ enrollment_terms : source
  enrollments ||--o{ enrollment_holds : freezes
  enrollments o|--o{ enrollments : previous
  students {
    bigint id PK
    varchar code UK
    varchar full_name
    varchar status
  }
  enrollments {
    bigint id PK
    bigint student_id FK
    bigint class_id FK
    date starts_on
    date ends_on
    varchar status
  }
```

users–guardians là tùy chọn ở cả hai phía: một guardian chưa cần đăng nhập; một user có thể là chủ/GV. Chủ kiêm GV thông qua class_teachers/session_teachers, không nhân đôi user. Quan hệ phụ huynh–con không suy ra từ số điện thoại.

## 2. Lịch, tham dự và quyền bù

```mermaid
erDiagram
  classes ||--o{ schedule_rules : plans
  time_slots o|--o{ schedule_rules : defaults
  classes o|--o{ holidays : closes
  classes ||--o{ sessions : holds
  schedule_rules o|--o{ sessions : generates
  sessions ||--o{ session_teachers : assigns
  users ||--o{ session_teachers : leads
  students ||--o{ learning_units : owns
  enrollments ||--o{ learning_units : governs
  enrollment_terms ||--o{ learning_units : snapshots
  sessions ||--o{ learning_units : origin
  sessions ||--o{ session_participants : roster
  students ||--o{ session_participants : attends
  enrollments ||--o{ session_participants : source
  learning_units ||--o{ session_participants : original_or_makeup
  session_participants ||--o| attendances : records
  attendances ||--o{ attendance_revisions : revises
  learning_units ||--o| makeup_entitlements : grants
  makeup_entitlements o|--o{ session_participants : schedules
  session_participants o|--o| makeup_entitlements : fulfills
  students ||--o{ leave_requests : requests
  guardians ||--o{ leave_requests : submits
  sessions ||--o{ leave_requests : concerns
```

Buổi gốc và nhiều lần hẹn bù cùng trỏ learning_unit của một HS. Chỉ một participant được xác nhận fulfills/quyền. Cặp fulfilled có FK nullable và UQ; kiểm trạng thái trong Service và khóa entitlement. Không dùng chỉ liên kết buổi–buổi để tính phí cả lớp.

## 3. Tài chính và gói học

```mermaid
erDiagram
  students ||--o{ receivables : owes
  enrollments o|--o{ receivables : contextualizes
  billing_periods o|--o{ receivables : groups
  receivables ||--|{ receivable_lines : contains
  learning_units o|--o| receivable_lines : billed_once
  receivables ||--o{ receivable_adjustments : adjusts
  learning_units o|--o{ receivable_adjustments : explains
  receivable_adjustments o|--o| receivable_adjustments : reverses
  students ||--o{ cash_transactions : pays
  cash_transactions o|--o{ cash_transactions : refund_of_receipt
  cash_transactions ||--o{ payment_allocations : funds
  receivables ||--o{ payment_allocations : settles
  payment_allocations o|--o| payment_allocations : reverses
  students ||--o{ session_packages : owns
  package_templates o|--o{ session_packages : snapshots
  session_packages ||--o{ package_absences : tracks_allowances
  learning_units ||--o| package_absences : classifies_absence
  receivable_lines ||--o| session_packages : sells
  session_packages ||--|{ package_entries : ledger
  learning_units o|--o{ package_entries : consumes
  package_entries o|--o| package_entries : reverses
  receivables {
    bigint id PK
    bigint student_id FK
    varchar generation_key UK
    date due_on
    varchar state
  }
  cash_transactions {
    bigint id PK
    varchar receipt_no UK
    varchar kind
    bigint amount
    bigint parent_receipt_id FK
  }
  payment_allocations {
    bigint id PK
    bigint receipt_id FK
    bigint receivable_id FK
    bigint amount_delta
    bigint reverses_allocation_id FK
  }
```

cash_transactions có kind receipt/refund; chỉ receipt được làm nguồn phân bổ hoặc parent của refund. Dòng âm allocation đảo dòng dương; không phải một lần chuyển tiền ra. Gói có grant ban đầu, gồm grant + các entries về sau; dòng phải thu gói không trỏ learning_unit vì bán số buổi trước, còn tiêu hao theo unit nằm trong package_entries.

Mẫu gói chụp giá/tổng buổi/hai hạn mức nghỉ vào session_packages. package_absences lưu cả lượt nghỉ được miễn, không dùng dòng package_entries có delta=0. Các đối tượng có Xóa trên web dùng bộ trường deleted và khôi phục theo DATABASE/BUSINESS_RULES; các sổ bất biến không bị loại khỏi đối soát bởi trạng thái xóa mềm của cha.

## 4. Học tập và thông báo

```mermaid
erDiagram
  sessions ||--o| lesson_records : documents
  lesson_records ||--o{ lesson_files : attaches
  files ||--o{ lesson_files : stores
  students ||--o{ student_feedback : receives
  enrollments ||--o{ student_feedback : contextualizes
  sessions o|--o{ student_feedback : contextualizes
  student_feedback ||--o{ feedback_evaluations : rates
  evaluation_criteria ||--o{ feedback_evaluations : defines
  student_feedback ||--o{ feedback_files : attaches
  files ||--o{ feedback_files : stores
  classes o|--o{ notifications : targets
  students o|--o{ notifications : targets
  notifications ||--o{ notification_recipients : snapshots
  users ||--o{ notification_recipients : reads
  students ||--o{ notification_recipients : concerning
```

Quan hệ thông báo target là lựa chọn có điều kiện: center không cần target, class chỉ class_id, student chỉ student_id. Truy cập vẫn kiểm guardian/student hiện hành. Templates chỉ hỗ trợ soạn, không FK làm thay đổi nội dung đã phát hành.
