# Website thi trắc nghiệm trực tuyến — QuizLab

Đề tài của Nguyễn Anh Tuấn (DS25V7X632). Laravel 12 / PHP 8.2+ / MySQL 8 / Bootstrap 5 / JavaScript. Mã nguồn dùng 9 bảng và tên cột của file `thi_trac_nghiem_erd_v2.sql`.

## Chức năng

- Sinh viên: đăng ký, đăng nhập, đổi thông tin/mật khẩu, tìm đề theo môn/chủ đề, làm bài có đồng hồ, chọn đáp án, tự động lưu, nộp bài, chấm điểm, lịch sử và kết quả.
- Giáo viên: chỉ quản lý câu hỏi, đề thi, điểm, thống kê và gia hạn lượt thi thuộc tài khoản của mình (`giao_vien_id`). Được xem danh mục môn/chủ đề chung, không chỉnh sửa danh mục hoặc quản lý tài khoản.
- Admin có các quyền của giáo viên, được quản lý vai trò, khóa và mở khóa tài khoản. Trong **Quản trị → Người dùng**, chọn **Xóa** và xác nhận để ẩn tài khoản, chặn đăng nhập và giữ nguyên lịch sử thi, điểm số. Không thể tự xóa tài khoản đang đăng nhập. Nếu thí sinh đang thi, thao tác này sẽ ngắt quyền làm bài và thời hạn vẫn tiếp tục chạy.
- Vào **Người dùng → Đã xóa → Khôi phục** để dùng lại tài khoản với mã, vai trò và trạng thái cũ. Tài khoản bị khóa trước đó vẫn bị khóa. Người dùng phải đăng nhập lại. Email vẫn được giữ cho tài khoản cũ nên không thể dùng để đăng ký mới.
- Mất mạng: lưu tạm các đáp án chưa đồng bộ trong LocalStorage theo tài khoản và lượt thi, tự gửi lại khi mạng phục hồi. Hạn gốc và số phút gia hạn lưu riêng trên máy chủ. Heartbeat khoảng 20 giây khi trang hoạt động; bộ đếm kết nối lại không phải số lần mất mạng chính xác tuyệt đối. Nếu đã hết hạn, chỉ chấm đáp án máy chủ đã nhận.

## Cập nhật phân quyền giáo viên

Sao lưu CSDL, kéo mã mới và chạy `php artisan migrate`, sau đó `php artisan optimize:clear`. Migration thêm `giao_vien_id` vào `de_thi` và `cau_hoi`, tương thích nếu hai cột và khóa ngoại đã có sẵn. Không dùng `migrate:fresh` trên CSDL cần giữ.

- Đề và câu hỏi mới do giáo viên tạo tự động nhận ID tài khoản đăng nhập. Admin được quản lý tất cả; khi Admin tạo đề từ ngân hàng câu hỏi của một chủ sở hữu, đề mới thuộc chủ sở hữu đó. Mọi câu hỏi của một đề phải cùng chủ sở hữu.
- Môn/chủ đề là danh mục dùng chung; chỉ Admin được tạo/sửa/xóa. Đề công khai vẫn dành cho sinh viên/khách như trước.
- CSDL cũ hoặc dữ liệu mẫu do seeder tạo có thể chưa có chủ sở hữu (`giao_vien_id IS NULL`). Giáo viên không nhìn thấy dữ liệu này trong quản trị. Admin cần xác minh và gán từng đề/câu hỏi cho đúng giáo viên; không tự động gán toàn bộ cho một tài khoản. Kiểm tra bằng `SELECT id, tieu_de FROM de_thi WHERE giao_vien_id IS NULL;` và `SELECT id FROM cau_hoi WHERE giao_vien_id IS NULL;`. Gán cả đề và các câu hỏi của đề cho cùng người; không chạy lại seeder chỉ để gán quyền.
- Cột tạm cho phép NULL để bảo toàn dữ liệu cũ và các seeder hiện có. Chỉ nâng lên NOT NULL sau khi xử lý toàn bộ dữ liệu và các luồng nạp dữ liệu.

## Cập nhật từ bản chưa có xóa mềm

