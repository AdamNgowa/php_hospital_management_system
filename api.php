<?php
// ─────────────────────────────────────────────
//  Hospital Management System — API Backend
//  Handles all AJAX requests from the frontend
// ─────────────────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── DASHBOARD STATS ────────────────────────────────────────
    case 'get_stats':
        $db = getDB();
        $stats = [];
        $tables = ['Patient' => 'patients', 'Doctor' => 'doctors',
                   'Appointment' => 'appointments', 'Bill' => 'bills'];
        foreach ($tables as $table => $key) {
            $r = $db->query("SELECT COUNT(*) AS c FROM $table");
            $stats[$key] = $r->fetch_assoc()['c'];
        }
        $r = $db->query("SELECT COUNT(*) AS c FROM Bill WHERE status='Pending'");
        $stats['pending_bills'] = $r->fetch_assoc()['c'];
        $r = $db->query("SELECT COUNT(*) AS c FROM Appointment WHERE status='Scheduled'");
        $stats['scheduled_appointments'] = $r->fetch_assoc()['c'];
        echo json_encode($stats);
        $db->close();
        break;

    // ── PATIENTS ───────────────────────────────────────────────
    case 'get_patients':
        $db = getDB();
        $r = $db->query("SELECT * FROM Patient ORDER BY patient_id DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    case 'add_patient':
        $db = getDB();
        $name  = $db->real_escape_string($_POST['full_name']);
        $dob   = $db->real_escape_string($_POST['date_of_birth']);
        $gender= $db->real_escape_string($_POST['gender']);
        $phone = $db->real_escape_string($_POST['phone']);
        $addr  = $db->real_escape_string($_POST['address']);

        $db->begin_transaction();
        try {
            $db->query("INSERT INTO Patient (full_name, date_of_birth, gender, phone, address)
                        VALUES ('$name','$dob','$gender','$phone','$addr')");
            $id = $db->insert_id;
            $db->commit();
            echo json_encode(['success' => true, 'patient_id' => $id,
                              'message' => "Patient '$name' registered successfully (Transaction COMMITTED)"]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false,
                              'message' => 'ROLLBACK: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    // ── DOCTORS ───────────────────────────────────────────────
    case 'get_doctors':
        $db = getDB();
        $r = $db->query("SELECT d.*, dept.dept_name FROM Doctor d
                         LEFT JOIN Department dept ON d.department_id = dept.department_id
                         ORDER BY d.doctor_id");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    // ── DEPARTMENTS ───────────────────────────────────────────
    case 'get_departments':
        $db = getDB();
        $r = $db->query("SELECT * FROM Department ORDER BY dept_name");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    // ── APPOINTMENTS ──────────────────────────────────────────
    case 'get_appointments':
        $db = getDB();
        $r = $db->query("SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name
                         FROM Appointment a
                         JOIN Patient p ON a.patient_id = p.patient_id
                         JOIN Doctor  d ON a.doctor_id  = d.doctor_id
                         ORDER BY a.appointment_date DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    case 'book_appointment':
        // TRANSACTION 1 from the assignment
        $db = getDB();
        $pid  = (int)$_POST['patient_id'];
        $did  = (int)$_POST['doctor_id'];
        $date = $db->real_escape_string($_POST['appointment_date']);

        $db->begin_transaction();
        try {
            // Validate patient and doctor exist
            $pr = $db->query("SELECT full_name FROM Patient WHERE patient_id=$pid");
            if ($pr->num_rows === 0) throw new Exception("Patient not found.");
            $dr = $db->query("SELECT full_name FROM Doctor WHERE doctor_id=$did");
            if ($dr->num_rows === 0) throw new Exception("Doctor not found.");

            $db->query("INSERT INTO Appointment (patient_id, doctor_id, appointment_date, status)
                        VALUES ($pid, $did, '$date', 'Scheduled')");
            $appt_id = $db->insert_id;
            $db->commit();

            $pname = $pr->fetch_assoc()['full_name'];
            $dname = $dr->fetch_assoc()['full_name'];
            echo json_encode(['success' => true, 'appointment_id' => $appt_id,
                              'message' => "Appointment booked for $pname with $dname (Transaction COMMITTED)"]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false,
                              'message' => 'ROLLBACK executed: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    case 'cancel_appointment':
        $db = getDB();
        $id = (int)$_POST['appointment_id'];
        $db->begin_transaction();
        try {
            $db->query("UPDATE Appointment SET status='Cancelled' WHERE appointment_id=$id");
            $db->commit();
            echo json_encode(['success' => true, 'message' => "Appointment #$id cancelled (COMMITTED)"]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false, 'message' => 'ROLLBACK: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    // ── BILLS ─────────────────────────────────────────────────
    case 'get_bills':
        $db = getDB();
        $r = $db->query("SELECT b.*, p.full_name AS patient_name
                         FROM Bill b
                         JOIN Patient p ON b.patient_id = p.patient_id
                         ORDER BY b.bill_id DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    case 'add_bill':
        $db = getDB();
        $pid    = (int)$_POST['patient_id'];
        $amount = (float)$_POST['amount'];
        $date   = date('Y-m-d');

        $db->begin_transaction();
        try {
            $pr = $db->query("SELECT full_name FROM Patient WHERE patient_id=$pid");
            if ($pr->num_rows === 0) throw new Exception("Patient not found.");
            $db->query("INSERT INTO Bill (patient_id, amount, paid_amount, status, bill_date)
                        VALUES ($pid, $amount, 0.00, 'Pending', '$date')");
            $bid = $db->insert_id;
            $db->commit();
            echo json_encode(['success' => true, 'bill_id' => $bid,
                              'message' => "Bill of KES " . number_format($amount, 2) . " created (COMMITTED)"]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false, 'message' => 'ROLLBACK: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    case 'pay_bill':
        // TRANSACTION 3 from the assignment
        $db = getDB();
        $bid     = (int)$_POST['bill_id'];
        $payment = (float)$_POST['payment_amount'];

        $db->begin_transaction();
        try {
            $r = $db->query("SELECT * FROM Bill WHERE bill_id=$bid FOR UPDATE");
            if ($r->num_rows === 0) throw new Exception("Bill not found.");
            $bill = $r->fetch_assoc();

            if ($bill['status'] === 'Paid') throw new Exception("Bill is already fully paid.");

            $new_paid = $bill['paid_amount'] + $payment;
            if ($new_paid > $bill['amount']) throw new Exception("Payment exceeds outstanding balance.");

            $new_status = ($new_paid >= $bill['amount']) ? 'Paid' : 'Partial';
            $db->query("UPDATE Bill SET paid_amount=$new_paid, status='$new_status'
                        WHERE bill_id=$bid");
            $db->commit();

            echo json_encode(['success' => true,
                              'message' => "Payment of KES " . number_format($payment, 2) . " processed. Status: $new_status (COMMITTED)",
                              'new_status' => $new_status, 'new_paid' => $new_paid]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false,
                              'message' => 'ROLLBACK: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    // ── MEDICAL RECORDS ───────────────────────────────────────
    case 'get_records':
        $db = getDB();
        $r = $db->query("SELECT mr.*, p.full_name AS patient_name, d.full_name AS doctor_name,
                                COUNT(pr.prescription_id) AS prescription_count
                         FROM Medical_Record mr
                         JOIN Patient p ON mr.patient_id = p.patient_id
                         JOIN Doctor  d ON mr.doctor_id  = d.doctor_id
                         LEFT JOIN Prescription pr ON mr.record_id = pr.record_id
                         GROUP BY mr.record_id
                         ORDER BY mr.record_date DESC");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode($rows);
        $db->close();
        break;

    case 'add_record':
        // TRANSACTION 2 from the assignment — atomic medical record + prescription
        $db = getDB();
        $pid       = (int)$_POST['patient_id'];
        $did       = (int)$_POST['doctor_id'];
        $diagnosis = $db->real_escape_string($_POST['diagnosis']);
        $treatment = $db->real_escape_string($_POST['treatment']);
        $med       = $db->real_escape_string($_POST['medication']);
        $dosage    = $db->real_escape_string($_POST['dosage']);
        $duration  = $db->real_escape_string($_POST['duration']);
        $date      = date('Y-m-d');

        $db->begin_transaction();
        try {
            // Insert Medical Record
            $db->query("INSERT INTO Medical_Record (patient_id, doctor_id, diagnosis, treatment, record_date)
                        VALUES ($pid, $did, '$diagnosis', '$treatment', '$date')");
            $record_id = $db->insert_id;

            // Atomically insert Prescription
            $db->query("INSERT INTO Prescription (record_id, medication, dosage, duration)
                        VALUES ($record_id, '$med', '$dosage', '$duration')");

            $db->commit();
            echo json_encode(['success' => true, 'record_id' => $record_id,
                              'message' => "Medical record + prescription saved atomically (COMMITTED)"]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false,
                              'message' => 'ROLLBACK — both inserts reversed: ' . $e->getMessage()]);
        }
        $db->close();
        break;

    // ── ISOLATION LEVEL DEMO ──────────────────────────────────
    case 'set_isolation':
        $db = getDB();
        $level = $_POST['level'] ?? 'REPEATABLE READ';
        $allowed = ['READ UNCOMMITTED','READ COMMITTED','REPEATABLE READ','SERIALIZABLE'];
        if (!in_array($level, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid isolation level']);
            break;
        }
        $db->query("SET SESSION TRANSACTION ISOLATION LEVEL $level");
        echo json_encode(['success' => true,
                          'message' => "Session isolation level set to: $level"]);
        $db->close();
        break;

    default:
        echo json_encode(['error' => 'Unknown action: ' . $action]);
}
?>
