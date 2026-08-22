

function renderCategoryCards() {
  const cats = [['Fashion', 'assets/img/cat-fashion.svg'], ['Electronics', 'assets/img/cat-electronics.svg'], ['Beauty', 'assets/img/cat-beauty.svg'], ['Home', 'assets/img/cat-home.svg'], ['Grocery', 'assets/img/cat-grocery.svg'], ['Baby', 'assets/img/cat-baby.svg'], ['Sports', 'assets/img/cat-sports.svg'], ['Health', 'assets/img/cat-health.svg']];
  const el = document.getElementById('categoryCards'); if (!el) return;
  el.innerHTML = cats.map(c => `<a class="category-card" href="category.html"><img src="${c[1]}" alt="${c[0]}"><strong>${c[0]}</strong></a>`).join('');
}
function setupHero() {
  const slider = document.querySelector('.hero-slider'); if (!slider) return;
  const slides = [...slider.querySelectorAll('.hero-slide')], dots = [...slider.querySelectorAll('.hero-dot')]; let i = 0, timer;
  const show = n => { i = (n + slides.length) % slides.length; slides.forEach((s, k) => s.classList.toggle('active', k === i)); dots.forEach((d, k) => d.classList.toggle('active', k === i)); };
  const play = () => { clearInterval(timer); timer = setInterval(() => show(i + 1), 5000) };
  slider.querySelector('.next')?.addEventListener('click', () => { show(i + 1); play() });
  slider.querySelector('.prev')?.addEventListener('click', () => { show(i - 1); play() });
  dots.forEach((d, k) => d.addEventListener('click', () => { show(k); play() }));
  play();
}
function setupTrees() {
  document.querySelectorAll('.category-panel').forEach(panel => {
    panel.querySelectorAll('.category-toggle').forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        const item = btn.closest('.category-item');
        if (!item) return;
        panel.querySelectorAll('.category-item.open').forEach(openItem => { if (openItem !== item) openItem.classList.remove('open'); });
        item.classList.toggle('open');
      });
    });
  });
  const navBtn = document.querySelector('[data-tree-trigger]'), nav = document.querySelector('.tree-nav');
  navBtn?.addEventListener('click', () => nav?.classList.toggle('open'));
  document.addEventListener('click', e => { if (nav && navBtn && !nav.contains(e.target) && !navBtn.contains(e.target)) nav.classList.remove('open'); });
}
function setupMobile() {
  const openBtn = document.querySelector('.mobile-menu-btn'), drawer = document.querySelector('.mobile-drawer'), backdrop = document.querySelector('.mobile-backdrop'), close = document.querySelector('.drawer-close');
  const open = () => { drawer?.classList.add('open'); backdrop?.classList.add('open') }; const shut = () => { drawer?.classList.remove('open'); backdrop?.classList.remove('open') };
  openBtn?.addEventListener('click', open); close?.addEventListener('click', shut); backdrop?.addEventListener('click', shut);
}
function setupFaq() { document.querySelectorAll('.faq-q').forEach(q => q.addEventListener('click', () => q.closest('.faq-item').classList.toggle('open'))) }
function setupThumbs() { document.querySelectorAll('.thumbs img').forEach(img => img.addEventListener('click', () => { const main = document.querySelector('.main-product-img'); if (main) main.src = img.src; })) }
function setupCountdown() { const el = document.getElementById('saleTimer'); if (!el) return; let s = 2 * 3600 + 45 * 60 + 12; setInterval(() => { s = Math.max(0, s - 1); const h = String(Math.floor(s / 3600)).padStart(2, '0'), m = String(Math.floor(s % 3600 / 60)).padStart(2, '0'), sec = String(s % 60).padStart(2, '0'); el.textContent = `${h}:${m}:${sec}` }, 1000) }

function setupLucide() { if (window.lucide) lucide.createIcons(); }
document.addEventListener('DOMContentLoaded', () => { renderCategoryCards(); setupHero(); setupTrees(); setupMobile(); setupFaq(); setupThumbs(); setupCountdown(); setupLucide(); });
