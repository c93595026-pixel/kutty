<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

require "config.php";

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function json_ok($data = []) {
    echo json_encode(["success" => true, "data" => $data]);
    exit;
}
function json_err($msg) {
    echo json_encode(["success" => false, "error" => $msg]);
    exit;
}

if ($action === "admin_login") {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    if ($user === 'admin' && $pass === '12345') {
        json_ok(["role" => "admin"]);
    }
    json_err("Invalid admin credentials");
}

/* EMPLOYEE LOGIN */
if ($action === "employee_login") {
    $id = $_POST['emp_id'] ?? '';
    $pass = $_POST['password'] ?? '';
    $stmt = $conn->prepare("SELECT emp_id,name,designation FROM employees WHERE emp_id=? AND password=?");
    $stmt->bind_param("ss", $id, $pass);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) json_ok($res);
    json_err("Invalid employee login");
}

/* CREATE / UPDATE EMPLOYEE */
if ($action === "save_employee") {
    $empId   = $_POST['emp_id'] ?? '';  // empty => new
    $name    = $_POST['name'] ?? '';
    $phone   = $_POST['phone'] ?? '';
    $email   = $_POST['email'] ?? '';
    $addr    = $_POST['address'] ?? '';
    $desig   = $_POST['designation'] ?? 'Caller';
    $pass    = $_POST['password'] ?? '';

    if ($empId === '') {
        // generate next EMP id
        $row = $conn->query("SELECT emp_id FROM employees ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $nextNum = 1;
        if ($row && preg_match('/EMP(\d+)/', $row['emp_id'], $m)) {
            $nextNum = (int)$m[1] + 1;
        }
        $empId = "EMP" . str_pad($nextNum, 3, "0", STR_PAD_LEFT);

        $stmt = $conn->prepare("INSERT INTO employees(emp_id,name,phone,email,address,designation,password) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $empId,$name,$phone,$email,$addr,$desig,$pass);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("UPDATE employees SET name=?,phone=?,email=?,address=?,designation=?,password=? WHERE emp_id=?");
        $stmt->bind_param("sssssss", $name,$phone,$email,$addr,$desig,$pass,$empId);
        $stmt->execute();
    }
    json_ok(["emp_id" => $empId]);
}

/* LIST EMPLOYEES */
if ($action === "list_employees") {
    $rows = [];
    $res = $conn->query("SELECT * FROM employees ORDER BY id ASC");
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    json_ok($rows);
}

/* TOGGLE WORK STATUS */
if ($action === "set_work_status") {
    $empId = $_POST['emp_id'] ?? '';
    $status = $_POST['status'] ?? 'leave';
    $stmt = $conn->prepare("UPDATE employees SET work_status=? WHERE emp_id=?");
    $stmt->bind_param("ss", $status, $empId);
    $stmt->execute();
    json_ok();
}

/* ADD LEAD */
if ($action === "add_lead") {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $loc = $_POST['location'] ?? '';
    $stmt = $conn->prepare("INSERT INTO leads(customer_name,phone,location) VALUES (?,?,?)");
    $stmt->bind_param("sss",$name,$phone,$loc);
    $stmt->execute();
    json_ok(["id" => $stmt->insert_id]);
}

/* LIST LEADS (optionally by emp_id) */
if ($action === "list_leads") {
    $empId = $_GET['emp_id'] ?? '';
    $rows=[];
    if ($empId) {
        $stmt=$conn->prepare("SELECT * FROM leads WHERE assigned_to=? ORDER BY id ASC");
        $stmt->bind_param("s",$empId);
        $stmt->execute();
        $res=$stmt->get_result();
    } else {
        $res=$conn->query("SELECT * FROM leads ORDER BY id ASC");
    }
    while($r=$res->fetch_assoc()) $rows[]=$r;
    json_ok($rows);
}

/* ASSIGN LEAD */
if ($action === "assign_lead") {
    $leadId = (int)($_POST['lead_id'] ?? 0);
    $empId  = $_POST['emp_id'] ?? '';
    $stmt=$conn->prepare("UPDATE leads SET assigned_to=? WHERE id=?");
    $stmt->bind_param("si",$empId,$leadId);
    $stmt->execute();
    json_ok();
}

/* UPDATE STATUS */
if ($action === "set_status") {
    $leadId = (int)($_POST['lead_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $stmt=$conn->prepare("UPDATE leads SET status=? WHERE id=?");
    $stmt->bind_param("si",$status,$leadId);
    $stmt->execute();
    json_ok();
}

/* ADD FEEDBACK (max 3 per lead) */
if ($action === "add_feedback") {
    $leadId = (int)($_POST['lead_id'] ?? 0);
    $empId  = $_POST['emp_id'] ?? '';
    $note   = $_POST['note'] ?? '';

    $res = $conn->prepare("SELECT COUNT(*) c FROM feedback WHERE lead_id=?");
    $res->bind_param("i",$leadId);
    $res->execute();
    $count = $res->get_result()->fetch_assoc()['c'] ?? 0;
    if ($count >= 3) json_err("Max 3 feedback per lead");

    $stmt = $conn->prepare("INSERT INTO feedback(lead_id,emp_id,note) VALUES (?,?,?)");
    $stmt->bind_param("iss",$leadId,$empId,$note);
    $stmt->execute();
    json_ok();
}

json_err("Unknown action");