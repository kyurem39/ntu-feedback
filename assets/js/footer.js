/**
 * assets/js/main.js
 * Các script chung cho toàn hệ thống
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- SCROLL TO TOP LOGIC ---
    const scrollTopBtn = document.getElementById('scrollTopBtn');

    if (scrollTopBtn) {
        // 1. Lắng nghe sự kiện cuộn chuột
        window.addEventListener('scroll', function() {
            // Nếu cuộn xuống quá 10px thì hiện nút
            if (window.scrollY > 10) {
                scrollTopBtn.classList.add('scroll-top-btn--visible');
            } else {
                scrollTopBtn.classList.remove('scroll-top-btn--visible');
            }
        });

        // 2. Xử lý sự kiện click
        scrollTopBtn.addEventListener('click', function() {
            // Cuộn mượt lên đầu trang
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
});