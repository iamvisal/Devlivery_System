/* ==========================================================================
   KampuDelivery — Admin Backend JS (Yii2 Backend)
   Reusable UI logic for /admin: portal switcher, language/currency toggles,
   dispatch queue rendering/filtering, KPI cards, fleet panel, mini-map pins,
   Assign Driver modal, and KHQR modal handler.
   ========================================================================== */

/** USD -> KHR exchange rate.
 *  KHR_RATE is declared ONCE at the top level of kampudispatch-admin.js, which is
 *  loaded before this file (see AppAsset). Do NOT re-declare `const KHR_RATE` here:
 *  a second top-level `const KHR_RATE` in the shared global scope throws
 *  "Identifier 'KHR_RATE' has already been declared" and aborts this whole file,
 *  which is what left `kampuDeliveryAdmin` undefined on /admin/dispatch.
 *  If a page ever loads only this file, fall back to a window-level constant so
 *  the bare `KHR_RATE` references below still resolve. */
if (typeof KHR_RATE === "undefined") { window.KHR_RATE = 4100; }

/** Admin application state. `renderDispatch` is exposed here so inline page
 *  scripts (which resolve the global `kampuDeliveryAdmin` lexical binding, not
 *  the `window.kampuDeliveryAdmin` API object) can re-render the queue. */
const kampuDeliveryAdmin = {
  portal: 'admin',
  lang: 'en',
  currency: 'USD',
  adminFilter: 'all',
  trackedCode: null,
  driversRaw: [],
  ordersRaw: [],
  selectedOrderForAssign: null,
  selectedDriverForAssign: null,
  renderDispatch: function () { return renderAdminDispatch(); },
};

/** Translation keys for en/km (mirrors common/messages/km-KH/app.php keys). */
const kampuDeliveryAdminI18n = {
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
    btn_assign_driver: 'Assign driver',
    btn_details: 'Details',
    btn_confirm: 'Confirm assignment',
    btn_cancel: 'Cancel',
    msg_assigned: 'Delivery assigned.',
    msg_confirm: 'Delivery confirmed.',
    msg_ready: 'Delivery marked ready for dispatch.',
    msg_cancel: 'Delivery cancelled.',
    msg_return: 'Delivery returned to sender.',
    msg_error: 'Operation failed.',
    no_waybills: 'No matching waybills found.',
    no_active: 'No active deliveries. Confirm an order to create one.',
    driver_online: 'Driver online',
    driver_busy: 'Driver busy',
    pending_pickup: 'Pending pickup',
    one_job: '1 job',
    zero_jobs: '0 jobs',
    one_active: '1 active',
    zero_active: '0 active',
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
    btn_assign_driver: 'ចាត់ចែងអ្នកដឹក',
    btn_details: 'មើល',
    btn_confirm: 'បញ្ជូនការចាត់ចែង',
    btn_cancel: 'បោះបង់',
    msg_assigned: 'បានចាត់ចែងការដឹកជញ្ជូន។',
    msg_confirm: 'បានបញ្ជាក់។',
    msg_ready: 'បានកំណត់ស្រាប់សម្រាប់ចាត់ចែង។',
    msg_cancel: 'បានបោះបង់។',
    msg_return: 'បានថាលើកទៅកន្លែងដើម។',
    msg_error: 'កំហុសក្នុងការដំណើរការ។',
    no_waybills: 'មិនមានវេបឡីលៈដែលរៀបឃើញទេ។',
    no_active: 'មិនមានការដឹកជញ្ជូនសកម្មទេ។',
    driver_online: 'អ្នកដឹកសកម្ម',
    driver_busy: 'អ្នកដឹកកំពុងការណ៍',
    pending_pickup: 'រង់ចាំទទួល',
    one_job: '1 ការក្តី',
    zero_jobs: '0 ការក្តី',
    one_active: '1 សកម្ម',
    zero_active: '0 សកម្ម',
  },
};

