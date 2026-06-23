// public/assets/js/admin_users.js
const userModal = document.getElementById("editUserModal");

function openEditUserModal(data) {
    document.getElementById("modal_user_id").value = data.id;
    document.getElementById("modal_username").value = data.username;
    document.getElementById("modal_role_id").value = data.role_id;

    userModal.style.display = "block";
}

function closeModal() {
    userModal.style.display = "none";
}

window.onclick = function(event) {
    if (event.target == userModal) {
        closeModal();
    }
}