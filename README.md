<a id="readme-top"></a>

<!-- PROJECT SHIELDS -->
[![Contributors][contributors-shield]][contributors-url]
[![Forks][forks-shield]][forks-url]
[![Stargazers][stars-shield]][stars-url]
[![Issues][issues-shield]][issues-url]
[![MIT License][license-shield]][license-url]

<!-- PROJECT LOGO -->
<br />
<div align="center">
  <a href="https://github.com/kyurem39/ntu-feedback">
    <img src="assets/uploads/system/logo.png" alt="Logo" width="100" height="100">
  </a>

  <h3 align="center">NTU Feedback</h3>

  <p align="center">
    Hệ thống quản lý phản ánh và kiến nghị trực tuyến dành cho sinh viên Trường Đại học Nha Trang.
    <br />
    <a href="https://github.com/kyurem39/ntu-feedback"><strong>Khám phá tài liệu »</strong></a>
    <br />
    <br />
    <a href="https://github.com/kyurem39/ntu-feedback">Xem Demo</a>
    &middot;
    <a href="https://github.com/kyurem39/ntu-feedback/issues/new?labels=bug">Báo lỗi</a>
    &middot;
    <a href="https://github.com/kyurem39/ntu-feedback/issues/new?labels=enhancement">Đề xuất tính năng</a>
  </p>
</div>

<!-- TABLE OF CONTENTS -->
<details>
  <summary>Mục lục</summary>
  <ol>
    <li>
      <a href="#về-dự-án">Về dự án</a>
      <ul>
        <li><a href="#tính-năng-nổi-bật">Tính năng nổi bật</a></li>
        <li><a href="#công-nghệ-sử-dụng">Công nghệ sử dụng</a></li>
      </ul>
    </li>
    <li>
      <a href="#hướng-dẫn-cài-đặt">Hướng dẫn cài đặt</a>
      <ul>
        <li><a href="#yêu-cầu-hệ-thống">Yêu cầu hệ thống</a></li>
        <li><a href="#các-bước-thiết-lập">Các bước thiết lập</a></li>
      </ul>
    </li>
    <li><a href="#tài-khoản-thử-nghiệm">Tài khoản thử nghiệm</a></li>
    <li><a href="#quy-trình-đóng-góp">Quy trình đóng góp</a></li>
    <li><a href="#giấy-phép">Giấy phép</a></li>
    <li><a href="#liên-hệ">Liên hệ</a></li>
  </ol>
</details>

<!-- ABOUT THE PROJECT -->
## Về dự án

**NTU Feedback** là một ứng dụng web được phát triển cho đợt Thực tập chuyên ngành, nhằm mục đích kết nối sinh viên với Nhà trường (Trường Đại học Nha Trang). Hệ thống cho phép sinh viên gửi các phản ánh, kiến nghị về cơ sở vật chất, học vụ, an sinh học đường, giúp các cán bộ và giảng viên tiếp nhận, phân công xử lý và phản hồi nhanh chóng, minh bạch.

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

### Tính năng nổi bật

* **Gửi phản ánh đa phương tiện:** Sinh viên dễ dàng tạo phiếu phản ánh, chọn phân loại, độ ưu tiên và đính kèm các tệp ảnh minh chứng.
* **Phân quyền & Phân công công việc:** 
  - **Quản trị viên (Admin):** Có quyền duyệt phiếu, phân công trực tiếp cho giảng viên hoặc cán bộ chuyên trách.
  - **Cán bộ/Giảng viên:** Tiếp nhận phiếu được phân công, cập nhật tiến độ xử lý và trao đổi nội bộ.
* **Theo dõi lịch sử xử lý:** Hiển thị rõ ràng tiến trình giải quyết phiếu phản ánh từ lúc tiếp nhận đến khi hoàn thành.
* **Thông báo tự động:** Tự động gửi email thông báo trạng thái và đặt lại mật khẩu của người dùng thông qua giao thức SMTP Gmail (sử dụng thư viện PHPMailer).
* **Xuất báo cáo dữ liệu:** Hỗ trợ kết xuất các danh sách phản ánh thành file báo cáo định dạng Excel phục vụ công tác thống kê.

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

### Công nghệ sử dụng

Hệ thống được phát triển trên mô hình Web cổ điển và tối ưu hóa hiệu suất:

* [![PHP][php-badge]][php-url]
* [![MySQL][mysql-badge]][mysql-url]
* [![Bootstrap][bootstrap-badge]][bootstrap-url]
* [![jQuery][jquery-badge]][jquery-url]

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- GETTING STARTED -->
## Hướng dẫn cài đặt

Để cấu hình và khởi chạy ứng dụng web cục bộ trên máy tính của bạn thông qua XAMPP, hãy thực hiện theo các bước sau.

### Yêu cầu hệ thống

* **XAMPP** (hoặc bất kỳ phần mềm quản lý Web Server cục bộ nào hỗ trợ **Apache** và **MySQL/MariaDB**).
* **PHP** phiên bản `>= 7.4`.

### Các bước thiết lập

