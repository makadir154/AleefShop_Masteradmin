
(function () {
  const slides = [...document.querySelectorAll('.hero-slide')];
  const dots = [...document.querySelectorAll('.hero-dots button')];
  const prev = document.querySelector('.hero-control.prev');
  const next = document.querySelector('.hero-control.next');
  if (!slides.length) return;
  let index = 0, timer;
  function show(i) {
    index = (i + slides.length) % slides.length;
    slides.forEach((s, n) => s.classList.toggle('is-active', n === index));
    dots.forEach((d, n) => d.classList.toggle('active', n === index));
  }
  function play() { timer = setInterval(() => show(index + 1), 5200) }
  function restart() { clearInterval(timer); play() }
  prev && prev.addEventListener('click', () => { show(index - 1); restart() });
  next && next.addEventListener('click', () => { show(index + 1); restart() });
  dots.forEach((d, n) => d.addEventListener('click', () => { show(n); restart() }));
  show(0); play();
})();

(function () {
  const openBtn = document.querySelector('.mobile-open');
  const closeBtns = document.querySelectorAll('.mobile-close');
  const panel = document.querySelector('.mobile-menu-panel');
  const overlay = document.querySelector('.mobile-menu-overlay');
  const screens = [...document.querySelectorAll('.mobile-menu-screen')];
  if (!openBtn || !panel || !overlay || !screens.length) return;
  let stack = ['root'];
  function show(name) { screens.forEach(s => s.classList.toggle('is-current', s.dataset.screen === name)); }
  function open() { panel.classList.add('is-open'); overlay.hidden = false; overlay.classList.add('is-open'); document.body.style.overflow = 'hidden'; stack = ['root']; show('root'); }
  function close() { panel.classList.remove('is-open'); overlay.classList.remove('is-open'); document.body.style.overflow = ''; setTimeout(() => { overlay.hidden = true }, 260) }
  openBtn.addEventListener('click', open); overlay.addEventListener('click', close); closeBtns.forEach(b => b.addEventListener('click', close));
  document.querySelectorAll('.mobile-has-sub').forEach(btn => btn.addEventListener('click', () => { const t = btn.dataset.target; if (t) { stack.push(t); show(t); } }));
  document.querySelectorAll('.mobile-back').forEach(btn => btn.addEventListener('click', () => { stack.pop(); show(stack[stack.length - 1] || 'root'); }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();

(function () {
  const overlay = document.querySelector('.login-canvas-overlay');
  const canvas = document.querySelector('.login-canvas');
  if (!overlay || !canvas) return;
  const openers = document.querySelectorAll('[data-login-open]');
  const closeBtn = canvas.querySelector('.login-canvas-close');
  function openLogin(e) {
    if (e) e.preventDefault();
    overlay.hidden = false;
    requestAnimationFrame(() => { overlay.classList.add('is-open'); canvas.classList.add('is-open'); canvas.setAttribute('aria-hidden', 'false'); });
    document.body.style.overflow = 'hidden';
  }
  function closeLogin() {
    overlay.classList.remove('is-open'); canvas.classList.remove('is-open'); canvas.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    setTimeout(() => { overlay.hidden = true; }, 260);
  }
  openers.forEach(btn => btn.addEventListener('click', openLogin));
  overlay.addEventListener('click', closeLogin);
  closeBtn && closeBtn.addEventListener('click', closeLogin);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && canvas.classList.contains('is-open')) closeLogin(); });
})();
