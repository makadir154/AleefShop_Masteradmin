<style>
    .action-btn svg,
    .btn.action-btn svg,
    [data-action-icon] svg,
    .admin-inline-action-icon svg {
        width: 18px;
        height: 18px;
        display: inline-block;
        vertical-align: middle;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .admin-inline-action-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
</style>
<script>
(function () {
    const icons = {
        eye: '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>',
        edit: '<svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>',
        trash: '<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>',
        download: '<svg viewBox="0 0 24 24"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>',
        print: '<svg viewBox="0 0 24 24"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/></svg>',
        plus: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
        arrowRight: '<svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
        arrowLeft: '<svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>',
        search: '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
        check: '<svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>',
        close: '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>',
        restore: '<svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v6h6"/></svg>',
        settings: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6V21h-4v-.1A1.7 1.7 0 0 0 9 19.4a1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1A1.7 1.7 0 0 0 4.6 15 1.7 1.7 0 0 0 3 14H3v-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1A1.7 1.7 0 0 0 9 4.6 1.7 1.7 0 0 0 10 3h4a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1A1.7 1.7 0 0 0 19.4 9 1.7 1.7 0 0 0 21 10v4a1.7 1.7 0 0 0-1.6 1Z"/></svg>',
        globe: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>',
        copy: '<svg viewBox="0 0 24 24"><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>',
        cart: '<svg viewBox="0 0 24 24"><path d="M3 3h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>',
        table: '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/></svg>',
        info: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/></svg>',
        home: '<svg viewBox="0 0 24 24"><path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10M9 20v-6h6v6"/></svg>',
        menu: '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>',
        filter: '<svg viewBox="0 0 24 24"><path d="M3 5h18l-7 8v5l-4 2v-7Z"/></svg>',
        pause: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/></svg>',
        money: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h.01M17 15h.01"/><circle cx="12" cy="12" r="3"/></svg>',
        external: '<svg viewBox="0 0 24 24"><path d="M14 3h7v7M10 14 21 3"/><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></svg>',
        code: '<svg viewBox="0 0 24 24"><path d="m8 9-4 3 4 3M16 9l4 3-4 3M14 5l-4 14"/></svg>',
        send: '<svg viewBox="0 0 24 24"><path d="m3 3 18 9-18 9 4-9Z"/><path d="M7 12h14"/></svg>',
        pin: '<svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
        save: '<svg viewBox="0 0 24 24"><path d="M4 4h14l2 2v14H4Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg>',
        more: '<svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>'
    };

    function iconName(className) {
        const cls = String(className || '').toLowerCase();
        if (/visible|invisible|eye/.test(cls)) return 'eye';
        if (/edit|pencil/.test(cls)) return 'edit';
        if (/delete|trash/.test(cls)) return 'trash';
        if (/download/.test(cls)) return 'download';
        if (/print/.test(cls)) return 'print';
        if (/checkmark|done/.test(cls)) return 'check';
        if (/clear|remove/.test(cls)) return 'close';
        if (/restore|refresh/.test(cls)) return 'restore';
        if (/settings/.test(cls)) return 'settings';
        if (/globe/.test(cls)) return 'globe';
        if (/copy/.test(cls)) return 'copy';
        if (/shopping-cart/.test(cls)) return 'cart';
        if (/table/.test(cls)) return 'table';
        if (/info/.test(cls)) return 'info';
        if (/home/.test(cls)) return 'home';
        if (/menu-hamburger/.test(cls)) return 'menu';
        if (/filter/.test(cls)) return 'filter';
        if (/pause/.test(cls)) return 'pause';
        if (/money/.test(cls)) return 'money';
        if (/open-in-new/.test(cls)) return 'external';
        if (/code/.test(cls)) return 'code';
        if (/send|telegram/.test(cls)) return 'send';
        if (/poi|location/.test(cls)) return 'pin';
        if (/save/.test(cls)) return 'save';
        if (/arrow-backward|arrow-long-left|chevron-left/.test(cls)) return 'arrowLeft';
        if (/arrow|next|chevron-right/.test(cls)) return 'arrowRight';
        if (/search/.test(cls)) return 'search';
        if (/add|plus/.test(cls)) return 'plus';
        return 'more';
    }

    function fix(root) {
        (root || document).querySelectorAll(
            '.action-btn i[class*="tio-"], .action-btn span[class*="tio-"], ' +
            '[data-action-icon] i[class*="tio-"], a.btn i[class*="tio-"], ' +
            'a.btn span[class*="tio-"], button.btn i[class*="tio-"], button.btn span[class*="tio-"]'
        ).forEach(function (element) {
            if (element.dataset.svgFixed) return;
            const name = iconName(element.className);
            element.dataset.svgFixed = '1';
            element.innerHTML = icons[name] || icons.more;
            element.className = 'admin-inline-action-icon';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        fix(document);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1) fix(node);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    });
})();
</script>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/layouts/admin/partials/_action_icon_fallback.blade.php ENDPATH**/ ?>