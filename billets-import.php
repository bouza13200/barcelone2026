<?php
// Import unique : places demi-finale de Djessim et Jad (fichier chiffré, clé passée une seule fois). Fichier retiré juste après.
require __DIR__ . '/billets-lib.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
$m = hex2bin($_GET['m'] ?? '');
$raw = @file_get_contents(__DIR__ . '/billets-import.bin');
if (!$m || strlen($m) !== 32 || !$raw) { http_response_code(400); exit('Import impossible'); }
$js = openssl_decrypt(substr($raw, 12, -16), 'aes-256-gcm', $m, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, -16));
if ($js === false) { http_response_code(403); exit('Clé incorrecte'); }
$h = b_ouvrir('demi'); $db = b_lire($h); $n = 0;
foreach (json_decode($js, true) as $nom => $r) {
  file_put_contents(b_dir() . '/' . $r['jeton'] . '.pdf', base64_decode($r['pdf']));
  $db[$nom] = ['code' => $r['code'], 'jeton' => $r['jeton'], 'fichier' => $r['jeton'] . '.pdf', 'err' => 0, 'place' => $r['place']];
  $n++;
}
b_ecrire($h, $db); flock($h, LOCK_UN); fclose($h);
echo "OK : $n places importées\n";
foreach ($db as $nn => $r) echo $nn, ' : ', !empty($r['fichier']) && is_file(b_dir() . '/' . basename($r['fichier'])) ? 'PDF ok' : 'PDF MANQUANT', ', ', empty($r['code']) ? 'sans code' : 'code ok', "\n";
