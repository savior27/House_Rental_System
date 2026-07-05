/* ─── Navbar scroll effect ─── */
window.addEventListener('scroll', () => {
  const nav = document.querySelector('.navbar');
  if (nav) nav.classList.toggle('scrolled', window.scrollY > 20);
});

/* ─── Public sidebar drawer toggle ─── */
(function initPublicSidebar() {
  const hamburger = document.getElementById('hamburger');
  const sidebar   = document.getElementById('publicSidebar');
  const overlay   = document.getElementById('publicOverlay');
  const closeBtn  = document.getElementById('publicSidebarClose');
  if (!hamburger || !sidebar) return;

  function openSidebar() {
    sidebar.classList.add('open');
    if (overlay) overlay.classList.add('active');
    hamburger.classList.add('active');
    hamburger.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('active');
    hamburger.classList.remove('active');
    hamburger.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  hamburger.addEventListener('click', function () {
    if (sidebar.classList.contains('open')) {
      closeSidebar();
    } else {
      openSidebar();
    }
  });

  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (overlay)  overlay.addEventListener('click', closeSidebar);

  // Close sidebar when a nav link is clicked
  sidebar.querySelectorAll('.public-sidebar-link').forEach(link => {
    link.addEventListener('click', closeSidebar);
  });

  // Close sidebar on Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) {
      closeSidebar();
    }
  });

  // Close sidebar on resize to desktop
  window.addEventListener('resize', function () {
    if (window.innerWidth > 768 && sidebar.classList.contains('open')) {
      closeSidebar();
    }
  });
})();

/* ─── Language switcher dropdown (desktop) ─── */
(function initLangSwitcher() {
  const switcher = document.getElementById('langSwitcher');
  const toggle   = document.getElementById('langToggle');
  if (!switcher || !toggle) return;

  toggle.addEventListener('click', function (e) {
    e.stopPropagation();
    switcher.classList.toggle('open');
    toggle.setAttribute('aria-expanded', switcher.classList.contains('open'));
  });

  document.addEventListener('click', function (e) {
    if (!switcher.contains(e.target)) {
      switcher.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });
})();

/* ─── Hero particles ─── */
(function spawnParticles() {
  const container = document.querySelector('.hero-particles');
  if (!container) return;
  for (let i = 0; i < 30; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.left = Math.random() * 100 + '%';
    p.style.animationDuration = (8 + Math.random() * 14) + 's';
    p.style.animationDelay    = (Math.random() * 12) + 's';
    p.style.width  = p.style.height = (1 + Math.random() * 2) + 'px';
    container.appendChild(p);
  }
})();

/* ─── Scroll animations ─── */
(function initScrollAnimations() {
  const els = document.querySelectorAll('.fade-in');
  if (!els.length) return;
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); }
    });
  }, { threshold: 0.12 });
  els.forEach(el => obs.observe(el));
})();

/* ─── Search form ─── */
const searchForm = document.getElementById('searchForm');
if (searchForm) {
  searchForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const params = new URLSearchParams(new FormData(this));
    window.location.href = 'houses.php?' + params.toString();
  });
}

/* ─── Image gallery (detail page) ─── */
(function initGallery() {
  const mainImg    = document.getElementById('galleryMain');
  const thumbs     = document.querySelectorAll('.gallery-thumb');
  if (!mainImg || !thumbs.length) return;

  thumbs.forEach(thumb => {
    thumb.addEventListener('click', () => {
      mainImg.src = thumb.dataset.full;
      thumbs.forEach(t => t.classList.remove('active'));
      thumb.classList.add('active');
    });
  });
})();

/* ─── Rental request form validation ─── */
(function initRequestForm() {
  const form = document.getElementById('requestForm');
  if (!form) return;

  form.addEventListener('submit', function(e) {
    let valid = true;
    const required = form.querySelectorAll('[required]');
    required.forEach(field => {
      const err = field.parentElement.querySelector('.field-error');
      if (!field.value.trim()) {
        valid = false;
        field.style.borderColor = 'var(--red)';
        if (err) err.style.display = 'block';
      } else {
        field.style.borderColor = '';
        if (err) err.style.display = 'none';
      }
    });
    // Phone validation
    const phone = form.querySelector('#phone_number');
    if (phone && phone.value && !/^[\d\s\+\-]{7,15}$/.test(phone.value.trim())) {
      valid = false;
      phone.style.borderColor = 'var(--red)';
    }
    if (!valid) e.preventDefault();
  });
})();

/* ─── Filter form live apply ─── */
(function initFilters() {
  const filterForm = document.getElementById('filterForm');
  if (!filterForm) return;
  const inputs = filterForm.querySelectorAll('input, select');
  inputs.forEach(inp => {
    inp.addEventListener('change', () => filterForm.submit());
  });
})();

/* ─── Animate count-up stats ─── */
(function animateStats() {
  const stats = document.querySelectorAll('[data-count]');
  if (!stats.length) return;
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (!e.isIntersecting) return;
      const el  = e.target;
      const end = parseInt(el.dataset.count);
      const dur = 1200;
      const step = end / (dur / 16);
      let cur = 0;
      const tick = setInterval(() => {
        cur += step;
        if (cur >= end) { cur = end; clearInterval(tick); }
        el.textContent = Math.floor(cur).toLocaleString();
      }, 16);
      obs.unobserve(el);
    });
  }, { threshold: 0.5 });
  stats.forEach(s => obs.observe(s));
})();
