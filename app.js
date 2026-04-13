// ─────────────────────────────────────────────────
//  Hospital Management System — Frontend JS
// ─────────────────────────────────────────────────

const API = 'api.php';

// ── ISOLATION LEVEL DESCRIPTIONS ──────────────────
const ISO_DESC = {
  'READ UNCOMMITTED': 'READ UNCOMMITTED: Allows dirty reads, non-repeatable reads, and lost updates. A session can read uncommitted changes made by another session. NEVER use in production.',
  'READ COMMITTED':   'READ COMMITTED: Prevents dirty reads. A session only reads data that has been committed. Non-repeatable reads and lost updates are still possible. (Oracle default)',
  'REPEATABLE READ':  'REPEATABLE READ: Prevents dirty reads AND non-repeatable reads. Combined with SELECT FOR UPDATE, also prevents lost updates. This is MySQL/InnoDB\'s default.',
  'SERIALIZABLE':     'SERIALIZABLE: Maximum isolation. All three anomalies are prevented. Transactions execute as if serially. Highest safety but lowest concurrency — can cause timeouts.'
};

// ── TAB NAVIGATION ────────────────────────────────
function showTab(tab, el) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  document.getElementById('tab-' + tab).classList.add('active');
  el.classList.add('active');
  document.getElementById('page-title').textContent =
    el.textContent.trim().replace(/^[^\w]+/, '');

  // Load data when switching tabs
  const loaders = {
    dashboard:    loadStats,
    patients:     loadPatients,
    doctors:      loadDoctors,
    appointments: () => { loadAppointments(); populateSelect('a-patient', 'get_patients', 'patient_id', 'full_name'); populateSelect('a-doctor', 'get_doctors', 'doctor_id', 'full_name'); },
    records:      () => { loadRecords(); populateSelect('r-patient', 'get_patients', 'patient_id', 'full_name'); populateSelect('r-doctor', 'get_doctors', 'doctor_id', 'full_name'); },
    billing:      () => { loadBills(); populateSelect('b-patient', 'get_patients', 'patient_id', 'full_name'); },
    transactions: () => {}
  };
  if (loaders[tab]) loaders[tab]();
}

// ── API HELPER ─────────────────────────────────────
async function api(action, params = {}, method = 'GET') {
  try {
    let url = `${API}?action=${action}`;
    let opts = { method };
    if (method === 'POST') {
      const fd = new FormData();
      fd.append('action', action);
      Object.entries(params).forEach(([k, v]) => fd.append(k, v));
      opts.body = fd;
    }
    const res = await fetch(url, opts);
    const data = await res.json();
    return data;
  } catch (err) {
    return { error: err.message };
  }
}

// ── TOAST NOTIFICATION ─────────────────────────────
function toast(msg, type = 'success') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = `toast ${type}`;
  setTimeout(() => { t.className = 'toast hidden'; }, 4500);
}

// ── TRANSACTION LOG ────────────────────────────────
function logTxn(msg, type = 'info') {
  const log = document.getElementById('txn-log');
  if (!log) return;
  const ts = new Date().toLocaleTimeString();
  const div = document.createElement('div');
  div.className = `log-entry log-${type}`;
  div.textContent = `[${ts}] ${msg}`;
  log.appendChild(div);
  log.scrollTop = log.scrollHeight;
}

function clearLog() {
  const log = document.getElementById('txn-log');
  log.innerHTML = '<div class="log-entry log-info">Log cleared.</div>';
}

// ── POPULATE SELECT ────────────────────────────────
async function populateSelect(selectId, action, valField, labelField) {
  const data = await api(action);
  const sel = document.getElementById(selectId);
  if (!sel || !Array.isArray(data)) return;
  const cur = sel.value;
  sel.innerHTML = '<option value="">Select...</option>';
  data.forEach(row => {
    const opt = document.createElement('option');
    opt.value = row[valField];
    opt.textContent = row[labelField];
    sel.appendChild(opt);
  });
  if (cur) sel.value = cur;
}

// ── DASHBOARD ──────────────────────────────────────
async function loadStats() {
  const d = await api('get_stats');
  if (d.error) return;
  document.getElementById('s-patients').textContent  = d.patients     || 0;
  document.getElementById('s-doctors').textContent   = d.doctors      || 0;
  document.getElementById('s-appts').textContent     = d.appointments || 0;
  document.getElementById('s-scheduled').textContent = d.scheduled_appointments || 0;
  document.getElementById('s-pending').textContent   = d.pending_bills || 0;
  document.getElementById('s-bills').textContent     = d.bills        || 0;
}

