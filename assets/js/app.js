/* Water-ERP — Global JS */
'use strict';

// ===== SIDEBAR TOGGLE =====
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('collapsed');
  localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
});
if (localStorage.getItem('sidebarCollapsed') === 'true') {
  document.getElementById('sidebar')?.classList.add('collapsed');
}

// ===== CLOCK =====
function updateClock() {
  const el = document.getElementById('sbTime');
  if (el) el.textContent = new Date().toLocaleTimeString('ar-SA', {hour:'2-digit', minute:'2-digit'});
}
updateClock(); setInterval(updateClock, 30000);

// ===== DROPDOWN TOGGLE =====
document.querySelectorAll('.dropdown').forEach(dd => {
  const btn  = dd.querySelector('[id$="Btn"]');
  const menu = dd.querySelector('.dropdown-menu');
  if (!btn || !menu) return;
  btn.addEventListener('click', e => { e.stopPropagation(); menu.classList.toggle('show'); });
});
document.addEventListener('click', () => {
  document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
});

// ===== TOAST =====
function showToast(message, type = 'success') {
  const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i><span>${message}</span>`;
  document.getElementById('toastContainer').appendChild(toast);
  setTimeout(() => toast.remove(), 3500);
}

// ===== MODAL =====
function openModal(id) {
  const el = document.getElementById(id);
  if (el) { el.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) { el.style.display = 'none'; document.body.style.overflow = ''; }
}
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(overlay.id); });
});

// ===== CONFIRM MODAL =====
let confirmCallback = null;
function showConfirm(title, msg, cb) {
  document.getElementById('confirmTitle').textContent = title;
  document.getElementById('confirmMsg').textContent   = msg;
  confirmCallback = cb;
  document.getElementById('confirmModal').style.display = 'flex';
}
function closeConfirm() { document.getElementById('confirmModal').style.display = 'none'; confirmCallback = null; }
document.getElementById('confirmOkBtn')?.addEventListener('click', () => { if (confirmCallback) confirmCallback(); closeConfirm(); });

// ===== API FETCH HELPER =====
async function api(url, options = {}) {
  try {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers },
      ...options
    });
    const data = await res.json();
    return { ok: res.ok, data };
  } catch (e) {
    return { ok: false, data: { message: 'خطأ في الاتصال بالخادم' } };
  }
}

async function postForm(url, formData) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData
    });
    const data = await res.json();
    return { ok: res.ok, data };
  } catch (e) {
    return { ok: false, data: { message: 'خطأ في الاتصال بالخادم' } };
  }
}

// ===== GLOBAL SEARCH =====
let searchTimeout;
const searchInput   = document.getElementById('globalSearch');
const searchResults = document.getElementById('searchResults');
searchInput?.addEventListener('input', () => {
  clearTimeout(searchTimeout);
  const q = searchInput.value.trim();
  if (q.length < 2) { searchResults.classList.remove('show'); return; }
  searchTimeout = setTimeout(async () => {
    const { ok, data } = await api(`/api/customers/search?q=${encodeURIComponent(q)}`);
    if (!ok || !data.length) { searchResults.classList.remove('show'); return; }
    searchResults.innerHTML = data.map(c =>
      `<div class="search-result-item" onclick="location.href='/customers/show?id=${c.id}'">
        <strong>${c.name}</strong> — <span style="color:var(--text-dim)">${c.phone||''} ${c.neighborhood||''}</span>
        ${c.current_debt > 0 ? `<span style="color:var(--red);margin-right:8px">${Number(c.current_debt).toLocaleString()} ر.س دين</span>` : ''}
      </div>`
    ).join('');
    searchResults.classList.add('show');
  }, 300);
});
document.addEventListener('click', e => {
  if (!searchInput?.contains(e.target)) searchResults?.classList.remove('show');
});

// ===== LOCAL STORAGE FORM PERSISTENCE =====
function persistForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return;
  const key = 'form_' + formId;
  const saved = JSON.parse(localStorage.getItem(key) || '{}');
  form.querySelectorAll('input,select,textarea').forEach(el => {
    if (el.name && saved[el.name]) el.value = saved[el.name];
    el.addEventListener('input', () => {
      const data = JSON.parse(localStorage.getItem(key) || '{}');
      data[el.name] = el.value;
      localStorage.setItem(key, JSON.stringify(data));
    });
  });
  form.addEventListener('submit', () => localStorage.removeItem(key));
}

// ===== STATUS BAR CASH =====
async function refreshCashBadge() {
  const { ok, data } = await api('/api/dashboard/stats');
  if (ok && data.cashBalance !== undefined) {
    const v = Number(data.cashBalance).toLocaleString('ar-SA');
    document.getElementById('topCashValue').textContent = v + ' ر.س';
    document.getElementById('sbCash').textContent = 'الصندوق: ' + v + ' ر.س';
  }
}
setInterval(refreshCashBadge, 300000); // every 5 min

// ===== NUMBER FORMAT HELPER =====
function fmt(n) { return Number(n || 0).toLocaleString('ar-SA'); }
