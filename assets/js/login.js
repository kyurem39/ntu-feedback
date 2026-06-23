/**
 * assets/js/login.js
 * Xử lý ẩn/hiện mật khẩu
 */

document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const iconEye = document.querySelector('.icon-eye');
    const iconEyeOff = document.querySelector('.icon-eye-off');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function() {
            // Kiểm tra trạng thái hiện tại
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // Đổi icon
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
        });
    }
});