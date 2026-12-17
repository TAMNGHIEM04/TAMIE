# Đối chiếu đồ án Word với TAMIE

Bản đối chiếu dùng DoAn_NghiemThiTam_TEST.docx trong thư mục đồ án và mã nguồn hiện tại tại D:/TAMIE. Tìm vị trí theo tên mục, tên bảng hoặc chú thích hình bằng Ctrl+F. Bản Word được giữ nguyên.

## 1. Yêu cầu chức năng và đặc tả cần sửa

### UC25 — Bảng 3.8, CN25 tại Bảng 3.1 và Bảng 3.16

Xóa mô tả “nhập tồn kho ban đầu” và “nhập số lượng tồn mới” khi thêm hoặc sửa biến thể. Sửa cả dòng Luồng chính, Luồng con, Luồng ngoại lệ và Quy tắc nghiệp vụ của Bảng 3.8. Có thể dùng phần dưới cho Luồng con.

> 3.1. Thêm biến thể. Quản trị viên nhập kích thước và màu sắc. Hệ thống kiểm tra tính duy nhất của tổ hợp trong phạm vi sản phẩm và tạo biến thể với tồn kho bằng 0.
>
> 3.2. Sửa biến thể. Quản trị viên cập nhật kích thước hoặc màu sắc của biến thể. Hệ thống từ chối thay đổi nếu biến thể đang được giữ để thanh toán chuyển khoản hoặc thuộc đơn ở trạng thái “Chờ xác nhận”, “Đã xác nhận” hoặc “Đang giao”.
>
> 3.3. Nhập hàng. Quản trị viên nhập số lượng theo biến thể và kiểm tra phiếu. Hệ thống hiển thị số lượng và tổng tiền theo giá nhập của sản phẩm. Khi xác nhận, hệ thống lưu phiếu nhập và các dòng chi tiết, đồng thời cộng tồn trong cùng giao dịch. Gửi lại cùng yêu cầu xác nhận sẽ mở phiếu đã lưu.
>
> 3.4. Xóa biến thể. Hệ thống chỉ xóa biến thể khi tồn bằng 0, chưa có trong đơn hàng hoặc phiếu nhập và không có lượt giữ hàng còn hiệu lực. Khi xóa thành công, hệ thống loại bỏ mục giỏ liên quan.

Bổ sung nhập hàng và xem lịch sử phiếu vào phạm vi quản trị tại mục 1.6.1, mục 3.2.1 và Bảng 3.2. Bảng 3.16 cần dùng quy tắc khóa size, màu và xác nhận phiếu một lần thay cho quy tắc điều chỉnh số tồn thủ công.

Đối chiếu [quản lý biến thể](app/Http/Controllers/Admin/ProductVariantController.php) và [phiếu nhập](app/Http/Controllers/Admin/StockReceiptController.php).

### UC22 và các dòng CN21–CN24 — Bảng 3.7 và Bảng 3.1

- **Bảng 3.7, bước 3 và 5, CN22 và đoạn dẫn trước bảng.** Bổ sung giá nhập. Giá bán và giá nhập là số nguyên dương, nhập theo đồng. Giữ yêu cầu ít nhất một ảnh và quy tắc dùng ảnh đầu tiên làm ảnh đại diện. Có thể bổ sung nhánh chưa có danh mục vào Luồng ngoại lệ để đồng bộ với Hình 3.8.
- **CN21.** Danh sách quản trị hiển thị giá nhập cùng giá bán.
- **CN23.** Giá nhập được khóa khi sản phẩm đã có giá nhập và đã phát sinh phiếu nhập hoặc đơn hàng. Sản phẩm cũ chưa có giá nhập vẫn có thể được bổ sung.
- **CN24.** Ngoài các điều kiện đang ghi về chi tiết đơn hàng và lượt giữ QR, sản phẩm phải chưa có phiếu nhập và không còn biến thể có tồn dương thì mới xóa được.

Đối chiếu [quản lý sản phẩm](app/Http/Controllers/Admin/ProductController.php).

### UC30 — Bảng 3.12 và CN30 tại Bảng 3.1

