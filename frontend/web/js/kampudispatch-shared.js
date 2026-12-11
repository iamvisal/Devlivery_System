/* ==========================================================================
   KampuDispatch — Shared Frontend JS (Yii2 Frontend)
   Reusable UI logic: currency display helper, language toggle, KHQR modal,
   and HTML5 Canvas POD signature pad wired to the delivery/proof endpoint.
   ========================================================================== */

/** Exchange rate USD -> KHR (matches backend config KHR_RATE = 4100). */
const KHR_RATE = 4100;

/** Application state shared across customer portal views. */
const kampuState = {
  lang: 'en',
  currency: 'USD',
  trackedCode: null,
  podOrderId: null,
  podHasPhoto: false,
  podHasSignature: false,
};

/** Translation keys for en/km (mirrors common/messages/km-KH/app.php keys). */
const kampuI18n = {
  en: {
    portal_admin: 'Admin Dispatch',
    portal_driver: 'Driver Mobile',
    portal_customer: 'Customer Portal',
    nav_operations: 'Operations',
    nav_dispatch: 'Dispatch Center',
    btn_new_order: 'New order',
    kpi_collected: "Today's COD + KHQR collected",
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
    btn_track: 'Track parcel',
    btn_create_order: 'Create order',
    book_title: 'Estimate fee & book delivery',
    cust_hero_title: 'Track your Phnom Penh delivery',
    cust_hero_sub: 'Enter your waybill tracking number for real-time status updates and Proof of Delivery.',
    driver_earnings: "Today's earnings",
    driver_cod: 'COD cash in hand',
  },
  km: {
    portal_admin: 'មជ្ឈមណ្ឌលចាត់ចែង',
    portal_driver: 'កម្មវិធីអ្នកដឹកជញ្ជូន',
    portal_customer: 'តាមដានទំនិញ',
    nav_operations: 'ប្រតិបត្តិការ',
    nav_dispatch: 'មជ្ឈមណ្ឌលចាត់ចែង',
    btn_new_order: 'បង្កើតការដឹកថ្មី',
    kpi_collected: 'ប្រាក់ COD + KHQR ថ្ងៃនេះ',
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
    btn_track: 'តាមដាន',
    btn_create_order: 'បង្កើតការបញ្ជាទិញ',
    book_title: 'គណនាតម្លៃ និងកក់ការដឹកជញ្ជូន',
    cust_hero_title: 'តាមដានការដឹកជញ្ជូនរបស់អ្នកនៅភ្នំពេញ',
    cust_hero_sub: 'បញ្ចូលលេខតាមដានដើម្បីពិនិត្យស្ថានភាពជាក់ស្តែង និងភស្តុតាងប្រគល់ទំនិញ។',
    driver_earnings: 'ប្រាក់ចំណូលថ្ងៃនេះ',
    driver_cod: 'សាច់ប្រាក់ COD ក្នុងដៃ',
  },
};

/* -----------------------------------------------------------------------
   1. CURRENCY DISPLAY HELPER
   ----------------------------------------------------------------------- */

/**
 * Format a USD amount according to the active currency.
 * @param {number} usd - amount in USD
 * @returns {string} formatted string e.g. "$2.50" or "10,250 ៛"
 */
function kampuFormatMoney(usd) {
  if (kampuState.currency === 'KHR') {
    const khr = Math.round(usd * KHR_RATE);
    return khr.toLocaleString('en-US') + ' ៛';
  }
  return '$' + Number(usd).toFixed(2);
}

/* -----------------------------------------------------------------------
   2. LANGUAGE TOGGLE (Yii2 i18n bridge)
   ----------------------------------------------------------------------- */

/**
 * Switch UI language and persist via query param + cookie so the
 * LanguageSelector component picks it up on next request.
 * @param {string} lang - 'en' or 'km'
 */
function kampuSetLanguage(lang) {
  kampuState.lang = lang;
  document.body.classList.toggle('lang-km', lang === 'km');

  const btnEn = document.getElementById('langBtnEn');
  const btnKm = document.getElementById('langBtnKm');
  if (btnEn) btnEn.classList.toggle('active', lang === 'en');
  if (btnKm) btnKm.classList.toggle('active', lang === 'km');

  // Update any [data-i18n] elements on the page.
  document.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    if (kampuI18n[lang] && kampuI18n[lang][key]) {
      el.textContent = kampuI18n[lang][key];
    }
  });

  // Persist choice for the PHP side (reads ?lang=km-KH or cookie satya_lang).
  const url = new URL(window.location);
  url.searchParams.set('lang', lang === 'km' ? 'km-KH' : 'en-US');
  history.replaceState(null, '', url.toString());
}

/* -----------------------------------------------------------------------
   3. KHQR / PAYWAY MODAL HANDLER
   ----------------------------------------------------------------------- */

/**
 * Open the Bakong KHQR / ABA PayWay payment modal with a given amount
 * and reference code.
 * @param {string} modalId - DOM id of the KHQR modal
 * @param {number} amountUsd - amount in USD
 * @param {string} ref - reference code e.g. TRK-8842K
 */
