/* ==========================================================================
   KampuDispatch — Admin Backend JS (Yii2 Backend)
   Reusable UI logic for /admin: portal switcher, language/currency toggles,
   dispatch queue filtering, and KHQR modal handler.
   ========================================================================== */

/** Exchange rate USD -> KHR (matches backend config KHR_RATE = 4100). */
const KHR_RATE = 4100;

/** Admin application state. */
const kampuAdmin = {
  portal: 'admin',
  lang: 'en',
  currency: 'USD',
  adminFilter: 'all',
  trackedCode: null,
};

/** Translation keys for en/km (mirrors common/messages/km-KH/app.php keys). */
const kampuAdminI18n = {
  en: {
    portal_admin: 'Admin Dispatch',
    portal_driver: 'Driver Mobile',
    portal_customer: 'Customer Portal',
    nav_operations: 'Operations',
    nav_dispatch: 'Dispatch Center',
    nav_orders: 'Orders',
    nav_drivers: 'Drivers & Fleet',
    nav_customers: 'Customers',
    nav_finance: 'Finance & Config',
    nav_reconcile: 'Cash & KHQR',
    nav_zones: 'Zones & Pricing',
    btn_new_order: 'New order',
    kpi_unassigned: 'Unassigned queue',
    kpi_transit: 'Active in-transit',
    kpi_drivers: 'Online drivers',
    kpi_collected: "Today's COD + KHQR collected",
    filter_all: 'All',
    status_pending: 'Pending',
    status_assigned: 'Assigned',
    status_in_transit: 'In transit',
    status_delivered: 'Delivered',
    status_failed: 'Failed',
    col_waybill: 'Waybill',
    col_route: 'Pickup → Dropoff',
    col_fee: 'Fee & Payment',
    col_driver: 'Driver',
    col_status: 'Status',
    col_actions: 'Actions',
    panel_fleet: 'Live fleet availability',
    cust_hero_title: 'Track your Phnom Penh delivery',
    btn_track: 'Track parcel',
    btn_create_order: 'Create order',
  },
  km: {
    portal_admin: 'មជ្ឈមណ្ឌលចាត់ចែង',
    portal_driver: 'កម្មវិធីអ្នកដឹកជញ្ជូន',
    portal_customer: 'តាមដានទំនិញ',
    nav_operations: 'ប្រតិបត្តិការ',
    nav_dispatch: 'មជ្ឈមណ្ឌលចាត់ចែង',
    nav_orders: 'ការបញ្ជាទិញ',
    nav_drivers: 'អ្នកដឹក និងយានយន្ត',
    nav_customers: 'អតិថិជន',
    nav_finance: 'ហិរញ្ញវត្ថុ និងការកំណត់',
    nav_reconcile: 'សាច់ប្រាក់ និង KHQR',
    nav_zones: 'តំបន់ និងតម្លៃ',
    btn_new_order: 'បង្កើតការដឹកថ្មី',
    kpi_unassigned: 'រង់ចាំចាត់ចែង',
    kpi_transit: 'កំពុងដឹកជញ្ជូន',
    kpi_drivers: 'អ្នកដឹកកំពុងសកម្ម',
    kpi_collected: 'ប្រាក់ COD + KHQR ថ្ងៃនេះ',
    filter_all: 'ទាំងអស់',
    status_pending: 'រង់ចាំ',
    status_assigned: 'បានចាត់ចែង',
    status_in_transit: 'កំពុងដឹក',
    status_delivered: 'បានដឹកដល់',
    status_failed: 'បរាជ័យ',
    col_waybill: 'លេខតាមដាន',
    col_route: 'ទទួល → ប្រគល់',
    col_fee: 'ថ្លៃដឹក និងការទូទាត់',
    col_driver: 'អ្នកដឹកជញ្ជូន',
    col_status: 'ស្ថានភាព',
    col_actions: 'សកម្មភាព',
    panel_fleet: 'អ្នកដឹកជញ្ជូនកំពុងសកម្ម',
  },
};

/** Format a USD amount according to the active currency. */
function kampuAdminFormatMoney(usd) {
  if (kampuAdmin.currency === 'KHR') {
    const khr = Math.round(usd * KHR_RATE);
    return khr.toLocaleString('en-US') + ' ៛';
  }
  return '$' + Number(usd).toFixed(2);
}

/** Switch UI language. */
function kampuAdminSetLanguage(lang) {
  kampuAdmin.lang = lang;
  document.body.classList.toggle('lang-km', lang === 'km');

  const btnEn = document.getElementById('langBtnEn');
  const btnKm = document.getElementById('langBtnKm');
  if (btnEn) btnEn.classList.toggle('active', lang === 'en');
  if (btnKm) btnKm.classList.toggle('active', lang === 'km');

  document.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    if (kampuAdminI18n[lang] && kampuAdminI18n[lang][key]) {
      el.textContent = kampuAdminI18n[lang][key];
    }
  });

  const url = new URL(window.location);
  url.searchParams.set('lang', lang === 'km' ? 'km-KH' : 'en-US');
  history.replaceState(null, '', url.toString());
}

/** Switch currency display. */
function kampuAdminSetCurrency(curr) {
  kampuAdmin.currency = curr;
  const btnUsd = document.getElementById('currBtnUsd');
  const btnKhr = document.getElementById('currBtnKhr');
  if (btnUsd) btnUsd.classList.toggle('active', curr === 'USD');
  if (btnKhr) btnKhr.classList.toggle('active', curr === 'KHR');
}

/** Open the Bakong KHQR / ABA PayWay payment modal. */
function kampuAdminOpenKhqrModal(modalId, amountUsd, ref) {
  const el = document.getElementById(modalId);
  if (!el) return;
  const amountUsdEl = document.getElementById('khqrAmountUsd');
  const amountKhrEl = document.getElementById('khqrAmountKhr');
  const refEl = document.getElementById('khqrRefCode');
  if (amountUsdEl) amountUsdEl.textContent = '$' + Number(amountUsd).toFixed(2);
  if (amountKhrEl) amountKhrEl.textContent = kampuAdminFormatMoney(amountUsd);
  if (refEl) refEl.textContent = 'Ref: ' + ref;
  new bootstrap.Modal(el).show();
}

/** Show a Bootstrap toast notification. */
function kampuAdminToast(message, type = 'primary') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(container);
  }
  const id = 'toast_' + Date.now();
  const bgClass = type === 'success' ? 'text-bg-success' : type === 'danger' ? 'text-bg-danger' : 'text-bg-dark';
  const html = `
    <div id="${id}" class="toast align-items-center ${bgClass} border-0" role="alert">
      <div class="d-flex">
        <div class="toast-body small fw-medium">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`;
  container.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  const toast = new bootstrap.Toast(el, { delay: 3200 });
  toast.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

window.kampuAdmin = {
  formatMoney: kampuAdminFormatMoney,
  setLanguage: kampuAdminSetLanguage,
  setCurrency: kampuAdminSetCurrency,
  openKhqrModal: kampuAdminOpenKhqrModal,
  toast: kampuAdminToast,
  KHR_RATE,
};
