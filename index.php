<?php
// ─────────────────────────────────────────────
//  Hospital Management System — Main Dashboard
// ─────────────────────────────────────────────
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hospital Management System — HMS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ── SIDEBAR ─────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🏥</div>
    <div>
      <div class="brand-name">HMS</div>
      <div class="brand-sub">Hospital Management</div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <a class="nav-item active" data-tab="dashboard" onclick="showTab('dashboard',this)">
      <span class="nav-icon">📊</span> Dashboard
    </a>
    <a class="nav-item" data-tab="patients" onclick="showTab('patients',this)">
      <span class="nav-icon">👤</span> Patients
    </a>
    <a class="nav-item" data-tab="doctors" onclick="showTab('doctors',this)">
      <span class="nav-icon">🩺</span> Doctors
    </a>
    <a class="nav-item" data-tab="appointments" onclick="showTab('appointments',this)">
      <span class="nav-icon">📅</span> Appointments
    </a>
    <a class="nav-item" data-tab="records" onclick="showTab('records',this)">
      <span class="nav-icon">📋</span> Medical Records
    </a>
    <a class="nav-item" data-tab="billing" onclick="showTab('billing',this)">
      <span class="nav-icon">💳</span> Billing
    </a>
    <a class="nav-item" data-tab="transactions" onclick="showTab('transactions',this)">
      <span class="nav-icon">🔄</span> Transactions Log
    </a>
  </nav>
  <div class="sidebar-footer">The Co-operative University of Kenya<br>DB Programming Assignment</div>
</aside>

<!-- ── MAIN CONTENT ────────────────────────────────────── -->
<main class="main">

  <!-- Top bar -->
  <header class="topbar">
    <div class="topbar-title" id="page-title">Dashboard</div>
    <div class="topbar-right">
      <span class="badge-db">MySQL / InnoDB</span>
      <span id="clock" class="clock"></span>
    </div>
  </header>

  <!-- Toast notification -->
  <div id="toast" class="toast hidden"></div>

  <!-- ── DASHBOARD TAB ─────────────────────────────────── -->
  <section class="tab active" id="tab-dashboard">
    <div class="stats-grid" id="stats-grid">
      <div class="stat-card" style="--accent:#2E75B6">
        <div class="stat-icon">👤</div>
        <div class="stat-num" id="s-patients">—</div>
        <div class="stat-label">Total Patients</div>
      </div>
      <div class="stat-card" style="--accent:#107c41">
        <div class="stat-icon">🩺</div>
        <div class="stat-num" id="s-doctors">—</div>
        <div class="stat-label">Doctors</div>
      </div>
      <div class="stat-card" style="--accent:#c55a11">
        <div class="stat-icon">📅</div>
        <div class="stat-num" id="s-appts">—</div>
        <div class="stat-label">Appointments</div>
      </div>
      <div class="stat-card" style="--accent:#7030a0">
        <div class="stat-icon">⏳</div>
        <div class="stat-num" id="s-scheduled">—</div>
        <div class="stat-label">Scheduled Today</div>
      </div>
      <div class="stat-card" style="--accent:#c00000">
        <div class="stat-icon">💳</div>
        <div class="stat-num" id="s-pending">—</div>
        <div class="stat-label">Pending Bills</div>
      </div>
      <div class="stat-card" style="--accent:#1F4E79">
        <div class="stat-icon">🧾</div>
        <div class="stat-num" id="s-bills">—</div>
        <div class="stat-label">Total Bills</div>
      </div>
    </div>

    <div class="card mt">
      <div class="card-header">About This System</div>
      <div class="card-body">
        <p>This Hospital Management System was built as the <strong>Bonus Part E</strong> of the Database Programming Assignment at The Co-operative University of Kenya. It demonstrates all three assignment pillars:</p>
        <div class="info-grid">
          <div class="info-item blue">
            <strong>Transactions (Part B)</strong>
            Every write operation uses <code>START TRANSACTION</code>, <code>COMMIT</code>, and <code>ROLLBACK</code>. Failed operations are automatically reversed.
          </div>
          <div class="info-item green">
            <strong>Concurrency Control (Part C)</strong>
            Bill payments use <code>SELECT ... FOR UPDATE</code> to prevent lost updates. Isolation levels can be set per session.
          </div>
          <div class="info-item orange">
            <strong>Recovery (Part D)</strong>
            All tables use InnoDB. Every committed transaction is protected by the redo log; every failed one is reversed by the undo log.
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ── PATIENTS TAB ──────────────────────────────────── -->
  <section class="tab" id="tab-patients">
    <div class="two-col">
      <div class="card">
        <div class="card-header">Register New Patient
          <span class="txn-badge">START TRANSACTION → COMMIT</span>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" id="p-name" placeholder="e.g. James Mwangi">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Date of Birth *</label>
              <input type="date" id="p-dob">
            </div>
            <div class="form-group">
              <label>Gender *</label>
              <select id="p-gender">
                <option value="">Select...</option>
                <option>Male</option><option>Female</option><option>Other</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="text" id="p-phone" placeholder="07XXXXXXXX">
          </div>
          <div class="form-group">
            <label>Address</label>
            <input type="text" id="p-addr" placeholder="City, Country">
          </div>
          <button class="btn btn-primary" onclick="registerPatient()">Register Patient</button>
        </div>
      </div>

      <div class="card">
        <div class="card-header">Patient Records
          <button class="btn btn-sm btn-outline" onclick="loadPatients()">Refresh</button>
        </div>
        <div class="card-body pad0">
          <div class="table-wrap">
            <table id="patients-table">
              <thead><tr><th>#</th><th>Name</th><th>DOB</th><th>Gender</th><th>Phone</th></tr></thead>
              <tbody id="patients-body"><tr><td colspan="5" class="empty">Loading...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ── DOCTORS TAB ───────────────────────────────────── -->
  <section class="tab" id="tab-doctors">
    <div class="card">
      <div class="card-header">Doctor Directory</div>
      <div class="card-body pad0">
        <div class="table-wrap">
          <table id="doctors-table">
            <thead><tr><th>#</th><th>Name</th><th>Specialization</th><th>Department</th><th>Phone</th></tr></thead>
            <tbody id="doctors-body"><tr><td colspan="5" class="empty">Loading...</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <!-- ── APPOINTMENTS TAB ──────────────────────────────── -->
  <section class="tab" id="tab-appointments">
    <div class="two-col">
      <div class="card">
        <div class="card-header">Book Appointment
          <span class="txn-badge">Transaction 1</span>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label>Patient *</label>
            <select id="a-patient"><option value="">Select patient...</option></select>
          </div>
          <div class="form-group">
            <label>Doctor *</label>
            <select id="a-doctor"><option value="">Select doctor...</option></select>
          </div>
          <div class="form-group">
            <label>Appointment Date & Time *</label>
            <input type="datetime-local" id="a-date">
          </div>
          <div class="txn-box">
            <div class="txn-title">Transaction being executed:</div>
            <code>START TRANSACTION;<br>
  INSERT INTO Appointment<br>
  &nbsp;&nbsp;(patient_id, doctor_id, appointment_date, status)<br>
  &nbsp;&nbsp;VALUES (?, ?, ?, 'Scheduled');<br>