Sau khi cập nhật mã nguồn, chạy `php artisan migrate` rồi `php artisan view:clear` trước khi mở lại website. Migration bổ sung `deleted_at` và `phien_dang_nhap` vào bảng `nguoi_dung`. Không cần tạo lại cơ sở dữ liệu hoặc nạp lại dữ liệu mẫu.

## 1. Chuẩn bị trên Windows

Cài PHP 8.2 trở lên (khuyến nghị PHP 8.3), Composer, MySQL Server 8.0, MySQL Workbench, Git, VS Code. Bật các extension PHP theo yêu cầu Composer: pdo_mysql, mbstring, openssl, fileinfo, XML, ctype, curl, tokenizer, intl nếu cần; pdo_sqlite cho kiểm thử.

Mở thư mục source trong VS Code, từ Terminal PowerShell:

```powershell
php -v
composer --version
composer install
Copy-Item .env.example .env
php artisan key:generate
```

## 2. CSDL MySQL

### Cách A — Tạo database mới bằng migration (khuyến nghị)

Trong Workbench chạy (không xóa CSDL cũ):

```sql
CREATE DATABASE IF NOT EXISTS thi_trac_nghiem
 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Đổi tên database nếu tên này đã được sử dụng cho dữ liệu thực tế mà bạn chưa muốn sửa.

### Cách B — Dùng CSDL v2 đã tạo từ file SQL của bạn

Website nhận dạng 9 bảng hiện có và thêm các cột tương thích. Sao lưu database trước khi chạy migration. File gốc có `DROP DATABASE`, không chạy lại trên dữ liệu cần giữ. Nếu đã nhập CSDL gốc và đang bật event tự nộp bài, chọn đúng schema trong Workbench và chạy:

```sql
USE thi_trac_nghiem;
SHOW EVENTS;
ALTER EVENT ev_tu_dong_nop_het_gio DISABLE;
```

Chỉ thực hiện ALTER EVENT nếu event tồn tại. Website dùng scheduler Laravel thay cho event cũ. Không gọi các procedure cũ đồng thời với website; các procedure đó không kiểm tra quyền tài khoản, phiên bản đáp án và không khóa toàn bộ quá trình chấm điểm. Database nhập mới có thể dùng `database/sql/schema_v2.sql` (không chứa DROP DATABASE hoặc SET GLOBAL) rồi migrate. Các thời điểm mới lưu UTC, giao diện hiện giờ Việt Nam. Nếu CSDL cũ đã có lịch sử dùng timezone khác, phải sao lưu và chuẩn hóa dữ liệu thời gian trước khi kết nối; SQL người dùng cung cấp chỉ chứa cấu trúc, không có lịch sử.

### Kết nối

Sửa tệp `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=thi_trac_nghiem
DB_USERNAME=root
DB_PASSWORD=MAT_KHAU_MYSQL_CUA_BAN
```

Không commit file .env. Chạy:

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan quiz:admin admin@example.test
```

Lệnh cuối yêu cầu nhập mật khẩu quản trị vào terminal (không có mật khẩu mặc định). Thay email theo ý bạn. Seeder chỉ thêm 3 đề mẫu / 17 câu hỏi khi chưa có môn học; không tạo tài khoản cá nhân và không ghi đè dữ liệu sẵn có. Sinh viên tự đăng ký; admin đổi vai trò thành giáo viên ở trang Người dùng.

### Bổ sung dữ liệu trình diễn (tùy chọn)

Nếu muốn trình diễn đồ án với nhiều môn học và đề thi, chạy từ thư mục dự án:

```powershell
php artisan db:seed --class=DemoSeeder
```

Bộ demo chứa 6 môn CNTT, 13 chủ đề, 13 đề công khai, 101 câu hỏi và 404 phương án.
12 đề thường có 8 câu (1,25 điểm/câu); đề **Kiểm thử mất mạng và tự nộp sau 2 phút**
có 5 câu (2 điểm/câu). Tất cả đề demo dùng thang 10 điểm.

