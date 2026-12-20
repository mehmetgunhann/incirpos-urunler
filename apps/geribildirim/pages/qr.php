<?php
panel_header('QR kodlar', 'geribildirim');
$locs = rows('SELECT * FROM ' . tbl('gb_locations') . ' WHERE active = 1 ORDER BY name');
echo '<div class="page-head"><h1>Geri bildirim QR kodları</h1><button class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></div><p class="muted intro">Hesap fişine, masa kartına veya kasaya koyun.</p><div class="grid3">';
echo qr_block(abs_url('geri-bildirim'), 'Genel form');
foreach ($locs as $l) echo qr_block(abs_url('geri-bildirim?l=' . $l['id']), $l['name']);
echo '</div>';
panel_footer();