Bỏ mô tả “một dòng” kết quả có bốn cột Từ ngày, Đến ngày, Số đơn hoàn thành và Tổng doanh thu. Sửa Luồng chính để mở báo cáo mặc định từ đầu tháng đến ngày hiện tại, nhóm theo ngày. Quản trị viên có thể chỉnh khoảng ngày và chọn nhóm theo ngày hoặc tháng. Sửa đoạn dẫn Hình 3.13, Hình 3.23 và đoạn thống kê sau Bảng 3.16 cho đồng bộ.

**Điều kiện sau có thể dán vào Bảng 3.12**

> Hệ thống hiển thị số đơn hoàn thành, doanh thu, giá vốn hàng bán và lợi nhuận gộp của khoảng thời gian đã chọn. Khi có dữ liệu bán hàng phù hợp, kết quả chi tiết được trình bày bằng biểu đồ và bảng theo ngày hoặc tháng. Quản trị viên có thể mở phần “Chi tiết thu chi” để xem tổng thu, tổng chi và dòng tiền ròng. Nếu không có đơn hoàn thành, hệ thống hiển thị 0 đơn hoàn thành và doanh thu bằng 0.

**Quy tắc nghiệp vụ có thể dán vào Bảng 3.12**

> Doanh thu được tính từ tổng giá trị các đơn ở trạng thái “Hoàn thành” có thời điểm hoàn thành thuộc khoảng ngày đã chọn theo giờ Việt Nam. Mỗi đơn được tính một lần. Giá vốn hàng bán được tính theo giá vốn đã lưu tại dòng chi tiết đơn. Lợi nhuận gộp bằng doanh thu trừ giá vốn trên các đơn có dữ liệu giá vốn đầy đủ. Hệ thống thông báo số đơn thiếu giá vốn và hiển thị dấu gạch khi chưa có dữ liệu để tính. Tổng thu gồm COD ghi nhận ngày hoàn thành và QR ghi nhận ngày cửa hàng xác nhận đã nhận tiền. Tổng chi gồm chi nhập hàng theo ngày nhập và tiền hoàn theo ngày xác nhận hoàn. Dòng tiền ròng bằng tổng thu trừ tổng chi.

Đối chiếu [bộ lọc thống kê](app/Http/Controllers/Admin/RevenueController.php) và [cách tổng hợp chỉ tiêu](app/Queries/BusinessReport.php).

### UC13, UC16 và UC17 — Bảng 3.4, 3.5 và 3.14

- **Bảng 3.4, Luồng chính bước 3–4 và CN13.** Chỉ hiện cảnh báo tại dòng vượt tồn khi tài khoản không có lượt giữ QR còn hiệu lực. Khi khách đang giữ hàng, hiện hai nút “Tiếp tục thanh toán”, “Hủy giữ hàng”, khóa sửa giỏ và giữ số lượng đã chọn. Chỉnh đoạn dẫn Hình 3.5(a) và 3.16 theo điều kiện này.
- **CN12.** Nếu khách đang giữ QR mà thử thêm món khác, trang chi tiết sản phẩm hiển thị lý do và nút “Về giỏ hàng”.
- **Bảng 3.5, bước 4 và ngoại lệ 4a.** Thêm kiểm tra định dạng số điện thoại người nhận trước khi tạo đơn COD hoặc lượt giữ QR. Số không hợp lệ được báo ngay tại ô nhập và không làm thay đổi tồn. Bổ sung một câu ở mục 2.6.3 Kiểm tra dữ liệu đầu vào.
- **Bảng 3.14, đoạn dẫn trước bảng, luồng con 2.2 và CN17.** Ghi rõ phiên bản trình diễn hiển thị mã QR minh họa. Nút “Đã chuyển khoản” ghi nhận thông báo từ khách hàng. Giữ quy tắc 15 phút, hủy giữ, hết hạn và tạo đơn khi khách báo chuyển trong hạn.

Đối chiếu [giỏ hàng và đặt hàng](app/Http/Controllers/CartController.php), [giao diện giỏ](resources/views/cart/index.blade.php) và [màn hình QR](resources/views/checkout/transfer.blade.php).

### UC20 và UC29 — Bảng 3.6 và 3.9