/** Format a USD amount according to the active currency. */
function kampuDeliveryAdminFormatMoney(usd) {
  if (kampuDeliveryAdmin.currency === 'KHR') {
    const khr = Math.round(usd * KHR_RATE);
    return khr.toLocaleString('en-US') + ' ៛';
  }
  return '$' + Number(usd).toFixed(2);
}

/** Switch UI language. */
function kampuDeliveryAdminSetLanguage(lang) {
  kampuDeliveryAdmin.lang = lang;
  document.body.classList.toggle('lang-km', lang === 'km');

  const btnEn = document.getElementById('langBtnEn');
  const btnKm = document.getElementById('langBtnKm');
  if (btnEn) btnEn.classList.toggle('active', lang === 'en');
  if (btnKm) btnKm.classList.toggle('active', lang === 'km');

  document.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    if (kampuDeliveryAdminI18n[lang] && kampuDeliveryAdminI18n[lang][key]) {
      el.textContent = kampuDeliveryAdminI18n[lang][key];
    }
  });

  const url = new URL(window.location);
  url.searchParams.set('lang', lang === 'km' ? 'km-KH' : 'en-US');
  history.replaceState(null, '', url.toString());
}

/** Switch currency display. */
function kampuDeliveryAdminSetCurrency(curr) {
  kampuDeliveryAdmin.currency = curr;
  const btnUsd = document.getElementById('curUsdBtn');
  const btnKhr = document.getElementById('curKhrBtn');
  if (btnUsd) btnUsd.classList.toggle('active', curr === 'USD');
  if (btnKhr) btnKhr.classList.toggle('active', curr === 'KHR');
}

/** Open the Bakong KHQR / ABA PayWay payment modal. */
function kampuDeliveryAdminOpenKhqrModal(modalId, amountUsd, ref) {
  const el = document.getElementById(modalId);
  if (!el) return;
  const amountUsdEl = document.getElementById('khqrAmountUsd');
  const amountKhrEl = document.getElementById('khqrAmountKhr');
  const refEl = document.getElementById('khqrRefCode');
  if (amountUsdEl) amountUsdEl.textContent = '$' + Number(amountUsd).toFixed(2);
  if (amountKhrEl) amountKhrEl.textContent = kampuDeliveryAdminFormatMoney(amountUsd);
  if (refEl) refEl.textContent = 'Ref: ' + ref;
  new bootstrap.Modal(el).show();
}

