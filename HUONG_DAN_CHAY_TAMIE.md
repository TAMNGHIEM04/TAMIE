# Chạy TAMIE để xem và đối chiếu đồ án

Dự án dùng PHP 8.2 trở lên, Composer và Laravel 12. Dùng SQLite cho bản xem nhanh hoặc cấu hình MySQL nếu cần chạy giống môi trường đồ án. Thực hiện các lệnh trong thư mục dự án sau khi giải nén hoặc clone.

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File -Path database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan db:seed --class=TamieDemoSeeder
php artisan db:seed --class=TamieBusinessDemoSeeder
php artisan storage:link
php artisan serve
```

Dùng các lệnh tạo tệp ở trên cho lần cài đặt mới. Nếu dùng MySQL, tạo một cơ sở dữ liệu thử riêng và sửa các biến DB trong .env trước khi chạy migration. Seeder in mật khẩu tài khoản khách hàng mẫu ở lần nạp đầu tiên. Mở [trang chủ](http://127.0.0.1:8000).

Để xem khu vực quản trị trên bản sao cục bộ, đặt mật khẩu mới cho tài khoản quản trị mẫu trong Tinker.

```text
php artisan tinker
$admin = App\Models\User::where('email', 'support@demo.tamie.example')->firstOrFail();
$admin->password = 'Thay-bang-mat-khau-demo-cua-ban';
$admin->save();
exit
```

Đăng nhập bằng địa chỉ email mẫu và mật khẩu vừa đặt. Mã QR trên màn hình thanh toán dùng để minh họa. Các seeder tạo dữ liệu thử riêng cho bản cài đặt.

- [Đối chiếu Word và website](TAMIE_DOI_CHIEU_WORD.md)
- [Tiến độ và các ca kiểm thử](TAMIE_TIEN_DO.md)
