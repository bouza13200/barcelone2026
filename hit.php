<?php
// Compteur de visites sans cookies : enregistre l'heure, l'évènement et un identifiant aléatoire de l'appareil.
// Une fois par jour et par appareil, la ville approximative est déduite de l'adresse IP ; l'adresse IP n'est jamais enregistrée.
header('Cache-Control: no-store');
$e = preg_replace('/[^a-z0-9:_-]/i', '', substr($_POST['e'] ?? $_GET['e'] ?? '', 0, 40));
$v = preg_replace('/[^a-z0-9]/i', '', substr($_POST['v'] ?? $_GET['v'] ?? '', 0, 24));
if ($e === '' || $v === '') { http_response_code(400); exit; }
$dir = __DIR__ . '/data';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
$now = new DateTime('now', new DateTimeZone('Europe/Paris'));
$jour = $now->format('Y-m-d');
@file_put_contents($dir . '/' . $jour . '.log', $now->format('H:i:s') . "\t" . $e . "\t" . $v . "\n", FILE_APPEND | LOCK_EX);
http_response_code(204);
if ($e === 'test') exit;
// réponse envoyée, la localisation se fait ensuite sans faire attendre le téléphone
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
$h = @fopen($dir . '/geo.json', 'c+');
if (!$h) exit;
flock($h, LOCK_EX);
$geo = json_decode(stream_get_contents($h), true) ?: [];
$r = $geo[$v] ?? ['appareil' => '', 'jours' => []];
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$r['appareil'] = preg_match('/iPhone/i', $ua) ? 'iPhone' : (preg_match('/iPad/i', $ua) ? 'iPad' : (preg_match('/Android/i', $ua) ? 'Android' : (preg_match('/Windows|Macintosh|Linux/i', $ua) ? 'Ordinateur' : 'Autre')));
if (!isset($r['jours'][$jour])) {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $lieu = '';
  if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
    $get = function ($url) { $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2]); $o = curl_exec($c); curl_close($c); return $o ? json_decode($o, true) : null; };
    $j = $get('https://ipwho.is/' . rawurlencode($ip) . '?lang=fr&fields=success,city,region,country');
    if (!empty($j['success'])) $lieu = trim(($j['city'] ?? '') . ', ' . ($j['country'] ?? ''), ', ');
    else {
      $j = $get('http://ip-api.com/json/' . rawurlencode($ip) . '?lang=fr&fields=status,city,country');
      if (($j['status'] ?? '') === 'success') $lieu = trim(($j['city'] ?? '') . ', ' . ($j['country'] ?? ''), ', ');
    }
  }
  $r['jours'][$jour] = $lieu ?: 'Lieu inconnu';
}
$r['vu'] = $now->format('d/m H:i');
$geo[$v] = $r;
ftruncate($h, 0); rewind($h); fwrite($h, json_encode($geo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($h);
