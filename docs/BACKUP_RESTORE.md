# Sao lưu và khôi phục

## Tạo bản sao

Vào Sao lưu & Khôi phục → Sao lưu ngay. Đặt mật khẩu tối thiểu 12 ký tự, nhập lại và đặt ghi chú. Tải tệp .ecbackup về thiết bị khác; giữ mật khẩu riêng. Không có chức năng lấy lại mật khẩu mã hóa.

Tệp gồm dữ liệu tất cả bảng và tệp trong danh mục files, kể cả bản ghi đã xóa mềm. Không gồm mã nguồn, .env hoặc nhật ký/session của máy chủ. Khi chuyển hosting phải giữ thêm mã nguồn và cấu hình .env, triển khai đúng phiên bản migration trước.

Tệp được mã hóa AES-256-GCM; khóa từ PBKDF2-SHA256/200.000 vòng với salt ngẫu nhiên. Không dùng SQL tải lên để thực thi. Thư mục writable/backups phải nằm ngoài document root; document root là public. Quyền tải/tạo/xóa mềm/phục hồi chỉ dành cho chủ trung tâm. writable/backups-testing dành riêng database educenter_test.

Giới hạn chức năng web: dữ liệu JSON tối đa 64 MiB/500.000 dòng, tổng tệp tối đa 64 MiB, archive mã hóa tối đa khoảng 64 MiB. upload_max_filesize/post_max_size, memory_limit và max_execution_time của PHP có thể đặt giới hạn nhỏ hơn. Với trung tâm vượt giới hạn này cần sao lưu streaming ở mức máy chủ; không tăng giới hạn trong app mà bỏ kiểm bộ nhớ.

## Khôi phục từ tệp

1. Chọn Khôi phục từ tệp, tải .ecbackup và nhập mật khẩu mã hóa.
2. Xem ngày bản sao, số dòng hiện tại/sau khôi phục và số tệp. Cấu trúc schema phải trùng phiên bản app; tệp hỏng/sai mật khẩu/khác schema bị từ chối.
3. Nhập lại mật khẩu tệp, mật khẩu tài khoản đang đăng nhập, lý do và chính xác KHOI PHUC. Preview chỉ hiệu lực 10 phút và bị từ chối nếu database đã thay đổi. Nếu từ chối, đóng và xem trước lại.
4. Hệ thống tự tạo bản sao an toàn của dữ liệu hiện tại bằng cùng mật khẩu mã hóa. Sau đó thay dữ liệu trong transaction và kiểm liên kết, sổ tiền, số buổi. Không dùng TRUNCATE/DDL để thay dữ liệu.
5. Thành công: tất cả phiên/remember token bị thu hồi. Đăng nhập bằng tài khoản và mật khẩu ở thời điểm bản sao. Tệp đính kèm phục hồi được ghi vào vùng riêng, không ghi đè tệp hiện tại.

Khôi phục thay toàn bộ trạng thái database, gồm tài khoản, điểm danh và tiền; dữ liệu sau thời điểm sao lưu không còn trong trạng thái đang dùng. Nếu cần quay lại, tải bản tự động trước khôi phục từ danh sách và phục hồi nó bằng cùng mật khẩu. Có audit chứa hash nguồn, người thao tác và ID bản an toàn. Nếu dữ liệu không qua kiểm tra, transaction rollback và FOREIGN_KEY_CHECKS luôn được bật lại.

Xóa bản sao ở danh sách chỉ là xóa mềm, giữ tệp và cho phép Khôi phục bản đã xóa. Không dùng nút đó để xóa dữ liệu trung tâm.

## Kiểm chứng

BackupsTest chạy trên educenter_test: vòng mã hóa/giải mã, phục hồi dòng và tệp, giữ bản an toàn, thu hồi session, sai mật khẩu/tệp bị sửa, preview cũ, xóa mềm/khôi phục, rollback khi liên kết FK sai và bật lại FK.

Browser test tests/browser/communication.cjs thực hiện tải tệp mã hóa và phục hồi thật ở cổng 8089/database thử; xác nhận nội dung sau bản sao bị thay bằng nội dung gốc và phiên phụ huynh cũ phải đăng nhập lại. Không chạy diễn tập trên database trung tâm thật.
