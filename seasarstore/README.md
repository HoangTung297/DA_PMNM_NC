# SEASAR - Cửa hàng đồ bóng đá

SEASAR là ứng dụng thương mại điện tử xây dựng bằng Laravel, phục vụ việc giới thiệu và bán áo đấu, giày bóng đá cùng các sản phẩm thể thao. Ứng dụng có khu vực cửa hàng dành cho khách hàng và khu vực quản trị dành cho quản trị viên.

## Mục lục

- [Chức năng](#chức-năng)
- [Công nghệ](#công-nghệ)
- [Yêu cầu môi trường](#yêu-cầu-môi-trường)
- [Cài đặt và chạy dự án](#cài-đặt-và-chạy-dự-án)
- [Tài khoản và dữ liệu mẫu](#tài-khoản-và-dữ-liệu-mẫu)
- [Kiểm thử](#kiểm-thử)
- [Cấu trúc dự án](#cấu-trúc-dự-án)
- [Mô hình dữ liệu](#mô-hình-dữ-liệu)
- [Các tuyến đường chính](#các-tuyến-đường-chính)
- [Lưu ý bảo mật và triển khai](#lưu-ý-bảo-mật-và-triển-khai)

## Chức năng

### Cửa hàng và khách hàng

- Xem danh sách sản phẩm đang kinh doanh và trang chi tiết sản phẩm.
- Tìm kiếm sản phẩm; lọc theo danh mục, thương hiệu và khoảng giá; sắp xếp theo giá, tên hoặc sản phẩm mới.
- Xem giá khuyến mãi, hình ảnh, kích cỡ và tồn kho theo kích cỡ.
- Đăng ký, đăng nhập và đăng xuất tài khoản.
- Khôi phục mật khẩu bằng mã xác minh gửi qua email; mã hết hạn sau 10 phút và bị khóa sau 5 lần nhập sai.
- Cập nhật hồ sơ và đổi mật khẩu.
- Thêm sản phẩm vào giỏ hàng, đổi kích cỡ, cập nhật số lượng và xóa sản phẩm.
- Đặt hàng, xem chi tiết đơn, theo dõi trạng thái và xem lịch sử đơn hàng.
- Tự hủy đơn hàng khi đơn còn ở trạng thái chờ xác nhận.
- Quy trình thanh toán hiện hỗ trợ **thanh toán khi nhận hàng (COD)**.

### Quản trị viên

- Xem tổng quan sản phẩm, khách hàng, đơn hàng và sản phẩm sắp hết hàng.
- Quản lý sản phẩm: thêm, xem danh sách, sửa và xóa sản phẩm phù hợp điều kiện.
- Quản lý danh mục, thương hiệu và kích cỡ; không cho xóa dữ liệu đang được sản phẩm, giỏ hàng hoặc đơn hàng sử dụng.
- Quản lý giải đấu và đội bóng; có thể để đội bóng không thuộc giải đấu, còn dữ liệu được sản phẩm sử dụng sẽ được bảo vệ khỏi thao tác xóa hoặc đổi tên.
- Quản lý ảnh chính và tồn kho theo kích cỡ; kiểm tra kích cỡ phù hợp với danh mục.
- Tìm kiếm và phân trang danh sách sản phẩm.
- Tìm kiếm, lọc trạng thái, xem hồ sơ và lịch sử đơn hàng của khách; khóa/mở khóa tài khoản khách hàng đồng bộ với tài khoản đăng nhập.
- Tìm kiếm, lọc trạng thái, xem chi tiết và cập nhật trạng thái đơn hàng.
- Cập nhật trạng thái theo luồng chờ xác nhận → đã xác nhận → đang giao → hoàn thành; hủy đơn được phép trước khi giao và hoàn lại tồn kho.
- Cấu hình tên/email cửa hàng dùng trên giao diện, cùng phí vận chuyển cho đơn hàng mới. Giá hiện chỉ hỗ trợ VND.
- Đơn đã hoàn thành hoặc đã hủy là trạng thái cuối, không thể mở lại.

Các trang quản trị yêu cầu đăng nhập bằng tài khoản có quyền quản trị. Giỏ hàng được lưu theo phiên làm việc; người dùng cần đăng nhập để thêm sản phẩm và đặt hàng. Mật khẩu đăng ký và đặt lại phải có ít nhất 8 ký tự. Khi hủy đơn đang chờ, tồn kho được hoàn lại và kích cỡ của sản phẩm được bật bán trở lại.

## Công nghệ

- PHP `^8.2`
- Laravel `^12.0`
- SQLite mặc định (có cấu hình kết nối MySQL/MariaDB trong Laravel)
- Blade, CSS, JavaScript và Vite
- PHPUnit cho kiểm thử

## Yêu cầu môi trường

- PHP 8.2 trở lên và các extension được Laravel yêu cầu. Nếu dùng SQLite, bật `pdo_sqlite` và `sqlite3`.
- Composer 2.
- Node.js và npm.
- Git (nếu clone dự án).

## Cài đặt và chạy dự án

Các lệnh dưới đây dùng PowerShell và giả sử terminal đang ở thư mục gốc của dự án (`seasarstore`).

1. Cài thư viện PHP và JavaScript:

   ```powershell
   composer install
   npm install
   ```

2. Tạo file cấu hình môi trường và khóa ứng dụng:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   Nếu `.env` đã tồn tại, không cần sao chép lại; hãy giữ cấu hình cá nhân hiện có.

3. Tạo file SQLite nếu chưa có:

   ```powershell
   if (-not (Test-Path database\database.sqlite)) {
       New-Item -ItemType File -Path database\database.sqlite | Out-Null
   }
   ```

   Cấu hình mẫu dùng SQLite. Để dùng MySQL/MariaDB, cập nhật `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` và `DB_PASSWORD` trong `.env`, sau đó tạo database tương ứng.

4. Tạo cấu trúc database và nạp dữ liệu mẫu:

   ```powershell
   php artisan migrate --seed
   ```

   Seeder tạo dữ liệu danh mục, thương hiệu, giải đấu, đội bóng, kích cỡ, sản phẩm, ảnh, tồn kho, phí vận chuyển, tài khoản quản trị và một đơn hàng mẫu.

5. Tạo liên kết lưu trữ ảnh tải lên:

   ```powershell
   php artisan storage:link
   ```

   Ảnh sản phẩm mẫu trong `public/images/products` được phục vụ trực tiếp, không cần liên kết storage. Nếu database đã có dữ liệu, đồng bộ đường dẫn ảnh sau khi pull bằng:

   ```powershell
   php artisan db:seed --class=ProductGallerySeeder
   ```

6. Build tài nguyên giao diện:

   ```powershell
   npm run build
   ```

7. Khởi chạy ứng dụng:

   ```powershell
   php artisan serve
   ```

   Mở địa chỉ được Artisan hiển thị (mặc định là `http://127.0.0.1:8000`).

### Cấu hình email khôi phục mật khẩu

Môi trường mẫu đặt `MAIL_MAILER=log`; mã xác minh sẽ được ghi vào log ứng dụng thay vì gửi email thật. Để gửi email khi chạy local hoặc production, cấu hình các biến `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` và `MAIL_FROM_NAME` trong `.env` theo nhà cung cấp SMTP. Sau khi đổi cấu hình, chạy `php artisan config:clear` nếu ứng dụng đang cache cấu hình.

### Chế độ phát triển giao diện

Khi cần Vite tự động cập nhật CSS/JavaScript, chạy máy chủ Laravel và Vite ở hai terminal riêng:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Có thể chạy bộ lệnh phát triển đã cấu hình trong Composer bằng `composer run dev`; lệnh này khởi động máy chủ, queue worker, log viewer và Vite cùng lúc.

### Làm mới database phát triển

> **Cảnh báo:** lệnh sau xóa toàn bộ bảng và dữ liệu hiện có trong database đang cấu hình.

Chỉ dùng trên database phát triển hoặc database thử nghiệm:

```powershell
php artisan migrate:fresh --seed
```

Không chạy lệnh này trên dữ liệu thật.

## Tài khoản và dữ liệu mẫu

Sau khi chạy seeder, có thể đăng nhập khu vực quản trị bằng tài khoản mẫu:

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@footballshop.local` | `password123` |

Thông tin này chỉ dành cho môi trường local/demo. Hãy đổi hoặc xóa tài khoản mẫu trước khi đưa ứng dụng lên môi trường dùng thật.

Seeder cũng tạo một bản ghi khách hàng mẫu. Bản ghi đó không tự tạo tài khoản đăng nhập trong bảng `accounts`; người mua có thể đăng ký tài khoản từ trang **Đăng ký**. Luồng đăng ký hiện yêu cầu địa chỉ `@gmail.com`.

## Kiểm thử

Chạy toàn bộ kiểm thử Laravel:

```powershell
php artisan test
```

Hoặc dùng script Composer:

```powershell
composer test
```

Kiểm thử sử dụng SQLite trong bộ nhớ và bao gồm các luồng đăng ký/đăng nhập/khôi phục mật khẩu, phân quyền quản trị, quản lý danh mục/khách hàng/cài đặt cửa hàng, lọc sản phẩm, giỏ hàng, thanh toán, quản lý đơn hàng và hoàn tồn kho.

## Cấu trúc dự án

```text
app/
  Http/
    Controllers/       Bộ điều khiển cửa hàng, tài khoản và quản trị
    Middleware/        Middleware phân quyền quản trị
  Models/              Eloquent model và quan hệ dữ liệu
database/
  migrations/          Lịch sử cấu trúc database
  seeders/             Dữ liệu mẫu
resources/
  views/               Giao diện Blade
  css/                 CSS cửa hàng và quản trị
  js/                  JavaScript giao diện
routes/
  web.php              Tuyến đường ứng dụng
tests/
  Feature/             Kiểm thử chức năng
  Unit/                Kiểm thử đơn vị
```

## Mô hình dữ liệu

Các bảng nghiệp vụ chính:

- **accounts**: thông tin đăng nhập và vai trò tài khoản.
- **customers**: hồ sơ khách hàng; có thể liên kết với tài khoản.
- **categories**, **brands**, **leagues**, **teams**: danh mục và thông tin phân loại sản phẩm.
- **products**, **product_images**: thông tin sản phẩm và ảnh.
- **product_sizes**, **product_size_mappings**: kích cỡ và tồn kho theo từng sản phẩm/kích cỡ.
- **carts**, **cart_items**: cấu trúc giỏ hàng trong database; luồng giỏ hàng hiện tại của ứng dụng lưu giỏ trong session.
- **orders**, **order_details**, **order_status_histories**: đơn hàng, dòng sản phẩm và lịch sử trạng thái.
- **system_settings**: thông tin cửa hàng và phí vận chuyển.
- **otps**: mã xác minh và thời hạn sử dụng; mã khôi phục được lưu dạng băm cùng số lần nhập sai.

Migration trong `database/migrations` là nguồn định nghĩa schema. Quan hệ giữa các model được khai báo trong `app/Models`.

## Các tuyến đường chính

| Đường dẫn | Chức năng | Quyền truy cập |
|---|---|---|
| `/` hoặc `/products` | Trang cửa hàng/danh sách sản phẩm | Công khai |
| `/products/{product}` | Chi tiết sản phẩm | Công khai |
| `/register`, `/login` | Đăng ký và đăng nhập | Khách chưa đăng nhập |
| `/forgot-password`, `/reset-password` | Yêu cầu mã và đặt lại mật khẩu | Khách chưa đăng nhập |
| `/cart` | Xem và chỉnh sửa giỏ hàng | Công khai để xem; cần đăng nhập để thêm sản phẩm |
| `/checkout` | Xác nhận đơn hàng | Đã đăng nhập |
| `/account` | Hồ sơ tài khoản | Đã đăng nhập |
| `/account/orders` | Lịch sử mua hàng | Đã đăng nhập |
| `/admin` | Dashboard quản trị | Quản trị viên |
| `/admin/products` | Quản lý sản phẩm | Quản trị viên |
| `/admin/catalog/{categories,brands,sizes,leagues,teams}` | Quản lý danh mục sản phẩm | Quản trị viên |
| `/admin/orders` | Quản lý đơn hàng | Quản trị viên |
| `/admin/customers` | Danh sách khách hàng | Quản trị viên |
| `/admin/settings` | Cài đặt cửa hàng và phí vận chuyển | Quản trị viên |
| `/orders/{order}/cancel` | Hủy đơn đang chờ xác nhận | Chủ đơn đã đăng nhập |

Route chi tiết và tên route được khai báo tại `routes/web.php`.

## Lưu ý bảo mật và triển khai

- Không commit `.env`, khóa ứng dụng, mật khẩu thật hoặc dữ liệu cá nhân lên Git.
- Tắt `APP_DEBUG` và cấu hình `APP_ENV=production` khi triển khai.
- Thay đổi thông tin đăng nhập quản trị mẫu trước khi công khai ứng dụng.
- Cấu hình database, session, cache, queue, email và filesystem phù hợp với môi trường triển khai.
- Chạy migration trên đúng database trước khi phục vụ ứng dụng; sao lưu dữ liệu trước khi thay đổi schema.
- Ảnh tải lên cần filesystem `public` và liên kết `public/storage` được tạo bởi `php artisan storage:link`.
- Seeder có thể ghi/cập nhật dữ liệu mẫu và tạo đơn hàng mẫu; chỉ chạy trên môi trường phù hợp.
