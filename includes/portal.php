<?php
require_once dirname(__DIR__).'/db.php';
require_once __DIR__.'/functions.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function runQuery($sql, ...$args) {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($args) $stmt->bind_param(str_repeat('s', count($args)), ...$args);
    $stmt->execute();
    return $stmt;
}
function rowsOf($sql, ...$args) {
    return runQuery($sql, ...$args)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function esc($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function field($key, $limit=100) {
    $v = trim($_POST[$key] ?? '');
    if ($v === '' || strlen($v)>$limit) throw new DomainException('Hubi xogta aad gelisay.');
    return $v;
}
function checkInput($ok) {
    if (!$ok) throw new DomainException('Xogtu ma saxna ama tallaabadan lama oggola.');
}
function portalPost($admin, $hospital) {
    global $conn;
    checkInput(validateCSRFToken($_POST['csrf_token'] ?? ''));
    $action = field('action');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;
    }
    if (!$admin && !$hospital) {
        if (!allowRequest('hospital', 10, 900)) throw new DomainException('Isku-dayo badan. Sug 15 daqiiqo.');
        $email = field('email',150);
        $password = $_POST['password'] ?? '';
        checkInput(filter_var($email,FILTER_VALIDATE_EMAIL));
        if ($action === 'apply') {
            checkInput(strlen($password)>=10 && strlen($password)<=72 && validatePhone(field('phone',20)));
            $lat = $_POST['lat'] ?: null;
            $lng = $_POST['lng'] ?: null;
            checkInput(($lat===null && $lng===null) || (is_numeric($lat) && abs($lat)<=90 && is_numeric($lng) && abs($lng)<=180));
            runQuery('INSERT INTO hospitals(name,city,email,phone,password_hash,lat,lng) VALUES(?,?,?,?,?,?,?)',
                field('name'),field('city'),$email,field('phone'),password_hash($password,PASSWORD_DEFAULT),$lat,$lng);
            return 'Codsiga waa la helay. Sug oggolaanshaha maamulka.';
        }
        checkInput($action==='login');
        $account = rowsOf('SELECT * FROM hospitals WHERE email=?',$email)[0] ?? null;
        if (!$account || !password_verify($password,$account['password_hash'])) throw new DomainException('Email ama password khaldan.');
        if ($account['status']!=='Approved') throw new DomainException('Akoonkan weli fasax ma haysto.');
        checkInput(session_regenerate_id(true));
        $_SESSION = ['hospital_id'=>$account['id'], 'login_time'=>time()];
        return 'Soo dhawoow.';
    }
    $hid = $hospital['id'] ?? null;
    switch ($action) {
        case 'approve':
        case 'suspend':
            checkInput($admin);
            checkInput(runQuery('UPDATE hospitals SET status=? WHERE id=?',$action==='approve'?'Approved':'Suspended',$id)->affected_rows===1);
            break;
        case 'request':
            checkInput($hid && validateBloodType(field('type')) && in_array(field('urgency'),['Low','Medium','High','Critical'],true));
            $units = filter_input(INPUT_POST,'units',FILTER_VALIDATE_INT);
            checkInput($units>=1 && $units<=100);
            runQuery('INSERT INTO emergency_requests(hospital_id,hospital,requester_name,requester_phone,patient_name,blood_type,units_needed,urgency) VALUES(?,?,?,?,?,?,?,?)',
                $hid,$hospital['name'],$hospital['name'],$hospital['phone'],'Hospital request',field('type'),$units,field('urgency'));
            break;
        case 'status':
            $next = field('status');
            checkInput(in_array($next,$admin?['In Progress','Completed','Cancelled']:['Cancelled'],true));
            checkInput(runQuery("UPDATE emergency_requests SET status=? WHERE id=? AND status IN ('Pending','In Progress') AND (? IS NULL OR hospital_id=?)",$next,$id,$hid,$hid)->affected_rows===1);
            break;
        case 'stock':
            checkInput($admin);
            checkInput(runQuery("UPDATE blood_inventory SET hospital_id=? WHERE id=? AND units_available>0 AND EXISTS (SELECT 1 FROM hospitals WHERE id=? AND status='Approved')",field('hospital'),$id,field('hospital'))->affected_rows===1);
            break;
        case 'donate':
            checkInput($admin);
            $date = field('date');
            $units = field('units');
            checkInput(date('Y-m-d',strtotime($date))===$date && $date<=date('Y-m-d') && $date>='1900-01-01');
            checkInput(preg_match('/^\d{1,2}(\.\d)?$/D',$units) && $units>0);
            $site = null;
            if (!empty($_POST['hospital'])) {
                $site = rowsOf("SELECT id,name FROM hospitals WHERE id=? AND status='Approved'",field('hospital'))[0] ?? null;
                checkInput($site);
            }
            $location = $site['name'] ?? field('location');
            $conn->begin_transaction();
            $donor = rowsOf('SELECT blood_type FROM donors WHERE id=? FOR UPDATE',$id)[0] ?? null;
            checkInput($donor && validateBloodType($donor['blood_type']));
            if (rowsOf('SELECT id FROM donation_history WHERE donor_id=? AND donation_date=?',$id,$date)) throw new DomainException('Deeqdan hore ayaa loo diiwaangeliyey.');
            runQuery('INSERT INTO donation_history(donor_id,donation_date,blood_type,units_donated,location,hospital_id) VALUES(?,?,?,?,?,?)',$id,$date,$donor['blood_type'],$units,$location,$site['id'] ?? null);
            runQuery('UPDATE donors SET last_donation_date=GREATEST(COALESCE(last_donation_date,?),?) WHERE id=?',$date,$date,$id);
            $conn->commit();
            break;
        default: throw new DomainException('Ficil aan la aqoon.');
    }
    return 'Waa la kaydiyey.';
}

function portalCsv($records) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bloodsave-'.date('Y-m-d').'.csv"');
    $out = fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    if ($records) fputcsv($out,array_keys($records[0]));
    foreach ($records as $record) {
        fputcsv($out,array_map(function($v) {
            return preg_match('/^\s*[=+@-]/',(string)$v) ? "'".$v : $v;
        },$record));
    }
    exit;
}