COMMIT;</code>
          </div>
          <button class="btn btn-primary" onclick="bookAppointment()">Book Appointment</button>
        </div>
      </div>

      <div class="card">
        <div class="card-header">All Appointments
          <button class="btn btn-sm btn-outline" onclick="loadAppointments()">Refresh</button>
        </div>
        <div class="card-body pad0">
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
              <tbody id="appts-body"><tr><td colspan="6" class="empty">Loading...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ── MEDICAL RECORDS TAB ───────────────────────────── -->
  <section class="tab" id="tab-records">
    <div class="two-col">
      <div class="card">
        <div class="card-header">New Medical Record + Prescription
          <span class="txn-badge">Transaction 2 — Atomic</span>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label>Patient *</label>
            <select id="r-patient"><option value="">Select patient...</option></select>
          </div>
          <div class="form-group">
            <label>Doctor *</label>
            <select id="r-doctor"><option value="">Select doctor...</option></select>
          </div>
          <div class="form-group">
            <label>Diagnosis *</label>
            <textarea id="r-diagnosis" rows="2" placeholder="e.g. Hypertension Stage 1"></textarea>
          </div>
          <div class="form-group">
            <label>Treatment *</label>
            <textarea id="r-treatment" rows="2" placeholder="e.g. Low-sodium diet and medication"></textarea>
          </div>
          <hr class="divider">
          <div class="section-label">Prescription (saved atomically)</div>
          <div class="form-row">
            <div class="form-group">
              <label>Medication *</label>
              <input type="text" id="r-med" placeholder="e.g. Amlodipine">
            </div>
            <div class="form-group">
              <label>Dosage *</label>
              <input type="text" id="r-dosage" placeholder="e.g. 5mg once daily">
            </div>
          </div>
          <div class="form-group">
            <label>Duration *</label>
            <input type="text" id="r-duration" placeholder="e.g. 30 days">
          </div>
          <div class="txn-box">
            <div class="txn-title">Atomic transaction — both or neither:</div>
            <code>START TRANSACTION;<br>
  INSERT INTO Medical_Record (...);<br>
  SET @id = LAST_INSERT_ID();<br>
  INSERT INTO Prescription (...);<br>
