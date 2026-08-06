document.addEventListener('DOMContentLoaded', function () {
    const mobileButton = document.getElementById('mobile-menu-button');
    const mobileSidebar = document.getElementById('mobile-sidebar');
    const overlay = document.getElementById('mobile-overlay');

    const closeMobile = () => {
        mobileSidebar?.classList.remove('active');
        overlay?.classList.remove('active');
    };

    mobileButton?.addEventListener('click', function () {
        mobileSidebar?.classList.add('active');
        overlay?.classList.add('active');
    });

    overlay?.addEventListener('click', closeMobile);

    document.querySelectorAll('.sidebar-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            const group = toggle.closest('.sidebar-group');
            group?.classList.toggle('open');
        });
    });
});
