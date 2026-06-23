// public/assets/js/admin_assignments.js

const editModal = document.getElementById("editAssignmentModal");

function openEditAssignmentModal(data) {
    // Điền dữ liệu vào form modal
    document.getElementById("modal_assignment_id").value = data.id;
    document.getElementById("modal_report_title").value = data.report_code + " - " + (data.report_title || "N/A");
    
    // Chọn cán bộ hiện tại
    const staffSelect = document.getElementById("modal_assigned_to");
    staffSelect.value = data.assigned_to;

    // Chọn mức ưu tiên hiện tại
    const prioritySelect = document.getElementById("modal_priority_id");
    prioritySelect.value = data.priority_id;

    // Ghi chú
    document.getElementById("modal_note").value = data.note || '';

    // Hiển thị modal
    editModal.style.display = "block";
}

function closeEditModal() {
    editModal.style.display = "none";
}

// Đóng khi click ngoài modal
window.onclick = function(event) {
    if (event.target == editModal) {
        closeEditModal();
    }
}