Seeder thêm bản ghi mới trong một transaction, dùng lại môn cùng tên và bỏ qua đề
cùng tên trong chủ đề. Nếu đã nạp bộ dữ liệu phiên bản trước, lệnh bỏ tiền tố `[Demo]`
khỏi tên 13 đề/chủ đề mẫu, giữ nguyên ID, nội dung, điểm, tài khoản và lịch sử thi.
Chạy lại lệnh khi không đổi tên các đề/chủ đề mẫu sẽ không tạo trùng. Chỉ chạy một tiến trình
nạp demo tại một thời điểm. Số môn thật sự thêm vào phụ thuộc môn đã có trong CSDL.
Không cần migrate lại nếu đã hoàn tất migration trước đó. Tải lại trang chủ sau khi nạp.

## 3. Chạy website

Terminal 1:

```powershell
php artisan serve
```

Mở http://127.0.0.1:8000. Trang quản trị: http://127.0.0.1:8000/admin

Terminal 2 (giữ chạy khi thi):

```powershell
php artisan schedule:work
```

Scheduler chốt các lượt hết hạn ngay cả khi không có trình duyệt kết nối. Có thể chạy thủ công `php artisan exam:expire`. Khi triển khai thực tế trên Linux, thiết lập cron chạy `php artisan schedule:run` mỗi phút, cấu hình HTTPS, APP_DEBUG=false và APP_ENV=production. GitHub lưu mã nguồn, không chạy máy chủ Laravel/MySQL; GitHub Pages không hỗ trợ PHP.

## 4. Kiểm tra thực tế

1. Đăng ký tài khoản sinh viên; mở một đề và trả lời vài câu.
2. Mở Developer Tools → Network → Offline, chọn thêm đáp án.
3. Chuyển lại Online trước khi hết giờ; đợi thông báo đã lưu. Tải lại trang để kiểm tra.
4. Đăng nhập giáo viên/admin bằng một trình duyệt khác, chọn Lượt thi & thống kê → Chi tiết → Gia hạn. Đồng hồ máy sinh viên đồng bộ ở heartbeat tiếp theo.
5. Đợi hết thời gian hoặc nộp bài; xem lịch sử và điểm. Thử ngắt mạng tới khi hết giờ: đáp án chưa nhận sẽ không được chấm.
6. Kiểm tra quản trị, tài khoản khóa và phân quyền.

Kiểm thử tự động:

```powershell
composer test
php artisan view:cache
php artisan view:clear
node --test tests/js/offline.test.cjs
```

Bốn ca JavaScript dùng mô phỏng DOM và máy chủ trong Node.js, kiểm tra hàng đợi offline, refresh, hết giờ và gia hạn (không thay thế test trình duyệt thật). PHPUnit dùng SQLite memory, không đụng MySQL đang sử dụng. Workflow GitHub Actions gồm lint PHP, kiểm tra Blade, PHPUnit và smoke test migration/seeder MySQL. Không chạy `migrate:fresh` trên database thật.

## 5. Thiết kế và an toàn dữ liệu

- `app/Http/Controllers`: xử lý yêu cầu và validation.
- `app/Services/ExamService.php`: start/resume, deadline, lưu đáp án, heartbeat, gia hạn, nộp và chấm điểm trong transaction có khóa bản ghi.
- `database/migrations`: cấu trúc v2, bổ sung tương thích, không xóa dữ liệu gốc.
- `resources/views`: Blade cho sinh viên, giáo viên, admin.
- `public/assets`: CSS, JS tự động lưu, đồng hồ.
- `tests/Feature`: kiểm thử nghiệp vụ và phân quyền.
- `docs/database-review.md`: phân tích SQL gốc, điểm chỉnh sửa và giới hạn.

Tổng điểm đề không vượt 999,99 (giữ DECIMAL(5,2)); mỗi câu có bốn phương án và một đáp án đúng. Không sửa câu hỏi đã nằm trong đề; không sửa cấu trúc đề đã có lượt thi để giữ lịch sử. Hạn gốc không đặt lại khi mất mạng, gia hạn chỉ do quản lý cấp trong lúc lượt thi còn thời gian, lần lượt tối đa 120 phút và tổng 180 phút. Với dữ liệu mất mạng, LocalStorage chỉ hỗ trợ trên trình duyệt hiện tại; không bảo đảm giữ dữ liệu nếu người dùng xóa bộ nhớ hoặc dùng chế độ riêng tư. Khi đến hạn, server mới là nguồn quyết định.

Xem `docs/database-review.md` trước khi kết nối cơ sở dữ liệu có dữ liệu thực tế.
