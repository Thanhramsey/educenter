# EduCenter

Quản lý trung tâm dạy học nhỏ bằng CodeIgniter 4, Shield, MySQL và Tabler/Bootstrap 5 tiếng Việt.

## Trạng thái hiện tại

**Tạo ca nhanh:** Ca học → **Tạo nhiều ca** → chọn môn/GV/sĩ số → chọn các thứ và nhập các khung giờ → xem/sửa tên gợi ý → tạo. Ví dụ thứ 2 + thứ 4 và 07:30–09:00 + 09:30–11:00 sẽ tạo bốn ca độc lập trong một lượt. Form tạo ca đơn cũng có tên gợi ý.

**Học linh động:** Học sinh → **Xếp ca → Chọn từng ngày** → chọn ngày/ca còn chỗ → thêm ngày khác nếu cần → lưu. Chỉ áp dụng các ngày đã chọn, không tự lặp tuần sau. Để đổi ca, mở Đổi/Hủy lịch đã đặt, chọn ca cũ, chọn ca mới và ghi lý do rồi lưu một lần; ca mới lỗi thì giữ chỗ cũ. Chỉ đổi/hủy trước giờ bắt đầu, chưa có điểm danh. Muốn học cố định thì chọn chế độ Lặp hằng tuần riêng; ca chọn ngay lúc tạo HS/cấp gói cũng được ghi rõ là lặp tuần.

**Phân biệt gói và ca:** Gói học = mua bao nhiêu buổi, giá và hạn mức nghỉ. Ca học = học thứ mấy, giờ nào, môn/GV và sĩ số. Trong danh sách HS dùng **Đăng ký gói** khi cấp thêm quyền học; dùng **Xếp ca** khi bổ sung lịch cho gói đang có. Xếp ca không mua gói mới hoặc trừ buổi; điểm danh mới quyết định tiêu hao. Để ngừng một ca, mở hồ sơ HS → Ca đã xếp/Lịch sử → Ngừng ca.

Đã có nền đăng nhập/phân quyền/cấu hình/tài khoản/audit; HS, giám hộ, ca/lớp, phân công GV và ghi danh, xóa mềm/khôi phục. Bản 0.6 bổ sung gói số buổi, lịch ca hàng tuần, điểm danh trừ/hoàn buổi và nhập HS từ Excel. Chưa có sổ thu tiền/học phí hoặc học bù.

Sau đăng nhập owner, mở **Học sinh**, **Ca học**, **Phụ huynh / Giám hộ** trong menu. Tạo lớp trước, sau đó thêm HS có thể chọn lớp và tạo người giám hộ/login PH trong cùng form. Hồ sơ HS cho phép liên kết thêm giám hộ và ghi danh thêm lớp. **Đã xóa hồ sơ** khôi phục HS/giám hộ/lớp; phải xử lý ghi danh/liên kết hoạt động trước khi xóa. Ghi danh/rút hiện chỉ là dữ liệu đào tạo, chưa quyết toán học phí.

Giao diện danh sách đã thống nhất: **Thêm / Khôi phục** cạnh nhau trên toolbar; **Sửa / Xóa** trực tiếp cuối mỗi dòng. Thêm/Sửa mở modal, Lưu/Đóng cố định, giữ input khi lỗi và giữ bộ lọc khi lưu. Khôi phục mở đúng danh sách đã xóa mềm của phân hệ. Áp dụng cả tài khoản; username giữ nguyên khi sửa, có thể sửa tên/vai trò. Xóa vẫn có lý do và bị chặn khi còn phụ thuộc.

Giáo viên chỉ thấy lớp/HS được giao và được điểm danh ca đó; không xem giám hộ/phone/ghi chú nội bộ hoặc quản lý gói/import. Mô hình nhiều trung tâm chưa áp dụng sau khi người dùng yêu cầu dừng; hiện vẫn một trung tâm.

Luồng gói/ca: **Gói học → Thêm gói** (giá, tổng buổi, hai hạn mức) → **Ca học → Thêm ca** (thứ, giờ, giáo viên) → **Học sinh → Thêm** hoặc **Đăng ký gói** (chọn gói và nhiều ca). Chủ xác nhận cho phép sử dụng gói, chưa phải xác nhận thanh toán. **Lịch ca & Điểm danh**: chọn ngày/ca → mở buổi → chọn trạng thái/gói cho từng HS → lưu. Vượt một hạn mức: từ lần vắng vượt ngưỡng, mọi lần vắng sau đều trừ buổi; trạng thái vẫn vắng. Hồ sơ HS hiển thị số dư và lịch sử; sửa điểm danh cũ/hủy buổi tự tính lại và ghi bút toán điều chỉnh.

**Học sinh → Nhập Excel**: tải mẫu XLSX, tối đa 200 HS/2 MB, nhập ngày YYYY-MM-DD và điện thoại dạng Text; mã ca cách nhau bằng dấu phẩy. Xem trước lỗi từng dòng rồi xác nhận toàn bộ; không tạo trùng khi gửi lại. Kiểm lại sĩ số/ngày/mã tại lúc nhập; một dòng lỗi thì chưa nhập HS nào.

Thiết kế 0.2 và R15/R16 đã được người dùng chấp thuận để triển khai ngày 07/12/2026. Xem [tiến độ](docs/PROGRESS.md), [lộ trình](docs/ROADMAP.md) và [quy tắc nghiệp vụ](docs/BUSINESS_RULES.md).

