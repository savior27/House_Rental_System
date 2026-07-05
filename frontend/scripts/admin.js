/* ─── Image upload preview ─── */
(function initImageUpload() {
  const input    = document.getElementById('imageInput');
  const zone     = document.getElementById('uploadZone');
  const preview  = document.getElementById('imagePreviewGrid');
  if (!input || !zone) return;

  zone.addEventListener('click', () => input.click());

  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('dragover');
    handleFiles(e.dataTransfer.files);
  });

  input.addEventListener('change', () => handleFiles(input.files));

  function handleFiles(files) {
    if (!preview) return;
    Array.from(files).forEach(file => {
      if (!file.type.startsWith('image/')) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const item = document.createElement('div');
        item.className = 'image-preview-item';
        item.innerHTML = `<img src="${ev.target.result}" alt="preview">
          <button class="remove-img" type="button" title="Remove">✕</button>`;
        item.querySelector('.remove-img').addEventListener('click', () => item.remove());
        preview.appendChild(item);
      };
      reader.readAsDataURL(file);
    });
  }
})();

/* ─── Confirm dangerous actions ─── */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', function(e) {
    if (!confirm(this.dataset.confirm)) e.preventDefault();
  });
});

/* ─── Auto-dismiss alerts ─── */
document.querySelectorAll('.alert[data-dismiss]').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity 0.4s ease';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 400);
  }, parseInt(el.dataset.dismiss) || 4000);
});

/* ─── Table search ─── */
(function initTableSearch() {
  const input = document.getElementById('tableSearch');
  const table = document.getElementById('dataTable');
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
})();

/* ─── Status change form auto-submit ─── */
const statusSelect = document.getElementById('statusSelect');
if (statusSelect) {
  statusSelect.addEventListener('change', function() {
    this.closest('form').submit();
  });
}

/* ─── Mobile sidebar toggle ─── */
(function initSidebar() {
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const toggle  = document.getElementById('sidebarToggle');
  const close   = document.getElementById('sidebarClose');
  if (!sidebar) return;

  function openSidebar() {
    sidebar.classList.add('open');
    if (overlay) overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (toggle) toggle.addEventListener('click', openSidebar);
  if (close)  close.addEventListener('click', closeSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar();
  });
})();

/* ─── Service charge amount auto-calc ─── */
(function initServiceCharge() {
  const rentInput   = document.getElementById('rentAmount');
  const chargeInput = document.getElementById('chargeAmount');
  if (!rentInput || !chargeInput) return;
  rentInput.addEventListener('input', () => {
    const rent = parseFloat(rentInput.value) || 0;
    chargeInput.value = (rent * 0.05).toFixed(2); // 5% default
  });
})();
