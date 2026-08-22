// menu.js
document.addEventListener("DOMContentLoaded", function () {
  const menuButton = document.getElementById("mobile-menu-button");
  const closeButton = document.getElementById("mobile-menu-close");
  const mobileSidebar = document.getElementById("mobile-sidebar");
  const mobileOverlay = document.getElementById("mobile-overlay");

  /* -----------------------------
     Mobile open/close
  ----------------------------- */
  function openMobileMenu() {
    if (!mobileSidebar || !mobileOverlay) return;
    mobileSidebar.classList.add("active");
    mobileOverlay.classList.add("active");
    document.body.style.overflow = "hidden";
  }

  function closeMobileMenu() {
    if (!mobileSidebar || !mobileOverlay) return;
    mobileSidebar.classList.remove("active");
    mobileOverlay.classList.remove("active");
    document.body.style.overflow = "";
  }

  if (menuButton) menuButton.addEventListener("click", openMobileMenu);
  if (closeButton) closeButton.addEventListener("click", closeMobileMenu);
  if (mobileOverlay) mobileOverlay.addEventListener("click", closeMobileMenu);

  // Close menu when clicking any link inside mobile sidebar
  if (mobileSidebar) {
    mobileSidebar.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", closeMobileMenu);
    });
  }

  /* -----------------------------
     Sidebar dropdown groups
  ----------------------------- */
  const groups = document.querySelectorAll(".sidebar-group");

  groups.forEach((group) => {
    const shouldOpen = group.getAttribute("data-open") === "1";
    if (shouldOpen) group.classList.add("open");

    const btn = group.querySelector(".sidebar-toggle");
    if (!btn) return;

    btn.addEventListener("click", (e) => {
      e.preventDefault();

      // ✅ If you want ACCORDION (one open at a time), keep this block.
      // ❌ If you want multiple groups open, remove this block.
      groups.forEach((g) => {
        if (g !== group) g.classList.remove("open");
      });

      group.classList.toggle("open");

      // refresh lucide icons (optional)
      if (window.lucide) window.lucide.createIcons();
    });
  });

  /* -----------------------------
     Lucide init
  ----------------------------- */
  if (window.lucide) window.lucide.createIcons();
});
