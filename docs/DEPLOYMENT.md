# Phương án triển khai shared hosting

Bản 0.7: backup DB và chạy `php spark migrate --all` để thêm schedule_batches; publish thêm assets/scheduling.js cùng training.js/layout/views. Không cron/worker/dependency mới. Tối đa 100 ca tạo/lượt hoặc 30 ngày/100 ca xếp/lượt; payload theo giới hạn nhỏ, vẫn áp dụng post_max_size/max_input_vars đã nêu. Lịch cũ không được chuyển tự động sang lịch ngày; chỉ đăng ký mới qua chế độ đã chọn. Chưa deploy hosting hoặc test tải lớn.

Bản 0.6: chạy composer install theo lock để có PhpSpreadsheet 5.12.0 và kiểm composer check-platform-reqs (gồm ext-zip). Backup DB trước `php spark migrate --all`; migration CreateSessionPackages chỉ thêm bảng/sequence. Giữ public là document root. Upload Excel tối đa 2 MB, yêu cầu upload_max_filesize/post_max_size phù hợp; max_input_vars nên từ 5000 nếu ca đông, biểu mẫu thiếu dòng bị chặn. File tải mẫu được tạo tạm ngoài public rồi dọn ngay; upload nhập đọc từ thư mục tạm PHP, payload xem trước lưu DB riêng tư. Lịch không cần cron: chủ mở từng ca/ngày. Chưa deploy hosting hoặc kiểm tải lớn.

Kế hoạch shared hosting 0.2 đã duyệt. GĐ1 đã cài local trên PHP 8.3.30/MySQL 8.4.3, migrate DB dev/test riêng và chạy kiểm tra. Chưa deploy shared hosting hoặc diễn tập restore; checklist hosting cuối tài liệu vẫn để trống. Cách chạy local tại README.

## 1. Kiểm tra trước khi chọn hosting

- Chạy PHP 64-bit tương thích composer.lock sẽ tạo; workspace hiện tại yêu cầu PHP 8.2 trở lên. Kiểm cả PHP CLI và PHP web vì có thể khác nhau.
- Các extension đang được khai báo ở workspace: intl/mbstring; MySQL cần mysqli. Kiểm thêm toàn bộ extension theo gói Shield/PhpSpreadsheet/mPDF đã khóa bằng Composer platform check; không xem danh sách này là đầy đủ trước cài gói.
- MySQL hoặc MariaDB hỗ trợ InnoDB/utf8mb4/transaction/FK và tài khoản riêng cho DB trung tâm. Chạy test trên đúng engine/version đã chọn.
- HTTPS, có thể trỏ document root vào public hoặc đặt app ngoài public_html; đủ dung lượng cho DB/upload/PDF/backup; tác vụ PHP/giới hạn memory/thời gian đủ cho quy mô đã thử.
- Cron là tùy chọn; không có cron phải dùng sinh lô thủ công. Không cần shell/Composer trên production nếu build artifact ở máy kiểm soát trước khi upload.
- Kiểm backup nhà cung cấp có bao gồm DB và file; cần bản sao ngoài web root và bản sao ngoài máy chủ do chủ quản lý. Không tin có “backup tự động” khi chưa thử phục hồi.

## 2. Cấu trúc an toàn

Ưu tiên document root trỏ đúng `school_gli/public`. Chỉ index.php và assets công khai. app/system/vendor/writable/.env/composer.lock nằm ngoài root web.

Nếu hosting cố định public_html, bố trí:

```text
/home/account/educenter/       app, system (hoặc vendor theo bản đã duyệt), writable, .env, spark
/home/account/public_html/    nội dung public: index.php, assets, .htaccess
```

Điều chỉnh đường dẫn tới app/Config/Paths.php trong front controller và Paths theo cấu trúc thực tế của artifact; kiểm boot trên staging trước. Không sao toàn bộ project vào public_html rồi chỉ trông chờ deny .htaccess. Không symlink công khai writable. Xác minh HTTP không tải được .env/app/writable/backup ngay cả khi URL mã hóa hoặc không có rewrite.

