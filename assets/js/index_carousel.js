document.addEventListener('DOMContentLoaded', () => {
    const track = document.querySelector('.carousel-track');
    const slides = Array.from(track.children);
    const nextButton = document.querySelector('.btn-next');
    const prevButton = document.querySelector('.btn-prev');
    const dotsNav = document.querySelector('.carousel-nav');
    const dots = Array.from(dotsNav.children);

    // Cấu hình
    const autoPlayDelay = 4000; // 4 giây tự chuyển
    let autoPlayTimer;

    // Lấy chiều rộng của 1 slide (bao gồm cả padding)
    const getSlideWidth = () => slides[0].getBoundingClientRect().width;

    // Sắp xếp các slide nằm cạnh nhau
    const setSlidePosition = (slide, index) => {
        slide.style.left = getSlideWidth() * index + 'px';
    };

    // Hàm di chuyển track
    const moveToSlide = (currentSlide, targetSlide) => {
        const amountToMove = targetSlide.style.left;
        track.style.transform = 'translateX(-' + amountToMove + ')';
        
        // Cập nhật class active cho slide (để logic biết đang ở đâu)
        currentSlide.classList.remove('current-slide');
        targetSlide.classList.add('current-slide');
    };

    // Hàm cập nhật dots
    const updateDots = (currentDot, targetDot) => {
        currentDot.classList.remove('active');
        targetDot.classList.add('active');
    };

    // Logic tính toán số lượng slide hiển thị trên màn hình
    const getVisibleSlides = () => {
        if (window.innerWidth >= 992) return 3;
        if (window.innerWidth >= 600) return 2;
        return 1;
    };

    // Khởi tạo vị trí ban đầu
    slides[0].classList.add('current-slide');
    // Mẹo: Dùng Flexbox trong CSS nên không cần set style.left thủ công bằng JS 
    // trừ khi muốn absolute positioning. Code CSS ở trên dùng Flex nên ta chỉ cần translateX.
    
    // SỬA LẠI LOGIC MOVE CHO FLEXBOX:
    let currentIndex = 0;

    const updateCarousel = (index) => {
        const slideWidth = getSlideWidth();
        track.style.transform = `translateX(-${index * slideWidth}px)`;
        
        // Update dots
        const currentDot = dotsNav.querySelector('.active');
        // Logic map index slider sang index dot (vì dot có thể nhiều hơn số lần trượt nếu hiện nhiều item)
        // Tuy nhiên để đơn giản, ta map 1-1 hoặc highlight tương đối
        if(dots[index]) {
            updateDots(currentDot, dots[index]);
        }
    };

    // Nút Next
    nextButton.addEventListener('click', () => {
        const visibleSlides = getVisibleSlides();
        const maxIndex = slides.length - visibleSlides;

        if (currentIndex < maxIndex) {
            currentIndex++;
        } else {
            currentIndex = 0; // Loop về đầu
        }
        updateCarousel(currentIndex);
        resetAutoPlay();
    });

    // Nút Prev
    prevButton.addEventListener('click', () => {
        const visibleSlides = getVisibleSlides();
        const maxIndex = slides.length - visibleSlides;

        if (currentIndex > 0) {
            currentIndex--;
        } else {
            currentIndex = maxIndex; // Loop về cuối
        }
        updateCarousel(currentIndex);
        resetAutoPlay();
    });

    // Click vào Dot
    dotsNav.addEventListener('click', e => {
        const targetDot = e.target.closest('button');
        if (!targetDot) return;

        const targetIndex = dots.findIndex(dot => dot === targetDot);
        const visibleSlides = getVisibleSlides();
        const maxIndex = slides.length - visibleSlides;
        
        // Nếu click vào dot quá xa so với số lượng hiển thị thực tế, giới hạn lại
        currentIndex = targetIndex > maxIndex ? maxIndex : targetIndex;
        
        updateCarousel(currentIndex);
        updateDots(dotsNav.querySelector('.active'), targetDot);
        resetAutoPlay();
    });

    // Tự động chạy
    const startAutoPlay = () => {
        autoPlayTimer = setInterval(() => {
            const visibleSlides = getVisibleSlides();
            const maxIndex = slides.length - visibleSlides;

            if (currentIndex < maxIndex) {
                currentIndex++;
            } else {
                currentIndex = 0;
            }
            updateCarousel(currentIndex);
        }, autoPlayDelay);
    };

    const resetAutoPlay = () => {
        clearInterval(autoPlayTimer);
        startAutoPlay();
    };

    // Xử lý resize màn hình (cập nhật lại vị trí nếu chiều rộng thay đổi)
    window.addEventListener('resize', () => {
        // Tắt transition để resize mượt không bị giật
        track.style.transition = 'none';
        updateCarousel(currentIndex);
        setTimeout(() => {
            track.style.transition = 'transform 0.5s ease-in-out';
        }, 100);
    });

    // Bắt đầu
    startAutoPlay();
});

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