## Chạy trên máy hiện tại

Database `educenter_dev` và `educenter_test` đã được tạo riêng trên MySQL 8.4. Kết nối nằm trong `.env`, được loại khỏi Git. Không dùng database của dự án khác.

Ứng dụng phát triển: **http://127.0.0.1:8088/**. Chủ ban đầu có username `owner`; mật khẩu tạm được bàn giao riêng trong `writable/setup/local-owner.txt` (ngoài public). Bắt buộc đổi lần đăng nhập đầu; xóa tệp bàn giao sau khi nhận. Không đưa tệp này vào artifact hoặc commit.

Nếu server đã dừng, từ thư mục dự án chạy PowerShell:

```powershell
$eduPhp = 'D:\AI\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe'
& $eduPhp spark serve --host 127.0.0.1 --port 8088
```

Các cấu hình áp dụng cho trung tâm này. Giáo viên có danh sách lớp/HS được giao; PH có đăng nhập/đổi mật khẩu và liên kết giám hộ, cổng xem thông tin con đầy đủ sẽ làm GĐ4.

## Cài một bản mới

1. PHP 8.2+ 64-bit và extensions được Composer kiểm tra, MySQL/MariaDB InnoDB/utf8mb4. Đã thử PHP 8.3.30, MySQL 8.4.3 và Shield 1.5.0.
2. Chạy `composer install` theo composer.lock. Giữ `system/` hiện có trong artifact; không cài chồng framework khác.
3. Sao `.env.example` thành `.env`, nhập DB/user riêng và baseURL. Tạo database trước khi migrate.
4. Tạo khóa bằng `php -r "echo bin2hex(random_bytes(32));"`, đặt `encryption.key = 'hex2bin:<64 ký tự hex>'` trong .env; không dùng chung khóa giữa các bản.
5. Chạy `php spark migrate --all`, sau đó `php spark educenter:owner <username>` một lần khi bảng users trống. Lệnh hiện mật khẩu tạm một lần; không có mật khẩu dùng chung. Nếu đã có user, lệnh từ chối.
6. Document root phải trỏ `public/`. .htaccess ở gốc chặn truy cập source/secret, .htaccess trong public cho phép front controller/assets. Không lấy project root làm web root. Local có thể dùng spark serve.
7. Production đặt `CI_ENVIRONMENT=production`, HTTPS/baseURL đúng, kiểm quyền writable và backup/restore theo [DEPLOYMENT.md](docs/DEPLOYMENT.md). Không deploy tests/build/credential bàn giao.

Frontend không tải CDN khi mở trang. Assets đã lưu tại public/assets/vendor với LICENSE và manifest phiên bản/hash; Tom Select 2.4.3 đã dùng ở GĐ2a. FullCalendar/ECharts/Excel/PDF sẽ bổ sung đúng giai đoạn sử dụng.

## Kiểm thử

Database kiểm thử phải tên `educenter_test`, cấu hình .env phần database.tests.*; không trỏ vào DB dùng thật. Fixture integration kiểm tên DB trước khi refresh và chạy trên MySQLi.

```powershell
& $eduPhp vendor/phpunit/phpunit/phpunit --no-coverage
```

Browser test dùng Node và Playwright/Chromium cài trên máy phát triển, không cần trên hosting:

```powershell
& $eduPhp tests/browser/seed.php
# Terminal riêng, chỉ bind loopback:
& $eduPhp -S 127.0.0.1:8089 -t public tests/browser/router.php
# Terminal khác; đặt PLAYWRIGHT_MODULE nếu Playwright ngoài module path:
node tests/browser/foundation.cjs
node tests/browser/training.cjs
node tests/browser/list-modals.cjs
```

Seed refresh database test và tạo user giả riêng; router dùng session thật và DB test, không dùng cho production. Screenshots ở build/browser. Không chạy browser test đồng thời PHPUnit vì dùng chung DB test.

## Lưu ý kỹ thuật

- Giữ framework distribution gốc. Composer khai báo version 4.7.7 đúng system/CodeIgniter.php để Shield nhận biết framework root. Composer cảnh báo nên bỏ version cho package xuất bản Packagist; ứng dụng này giữ framework cục bộ, không xuất bản package đó. Khi nâng framework phải đồng bộ phiên bản.
- Shield cần identity email/password duy nhất dù đăng nhập bằng username. User mới có alias ngẫu nhiên @accounts.invalid nội bộ; không yêu cầu email người dùng hoặc gửi thư vào alias. Đăng ký công khai/magic link đã tắt.
- user_security.version thu hồi phiên ở request tiếp theo khi khóa/xóa/đổi quyền/reset/đổi mật khẩu. Xóa user dùng soft delete Shield, giữ metadata/lịch sử; khôi phục vẫn khóa tới khi chủ mở khóa riêng. Audit không có Xóa.
- Dữ liệu nghiệp vụ/audit ứng dụng ghi UTC và hiển thị Asia/Ho_Chi_Minh. auth_* do Shield quản lý theo cơ chế thời gian của gói; không dùng timestamp auth để tính học phí.
- Tài khoản dùng DataTables phía client cho trung tâm nhỏ; audit phân trang tại server. Khi số tài khoản tăng đáng kể, chuyển sang server-side DataTables trước khi mở rộng.
