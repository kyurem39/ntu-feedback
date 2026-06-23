// report_list.js
(function () {
    /**
     * Trả về url cho item (tìm anchor trong item, hoặc data-href)
     * @param {Element} el
     * @returns {string|null}
     */
    function resolveHref(el) {
        // ưu tiên anchor trong item
        const a = el.querySelector('a[href]');
        if (a) return a.href;
        // fallback lấy từ data-href (sử dụng khi là table-row)
        if (el.dataset && el.dataset.href) return el.dataset.href;
        return null;
    }

    /**
     * Xử lý click: nếu click vào interactive element (a/button/input/...) thì bỏ qua.
     * Nếu Ctrl/Cmd/middle click -> mở tab mới.
     */
    function onItemClick(e) {
        // nếu click vào 1 element tương tác thì không override
        if (e.target.closest('a, button, input, label, textarea, select')) return;

        const el = e.currentTarget;
        const href = resolveHref(el);
        if (!href) return;

        // middle click (button===1) or Ctrl/Cmd -> open new tab
        if (e.button === 1 || e.ctrlKey || e.metaKey) {
            window.open(href, '_blank');
            return;
        }

        window.location.href = href;
    }

    /**
     * Xử lý keyboard (Enter/Space)
     */
    function onItemKeydown(e) {
        const el = e.currentTarget;
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            const href = resolveHref(el);
            if (!href) return;
            window.location.href = href;
        }
    }

    // APPLY for card items (.report-item)
    document.querySelectorAll('.report-item').forEach(item => {
        // avoid duplicate handlers
        if (item.dataset.clickable === '1') return;
        item.dataset.clickable = '1';

        // make focusable for keyboard
        if (!item.hasAttribute('tabindex')) item.setAttribute('tabindex', '0');
        item.setAttribute('role', 'link');
        item.addEventListener('click', onItemClick);
        item.addEventListener('auxclick', onItemClick); // middle click
        item.addEventListener('keydown', onItemKeydown);
    });

    // APPLY for table rows (already have data-href)
    document.querySelectorAll('tr.table-row[data-href]').forEach(row => {
        if (row.dataset.clickable === '1') return;
        row.dataset.clickable = '1';

        if (!row.hasAttribute('tabindex')) row.setAttribute('tabindex', '0');
        row.setAttribute('role', 'link');
        row.addEventListener('click', onItemClick);
        row.addEventListener('auxclick', onItemClick);
        row.addEventListener('keydown', onItemKeydown);
    });
})();


// public/assets/js/report_list.js

(function () {
    const KEY = 'report_list_view';

    const wrapper = document.querySelector('.table-wrapper');
    if (!wrapper) return;

    const cardsEl = wrapper.querySelector('.reports-card');
    const tableEl = wrapper.querySelector('.reports-table');
    const buttons = document.querySelectorAll('.view-btn');

    function applyView(view) {
        if (view === 'cards') {
            cardsEl.style.display = '';
            tableEl.style.display = 'none';
        } else {
            cardsEl.style.display = 'none';
            tableEl.style.display = '';
        }

        buttons.forEach(btn => {
            btn.setAttribute('aria-pressed', btn.dataset.view === view ? 'true' : 'false');
        });

        try { localStorage.setItem(KEY, view); } catch (e) {}
    }

    function init() {
        let view = null;

        try { view = localStorage.getItem(KEY); } catch (e) { view = null; }
        if (!view) view = 'table'; // mặc định desktop

        applyView(view);
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const view = btn.dataset.view;
            applyView(view);
        });
    });

    init();
})();

// Add event listener for the clear-filters button
document.addEventListener('DOMContentLoaded', () => {
    const btnReset = document.getElementById('btn-reset');

    if (btnReset) {
        btnReset.addEventListener('click', () => {
            // Chuyển hướng về trang gốc, xóa sạch các tham số trên URL
            window.location.href = 'report_list.php';
        });
    }
});