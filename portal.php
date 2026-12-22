<?php
session_start();
require_once 'includes/portal.php';
$admin = isLoggedIn();
$hospital = !$admin && isset($_SESSION['hospital_id']) ? (rowsOf("SELECT id,name,phone FROM hospitals WHERE id=? AND status='Approved'",$_SESSION['hospital_id'])[0] ?? null) : null;
$hid = $hospital['id'] ?? null;
$tabs = ['overview'=>'Guudmar','requests'=>'Codsiyada','stock'=>'Kaydka','history'=>'Deeqaha'];
if ($admin) $tabs += ['hospitals'=>'Isbitaallada','reminders'=>'Ballamaha'];
$page = $_GET['page'] ?? 'overview';
if (!isset($tabs[$page])) $page = 'overview';
$donor = $admin ? (int)($_GET['donor'] ?? 0) : 0;
$url = 'portal.php?page='.$page.($donor?'&donor='.$donor:'');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $_SESSION['message'] = portalPost($admin,$hospital);
    } catch (Throwable $error) {
        $conn->rollback();
        $_SESSION['message'] = $error instanceof DomainException ? $error->getMessage() :
            ($error->getCode()===1062 ? 'Email-kan hore ayaa loo diiwaangeliyey.' : 'Kaydintu way fashilantay. Hubi xogta.');
        if (!($error instanceof DomainException)) error_log($error->getMessage());
    }
    header('Location: '.$url,true,303);
    exit;
}
function tokenFields($action,$id=0) {
    echo '<input type="hidden" name="csrf_token" value="'.generateCSRFToken().'"><input type="hidden" name="action" value="'.$action.'"><input type="hidden" name="id" value="'.(int)$id.'">';
}
function siteOptions($sites) {
    foreach ($sites as $site) echo '<option value="'.$site['id'].'">'.esc($site['name'].' / '.$site['city']).'</option>';
}
if ($admin || $hospital) {
    $scope = ' (? IS NULL OR hospital_id=?)';
    $sites = $admin ? rowsOf("SELECT id,name,city FROM hospitals WHERE status='Approved' ORDER BY name") : [];
    $queries = [
        'requests'=>"SELECT id,hospital,blood_type,units_needed,urgency,status,created_at FROM emergency_requests WHERE $scope ORDER BY id DESC",
        'history'=>"SELECT id,donor_id,location,donation_date,blood_type,units_donated FROM donation_history WHERE $scope".($donor?" AND donor_id=$donor":"")." ORDER BY donation_date DESC",
        'stock'=>"SELECT id,blood_type,location,units_available,expiry_date,(SELECT name FROM hospitals WHERE id=b.hospital_id) AS hospital FROM blood_inventory b WHERE $scope AND units_available>0 AND expiry_date>=CURDATE() ORDER BY expiry_date",
        'hospitals'=>'SELECT id,name,city,phone,email,status FROM hospitals ORDER BY id DESC',
        'reminders'=>"SELECT id,donor_name,donor_phone,appointment_date,appointment_time,location FROM appointments WHERE status IN ('Scheduled','Confirmed') AND TIMESTAMP(appointment_date,appointment_time) BETWEEN NOW() AND NOW()+INTERVAL 7 DAY ORDER BY appointment_date,appointment_time"
    ];
    if ($page==='overview') {
        $summary = [];
        foreach (['requests'=>"COUNT(*) FROM emergency_requests WHERE status IN ('Pending','In Progress')",'stock'=>"COALESCE(SUM(units_available),0) FROM blood_inventory WHERE units_available>0 AND expiry_date>=CURDATE()",'history'=>'COUNT(*) FROM donation_history WHERE 1'] as $key=>$sql) {
            $summary[$key] = rowsOf("SELECT $sql AND $scope",$hid,$hid)[0];
        }
        $days = (int)($_GET['days'] ?? 30)===90 ? 90 : 30;
        $chart = rowsOf("SELECT blood_type,SUM(units_needed) AS total FROM emergency_requests WHERE $scope AND status IN ('Pending','In Progress') AND created_at>=NOW()-INTERVAL $days DAY GROUP BY blood_type",$hid,$hid);
        $counts = array_column($chart,'total','blood_type');
        $data = rowsOf($queries['requests'].' LIMIT 5',$hid,$hid);
    } else {
        $data = rowsOf($queries[$page], ...($page==='hospitals'||$page==='reminders'?[]:[$hid,$hid]));
        if (isset($_GET['csv'])) portalCsv($data);
    }
}
$pageTitle = 'BloodSave Portal';
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/portal.css">
<main class="portal">
<?php if (isset($_SESSION['message'])): ?><p role="status"><?= esc($_SESSION['message']) ?></p><?php unset($_SESSION['message']); endif; ?>
<?php if (!$hospital && !$admin): ?>
<h1>Isbitaallada</h1>
<div class="access">
<form method="post"><?php tokenFields('login') ?>
<h2>Soo gal</h2>
<label>Email<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required></label>
<button>Soo gal</button>
</form>
<form method="post"><?php tokenFields('apply') ?>
<h2>Diiwaangeli isbitaal</h2>
<label>Magaca isbitaalka<input name="name" required maxlength="100"></label>
<label>Magaalada<input name="city" required></label>
<label>Telefoon<input name="phone" type="tel" required></label>
<label>Email<input type="email" name="email" required></label>
<label>Password (ugu yaraan 10 xaraf)<input name="password" type="password" minlength="10" required></label>
<p>Goobta khariidadda dadweynaha (ikhtiyaari)</p>
<div class="tools"><label>Latitude<input type="number" step="any" min="-90" max="90" name="lat"></label>
<label>Longitude<input type="number" step="any" min="-180" max="180" name="lng"></label></div>
<button>Codso oggolaansho</button>
</form></div>
<?php else: ?>
<div class="workspace">
<aside><strong><?= esc($hospital['name'] ?? 'BloodSave Admin') ?></strong>
<?php foreach ($tabs as $key=>$label): ?>
<a href="?page=<?= $key ?>" <?= $key===$page?'aria-current="page"':'' ?>><?= $label ?></a>
<?php endforeach ?>
<a href="map.php">Khariidadda</a>
<?php if ($admin): ?><a href="admin.php">Dhiig bixiyeyaasha</a><a href="report.php">Warbixinnada</a><a href="settings.php">Dejinta</a><?php endif ?>
<form method="post"><?php tokenFields('logout') ?><button>Ka bax</button></form></aside>
<section>
<div class="tools"><h1><?= $tabs[$page] ?></h1>
<button class="outline" onclick="window.print()"><i class="fas fa-print"></i> PDF</button>
<?php if ($page!=='overview'): ?><a class="action" href="<?= esc($url) ?>&amp;csv=1">Excel (CSV)</a><?php endif ?>
</div>
<?php if ($page==='overview'): ?>
<div class="metrics">
<?php foreach ($summary as $key=>$value): ?><a href="?page=<?= $key ?>"><?= ['requests'=>'Codsiyada furan','stock'=>'Unugyada la heli karo','history'=>'Wadarta deeqaha'][$key] ?><b><?= reset($value) ?></b></a><?php endforeach ?>
</div>
<div class="tools"><h2>Unugyada la codsaday ee weli furan</h2>
<form method="get"><select name="days" aria-label="Muddada" onchange="this.form.submit()"><option value="30">30 maalmood</option><option value="90" <?= $days===90?'selected':'' ?>>90 maalmood</option></select></form></div>
<div class="bars">
<?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type): $n=(int)($counts[$type]??0); ?>
<div><?= $n ?><span style="height:<?= 2+100*$n/max([1,...array_values($counts)]) ?>px"></span><?= $type ?></div>
<?php endforeach ?></div>
<h2>Codsiyadii ugu dambeeyey</h2>
<?php elseif ($page==='history'): ?>
<p><?= count($data) ?> deeqood &middot; <?= array_sum(array_column($data,'units_donated')) ?> unug</p>
<?php if ($admin): ?>
<?php if ($donor): $person = rowsOf('SELECT name,blood_type FROM donors WHERE id=?',$donor)[0] ?? null; ?>
<a href="?page=history">Dhammaan deeqaha</a>
<?php if ($person): ?><h2><?= esc($person['name'].' / '.$person['blood_type']) ?></h2>
<form method="post" class="tools"><?php tokenFields('donate',$donor) ?>
<label>Taariikh<input type="date" name="date" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
<label>Unugyo<input type="number" step="0.1" name="units" min="0.1" max="99.9" required></label>
<label>Isbitaal<select name="hospital"><option value="">Goob kale</option><?php siteOptions($sites) ?></select></label>
<label>Goob kale<input name="location" maxlength="100"></label>
<button>Diiwaangeli deeq</button></form>
<?php endif; else: ?><a class="action" href="admin.php">Dooro dhiig bixiye</a><?php endif; endif ?>
<?php elseif ($page==='requests' && $hospital): ?>
<form method="post" class="tools"><?php tokenFields('request') ?>
<label>Nooca dhiigga<select name="type"><?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type) echo "<option>$type</option>"; ?></select></label>
<label>Unugyo<input type="number" name="units" required min="1" max="100"></label>
<label>Degdegga<select name="urgency"><option>Medium</option><option>Low</option><option>High</option><option>Critical</option></select></label>
<button>Codso dhiig</button></form>
<?php elseif ($page==='stock' && $admin): ?><a class="action" href="inventory.php">Ku dar kayd</a>
<?php elseif ($page==='reminders'): ?><p>Ballamaha 7 maalmood ee soo socda</p>
<?php endif ?>
<?php if (!$data): ?><p class="empty">Wax xog ah weli ma jirto.</p>
<?php else: ?>
<div class="records"><table><thead><tr><?php foreach (array_keys($data[0]) as $col): ?><th><?= esc(ucwords(str_replace('_',' ',$col))) ?></th><?php endforeach ?><th></th></tr></thead>
<tbody><?php foreach ($data as $r): ?><tr>
<?php foreach ($r as $v): ?><td><?= esc($v ?? '-') ?></td><?php endforeach ?>
<td>
<?php if ($page==='hospitals'): $approved=$r['status']==='Approved'; ?>
<form method="post"><?php tokenFields($approved?'suspend':'approve',$r['id']) ?><button><?= $approved?'Haki':'Ansixi' ?></button></form>
<?php elseif ($page==='requests' && in_array($r['status'],['Pending','In Progress'])): ?>
<form method="post" class="tools"><?php tokenFields('status',$r['id']) ?>
<select aria-label="Xaaladda" name="status" required><option value="">Dooro</option><?php if ($admin): ?><option>In Progress</option><option>Completed</option><?php endif ?><option>Cancelled</option></select><button>Kaydi</button></form>
<?php elseif ($page==='stock' && $admin && $sites): ?>
<form class="tools" method="post"><?php tokenFields('stock',$r['id']) ?><select required aria-label="Isbitaal" name="hospital"><option value="">Dooro</option><?php siteOptions($sites) ?></select><button>U qoondee</button></form>
<?php elseif ($page==='history' && $admin): ?><a href="?page=history&amp;donor=<?= (int)$r['donor_id'] ?>">Taariikh</a>
<?php elseif ($page==='reminders'): ?><a href="sms:<?= esc(validatePhone($r['donor_phone'])) ?>?body=<?= rawurlencode('BloodSave: Xusuusin ballantaada '.$r['appointment_date'].' '.$r['appointment_time']) ?>">Xusuusi SMS</a>
<?php endif ?>
</td></tr><?php endforeach ?></tbody></table></div>
<?php endif ?>
</section></div>
<?php endif ?>
</main>
<?php include 'includes/footer.php'; ?>