- **Bảng 3.6, Điều kiện sau và Luồng thay thế 6a.** Giữ điều kiện hủy và hoàn tồn. Chỉnh hướng dẫn liên hệ cửa hàng áp dụng khi giao dịch cần đối soát hoặc chưa ghi nhận được tiền. Khi đã ghi nhận tiền, hiển thị tình trạng hoàn tiền của đơn.
- **Bảng 3.9.** Giữ luồng một nút xác nhận đủ tiền đưa đơn QR còn hiệu lực từ “Chờ xác nhận” sang “Đã xác nhận”. Thêm luồng con sau đây cho đơn QR đã hủy. “Chờ hoàn tiền” và “Đã hoàn tiền” là trạng thái hiển thị về thanh toán, còn trạng thái xử lý lưu trong đơn vẫn là “Đã hủy”.

> Đối với đơn chuyển khoản đã hủy mà khách hàng đã báo chuyển tiền, quản trị viên kiểm tra giao dịch và ghi nhận số tiền thực nhận. Trước khi đối soát, hệ thống hiển thị “Đã hủy” kèm thông tin “Cần đối soát”. Nếu kết quả là 0 đồng, hệ thống hiển thị “Chưa nhận tiền”. Khi đã ghi nhận có tiền và chưa hoàn, đơn được đưa vào nhóm “Chờ hoàn tiền”. Sau khi hoàn tiền bên ngoài website, quản trị viên chọn “Xác nhận đã hoàn tiền” để lưu thời điểm hoàn và hiển thị “Đã hoàn tiền”.

Đối chiếu [quản trị đơn hàng](app/Http/Controllers/Admin/OrderController.php) và [phân nhóm hoàn tiền](app/Support/OrderTransfer.php).

### Các dòng khác cần sửa tại Bảng 3.1

| Dòng | Sửa theo web |
|---|---|
| CN03 | Bỏ mô tả thư hiện được ghi vào nhật ký. Bản cục bộ đang cấu hình SMTP. Mô tả gửi liên kết theo cấu hình email, kiểm tra hiệu lực mã khi đặt lại. Chỉ nêu đã nhận email thật nếu có kết quả kiểm thử hộp thư. |
| CN10 | Sản phẩm chưa có biến thể hoặc có tất cả biến thể hết tồn hiển thị “Tạm hết hàng”. |
| CN18 | Danh sách đơn của khách hiển thị ảnh và tên của **một** sản phẩm đại diện, kèm số sản phẩm khác nếu có. Word đang ghi “tối đa hai sản phẩm”. |
| CN28 | Bổ sung tìm theo số điện thoại người nhận và các bộ lọc trạng thái, phương thức thanh toán, khoảng ngày đặt. Dòng đơn quản trị có một ảnh đại diện và số sản phẩm còn lại nếu có. |

## 2. Hình nhúng trong Word cần sửa

