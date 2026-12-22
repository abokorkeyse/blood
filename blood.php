<?php
require_once 'db.php';
require_once 'includes/functions.php';
require_once 'includes/languages.php';
header('X-Robots-Tag: noindex, noarchive, nosnippet');
$en = $lang === 'en';
$pageTitle = $en ? 'Find blood donors' : 'Raadi dhiig';
$search = validateBloodType($_GET['blood_type'] ?? '') ?: '';
$counts = array_fill_keys(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], 0);
$stats = $conn->query("SELECT blood_type, COUNT(*) AS total FROM donors WHERE status='Active' GROUP BY blood_type");
while ($stat = $stats->fetch_assoc()) {
    if (isset($counts[$stat['blood_type']])) $counts[$stat['blood_type']] = (int)$stat['total'];
}
$stmt = $conn->prepare("SELECT name, phone, city, neighborhood, blood_type FROM donors
    WHERE status='Active' AND (?='' OR blood_type=?) ORDER BY city, name");
$stmt->bind_param('ss', $search, $search);
$stmt->execute();
$result = $stmt->get_result();
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/directory.css">
<main class="directory">
    <header>
        <h1><?= $en ? 'Find a blood donor' : 'Raadi dhiig-bixiye' ?></h1>
        <a class="urgent" href="emergency.php"><i class="fas fa-truck-medical"></i><?= $en ? 'Emergency request' : 'Codso dhiig degdeg ah' ?></a>
    </header>
    <div class="filters">
        <label for="place"><i class="fas fa-search"></i>
            <input type="search" id="place" autocomplete="off" placeholder="<?= $en ? 'City or neighborhood' : 'Magaalo ama xaafad' ?>" aria-label="<?= $en ? 'City or neighborhood' : 'Magaalo ama xaafad' ?>">
        </label>
        <a href="map.php"><i class="fas fa-map-location-dot"></i><?= $en ? 'Map' : 'Khariidadda' ?></a>
    </div>
    <nav class="types" aria-label="<?= $en ? 'Blood type' : 'Nooca dhiigga' ?>">
        <?php foreach ([''=>array_sum($counts)] + $counts as $type=>$total): ?>
        <a href="blood.php<?= $type ? '?blood_type='.urlencode($type) : '' ?>" <?= $search === $type ? 'aria-current="page"' : '' ?>>
            <strong><?= $type ?: ($en ? 'All' : 'Dhammaan') ?></strong>
            <span><?= $total ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="matches">
        <h2 aria-live="polite"><?= $en ? 'Donors' : 'Deeq-bixiyeyaasha' ?> <?= $search ?> <span id="count"><?= $result->num_rows ?></span></h2>
        <a href="blood.php" id="clear" <?= !$search ? 'hidden' : '' ?>><i class="fas fa-xmark"></i> <?= $en ? 'Clear filters' : 'Ka saar shaandhaynta' ?></a>
    </div>
    <div class="people">
        <?php while ($row = $result->fetch_assoc()):
            $phone = htmlspecialchars($row['phone']);
            $digits = preg_replace('/[^0-9]/', '', $row['phone']);
            if (strlen($digits) === 9) $digits = '252'.$digits;
        ?>
        <article>
            <div class="identity">
                <div class="type"><i class="fas fa-droplet"></i><?= htmlspecialchars($row['blood_type']) ?></div>
                <div>
                    <h3><?= htmlspecialchars($row['name']) ?></h3>
                    <a class="number" dir="ltr" href="tel:<?= $phone ?>"><?= $phone ?></a>
                </div>
            </div>
            <p class="location"><i class="fas fa-location-dot"></i><span><?= htmlspecialchars(implode(', ', array_filter([$row['city'], $row['neighborhood']]))) ?></span></p>
            <div class="contacts">
                <a href="tel:<?= $phone ?>"><i class="fas fa-phone"></i><?= $en ? 'Call' : 'Wac' ?></a>
                <a href="https://wa.me/<?= $digits ?>" rel="noreferrer"><i class="fab fa-whatsapp"></i>WhatsApp</a>
            </div>
        </article>
        <?php endwhile; ?>
    </div>
    <div class="empty" id="empty" <?= $result->num_rows ? 'hidden' : '' ?>>
        <i class="fas fa-magnifying-glass"></i>
        <h3><?= $en ? 'No matching donors' : 'Lama helin dhiig-bixiye ku habboon' ?></h3>
        <a href="blood.php"><?= $en ? 'Show all donors' : 'Eeg dhammaan dhiig-bixiyeyaasha' ?></a>
    </div>
    <div class="more">
        <a href="register.php"><i class="fas fa-user-plus"></i><?= $en ? 'Become a donor' : 'Noqo dhiig-bixiye' ?></a>
        <a href="portal.php"><i class="fas fa-hospital"></i><?= $en ? 'Hospital portal' : 'Gelitaanka isbitaallada' ?></a>
    </div>
</main>
<script>
(() => {
    const place = document.getElementById('place');
    const cards = [...document.querySelectorAll('.people article')];
    const selected = document.querySelector('.types [aria-current]');
    const links = document.querySelectorAll('.types a');
    const filter = () => {
        const term = place.value.trim().toLowerCase();
        let total = 0;
        for (const card of cards) {
            card.hidden = !card.querySelector('.location').textContent.toLowerCase().includes(term);
            if (!card.hidden) total++;
        }
        document.getElementById('count').textContent = total;
        document.getElementById('empty').hidden = total !== 0;
        document.getElementById('clear').hidden = !term && selected === links[0];
        for (const link of links) link.hash = term ? encodeURIComponent(place.value.trim()) : '';
    };
    place.value = new URLSearchParams('q=' + location.hash.slice(1)).get('q');
    const reset = () => {
        place.value = '';
        history.replaceState(null, '', location.pathname);
        filter();
    };
    if (selected === links[0]) {
        document.querySelectorAll('#clear, #empty a').forEach(link => link.onclick = event => {
            event.preventDefault();
            reset();
        });
    }
    place.addEventListener('input', filter);
    window.addEventListener('pageshow', filter);
    filter();
})();
</script>
<?php include 'includes/footer.php'; ?>
