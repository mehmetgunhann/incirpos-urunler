<?php
panel_header('QR kodlar', 'qrmenu');
$locs = rows('SELECT * FROM ' . tbl('qm_locations') . ' WHERE active = 1 ORDER BY sort, name');
echo '<div class="page-head"><h1>QR kodlar</h1><button class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></div><p class="muted intro">Yazdırıp masalara yerleştirin. Misafir okuttuğunda doğrudan ilgili şubenin menüsü açılır.</p><div class="grid3">';
echo qr_block(abs_url('menu'), 'Genel menü', count($locs) > 1 ? 'Şube seçimiyle açılır' : '');
foreach ($locs as $l) echo qr_block(abs_url('menu?l=' . $l['id']), $l['name']);
echo '</div>';
panel_footer();
