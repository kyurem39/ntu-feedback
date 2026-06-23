// public/assets/js/admin_settings.js

// 1. TAB SWITCHING
function openTab(evt, tabName) {
    const tabContents = document.getElementsByClassName("tab-content");
    for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].classList.remove("active");
    }
    const tabBtns = document.getElementsByClassName("tab-btn");
    for (let i = 0; i < tabBtns.length; i++) {
        tabBtns[i].classList.remove("active");
    }
    document.getElementById(tabName).classList.add("active");
    evt.currentTarget.classList.add("active");
}

// 2. MODAL LOGIC
const editModal = document.getElementById("editModal");
const addModal = document.getElementById("addModal");
const closeModalSpans = document.querySelectorAll(".close-modal");

closeModalSpans.forEach(span => {
    span.onclick = function() {
        editModal.style.display = "none";
        addModal.style.display = "none";
    }
});

window.onclick = function(event) {
    if (event.target == editModal) editModal.style.display = "none";
    if (event.target == addModal) addModal.style.display = "none";
}

function openAddModal(type) {
    if(type === 'category') addModal.style.display = "block";
}

function closeAddModal() {
    addModal.style.display = "none";
}

// Hàm mở Edit Modal đơn giản hơn nhiều
function openEditModal(type, data) {
    document.getElementById("editType").value = type;
    document.getElementById("editId").value = data.id;
    document.getElementById("editCode").value = data.code;
    document.getElementById("editName").value = data.name;

    // Set tiêu đề Modal
    let titleType = '';
    if(type === 'category') titleType = 'Chuyên mục';
    else if(type === 'priority') titleType = 'Độ ưu tiên';
    else if(type === 'status') titleType = 'Trạng thái';
    
    document.getElementById("modalTitle").textContent = "Chỉnh sửa " + titleType;
    editModal.style.display = "block";
}

// 3. DELETE LOGIC
function confirmDelete(type, id) {
    if (confirm("Bạn có chắc chắn muốn xóa mục này? Lưu ý: Các bài viết thuộc mục này sẽ mất phân loại.")) {
        document.getElementById("deleteType").value = type;
        document.getElementById("deleteId").value = id;
        document.getElementById("deleteForm").submit();
    }
}