// ── PATIENTS ───────────────────────────────────────
async function loadPatients() {
  const data = await api('get_patients');
  const tbody = document.getElementById('patients-body');
  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty">No patients registered yet.</td></tr>';
    return;
  }
  tbody.innerHTML = data.map(p => `
    <tr>
      <td>${p.patient_id}</td>
      <td><strong>${esc(p.full_name)}</strong></td>
      <td>${p.date_of_birth || '—'}</td>
      <td>${p.gender || '—'}</td>
      <td>${p.phone || '—'}</td>
    </tr>`).join('');
}

async function registerPatient() {
  const name   = val('p-name');
  const dob    = val('p-dob');
  const gender = val('p-gender');
  const phone  = val('p-phone');
  const addr   = val('p-addr');

  if (!name || !dob || !gender) { toast('Name, date of birth and gender are required.', 'error'); return; }

  logTxn(`START TRANSACTION — Registering patient: ${name}`, 'info');
  const data = await api('add_patient', { full_name: name, date_of_birth: dob, gender, phone, address: addr }, 'POST');

  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    clearForm(['p-name','p-dob','p-phone','p-addr']);
    document.getElementById('p-gender').value = '';
    loadPatients();
    loadStats();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

// ── DOCTORS ────────────────────────────────────────
async function loadDoctors() {
  const data = await api('get_doctors');
  const tbody = document.getElementById('doctors-body');
  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty">No doctors found.</td></tr>';
    return;
  }
  tbody.innerHTML = data.map(d => `
    <tr>
      <td>${d.doctor_id}</td>
      <td><strong>${esc(d.full_name)}</strong></td>
      <td>${esc(d.specialization || '—')}</td>
      <td>${esc(d.dept_name || '—')}</td>
      <td>${d.phone || '—'}</td>
    </tr>`).join('');
}

// ── APPOINTMENTS ───────────────────────────────────
async function loadAppointments() {
  const data = await api('get_appointments');
  const tbody = document.getElementById('appts-body');
  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="empty">No appointments yet.</td></tr>';
    return;
  }
  tbody.innerHTML = data.map(a => `
    <tr>
      <td>${a.appointment_id}</td>
      <td>${esc(a.patient_name)}</td>
      <td>${esc(a.doctor_name)}</td>
      <td>${formatDate(a.appointment_date)}</td>
      <td><span class="status-${a.status.toLowerCase()}">${a.status}</span></td>
      <td>
        ${a.status === 'Scheduled' ?
          `<button class="btn btn-sm btn-warning" onclick="cancelAppt(${a.appointment_id})">Cancel</button>` :
          '—'}
      </td>
    </tr>`).join('');
}