Theo [hướng dẫn deployment CodeIgniter](https://codeigniter4.github.io/userguide/installation/deployment.html), shared hosting có thể tách nội dung public khỏi phần ứng dụng. Workspace đang dùng `system/` ở gốc, vì vậy cần kiểm đường dẫn thực tế thay vì chép mù ví dụ dùng vendor.

## 3. Đóng gói và cấu hình cho từng trung tâm

1. Sau phê duyệt, kiểm runtime, cài dependencies/khóa composer.lock tại máy build, chạy test và kiểm license của bản đã chọn. Không dùng cài đặt dev trên production.
2. Tạo artifact có dependencies production; `composer install --no-dev --optimize-autoloader` và `composer check-platform-reqs --no-dev` là các bước dự kiến ở môi trường đã có lock, không phải lệnh đã chạy trong Giai đoạn 0. Xác minh autoload App/Config và đường dẫn framework.
3. Tạo DB riêng với utf8mb4 và user quyền tối thiểu; user migration có thể cần DDL, user runtime không cần DROP/ALTER nếu hosting hỗ trợ tách quyền.
4. Tạo .env riêng từ mẫu, nhập secret ngoài mã nguồn: environment=production, baseURL HTTPS, thông tin DB, encryption key ngẫu nhiên, cookie/session phù hợp. Không đưa secret vào tài liệu hoặc log.
5. Cấu hình `vi`, `Asia/Ho_Chi_Minh` cho nghiệp vụ; DAL lưu UTC theo DATABASE.md. Trên connection DB đặt timezone UTC, hiển thị local; không suy ra ngày Việt Nam bằng DATE(UTC timestamp) tùy tiện.
6. writable chỉ quyền cần thiết cho PHP; không 777 toàn project. Kiểm upload/private download, log/PDF temp; tắt debug toolbar, tắt lỗi chi tiết gửi client.
7. Backup rồi chạy migration qua CLI/tác vụ riêng được bảo vệ ở cấp vận hành; tuyệt đối không mở route public “install/migrate”. Nếu hosting không có CLI, chạy migration qua cơ chế private do hosting cung cấp hoặc import schema được xuất/đối chiếu trên môi trường cùng phiên bản; ghi migration history đúng, không cập nhật mò bảng.
8. Tạo chủ bằng quy trình CLI/private đã xác minh, mật khẩu ngẫu nhiên một lần, buộc đổi; tắt tự đăng ký; không seed tài khoản mặc định dùng chung.
9. Chủ điền trung tâm/ngân hàng/mẫu phiếu/chính sách D01–D08; không có dữ liệu cá nhân demo ở production. Import ban đầu phải preview/đối soát.
10. Smoke test login/quyền, CRUD được duyệt, điểm danh, một giao dịch thử có cách đảo hợp lệ, PDF/Excel/QR; đối chiếu bất biến; không dùng dữ liệu giả trộn vào sổ thật. Môi trường thử có DB riêng.

## 4. Sinh dữ liệu định kỳ

Cron tùy chọn gọi Spark command do dự án triển khai sau này: sinh buổi 8 tuần, tạo preview/kỳ phí theo cấu hình, rà soát quá hạn. Command dùng system actor, khóa tác vụ, business key và giới hạn lô, log số tạo/bỏ qua/lỗi. Không đưa mật khẩu DB vào command line. Chạy lại phải không tạo trùng.

Nếu không cron: màn hình chủ có nút preview → xác nhận chạy từng lô → kết quả/checkpoint; cảnh báo lịch sắp hết khoảng đã sinh. Không phát sinh tiền trong request GET vào Dashboard. Tạo PDF không cần worker thường trực.

## 5. Backup, cập nhật và phục hồi

- Xóa mềm trên web không phải backup: giữ cả bản deleted, file và audit trong backup; restore phải giữ nguyên dấu deleted và số dư sổ tiền. Không đặt cron tự purge thùng rác hoặc xóa file deleted trong phiên bản này. Migration bổ sung deleted metadata và snapshot hạn mức gói phải được kiểm trên bản sao dữ liệu; mẫu gói sửa không ghi đè gói đã bán.

- Mục tiêu đề xuất: DB hằng ngày + file mới hằng ngày, giữ 7 bản ngày và 4 bản tuần; bản trước mỗi upgrade/import lớn. Chủ xác nhận lịch giữ thực tế theo dung lượng/chính sách dữ liệu.
- Backup gồm DB nhất quán InnoDB, upload/PDF cần giữ, version artifact và file cấu hình mã hóa/lưu riêng an toàn. Bảo vệ secret, không gửi qua link công khai hoặc lưu trong public_html.
- Hạn chế quyền tải; thao tác backup/restore có audit vận hành. Không ghi đầy đủ nội dung học sinh vào file log.
- Update từng trung tâm: xác minh phiên bản → maintenance/đóng ghi → backup và kiểm khả năng đọc → upload artifact → migration → smoke test/đối soát → mở lại. Không overwrite .env, upload hoặc dữ liệu riêng trung tâm khi cập nhật mã nguồn chung.
- DDL MySQL có thể implicit commit; nếu migration thất bại không giả định rollback tự động. Giữ maintenance, thu thập lỗi, dùng migration sửa tiến hoặc restore DB+file+artifact đồng bộ.
- Khôi phục thử trên DB riêng: xác minh checksum/số bản ghi, tiền D/A/B/C, gói, file, đăng nhập/quyền, lịch; đo thời gian. Mục tiêu RPO≤24h/RTO≤4h chỉ có hiệu lực sau diễn tập đạt trên hosting thực tế.
- Bảo vệ dữ liệu khi xóa/ẩn theo yêu cầu phải xét hồ sơ tài chính còn phải lưu và chính sách được xác minh; không khẳng định thời hạn pháp lý khi chưa có yêu cầu/tra cứu cụ thể.

## 6. Checklist nghiệm thu hosting

- [ ] Phiên bản PHP web/CLI và Composer platform check đạt; boot/autoload đúng.
- [ ] DB InnoDB/utf8mb4/FK/transaction và test concurrency đạt.
- [ ] HTTPS/cookie/CSRF/throttle hoạt động; debug off; secret không ở source.
- [ ] Public root riêng, URL nhạy cảm/file người khác bị chặn.
- [ ] Migration sạch và nâng cấp thử đạt, seed production không có PII giả trộn sổ.
- [ ] Font Việt PDF/Excel và snapshot phiếu đúng; QR không xác nhận tiền tự động.
- [ ] Cron hoặc thao tác tay có thể vận hành, chạy lặp không trùng.
- [ ] Backup/restore đã thử, có người chịu trách nhiệm và kết quả RPO/RTO.
- [ ] Test tải/UI/UAT đạt theo TEST_PLAN, tài liệu hướng dẫn và phiên bản được bàn giao.

Các ô để trống có chủ ý: chưa thực hiện triển khai trong phạm vi hiện tại.