| Hình | Chỗ cần đổi |
|---|---|
| 3.1 và 3.3 | Bổ sung nhập hàng, xem lịch sử nhập và đối soát, hoàn tiền đơn QR đã hủy vào nhóm chức năng phù hợp. Hình 3.2 có thể giữ theo nhóm tổng quát. |
| 3.5(a) và 3.16 | Hình 3.5(a) đang xét cảnh báo trước khi phân nhánh theo lượt giữ. Đưa cảnh báo về nhánh tài khoản không giữ. Ở Hình 3.16, thêm điều kiện “tài khoản không có lượt giữ QR còn hiệu lực” vào khung opt “Có mục vượt tồn khả dụng”. |
| 3.6 và 3.17 | Ghi rõ kiểm tra số điện thoại ở bước kiểm tra dữ liệu nhận hàng, trước khi tạo đơn hoặc giữ hàng. Hình 3.17 trong Word vẫn là sơ đồ gộp. Nếu chèn bản Draw.io hai trang đã có, dùng Hình 3.17(a) cho COD, Hình 3.17(b) cho QR và cập nhật các dẫn chiếu. |
| 3.7 | Sau cập nhật hủy và hoàn tồn, chỉnh nhánh hiển thị thông tin đối soát hoặc hoàn tiền. Các thao tác của quản trị viên có thể dẫn sang UC29. |
| 3.8 và 3.18 | Thêm giá nhập vào dữ liệu nhập và kiểm tra. Hình 3.8 hiện ghi “Nhập tên, giá bán và mô tả”. |
| 3.9 và 3.19 | Thay nhánh “Nhập size, màu và tồn kho”, “Tồn kho mới phải đủ cho lượng đang được giữ” và ghi chú sửa tồn bằng nút Lưu. Tách thêm/sửa size, màu khỏi nhập qua phiếu. Thêm khóa sửa khi còn lượt giữ hoặc đơn chưa hoàn tất. Nhánh xóa kiểm tra cả phiếu nhập và tồn dương. |
| 3.10 và 3.20 | Bổ sung đối soát và hoàn tiền sau hủy. Ở Hình 3.20, đổi “Chọn trạng thái mới” sang chọn nút xử lý phù hợp với trạng thái hiện tại. Đơn QR chưa xác nhận dùng yêu cầu riêng “Xác nhận đã nhận đủ tiền”. |
| 3.13 và 3.23 | Thay đầu ra bốn cột ở Hình 3.13 và “kết quả rỗng” ở Hình 3.23. Thêm mặc định đầu tháng, chọn nhóm, tính chỉ tiêu bán hàng từ đơn và chi tiết đơn, đọc phiếu nhập và các mốc chuyển khoản cho thu chi. Nhánh không có đơn cho kết quả bán hàng 0 đơn và doanh thu 0 đồng. |
| 3.15 | Ghi mã QR minh họa ở bước hiển thị. Giữ nhánh COD, giữ hàng và xử lý lượt hết hạn hoặc bị hủy. |

Giữ nội dung cốt lõi về chat, đánh giá và lọc danh mục ở Bảng 3.10, 3.11, 3.13 và Hình 3.11, 3.12, 3.14, 3.21, 3.22. Quy tắc mỗi sản phẩm mỗi đơn một lượt đánh giá và xóa đánh giá không trả lại lượt đã đúng.

## 3. Mục 3.7 và 3.8 — Lớp và bảng dữ liệu

- **Bảng 3.15 và Hình 3.24.** Đổi 14 thành 16 thực thể nghiệp vụ nếu trình bày đủ mô hình hiện tại. Gồm 6 Eloquent Model và 10 thực thể dữ liệu được xử lý bằng Query Builder. Thêm StockReceipt và StockReceiptItem. Một phiếu nhập gắn với một sản phẩm, một tài khoản quản trị và các dòng phiếu. Mỗi dòng tham chiếu một biến thể. Có thể thêm một hình nhóm nhập kho nếu sơ đồ tổng quát chật.
- **Hình 3.25.** Thêm Product.purchase_price và OrderItem.unit_cost. **Hình 3.26** bổ sung các thuộc tính đối soát và hoàn tiền trong Order. **Hình 3.27** về tin nhắn và đánh giá có thể giữ.
- **Bảng 3.17.** Thêm nhóm Nhập hàng gồm stock_receipts và stock_receipt_items. Bổ sung hai bảng cấu trúc ở mục 3.8.2 rồi cập nhật số nhãn và dẫn chiếu trong Word.

| Bảng Word | Dòng hoặc trường cần bổ sung |
|---|---|
| 3.20 — products | purchase_price INT UNSIGNED, NULL. Giá nhập theo đồng. Giao diện thêm mới yêu cầu nhập trường này. |
| 3.22 — product_variants | average_unit_cost DECIMAL(14,4), NULL. Trường có trong lược đồ và từng được khởi tạo từ phiếu nhập. Checkout hiện lấy giá nhập của sản phẩm để lưu giá vốn lúc đặt. |
| 3.24 — orders | transfer_received_amount BIGINT UNSIGNED, NULL. transfer_checked_at và refunded_at là TIMESTAMP, NULL. Điều chỉnh mô tả transfer_verified_at để bao gồm ghi nhận thực nhận dương trong đối soát đơn QR đã hủy. Giữ năm giá trị hiện có của trường status. |
| 3.25 — order_items | unit_cost DECIMAL(14,4), NULL. is_demo_cost BOOLEAN mặc định FALSE, dùng để đánh dấu giá vốn mô phỏng. |
| Bảng mới — stock_receipts | id BIGINT UNSIGNED PK tự tăng. confirmation_id CHAR(36) UNIQUE. product_id, user_id BIGINT UNSIGNED FK. product_name VARCHAR(255). total_quantity, total_amount BIGINT UNSIGNED. received_at TIMESTAMP có chỉ mục. is_demo BOOLEAN mặc định FALSE. Các trường đều NOT NULL. |
| Bảng mới — stock_receipt_items | id BIGINT UNSIGNED PK tự tăng. stock_receipt_id, product_variant_id BIGINT UNSIGNED FK. size VARCHAR(20), color VARCHAR(50). quantity, stock_before, unit_price INT UNSIGNED. UNIQUE trên cặp stock_receipt_id, product_variant_id. Các trường đều NOT NULL. |

