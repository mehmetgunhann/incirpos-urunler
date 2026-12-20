<?php
/**
 * İncirPos Ürünleri - SMTP e-posta gönderici (harici kütüphane gerektirmez)
 * Destek: SSL (465), STARTTLS (587), şifresiz (25), AUTH LOGIN
 */

function smtp_config_from_settings() {
    return [
        'mode' => setting('mail_mode', 'smtp'),
        'host' => setting('smtp_host'), 'port' => setting('smtp_port', '465'),
        'enc' => setting('smtp_enc', 'ssl'), 'user' => setting('smtp_user'),
        'pass' => setting('smtp_pass'), 'from' => setting('smtp_from'),
        'from_name' => setting('smtp_from_name', setting('firm_name', 'İncirPos')),
        'verify' => setting('smtp_verify', '1'),
    ];
}

function mail_template($title, $bodyHtml) {
    $firm = function_exists('setting') ? setting('firm_name', 'İncirPos') : 'İncirPos';
    return '<!doctype html><html><body style="margin:0;background:#f6efe4;font-family:Arial,Helvetica,sans-serif;color:#2b1a1d">'
        . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px">'
        . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:12px;overflow:hidden">'
        . '<tr><td style="background:#9E1B32;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">' . e($firm) . '</td></tr>'
        . '<tr><td style="padding:24px"><h2 style="margin:0 0 14px;font-size:20px;color:#9E1B32">' . e($title) . '</h2>' . $bodyHtml . '</td></tr>'
        . '<tr><td style="padding:14px 24px;background:#fbf5ec;font-size:12px;color:#8a7a72">Bu e-posta ' . e($firm) . ' sistemi tarafından otomatik gönderilmiştir.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Ayarlardaki yapılandırma ile e-posta gönderir */
function send_mail($to, $subject, $html, &$err = null) {
    $cfg = smtp_config_from_settings();
    $ok = false;
    if ($cfg['mode'] === 'off') { $err = 'E-posta gönderimi kapalı.'; }
    elseif ($cfg['mode'] === 'php') {
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . mb_encode_mimeheader($cfg['from_name'], 'UTF-8') . ' <' . $cfg['from'] . ">\r\n";
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $html, $headers);
        if (!$ok) $err = 'PHP mail() başarısız.';
    } else {
        $ok = smtp_send($cfg, $to, $subject, $html, $err);
    }
    try { db_insert('mail_log', ['to_email' => $to, 'subject' => $subject, 'ok' => $ok ? 1 : 0, 'error' => $err]); } catch (Exception $ex) { }
    return $ok;
}

function smtp_send(array $cfg, $to, $subject, $html, &$err = null) {
    $err = null;
    if (!$cfg['host'] || !$cfg['from']) { $err = 'SMTP sunucusu veya gönderen adresi tanımlı değil.'; return false; }
    $port = (int)$cfg['port'] ?: 465;
    $enc = $cfg['enc'];
    $verify = (string)$cfg['verify'] !== '0';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'SNI_enabled' => true, 'peer_name' => $cfg['host']]]);
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { $err = "Bağlantı kurulamadı: $errstr ($errno)"; return false; }
    stream_set_timeout($fp, 20);

    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function ($c, $expect) use ($fp, $read, &$err) {
        if ($c !== null) fwrite($fp, $c . "\r\n");
        $r = $read();
        $code = (int)substr($r, 0, 3);
        if (!in_array($code, (array)$expect, true)) {
            $shown = (strpos((string)$c, 'AUTH') === 0 || $c === null) ? $c : $c;
            $err = 'SMTP hatası (' . ($c === null ? 'bağlantı' : explode(' ', (string)$c)[0]) . '): ' . trim($r);
            return false;
        }
        return $r;
    };
    $host = preg_replace('/[^a-z0-9\.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';

    if ($cmd(null, [220]) === false) { fclose($fp); return false; }
    if ($cmd('EHLO ' . $host, [250]) === false) { fclose($fp); return false; }
    if ($enc === 'tls') {
        if ($cmd('STARTTLS', [220]) === false) { fclose($fp); return false; }
        $method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) $method |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) $method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        if (!@stream_socket_enable_crypto($fp, true, $method)) { $err = 'STARTTLS şifreleme başlatılamadı.'; fclose($fp); return false; }
        if ($cmd('EHLO ' . $host, [250]) === false) { fclose($fp); return false; }
    }
    if ($cfg['user'] !== '') {
        if ($cmd('AUTH LOGIN', [334]) === false) { fclose($fp); return false; }
        if ($cmd(base64_encode($cfg['user']), [334]) === false) { fclose($fp); return false; }
        if ($cmd(base64_encode($cfg['pass']), [235]) === false) { $err = 'SMTP kimlik doğrulama başarısız (kullanıcı adı/şifre).'; fclose($fp); return false; }
    }
    if ($cmd('MAIL FROM:<' . $cfg['from'] . '>', [250]) === false) { fclose($fp); return false; }
    foreach (array_filter(array_map('trim', explode(',', $to))) as $rcpt) {
        if ($cmd('RCPT TO:<' . $rcpt . '>', [250, 251]) === false) { fclose($fp); return false; }
    }
    if ($cmd('DATA', [354]) === false) { fclose($fp); return false; }

    $domain = substr(strrchr($cfg['from'], '@'), 1) ?: 'localhost';
    $headers = [
        'Date: ' . date('r'),
        'From: =?UTF-8?B?' . base64_encode($cfg['from_name']) . '?= <' . $cfg['from'] . '>',
        'To: ' . $to,
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $msg = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($html), 76, "\r\n")) . "\r\n.";
    if ($cmd($msg, [250]) === false) { fclose($fp); return false; }
    $cmd('QUIT', [221]);
    fclose($fp);
    return true;
}