1. **Tải mã nguồn về thư mục `htdocs`:**
   Mở terminal tại thư mục `C:\xampp\htdocs\` và chạy lệnh:
   ```bash
   git clone https://github.com/kyurem39/ntu-feedback.git qlpa
   cd qlpa
   ```

2. **Khởi tạo cơ sở dữ liệu:**
   - Truy cập vào trang quản trị cơ sở dữ liệu [phpMyAdmin](http://localhost/phpmyadmin/).
   - Tạo mới một cơ sở dữ liệu có tên là `qlpa`.
   - Chọn database `qlpa`, sau đó vào mục **Import** và chọn tệp tin SQL mẫu [qlpa_db.sql](db/qlpa_db.sql) nằm trong thư mục dự án để nhập dữ liệu.

3. **Cấu hình kết nối MySQL:**
   - Mở tệp tin `db/connect.php`.
   - Điều chỉnh cấu hình kết nối (Host, Username, Password, Database Name) cho khớp với thiết lập MySQL cục bộ của bạn.

4. **Cấu hình SMTP gửi mail tự động:**
   - Nhân bản tệp tin `includes/mail_config.example.php` và đổi tên thành `includes/mail_config.php`.
   - Mở tệp `includes/mail_config.php` mới tạo và điền thông tin tài khoản Email cùng Mật khẩu ứng dụng (App Password) Gmail của bạn:
     ```php
     <?php
     $mail_username = 'dia-chi-email-cua-ban@gmail.com';
     $mail_password = 'mat-khau-ung-dung-16-ky-tu';
     ?>
     ```

5. **Chạy thử nghiệm:**
   - Khởi động module Apache và MySQL trên XAMPP Control Panel.
   - Truy cập trình duyệt và mở link: [http://localhost/qlpa](http://localhost/qlpa).

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- ACCOUNTS -->
## Tài khoản thử nghiệm

Dữ liệu mẫu đi kèm cung cấp các tài khoản thử nghiệm sau để kiểm thử đầy đủ 4 phân quyền của hệ thống:

1. **Quản trị viên (Admin):**
   - **Tên đăng nhập / Email:** `admin` hoặc `admin@ntu.edu.vn`
   - **Mật khẩu:** `admin` (phục vụ môi trường dev)
2. **Cán bộ chuyên trách (Staff):**
   - **Tên đăng nhập / Email:** `cb1` hoặc `cb1@ntu.edu.vn`
   - **Mật khẩu:** `123456`
3. **Giảng viên (Teacher):**
   - **Tên đăng nhập / Email:** `gv1` hoặc `gv1@ntu.edu.vn`
   - **Mật khẩu:** `123456`
4. **Sinh viên gửi phản ánh (Student):**
   - **Tên đăng nhập / Email:** `sv1` hoặc `sv1@ntu.edu.vn`
   - **Mật khẩu:** `123456`

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- CONTRIBUTING -->
## Quy trình đóng góp

Mọi đóng góp giúp dự án hoàn thiện hơn đều được trân trọng. Bạn có thể đóng góp theo quy trình sau:

1. Fork dự án này.
2. Tạo nhánh tính năng mới của bạn (`git checkout -b feature/AmazingFeature`).
3. Commit các thay đổi (`git commit -m 'Add some AmazingFeature'`).
4. Push nhánh tính năng lên GitHub (`git push origin feature/AmazingFeature`).
5. Tạo một Pull Request mới để thảo luận và gộp mã nguồn.

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- LICENSE -->
## Giấy phép

Phân phối dưới giấy phép MIT. Xem thêm tệp `LICENSE` để biết thêm chi tiết.

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- CONTACT -->
## Liên hệ

Hoàng Gia Khánh - 64130980 - khanhpe39@gmail.com

Link dự án: [https://github.com/kyurem39/ntu-feedback](https://github.com/kyurem39/ntu-feedback)

<p align="right">(<a href="#readme-top">về đầu trang</a>)</p>

<!-- MARKDOWN LINKS & IMAGES -->
[contributors-shield]: https://img.shields.io/github/contributors/kyurem39/ntu-feedback.svg?style=for-the-badge
[contributors-url]: https://github.com/kyurem39/ntu-feedback/graphs/contributors
[forks-shield]: https://img.shields.io/github/forks/kyurem39/ntu-feedback.svg?style=for-the-badge
[forks-url]: https://github.com/kyurem39/ntu-feedback/network/members
[stars-shield]: https://img.shields.io/github/stars/kyurem39/ntu-feedback.svg?style=for-the-badge
[stars-url]: https://github.com/kyurem39/ntu-feedback/stargazers
[issues-shield]: https://img.shields.io/github/issues/kyurem39/ntu-feedback.svg?style=for-the-badge
[issues-url]: https://github.com/kyurem39/ntu-feedback/issues
[license-shield]: https://img.shields.io/github/license/kyurem39/ntu-feedback.svg?style=for-the-badge
[license-url]: https://github.com/kyurem39/ntu-feedback/blob/master/LICENSE
[php-badge]: https://img.shields.io/badge/php-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white
[php-url]: https://www.php.net/
[mysql-badge]: https://img.shields.io/badge/mysql-%2300f.svg?style=for-the-badge&logo=mysql&logoColor=white
[mysql-url]: https://www.mysql.com/
[bootstrap-badge]: https://img.shields.io/badge/bootstrap-%238511FA.svg?style=for-the-badge&logo=bootstrap&logoColor=white
[bootstrap-url]: https://getbootstrap.com/
[jquery-badge]: https://img.shields.io/badge/jquery-%230769AD.svg?style=for-the-badge&logo=jquery&logoColor=white
[jquery-url]: https://jquery.com/
