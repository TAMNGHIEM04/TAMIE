# TAMIE — Tiến độ trước buổi bảo vệ

Mốc rà soát **17/12/2026** · phiên bản `cb4de91` · dự án Laravel/MySQL tại `D:\TAMIE`.

**Mục tiêu** Rà soát và sửa các lỗi dễ thấy trước khi trình diễn, sau đó chốt website để đồng bộ Word, biểu đồ và slide. Dùng luồng COD làm kịch bản chính. Các tính năng tích hợp bên ngoài có thể trình bày trong phần hạn chế.

## Việc cần xử lý

| Mã | Tiến độ hoặc ưu tiên | Ca lỗi và vị trí | Điều kiện hoàn thành |
|---|---|---|---|
| UI-01 | Đã sửa | Cuộn cuối `/admin/stock-receipts`. Mũi tên phân trang khoảng 984 × 984 px trên laptop vì giao diện đang dùng mẫu mặc định của Laravel. [View](resources/views/admin/stock-receipts/index.blade.php#L40) | Phân trang Bootstrap gọn, tiếng Việt, giữ 15 phiếu mỗi trang. Thử trang 2 và quay lại trên laptop và điện thoại. |
| UI-02 | Đã sửa | Sản phẩm #85 có màu `Xanh ??m in hoa ??`. Sản phẩm #100 có tên `Boots ?en c? ng?n ?? th?p` và màu `?en`. Kiểm tra dữ liệu `products`, `product_variants` và [catalog khởi tạo](database/seeders/tamie-demo/catalog.json). | #100 hiển thị “Boots đen cổ ngắn đế thấp”, màu “Đen”. Đối chiếu ảnh hoặc nguồn gốc trước khi khôi phục màu #85. Kiểm tra ở bộ sưu tập, chi tiết và quản trị. |
| UI-03 | Đã sửa | [Áo phông mặt cười #2](http://127.0.0.1:8000/products/2) và [Quần sooc bò #3](http://127.0.0.1:8000/products/3) có ảnh và giá nhưng chưa có biến thể. Hộp chọn size, màu đang trống. [View](resources/views/products/show.blade.php) | Hiện “Tạm hết hàng” khi thiếu biến thể hoặc tất cả biến thể hết tồn. Nếu sản phẩm thực sự có hàng, thêm biến thể và nhập tồn qua phiếu nhập. |
| UI-04 | Đã sửa | Đăng ký trùng email hoặc nhập lại sai mật khẩu và thêm danh mục trùng đều hiện lỗi tiếng Anh. Danh sách đơn hiện cả số đếm tiếng Việt và `Showing … results`. [Đăng ký](app/Http/Controllers/RegisterController.php), [admin](resources/views/admin/orders/index.blade.php), [khách](resources/views/orders/index.blade.php). | Các thông báo thử có tiếng Việt. Mỗi trang đơn chỉ hiện một dòng số đếm, giữ nguyên bộ lọc và điều hướng trang. |
| UI-05 | Đã sửa | Trang quản trị hiển thị giờ khách báo chuyển theo UTC, còn giờ xác nhận nhận tiền theo giờ Việt Nam. Đã tái hiện chênh 7 giờ giữa hai thao tác trong cùng phút. [View](resources/views/admin/orders/show.blade.php#L45) | Hiển thị cả báo chuyển, nhận tiền và hoàn tiền theo giờ Việt Nam và cùng định dạng. |
| QR-01 | Chốt dùng ảnh minh họa | [qr.jpg](public/images/qr.jpg) bị ZXing-C++ và OpenCV từ chối giải mã, cả ảnh gốc và hai ảnh chụp giao diện. Chưa thử bằng ứng dụng ngân hàng. | Theo yêu cầu, giữ ảnh hiện tại và hiển thị “Mã QR minh họa”. |
| QR-02 | Đã sửa | Đơn #57 từng có nhãn “Chờ hoàn tiền” dù vẫn cần đối soát. [Logic trạng thái](app/Support/OrderTransfer.php) | Trước đối soát, hiện “Đã hủy · Cần đối soát”. Nếu ghi nhận 0 đồng, hiện “Đã hủy · Chưa nhận tiền”. Chỉ vào nhóm “Chờ hoàn tiền” khi đã ghi nhận thực nhận và chưa hoàn. Đã kiểm tra nhãn, bộ lọc và số đếm ở phía khách và quản trị. |
| QR-03 | Đã sửa | A giữ chiếc cuối nhưng giỏ của A từng báo còn 0 và hướng dẫn sửa giỏ trong lúc nút bị khóa. [Giỏ hàng](resources/views/cart/index.blade.php#L71) | A thấy nút tiếp tục và hủy giữ, còn B thấy cảnh báo thiếu tồn. Khi A hủy hoặc hết hạn, B tải lại giỏ và cảnh báo biến mất nếu đủ tồn. Số lượng khách đã chọn được giữ. |
| QR-04 | Đã sửa | Khi A đang giữ hàng và bấm thêm món khác, [máy chủ](app/Http/Controllers/CartController.php) trả lỗi `cart`. | [Trang sản phẩm](resources/views/products/show.blade.php) hiển thị lý do và nút “Về giỏ hàng”. Sau khi hủy giữ, khách thêm món mới được. |
| CK-01 | Đã sửa | Nhập `abc` vào số điện thoại từng tạo được đơn COD. [Kiểm tra đầu vào](app/Http/Controllers/CartController.php#L60) | COD và QR đều báo lỗi tiếng Việt ngay dưới ô số điện thoại. Số sai không tạo đơn hoặc lượt giữ, không trừ tồn. Số Việt Nam đầu `0` hoặc `+84` đúng định dạng vẫn đặt được. |

Các mục trong bảng đã xử lý theo phạm vi chốt website để demo. Khi phát hiện lỗi mới, bổ sung mã, bước tái hiện và kết quả kiểm thử vào file này.

## Phần đã kiểm tra

- **Lỗi đổi biến thể đã sửa.** Chặn đổi size, màu khi có lượt giữ QR còn hiệu lực hoặc đơn ở trạng thái Chờ xác nhận, Đã xác nhận, Đang giao. Đã thử lại ca 2XL – Be, kể cả khi quản trị viên mở biểu mẫu trước lúc khách giữ hàng. Xem [test trong dự án](tests/Feature/VariantEditProtectionTest.php).
- **Đặt COD và xác nhận QR.** Luồng COD qua các bước xác nhận, giao và hoàn thành đã chạy thử. Với QR, khách báo chuyển trong thời gian giữ 15 phút để tạo đơn. Quản trị viên xác nhận đủ tiền thì đơn chuyển trực tiếp sang Đã xác nhận. Đã kiểm tra hết hạn, hủy giữ và gửi báo chuyển lặp trên dữ liệu thử.
- **Nhập hàng, đánh giá và thống kê.** Biến thể mới có tồn bằng 0, tồn tăng qua xác nhận phiếu nhập. Mỗi sản phẩm trong mỗi đơn hoàn thành có một lượt đánh giá. Nhiều biến thể cùng sản phẩm dùng chung lượt và xóa đánh giá không trả lại lượt. Báo cáo nhóm theo ngày hoặc tháng.
- **Kết quả ngày 17/12.** 6 ca trong dự án đạt, 45 ca nghiệp vụ bổ sung đạt. Sáu ca tái hiện lỗi cũ có một ca khóa biến thể đạt và năm ca còn mở. Đã xem 38 trạng thái giao diện bằng Chrome ở 1366 × 768 và 390 × 844. Các thao tác ghi dùng SQLite riêng, đối chiếu MySQL ở chế độ chỉ đọc.
- **Dữ liệu tại thời điểm rà soát.** Có 102 sản phẩm, 163 đơn, 131 đơn hoàn thành và 168 phiếu nhập. Cả 131 đơn hoàn thành có giá vốn được đánh dấu mô phỏng và 162 phiếu nhập mang cờ mô phỏng. Dùng số liệu để minh họa nghiệp vụ. SMTP đã cấu hình, ca đặt lại mật khẩu đã thử bằng token với thông báo giả lập. Việc nhận thư thật, chuyển tiền thật và chịu tải đồng thời chưa được xác minh.

## Mở lại công việc theo từng mã

Ví dụ giao việc bằng câu **“Sửa UI-01 trong TAMIE_TIEN_DO.md”**. Đọc dòng tương ứng, kiểm tra các file được trỏ tới trên phiên bản đang sửa, chạy lại ca liên quan và cập nhật nhật ký. Nếu ca kiểm thử cũ nằm trong thư mục tạm đã bị dọn, dùng bước tái hiện trong bảng để thử lại đúng màn hình.

| Mục | Ca kiểm thử có thể dùng lại |
|---|---|
| Khóa biến thể | `tests/Feature/VariantEditProtectionTest.php` trong dự án |
| QR-02 | [CancelledTransferRefundTest.php](tests/Feature/CancelledTransferRefundTest.php) trong dự án |
| QR-03 | [CartReservationWarningTest.php](tests/Feature/CartReservationWarningTest.php) trong dự án |
| QR-04 | `test_reason_for_blocked_add_is_visible_from_product_page` |
| UI-05 | `test_time_of_report_should_be_shown_in_vietnam_time` |
| CK-01 | [CheckoutPhoneTest.php](tests/Feature/CheckoutPhoneTest.php) trong dự án |

Từ thư mục dự án, có thể chạy riêng tệp kiểm thử trong bảng bằng `php vendor/bin/phpunit tests/Feature/CheckoutPhoneTest.php` và thay tên tệp cho mục cần kiểm tra. Các ca chỉ có tên hàm nằm trong `%TEMP%\tamie-evening-QA-12-15\RiskProbeTest.php` trên máy này. Ví dụ chạy riêng ca CK-01 bằng PowerShell trên SQLite tách biệt.

```powershell
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = ''
$env:MAIL_MAILER = 'array'
$env:APP_CONFIG_CACHE = Join-Path $env:TEMP ('tamie-qa-' + [guid]::NewGuid() + '.php')
php vendor/bin/phpunit --do-not-cache-result tests/Feature/CheckoutPhoneTest.php
```

Ảnh minh chứng nằm trong [báo cáo HTML ngày 17/12](<C:/Users/Admin/Downloads/TAMIE_Ra_soat_truoc_demo_17-12-2026.html>) trên máy này. File Markdown giữ riêng nội dung để có thể đọc và dùng tiếp khi thiếu báo cáo HTML hoặc các tệp tạm.

## Kịch bản demo và tài liệu

1. **Demo chính.** Khách tìm áo khoác #67 và balo #105, chọn tùy chọn còn hàng rồi đặt COD. Quản trị viên tìm theo mã đơn, xác nhận, bàn giao vận chuyển và hoàn thành. Khách quay lại viết đánh giá từng sản phẩm.
2. **Demo quản trị.** Mở biến thể và phiếu nhập, xem trước phiếu, xác nhận, rồi kiểm tra tồn và lịch sử nhập. Mở thống kê theo tháng và ghi rõ số liệu kiểm thử. Khoảng 01/07–17/12/2026 có dữ liệu minh họa theo mốc rà soát.
3. **Demo ngoại lệ nếu còn thời gian.** A giữ chiếc cuối bằng QR, B thấy cảnh báo tồn, quản trị viên thấy biến thể bị khóa. A hủy giữ và B tải lại giỏ. Dùng tài khoản khách và quản trị ở hai phiên trình duyệt riêng.
4. **Đồng bộ Word và slide sau khi chốt web.** Rà lại UC13, UC16/17, quản lý biến thể và nhập kho, UC30 và UC33/34. Chụp lại các màn hình đã thay đổi. Mô tả đúng cách đối soát và hoàn tiền thủ công, cách cập nhật trạng thái giao hàng và nguồn dữ liệu thống kê.

### Đoạn có thể dùng trong phần hạn chế

> Hệ thống sử dụng phương thức đối soát thủ công đối với đơn hàng chuyển khoản. Quản trị viên kiểm tra giao dịch thực tế và ghi nhận kết quả trên website. Việc hoàn tiền được thực hiện bên ngoài hệ thống. Trạng thái giao hàng do quản trị viên cập nhật. Kết quả kiểm thử thống kê có sử dụng dữ liệu mô phỏng để minh họa nghiệp vụ.

## Nhật ký

| Ngày | Mã hoặc hạng mục | Kết quả |
|---|---|---|
| 17/12/2026 | Rà soát trước demo | Xác nhận lỗi khóa biến thể đã sửa. Ghi lại 10 mục đang mở và ca kiểm tra tương ứng. |
| 17/12/2026 | UI-01 đến UI-05 và QR-01 | Đã sửa phân trang, dấu tiếng Việt, giao diện hết hàng, thông báo và giờ đối soát. Dữ liệu sản phẩm #44, #85, #100 đã cập nhật trong MySQL phù hợp phạm vi. QR được gắn nhãn minh họa. 6 ca trong dự án, 45 ca nghiệp vụ và ca giao diện 96 điều kiện đều đạt. Đã kiểm tra Chrome 1366 × 768 và 390 × 844. |
| 17/12/2026 | QR-02 | Đã đồng bộ nhãn, bộ lọc và số đếm theo kết quả đối soát. Bộ kiểm thử dự án đạt 7 ca với 192 điều kiện trên SQLite. |
| 17/12/2026 | QR-03 | Giỏ của A ẩn cảnh báo thiếu tồn trong lúc giữ QR. Giỏ của B vẫn báo thiếu tồn và máy chủ từ chối đặt vượt tồn. Đã thử khi A hủy giữ và khi hết hạn. Bộ kiểm thử dự án đạt 8 ca với 237 điều kiện trên SQLite. |
| 17/12/2026 | QR-04 | Trang sản phẩm hiện lý do khi yêu cầu thêm món bị chặn và nút về giỏ. Đã thử bấm thêm khi đang giữ, quay về giỏ và thêm thành công sau khi hủy. Ca kiểm tra riêng đạt 28 điều kiện, bộ kiểm thử dự án đạt 8 ca. |
| 17/12/2026 | CK-01 | Đã thử dữ liệu sai với COD và QR, COD đầu `0`, QR đầu `+84` và lỗi tiếng Việt ngay dưới ô nhập. Bộ kiểm thử dự án đạt 11 ca với 289 điều kiện trên SQLite. |
