/**
 * assets/js/profile.js
 */

// 1. Xử lý chuyển Tab (Info / Password)
function openTab(evt, tabName) {
    // Ẩn tất cả tab-content
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
        tabcontent[i].classList.remove("active");
    }

    // Bỏ active ở tất cả button
    tablinks = document.getElementsByClassName("tab-btn");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }

    // Hiện tab được chọn và thêm active cho button
    document.getElementById(tabName).style.display = "block";
    document.getElementById(tabName).classList.add("active");
    evt.currentTarget.classList.add("active");
}

document.addEventListener('DOMContentLoaded', function() {
    // 2. Xử lý Upload Avatar
    const avatarInput = document.getElementById('avatarInput');
    const avatarForm = document.getElementById('avatarForm');
    const avatarPreview = document.getElementById('avatarPreview');

    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                // Tự động submit form ngay khi chọn ảnh
                avatarForm.submit();
                
                // (Optional) Hiệu ứng loading hoặc preview tạm thời
                avatarPreview.style.opacity = '0.5';
            }
        });
    }
});