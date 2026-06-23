/**
 * assets/js/register.js
 * Xử lý ẩn/hiện mật khẩu cho trang đăng ký (nhiều ô input)
 */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Lấy tất cả các nút có class .password-toggle-btn
    const toggleButtons = document.querySelectorAll('.password-toggle-btn');

    // 2. Lặp qua từng nút và gán sự kiện click
    toggleButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Tìm ô input nằm cùng trong wrapper với nút này
            // (Nút và Input là anh em trong div .password-input-wrapper)
            const wrapper = this.parentElement;
            const input = wrapper.querySelector('input.password-input');
            
            // Tìm 2 icon bên trong nút bấm hiện tại
            const iconEye = this.querySelector('.icon-eye');       // Mắt mở
            const iconEyeOff = this.querySelector('.icon-eye-off'); // Mắt nhắm

            if (input) {
                // Kiểm tra trạng thái hiện tại
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);

                // Đổi icon (Logic: text -> hiện mắt mở, password -> hiện mắt nhắm)
                if (type === 'text') {
                    // Đang hiện pass -> Hiển thị icon Eye Off (Gạch chéo)
                    iconEye.style.display = 'none';
                    iconEyeOff.style.display = 'block';
                    toggleBtn.setAttribute('aria-label', 'Ẩn mật khẩu');
                } else {
                    // Đang ẩn pass -> Hiển thị icon Eye (Mắt mở)
                    iconEye.style.display = 'block';
                    iconEyeOff.style.display = 'none';
                    toggleBtn.setAttribute('aria-label', 'Hiện mật khẩu');
                }
            }
        });
    });
});