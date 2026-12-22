<?php
require_once 'db.php';
$points = $conn->query("SELECT m.lat,m.lng,CONVERT(d.blood_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,COUNT(*) AS total,'donor' AS kind
 FROM donor_map m JOIN donors d ON d.id=m.donor_id WHERE d.status='Active'
 GROUP BY m.lat,m.lng,d.blood_type
 UNION ALL SELECT lat,lng,CONVERT(name USING utf8mb4) COLLATE utf8mb4_unicode_ci,1,'hospital' FROM hospitals
 WHERE status='Approved' AND lat IS NOT NULL AND lng IS NOT NULL")->fetch_all(MYSQLI_ASSOC);
$pageTitle='Khariidadda';
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/portal.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<main class="portal">
<h1>Khariidadda</h1>
<div class="tools">
<select id="group" aria-label="Dhiig"><option value="">Dhammaan noocyada</option><?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $t) echo "<option>$t</option>"; ?></select>
<select id="kind" aria-label="Goobaha"><option value="">Dhammaan goobaha</option><option value="donor">Dhiig bixiyeyaasha</option><option value="hospital">Isbitaallada</option></select>
<button id="near"><i class="fas fa-location-crosshairs"></i> Goobtayda</button>
<select disabled id="radius" aria-label="Masaafada"><option value="">Masaafad kasta</option><option value="5">5 km</option><option value="20">20 km</option><option value="50">50 km</option><option value="100">100 km</option></select>
</div>
<p>Casaan &middot; Dhiig bixiyeyaasha oggolaaday (goob qiyaas ah). Cagaar &middot; Isbitaallada la ansixiyey.</p>
<p id="feedback" role="status"></p>
<div id="map"></div><ul id="places"></ul>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(() => {
    const points = <?= json_encode($points,JSON_HEX_TAG|JSON_HEX_AMP) ?>;
    const el = id => document.getElementById(id);
    if (!window.L) {
        el('feedback').textContent = 'Khariidaddu ma furmin. Hubi internetka.';
        el('map').hidden = true;
        el('near').disabled = true;
        for (const p of points) {
            const li = document.createElement('li');
            li.textContent = p.label+' ('+p.total+')';
            el('places').append(li);
        }
        return;
    }
    const map = L.map('map').setView([9.56,44.07],10);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'}).addTo(map);
    const layer = L.featureGroup().addTo(map);
    let origin;
    function draw() {
        layer.clearLayers();
        el('places').replaceChildren();
        if (origin) L.circleMarker(origin,{color:'#2563eb'}).bindTooltip('Goobtayda').addTo(layer);
        const matches = [];
        for (const p of points) {
            if (el('kind').value && el('kind').value!==p.kind) continue;
            if (el('group').value && p.kind==='donor' && p.label!==el('group').value) continue;
            const pos = L.latLng(+p.lat,+p.lng);
            const km = origin ? origin.distanceTo(pos)/1000 : 0;
            if (el('radius').value && km>+el('radius').value) continue;
            const title = (p.kind==='donor' ? p.label+' ('+p.total+')' : p.label)+(origin?' / '+km.toFixed(1)+' km':'');
            const tip = document.createElement('span');
            tip.textContent = title;
            const pin = L.circleMarker(pos,{radius:9,color:p.kind==='donor'?'#be123c':'#047857',fillOpacity:.8}).bindPopup(tip).addTo(layer);
            matches.push({km,title,pin});
        }
        if (layer.getLayers().length) map.fitBounds(layer.getBounds(),{maxZoom:13,padding:[28,28]});
        el('feedback').textContent = matches.length ? 'Natiijooyin: '+matches.length : 'Ma jiraan goobo la wadaagay oo ku habboon.';
        for (const m of matches.sort((a,b)=>a.km-b.km)) {
            const li=document.createElement('li'), b=document.createElement('button');
            b.className='outline my-1';
            b.textContent=m.title;
            b.onclick=()=>{map.setView(m.pin.getLatLng(),13);m.pin.openPopup();el('map').scrollIntoView({block:'center'});};
            li.append(b);
            el('places').append(li);
        }
    }
    ['group','kind','radius'].forEach(id=>el(id).onchange=draw);
    el('near').onclick=()=>{
        const fail=()=>el('feedback').textContent='Goobta lama helin. Hubi fasaxa GPS.';
        if (!navigator.geolocation) return fail();
        navigator.geolocation.getCurrentPosition(({coords})=>{
            origin=L.latLng(coords.latitude,coords.longitude);
            el('radius').disabled=false;
            draw();
        },fail,{timeout:10000});
    };
    draw();
})();
</script>
<?php include 'includes/footer.php'; ?>
