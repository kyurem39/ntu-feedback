const navEL = document.querySelector('.navbar');
const hamburgerEL = document.querySelector('.hamburger');

hamburgerEL.addEventListener('click', function() {
    navEL.classList.toggle('nav-open');
    hamburgerEL.classList.toggle('hamburger-open');
});

// user menu dropdown behavior
(function () {
    const avatarBtn = document.getElementById('avatarBtn');
    const dropdown = document.getElementById('userDropdown');

    if (!avatarBtn || !dropdown) return;

    function openMenu() {
        dropdown.hidden = false;
        avatarBtn.setAttribute('aria-expanded', 'true');
    }
    function closeMenu() {
        dropdown.hidden = true;
        avatarBtn.setAttribute('aria-expanded', 'false');
    }
    function toggleMenu() {
        if (dropdown.hidden) openMenu();
        else closeMenu();
    }

    avatarBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleMenu();
    });

    // close when clicking outside
    document.addEventListener('click', function (e) {
        if (!dropdown.hidden && !dropdown.contains(e.target) && e.target !== avatarBtn) {
            closeMenu();
        }
    });

    // close on ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeMenu();
    });

    // ensure menu closes on focus out (keyboard navigation)
    dropdown.addEventListener('focusout', function (e) {
        // if the new focused element is outside dropdown and avatarBtn -> close
        const related = e.relatedTarget;
        if (!related || (!dropdown.contains(related) && related !== avatarBtn)) {
            closeMenu();
        }
    });
})();