/** Show a Bootstrap toast notification. */
function kampuDeliveryAdminToast(message, type = 'primary') {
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

// ------------------------------------------------------------------
// Dispatch queue rendering (real controller data via JSON embedded by view)
// ------------------------------------------------------------------

const inTransitStatuses = [50, 60, 70, 80, 90];
const pendingStatus = 10;
const assignedStatus = 40;
const deliveredStatus = 100;
const confirmedStatus = 20;
const failedStatus = 110;

function kampuDeliveryAdminFormatStatusBadge(status) {
  // Mirrors StatusBadgeWidget: shared .kd-status-* pill (from kampu-ui.css)
  // so admin badges match the customer/driver portals. Labels stay i18n.
  const map = {
    10:  { cls: 'kd-status-pending',            label: t('status_pending') },
    20:  { cls: 'kd-status-confirmed',          label: t('status_pending') },
    30:  { cls: 'kd-status-ready_for_dispatch', label: t('status_pending') },
    40:  { cls: 'kd-status-assigned',           label: t('status_assigned') },
    50:  { cls: 'kd-status-accepted',           label: t('status_assigned') },
    60:  { cls: 'kd-status-going_to_pickup',    label: t('status_in_transit') },
    70:  { cls: 'kd-status-picked_up',          label: t('status_in_transit') },
    80:  { cls: 'kd-status-in_transit',         label: t('status_in_transit') },
    90:  { cls: 'kd-status-arrived',            label: t('status_in_transit') },
    100: { cls: 'kd-status-delivered',          label: t('status_delivered') },
    110: { cls: 'kd-status-failed',             label: t('status_failed') },
    120: { cls: 'kd-status-returned',           label: t('status_failed') },
    130: { cls: 'kd-status-cancelled',          label: t('status_failed') },
  };
  const item = map[status] || { cls: 'kd-status-pending', label: String(status) };
  return `<span class="kd-status ${item.cls}"><span class="kd-status-dot"></span>${item.label}</span>`;
}

function t(key) {
  const d = kampuDeliveryAdminI18n[kampuDeliveryAdmin.lang];
  return d && d[key] ? d[key] : key;
}

function getDriverById(id) {
  const d = kampuDeliveryAdmin.driversRaw.find(x => x.driver_id == id);
  return d || null;
}

function renderAdminKPIs() {
  const pending = kampuDeliveryAdmin.ordersRaw.filter(o => o.status === pendingStatus).length;
  const active = kampuDeliveryAdmin.ordersRaw.filter(o =>
    o.status === assignedStatus || inTransitStatuses.includes(o.status)
  ).length;
  const onlineDrivers = kampuDeliveryAdmin.driversRaw.filter(d => !d.delivery_code).length;
  const collectedUsd = kampuDeliveryAdmin.ordersRaw.reduce((sum, o) => {
    if (o.status === deliveredStatus || o.status === confirmedStatus) return sum + (o.fee || 0);
    return sum;
  }, 0);

  const kpiUnassigned = document.getElementById('kpiUnassigned');
  const kpiActive = document.getElementById('kpiActive');
  const kpiDrivers = document.getElementById('kpiDrivers');
  const kpiCollected = document.getElementById('kpiCollected');
  const sidebarBadge = document.getElementById('sidebarPendingBadge');
  if (kpiUnassigned) kpiUnassigned.textContent = pending;
  if (kpiActive) kpiActive.textContent = active;
  if (kpiDrivers) kpiDrivers.textContent = onlineDrivers + ' / ' + kampuDeliveryAdmin.driversRaw.length;
  if (kpiCollected) kpiCollected.textContent = kampuDeliveryAdminFormatMoney(collectedUsd);
  if (sidebarBadge) sidebarBadge.textContent = pending;
}

function renderAdminDispatch() {
  renderAdminKPIs();
  const input = document.getElementById('adminSearchInput');
  const query = (input ? input.value : '').trim().toLowerCase();

  const activePill = document.querySelector('#statusFilterBar .kd-filter-pill.active');
  const filter = activePill ? activePill.dataset.filter : 'all';

  // Vehicle type filter (moto / tuktuk / van) — matches driver's vehicle type on
  // the active assignment row of each queue item.
  const vtypePill = document.querySelector('.kd-filter-pill[data-vtype]');
  let vtypeFilter = null;
  if (vtypePill) {
    // find the active vehicle-type pill (those with data-vtype)
    const activeV = document.querySelector('.kd-filter-pill[data-vtype].active');
    vtypeFilter = activeV ? activeV.dataset.vtype : null;
    if (vtypeFilter === 'all') vtypeFilter = null;
  }

  const filtered = kampuDeliveryAdmin.ordersRaw.filter(o => {
    const matchesQuery = !query ||
      (o.delivery_code || '').toString().toLowerCase().includes(query) ||
      (o.customer_name || '').toString().toLowerCase().includes(query);
    if (!matchesQuery) return false;
    if (filter === 'all') return true;
    if (filter === 'pending') return o.status === pendingStatus;
    if (filter === 'assigned') return o.status === assignedStatus;
    if (filter === 'in_transit') return inTransitStatuses.includes(o.status);
    if (filter === 'delivered') return o.status === deliveredStatus;
    if (filter === 'failed') return o.status === failedStatus;
    return true;
  }).filter(o => {
    if (!vtypeFilter) return true;
    const driver = getDriverById(o.driver_id);
    return driver ? driver.vehicle_type === vtypeFilter : false;
  });

  const tbody = document.getElementById('dispatchTableBody');
  if (!filtered.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">${t('no_waybills')}</td></tr>`;
  } else {
    tbody.innerHTML = filtered.map(o => {
      const driver = getDriverById(o.driver_id);
      let paymentBadge = '<span class="kd-pay-badge">COD</span>';
      if (o.payment_method === 'bakong_khqr') {
        paymentBadge = '<span class="kd-pay-badge kd-pay-khqr">Bakong KHQR</span>';
      } else if (o.payment_method === 'aba_payway_modal') {
        paymentBadge = '<span class="kd-pay-badge kd-pay-aba">ABA PayWay</span>';
      }
      const items = Array.isArray(o.items) ? o.items : [];
      return `
        <tr>
          <td class="text-center"><input type="checkbox" class="bulkSelect" name="delivery_ids[]" value="${o.id}"></td>
          <td>
            <div class="font-mono-tabular fw-semibold text-dark">${o.delivery_code}</div>
            <div class="small text-muted">${o.customer_name || '—'}</div>
          </td>
          <td>
            <div class="small fw-medium">${o.pickup_address || '—'}</div>
            <div class="small text-muted"><i class="bi bi-arrow-return-right me-1"></i>${o.dropoff_address || '—'}</div>
            ${items.length ? `<div class="small text-muted mt-1">${items.length} item${items.length !== 1 ? 's' : ''}</div>` : ''}
          </td>
          <td>
            <div class="font-mono-tabular fw-semibold">${kampuDeliveryAdminFormatMoney(o.fee)}</div>
            <div class="mt-1">${paymentBadge}</div>
          </td>
          <td>
            ${driver
              ? `<div class="small fw-medium">${driver.full_name || driver.driver_code}</div><div class="font-mono-tabular text-muted" style="font-size:0.74rem;">${driver.license_number || ''}</div>`
              : `<span class="small text-muted fst-italic">${t('unassigned')}</span>`}
          </td>
          <td>${kampuDeliveryAdminFormatStatusBadge(o.status)}</td>
          <td class="text-end text-nowrap">
            ${(o.status === pendingStatus || o.status === failedStatus)
              ? `<button class="btn btn-sm btn-primary me-1" onclick="kampuDeliveryAdminOpenAssignModal(${o.id})">${t('btn_assign_driver')}</button>`
              : ''}
            <a class="btn btn-sm btn-default-waybill" href="?id=${o.id}">${t('btn_details')}</a>
          </td>
        </tr>`;
    }).join('');
  }

  // Fleet panel
  const fleetEl = document.getElementById('fleetListContainer');
  if (fleetEl) {
    fleetEl.innerHTML = kampuDeliveryAdmin.driversRaw.map(d => `
      <div class="list-group-item d-flex align-items-center justify-content-between py-2 px-3">
        <div>
          <div class="d-flex align-items-center gap-2">
            <span class="kd-dot ${d.delivery_code ? 'kd-dot-busy' : 'kd-dot-online'}"></span>
            <span class="fw-semibold small">${d.full_name || d.driver_code}</span>
            <span class="badge bg-light text-dark border" style="font-size:0.7rem;">${d.license_number || ''}</span>
          </div>
          <div class="small text-muted font-mono-tabular" style="font-size:0.74rem;">${d.license_number || ''} · ${d.delivery_code || '—'}</div>
        </div>
        <div class="text-end">
          <span class="badge ${d.delivery_code ? 'bg-primary-subtle text-primary' : 'bg-light text-muted'} font-mono-tabular">
            ${d.delivery_code ? t('one_job') : t('zero_jobs')}
          </span>
        </div>
      </div>`).join('');
  }

  // Mini-map pins
  const pinsLayer = document.getElementById('mapPinsLayer');
  if (pinsLayer) {
    let pinsSvg = '';
    kampuDeliveryAdmin.driversRaw.forEach(d => {
      if (d.delivery_code) return;
      const color = '#0E8A5F';
      pinsSvg += `<g class="kd-map-pin"><circle cx="${d.x || 180}" cy="${d.y || 110}" r="7" fill="${color}" stroke="#FFFFFF" stroke-width="2" /><title>${d.full_name || d.driver_code}</title></g>`;
    });
    kampuDeliveryAdmin.ordersRaw.filter(o => o.status === pendingStatus).forEach(o => {
      pinsSvg += `<g class="kd-map-pin" onclick="kampuDeliveryAdminOpenAssignModal(${o.id})"><rect x="${(o.x || 180) - 6}" y="${(o.y || 110) - 6}" width="12" height="12" rx="3" fill="#C81E3A" stroke="#FFFFFF" stroke-width="2" /><title>Pending: ${o.delivery_code}</title></g>`;
    });
    pinsLayer.innerHTML = pinsSvg;
  }
}

// ------------------------------------------------------------------
// Assign Driver Modal
// ------------------------------------------------------------------

window.kampuDeliveryAdminOpenAssignModal = function (orderId) {
  const order = kampuDeliveryAdmin.ordersRaw.find(o => o.id == orderId);
  if (!order) return;
  kampuDeliveryAdmin.selectedOrderForAssign = orderId;

  const onlineDriver = kampuDeliveryAdmin.driversRaw.find(d => !d.delivery_code);
  kampuDeliveryAdmin.selectedDriverForAssign = onlineDriver ? onlineDriver.driver_id : (kampuDeliveryAdmin.driversRaw[0] ? kampuDeliveryAdmin.driversRaw[0].driver_id : null);

  document.getElementById('assignModalTrk').textContent = order.delivery_code;
  document.getElementById('assignModalRoute').innerHTML = `
    <div><strong>${t('col_route').split(' → ')[0]}:</strong> ${order.pickup_address || '—'}</div>
    <div><strong>${t('col_route').split(' → ')[1]}:</strong> ${order.dropoff_address || '—'}</div>`;

  const list = document.getElementById('assignDriverList');
  list.innerHTML = kampuDeliveryAdmin.driversRaw.filter(d => !d.delivery_code).map(d => `
    <label class="list-group-item d-flex align-items-center justify-content-between" style="cursor:pointer;">
      <div class="d-flex align-items-center gap-2">
        <input class="form-check-input me-1" type="radio" name="assignDriverRadio" value="${d.driver_id}"
            ${d.driver_id == kampuDeliveryAdmin.selectedDriverForAssign ? 'checked' : ''}
            onchange="kampuDeliveryAdmin.selectedDriverForAssign = ${d.driver_id}">
        <div>
          <div class="fw-semibold small">${d.full_name || d.driver_code} <span class="text-muted fw-normal">(${d.license_number || ''})</span></div>
          <div class="font-mono-tabular text-muted" style="font-size:0.74rem;">${d.delivery_code || '—'}</div>
        </div>
      </div>
      <span class="badge bg-light text-dark border font-mono-tabular">${d.delivery_code ? t('one_active') : t('zero_active')}</span>
    </label>`).join('');

  new bootstrap.Modal(document.getElementById('assignDriverModal')).show();
};

window.kampuDeliveryAdminConfirmAssignment = function () {
  if (!kampuDeliveryAdmin.selectedOrderForAssign || !kampuDeliveryAdmin.selectedDriverForAssign) return;
  document.getElementById('assignDeliveryId').value = kampuDeliveryAdmin.selectedOrderForAssign;
  document.getElementById('assignDriverId').value = kampuDeliveryAdmin.selectedDriverForAssign;

  const form = document.getElementById('assign-driver-form');
  const csrfInput = form.querySelector('input[name="' + document.querySelector('meta[name="csrf-param"]').getAttribute('content') + ']');
  // Submit via fetch (AJAX) so the page stays live.
  const formData = new FormData(form);
  fetch(form.getAttribute('action'), {
    method: 'POST',
    body: formData,
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
  }).then(async (resp) => {
    const data = await resp.json().catch(() => ({}));
    if (!resp.ok || !data.ok) {
      kampuDeliveryAdminToast(data.message || t('msg_error'), 'danger');
      return;
    }
    bootstrap.Modal.getInstance(document.getElementById('assignDriverModal')).hide();
    kampuDeliveryAdminToast(data.message || t('msg_assigned'), 'success');
    // Re-render queue from server data: reload to pick up updated statuses.
    location.reload();
  }).catch(() => {
    kampuDeliveryAdminToast(t('msg_error'), 'danger');
  });
};

// Expose render hook for layout-level / inline callers.
window.kampuDeliveryAdminRenderDispatch = renderAdminDispatch;

window.kampuDeliveryAdmin = {
  formatMoney: kampuDeliveryAdminFormatMoney,
  setLanguage: kampuDeliveryAdminSetLanguage,
  setCurrency: kampuDeliveryAdminSetCurrency,
  openKhqrModal: kampuDeliveryAdminOpenKhqrModal,
  toast: kampuDeliveryAdminToast,
  KHR_RATE,
  renderDispatch: renderAdminDispatch,
  openAssignModal: kampuDeliveryAdminOpenAssignModal,
  confirmAssignment: kampuDeliveryAdminConfirmAssignment,
};

/** Switch between customer / admin / driver portals (layout-level nav). */
function kampuDeliveryAdminSwitchPortal(portal) {
  const path = portal === 'driver' ? '/driver' : portal === 'customer' ? '/' : '/admin/';
  window.location.href = path;
}

/** Sidebar section switching for the admin shell. */
function kampuDeliveryAdminSetAdminSection(section, el) {
  // Highlight active sidebar link
  document.querySelectorAll('#adminSidebarNav .kd-sidebar-link').forEach(l => {
    l.classList.remove('active', 'text-white', 'bg-opacity-10', 'bg-white', 'text-dark');
    l.classList.add('text-white');
  });
  if (el) {
    el.classList.add('active', 'bg-white', 'text-dark');
  }

  const sectionMap = {
    dispatch: '#adminView-dispatch',
    map: '#adminView-map',
    orders: '#adminView-orders',
    drivers: '#adminView-drivers',
    warehouses: '#adminView-warehouses',
    payments: '#adminView-payments',
  };

  // Hide all admin sections, show the requested one.
  Object.values(sectionMap).forEach(sel => {
    const el = document.querySelector(sel);
    if (el) el.classList.add('d-none');
  });
  const target = sectionMap[section];
  if (target) {
    const t = document.querySelector(target);
    if (t) t.classList.remove('d-none');
  }

  // Update page title
  const titles = {
    dispatch: 'Dispatch Queue',
    map: 'Live Fleet Map',
    orders: 'Orders',
    drivers: 'Drivers',
    warehouses: 'Warehouses',
    payments: 'COD & Payments',
  };
  const titleEl = document.getElementById('adminPageTitle');
  if (titleEl && titles[section]) {
    titleEl.textContent = titles[section];
  }

  const url = new URL(window.location);
  url.searchParams.set('section', section);
  history.replaceState(null, '', url.toString());
}

// Backwards-compatible alias expected by backend layout (kampuAdmin.*).
window.kampuAdmin = {
  switchPortal: kampuDeliveryAdminSwitchPortal,
  setLanguage: kampuDeliveryAdminSetLanguage,
  setCurrency: kampuDeliveryAdminSetCurrency,
  openKhqrModal: kampuDeliveryAdminOpenKhqrModal,
  toast: kampuDeliveryAdminToast,
  KHR_RATE: KHR_RATE,
  setAdminSection: kampuDeliveryAdminSetAdminSection,
  renderDispatch: renderAdminDispatch,
  openAssignModal: kampuDeliveryAdminOpenAssignModal,
  confirmAssignment: kampuDeliveryAdminConfirmAssignment,
};
