# Hospital Management System — PHP Web Interface
## Database Programming Assignment — Bonus Part E

---

## Quick Setup (3 steps)

### Step 1 — Requirements
- **PHP 8.x** or higher (with `mysqli` extension)
- **MySQL 8.x** with the `hospital_db` database already set up
- A local server: **XAMPP**, **WAMP**, **MAMP**, or **Laragon**

### Step 2 — Configure Database
Open `config.php` and update your MySQL credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // ← your MySQL username
define('DB_PASS', '');         // ← your MySQL password
define('DB_NAME', 'hospital_db');
```

### Step 3 — Run the SQL Script
Make sure you have run `hospital_db_assignment.sql` in MySQL Workbench
to create and seed the database tables.

---

## How to Run

### Using XAMPP (Windows)
1. Copy this entire `hms_app` folder into `C:\xampp\htdocs\`
2. Start **Apache** and **MySQL** in XAMPP Control Panel
3. Open browser → `http://localhost/hms_app/`

### Using WAMP (Windows)
1. Copy folder into `C:\wamp64\www\`
2. Start WAMP → Green icon in system tray
3. Open browser → `http://localhost/hms_app/`

### Using MAMP (Mac)
1. Copy folder into `/Applications/MAMP/htdocs/`
2. Start MAMP servers
3. Open browser → `http://localhost:8888/hms_app/`

### Using PHP Built-in Server (any OS)
```bash
cd hms_app
php -S localhost:8080
```
Then open → `http://localhost:8080/`

---

## Features

| Tab | Feature | Transaction Used |
|---|---|---|
| Dashboard | Live stats | — |
| Patients | Register new patient | START TRANSACTION → COMMIT |
| Doctors | View doctor directory | SELECT only |
| Appointments | Book / cancel appointments | Transaction 1 (Part B) |
| Medical Records | Add record + prescription | Transaction 2 — Atomic |
| Billing | Create bill, process payment | Transaction 3 + SELECT FOR UPDATE |
| Transactions Log | Live log + isolation demo | All transactions logged |

---

## Files
```
hms_app/
├── index.php     — Main dashboard (all HTML tabs)
├── api.php       — Backend API (all PHP logic)
├── config.php    — Database credentials
├── style.css     — Stylesheet
├── app.js        — Frontend JavaScript
└── README.md     — This file
```

---

*The Co-operative University of Kenya — Database Programming Assignment*
*Group: Janet Wanjiru, Burningtone Mwatha, Adam Masha, Debby Achieng*
