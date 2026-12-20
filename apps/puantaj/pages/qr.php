<?php
panel_header('Kiosk QR', 'puantaj');
$k = setting('pt_kiosk_key', '');
echo '<div class="page-head"><h1>Giriş-çıkış kiosku</h1><button class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></div>';
echo '<p class="muted intro">İşletmede bir tablet/telefonda bu adresi açık bırakın ya da QR kodu personel giriş kapısına asın. Personel kendi PIN\'ini girerek giriş/çıkış yapar.' . ($k === '' ? ' Güvenlik için Ayarlar > Uygulama ayarlarından "Kiosk anahtarı" tanımlamanızı öneririz.' : '') . '</p>';
echo '<div class="grid3">' . qr_block(abs_url('puantaj' . ($k !== '' ? '?k=' . urlencode($k) : '')), 'Personel giriş-çıkış') . '</div>';
panel_footer();