async function bookAppointment() {
  const pid  = val('a-patient');
  const did  = val('a-doctor');
  const date = val('a-date');

  if (!pid || !did || !date) { toast('All fields are required.', 'error'); return; }

  logTxn(`START TRANSACTION — Booking appointment: Patient #${pid} with Doctor #${did}`, 'info');
  const data = await api('book_appointment', { patient_id: pid, doctor_id: did, appointment_date: date }, 'POST');

  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    clearForm(['a-date']);
    document.getElementById('a-patient').value = '';
    document.getElementById('a-doctor').value  = '';
    loadAppointments();
    loadStats();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

async function cancelAppt(id) {
  logTxn(`START TRANSACTION — Cancelling appointment #${id}`, 'warning');
  const data = await api('cancel_appointment', { appointment_id: id }, 'POST');
  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    loadAppointments();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

// ── MEDICAL RECORDS ────────────────────────────────
async function loadRecords() {
  const data = await api('get_records');
  const tbody = document.getElementById('records-body');
  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="empty">No records yet.</td></tr>';
    return;
  }
  tbody.innerHTML = data.map(r => `
    <tr>
      <td>${r.record_id}</td>
      <td>${esc(r.patient_name)}</td>
      <td>${esc(r.doctor_name)}</td>
      <td>${esc(r.diagnosis || '—')}</td>
      <td>${r.record_date || '—'}</td>
      <td><span class="status-scheduled">${r.prescription_count} Rx</span></td>
    </tr>`).join('');
}

async function addRecord() {
  const pid      = val('r-patient');
  const did      = val('r-doctor');
  const diag     = val('r-diagnosis');
  const treat    = val('r-treatment');
  const med      = val('r-med');
  const dosage   = val('r-dosage');
  const duration = val('r-duration');

  if (!pid || !did || !diag || !treat || !med || !dosage || !duration) {
    toast('All fields including prescription are required.', 'error'); return;
  }

  logTxn('START TRANSACTION — Saving medical record + prescription atomically', 'info');
  const data = await api('add_record', { patient_id: pid, doctor_id: did, diagnosis: diag, treatment: treat, medication: med, dosage, duration }, 'POST');

  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    clearForm(['r-diagnosis','r-treatment','r-med','r-dosage','r-duration']);
    document.getElementById('r-patient').value = '';
    document.getElementById('r-doctor').value  = '';
    loadRecords();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

// ── BILLING ────────────────────────────────────────
async function loadBills() {
  const data = await api('get_bills');
  const tbody = document.getElementById('bills-body');
  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="empty">No bills found.</td></tr>';
    return;
  }
  tbody.innerHTML = data.map(b => {
    const balance = (parseFloat(b.amount) - parseFloat(b.paid_amount)).toFixed(2);
    return `<tr>
      <td>${b.bill_id}</td>
      <td>${esc(b.patient_name)}</td>
      <td>${fmt(b.amount)}</td>
      <td>${fmt(b.paid_amount)}</td>
      <td><strong>${fmt(balance)}</strong></td>
      <td><span class="status-${b.status.toLowerCase()}">${b.status}</span></td>
      <td>${b.bill_date || '—'}</td>
    </tr>`;
  }).join('');
}

async function addBill() {
  const pid    = val('b-patient');
  const amount = val('b-amount');
  if (!pid || !amount) { toast('Patient and amount are required.', 'error'); return; }

  logTxn(`START TRANSACTION — Creating bill of KES ${fmt(amount)} for Patient #${pid}`, 'info');
  const data = await api('add_bill', { patient_id: pid, amount }, 'POST');

  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    clearForm(['b-amount']);
    document.getElementById('b-patient').value = '';
    loadBills();
    loadStats();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

async function payBill() {
  const bid     = val('pay-bill-id');
  const payment = val('pay-amount');
  if (!bid || !payment) { toast('Bill ID and payment amount are required.', 'error'); return; }

  logTxn(`START TRANSACTION — Processing payment of KES ${fmt(payment)} for Bill #${bid}`, 'info');
  logTxn(`  → SELECT * FROM Bill WHERE bill_id=${bid} FOR UPDATE (row locked)`, 'warning');

  const data = await api('pay_bill', { bill_id: bid, payment_amount: payment }, 'POST');

  if (data.success) {
    logTxn(`COMMIT — ${data.message}`, 'success');
    toast(data.message);
    clearForm(['pay-bill-id','pay-amount']);
    loadBills();
    loadStats();
  } else {
    logTxn(`ROLLBACK — ${data.message}`, 'error');
    toast(data.message, 'error');
  }
}

// ── ISOLATION LEVEL ────────────────────────────────
async function setIsolation(level) {
  const data = await api('set_isolation', { level }, 'POST');
  document.getElementById('isolation-effect').textContent = ISO_DESC[level] || '';
  if (data.success) {
    logTxn(`ISOLATION LEVEL set to: ${level}`, 'warning');
    toast(data.message);
  }
}

// ── CLOCK ──────────────────────────────────────────
function updateClock() {
  const el = document.getElementById('clock');
  if (el) el.textContent = new Date().toLocaleTimeString();
}

// ── UTILITIES ──────────────────────────────────────
function val(id)  { return (document.getElementById(id)?.value || '').trim(); }
function esc(str) { if (!str) return ''; const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
function fmt(n)   { return Number(n).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function formatDate(dt) {
  if (!dt) return '—';
  return new Date(dt).toLocaleString('en-KE', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
}
function clearForm(ids) { ids.forEach(id => { const el = document.getElementById(id); if(el) el.value = ''; }); }

// ── INIT ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadStats();
  updateClock();
  setInterval(updateClock, 1000);
});