function kampuOpenKhqrModal(modalId, amountUsd, ref) {
  const el = document.getElementById(modalId);
  if (!el) return;

  const amountUsdEl = document.getElementById('khqrAmountUsd');
  const amountKhrEl = document.getElementById('khqrAmountKhr');
  const refEl = document.getElementById('khqrRefCode');

  if (amountUsdEl) amountUsdEl.textContent = '$' + Number(amountUsd).toFixed(2);
  if (amountKhrEl) amountKhrEl.textContent = kampuFormatMoney(amountUsd);
  if (refEl) refEl.textContent = 'Ref: ' + ref;

  const modal = new bootstrap.Modal(el);
  modal.show();
}

/* -----------------------------------------------------------------------
   4. HTML5 CANVAS POD SIGNATURE PAD
   ----------------------------------------------------------------------- */

/** Signature pad state. */
let kampuSigCtx = null;
let kampuIsDrawing = false;

/**
 * Initialize the signature canvas inside a Bootstrap modal.
 * Call from the modal's `shown.bs.modal` listener.
 * @param {string} canvasId - id of the <canvas> element (default 'signatureCanvas')
 */
function kampuInitSignatureCanvas(canvasId = 'signatureCanvas') {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const rect = canvas.getBoundingClientRect();
  canvas.width = rect.width || 400;
  canvas.height = 165;

  kampuSigCtx = canvas.getContext('2d');
  kampuSigCtx.strokeStyle = '#0F1C2E';
  kampuSigCtx.lineWidth = 2.2;
  kampuSigCtx.lineCap = 'round';

  const getPos = (e) => {
    const r = canvas.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    return { x: clientX - r.left, y: clientY - r.top };
  };

  const start = (e) => {
    e.preventDefault();
    kampuIsDrawing = true;
    const p = getPos(e);
    kampuSigCtx.beginPath();
    kampuSigCtx.moveTo(p.x, p.y);
  };
  const move = (e) => {
    if (!kampuIsDrawing) return;
    e.preventDefault();
    const p = getPos(e);
    kampuSigCtx.lineTo(p.x, p.y);
    kampuSigCtx.stroke();
  };
  const end = () => { kampuIsDrawing = false; };

  canvas.onmousedown = start;
  canvas.onmousemove = move;
  window.onmouseup = end;
  canvas.ontouchstart = start;
  canvas.ontouchmove = move;
  canvas.ontouchend = end;
}

/** Clear the signature canvas. */
function kampuClearSignaturePad(canvasId = 'signatureCanvas') {
  const canvas = document.getElementById(canvasId);
  if (kampuSigCtx && canvas) {
    kampuSigCtx.clearRect(0, 0, canvas.width, canvas.height);
  }
}

/**
 * Attach a drawn signature to a multipart form as a PNG file input on submit.
 * @param {string} formSelector - CSS selector for the form
 * @param {string} canvasId - id of the <canvas> element
 * @param {string} inputName - name for the generated file input (default 'signature')
 */
function kampuAttachSignatureToForm(formSelector, canvasId = 'signatureCanvas', inputName = 'signature') {
  const form = document.querySelector(formSelector);
  const canvas = document.getElementById(canvasId);
  if (!form || !canvas || !kampuSigCtx) return;

  form.addEventListener('submit', function () {
    const dataUrl = canvas.toDataURL('image/png');
    // Only attach if something was actually drawn (non-blank canvas).
    const blank = document.createElement('canvas');
    blank.width = canvas.width;
    blank.height = canvas.height;
    if (dataUrl === blank.toDataURL('image/png')) return;

    fetch(dataUrl)
      .then((r) => r.blob())
      .then((blob) => {
        const file = new File([blob], 'signature.png', { type: 'image/png' });
        const dt = new DataTransfer();
        dt.items.add(file);
        const input = document.createElement('input');
        input.type = 'file';
        input.name = inputName;
        input.files = dt.files;
        input.style.display = 'none';
        form.appendChild(input);
      })
      .catch(() => {
        // Signature is optional; proceed without it.
      });
  });
}

/* -----------------------------------------------------------------------
   5. TOAST HELPERS
   ----------------------------------------------------------------------- */

/** Show a Bootstrap toast notification. */
function kampuToast(message, type = 'primary') {
  const container = document.getElementById('toastContainer') || (() => {
    const c = document.createElement('div');
    c.id = 'toastContainer';
    c.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(c);
    return c;
  })();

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

/* -----------------------------------------------------------------------
   6. EXPORT
   ----------------------------------------------------------------------- */
/* Fill-only merge into the page's `kampu` global.
   View-level inline <script> blocks (site/index.php defines its own kampu
   object with selectPayment / updateFeeEstimate / …) execute BEFORE this
   POS_END asset script, so a plain `window.kampu = {…}` here would clobber
   every page-local function and silently break those UI bindings.
   Keys the page already defined are kept; missing ones get the shared
   helpers. */
(function (shared) {
  const target = window.kampu || (window.kampu = {});
  Object.keys(shared).forEach(function (key) {
    if (!(key in target)) target[key] = shared[key];
  });
})({
  formatMoney: kampuFormatMoney,
  setLanguage: kampuSetLanguage,
  openKhqrModal: kampuOpenKhqrModal,
  initSignatureCanvas: kampuInitSignatureCanvas,
  clearSignaturePad: kampuClearSignaturePad,
  attachSignatureToForm: kampuAttachSignatureToForm,
  toast: kampuToast,
  KHR_RATE: KHR_RATE,
});
