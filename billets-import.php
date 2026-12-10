<?php
// Import unique des places de la demi-finale (fichier chiffré + clé passée une seule fois).
require __DIR__ . '/billets-lib.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('Accès refusé'); }
$m = hex2bin($_GET['m'] ?? '');
$raw = @file_get_contents(__DIR__ . '/billets-import.bin');
if (!$m || strlen($m) !== 32 || !$raw) { http_response_code(400); exit('Import impossible'); }
$js = openssl_decrypt(substr($raw, 12, -16), 'aes-256-gcm', $m, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, -16));
if ($js === false) { http_response_code(400); exit('Clé incorrecte'); }
$h = b_ouvrir('demi'); $db = b_lire($h); $n = 0;
foreach (json_decode($js, true) as $nom => $r) {
  file_put_contents(b_dir() . '/' . $r['jeton'] . '.pdf', base64_decode($r['pdf']));
  $db[$nom] = ['code' => $r['code'], 'jeton' => $r['jeton'], 'fichier' => $r['jeton'] . '.pdf', 'err' => 0, 'place' => $r['place']];
  $n++;
}
b_ecrire($h, $db); flock($h, LOCK_UN); fclose($h);
echo "OK : $n places de demi-finale importées";
