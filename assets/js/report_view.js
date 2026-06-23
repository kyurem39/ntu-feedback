// reply handling
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('commentForm');
    const parentInput = document.getElementById('parent_comment_id');
    const cancelBtn = document.getElementById('cancelReply');

    document.querySelectorAll('.reply-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            parentInput.value = id;
            const ta = document.getElementById('comment');
            if (ta) {
                ta.focus();
                ta.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            if (cancelBtn) cancelBtn.style.display = 'inline-block';
        });
    });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            parentInput.value = '';
            this.style.display = 'none';
            const ta = document.getElementById('comment');
            if (ta) ta.focus();
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    // Logic Toggle Lịch sử trạng thái
    const historyBtn = document.getElementById('historyToggleBtn');
    const historyContent = document.getElementById('historyDropdown');

    if (historyBtn && historyContent) {
        historyBtn.addEventListener('click', function() {
            // 1. Toggle class 'active' cho nút (để xoay mũi tên)
            this.classList.toggle('active');

            // 2. Toggle hiển thị nội dung
            if (historyContent.style.display === 'block') {
                historyContent.style.display = 'none';
            } else {
                historyContent.style.display = 'block';
            }
        });
    }
});

// ===== REPLY PREVIEW =====
const replyButtons = document.querySelectorAll('.reply-btn');
const replyPreview = document.getElementById('replyPreview');
const replyContent = document.getElementById('replyPreviewContent');
const replyAuthor  = document.getElementById('replyPreviewAuthor');
const parentInput  = document.getElementById('parent_comment_id');
const cancelReply  = document.getElementById('cancelReply');

replyButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        const commentItem = btn.closest('.comment-item');
        if (!commentItem) return;

        const body = commentItem.querySelector('.comment-body');
        const authorEl = commentItem.querySelector('.comment-author-link, .comment-author');

        if (!body || !authorEl) return;

        // --- Lấy tên tác giả ---
        const authorName = authorEl.innerText.trim();
        replyAuthor.textContent = authorName ? authorName : 'Ẩn danh';

        // --- Lấy nội dung comment ---
        let text = body.innerText || '';
        text = text.replace(/\s+/g, ' ').trim();

        // Nếu chỉ có file
        if (text.length === 0) {
            text = '[Bình luận đính kèm tệp]';
        }

        replyContent.textContent = text;
        replyPreview.style.display = 'block';

        parentInput.value = btn.dataset.id;

        replyPreview.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    });
});

if (cancelReply) {
    cancelReply.addEventListener('click', () => {
        replyPreview.style.display = 'none';
        replyContent.textContent = '';
        replyAuthor.textContent = '';
        parentInput.value = '';

        cancelReply.style.display = 'none';
    });
}