Đối chiếu [lược đồ phiếu nhập](database/migrations/2026_12_13_110000_create_stock_receipts_tables.php), [giá vốn và chuyển khoản](database/migrations/2026_12_13_120000_add_inventory_costs_and_transfer_tracking.php) và [cờ dữ liệu thử](database/migrations/2026_12_13_130000_mark_simulated_business_data.php).

## 4. Chương 4, kết luận và phần đầu tài liệu

- **Chương 4 hiện mới có tiêu đề và mục Tổng quan chương.** Bổ sung phần triển khai, ảnh giao diện hiện tại và bảng kiểm thử. Bộ ảnh nên gồm trang chủ, bộ sưu tập, sản phẩm, giỏ, COD, QR minh họa, chi tiết đơn quản trị, xem trước và chi tiết phiếu nhập, thống kê theo tháng. Nếu chụp trang tài khoản, phiên bản hiện tại chỉ có hai khung thông tin cá nhân và đổi mật khẩu. Đơn hàng của tôi nằm trên thanh điều hướng.
- **Ca kiểm thử tiêu biểu.** Dùng COD từ đặt đến hoàn thành rồi đánh giá. Thử hai khách mua chiếc cuối khi một người giữ QR. Thử QR hủy trước và sau khi xác nhận nhận tiền. Thử số điện thoại sai ở COD và QR. Thử xác nhận lại phiếu nhập và kỳ báo cáo không có đơn hoàn thành.
- **Kết luận và hạn chế.** Bản Word chưa có nội dung riêng. Ghi rõ QR minh họa, quản trị viên đối soát thủ công, hoàn tiền bên ngoài website, trạng thái giao do quản trị viên cập nhật và số liệu minh họa có dữ liệu mô phỏng.
- **Mục lục và danh mục.** Sửa các dòng lặp số “3.7 3.8 Thiết kế bảng dữ liệu”, “3.7.1 3.8.1” và “3.7.2 3.8.2”. Đưa “Các ràng buộc nghiệp vụ giữa các lớp” về đúng cấp con của 3.7, hiện mục lục ghi 3.6.8. Đưa 3.8.3 vào đúng cấp Heading. Sau khi sửa, cập nhật lại toàn bộ mục lục, danh mục hình và danh mục bảng. Danh mục hình hiện thiếu Hình 3.5(b) và 3.24–3.27.
- **Nội dung mẫu.** Thay lời cảm ơn mẫu, gáy bìa còn HỌ VÀ TÊN và NĂM ……, danh sách tài liệu tham khảo mẫu. Kiểm tra tiêu đề mục 1.3 “Mô tả bài toán” vì trong nội dung Word có dấu hiệu lỗi chữ dù mục lục ghi đúng.

**Đoạn hạn chế có thể dùng**

> Phiên bản triển khai phục vụ trình diễn sử dụng mã QR minh họa. Quy trình xác nhận nhận tiền và ghi nhận hoàn tiền được thực hiện thông qua thao tác của quản trị viên sau khi đối chiếu giao dịch. Trạng thái vận chuyển được cập nhật trên website theo từng bước xử lý của cửa hàng. Dữ liệu dùng để kiểm thử chức năng thống kê có bao gồm dữ liệu mô phỏng, phục vụ minh họa cách tính doanh thu, giá vốn, lợi nhuận và thu chi.