COMMIT;</code>
          </div>
          <button class="btn btn-primary" onclick="addRecord()">Save Record + Prescription</button>
        </div>
      </div>

      <div class="card">
        <div class="card-header">Medical Records
          <button class="btn btn-sm btn-outline" onclick="loadRecords()">Refresh</button>
        </div>
        <div class="card-body pad0">
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Date</th><th>Rx</th></tr></thead>
              <tbody id="records-body"><tr><td colspan="6" class="empty">Loading...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ── BILLING TAB ───────────────────────────────────── -->
  <section class="tab" id="tab-billing">
    <div class="two-col">
      <div class="card">
        <div class="card-header">Create Bill</div>
        <div class="card-body">
          <div class="form-group">
            <label>Patient *</label>
            <select id="b-patient"><option value="">Select patient...</option></select>
          </div>
          <div class="form-group">
            <label>Amount (KES) *</label>
            <input type="number" id="b-amount" placeholder="e.g. 15000" min="1">
          </div>
          <button class="btn btn-primary" onclick="addBill()">Create Bill</button>
        </div>
      </div>

      <div class="card">
        <div class="card-header">Process Payment
          <span class="txn-badge">Transaction 3 + SELECT FOR UPDATE</span>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label>Bill ID *</label>
            <input type="number" id="pay-bill-id" placeholder="Enter Bill ID">
          </div>
          <div class="form-group">
            <label>Payment Amount (KES) *</label>
            <input type="number" id="pay-amount" placeholder="e.g. 5000" min="1">
          </div>
          <div class="txn-box">
            <div class="txn-title">Concurrency-safe payment:</div>
            <code>START TRANSACTION;<br>
  SELECT * FROM Bill WHERE bill_id=?<br>
  &nbsp;&nbsp;FOR UPDATE; &nbsp;← locks the row<br>
  UPDATE Bill SET paid_amount=...<br>
COMMIT;</code>
          </div>
          <button class="btn btn-success" onclick="payBill()">Process Payment</button>
        </div>
      </div>
    </div>

    <div class="card mt">
      <div class="card-header">All Bills
        <button class="btn btn-sm btn-outline" onclick="loadBills()">Refresh</button>
      </div>
      <div class="card-body pad0">
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Patient</th><th>Total (KES)</th><th>Paid (KES)</th><th>Balance (KES)</th><th>Status</th><th>Date</th></tr></thead>
            <tbody id="bills-body"><tr><td colspan="7" class="empty">Loading...</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <!-- ── TRANSACTIONS LOG TAB ──────────────────────────── -->
  <section class="tab" id="tab-transactions">
    <div class="card">
      <div class="card-header">Live Transaction & Isolation Level Demo</div>
      <div class="card-body">
        <div class="info-grid">
          <div class="info-item blue">
            <strong>Current Session Isolation Level</strong>
            <select id="isolation-select" class="mt-sm" onchange="setIsolation(this.value)">
              <option value="READ UNCOMMITTED">READ UNCOMMITTED — allows dirty reads</option>
              <option value="READ COMMITTED">READ COMMITTED — prevents dirty reads</option>
              <option value="REPEATABLE READ" selected>REPEATABLE READ — MySQL default (recommended)</option>
              <option value="SERIALIZABLE">SERIALIZABLE — maximum safety</option>
            </select>
          </div>
          <div class="info-item green">
            <strong>Isolation Level Effects</strong>
            <div id="isolation-effect" class="iso-effect">
              REPEATABLE READ: Prevents dirty reads AND non-repeatable reads. Combined with SELECT FOR UPDATE, also prevents lost updates. This is MySQL/InnoDB's default.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card mt">
      <div class="card-header">Transaction Log
        <button class="btn btn-sm btn-danger" onclick="clearLog()">Clear</button>
      </div>
      <div class="card-body pad0">
        <div id="txn-log" class="txn-log">
          <div class="log-entry log-info">System ready. All transactions will be logged here.</div>
        </div>
      </div>
    </div>

    <div class="card mt">
      <div class="card-header">Isolation Level Reference</div>
      <div class="card-body pad0">
        <div class="table-wrap">
          <table class="iso-table">
            <thead>
              <tr><th>Isolation Level</th><th>Dirty Read</th><th>Non-Repeatable Read</th><th>Lost Update</th><th>Use Case</th></tr>
            </thead>
            <tbody>
              <tr><td>READ UNCOMMITTED</td><td class="bad">Possible</td><td class="bad">Possible</td><td class="bad">Possible</td><td>Never use in production</td></tr>
              <tr><td>READ COMMITTED</td><td class="good">Prevented</td><td class="bad">Possible</td><td class="bad">Possible</td><td>General queries (Oracle default)</td></tr>
              <tr><td><strong>REPEATABLE READ</strong></td><td class="good">Prevented</td><td class="good">Prevented</td><td class="ok">Prevented*</td><td>MySQL/InnoDB default</td></tr>
              <tr><td>SERIALIZABLE</td><td class="good">Prevented</td><td class="good">Prevented</td><td class="good">Prevented</td><td>Max safety, lowest concurrency</td></tr>
            </tbody>
          </table>
        </div>
        <p style="padding:12px 16px;color:#555;font-size:13px;">* With <code>SELECT ... FOR UPDATE</code> and InnoDB MVCC.</p>
      </div>
    </div>
  </section>

</main><!-- end main -->

<script src="app.js"></script>
</body>
</html>
