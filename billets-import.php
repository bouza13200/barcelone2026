<?php
// Import unique des 18 places de la finale (fichier chiffré billets-import.bin + clé passée une seule fois).
require __DIR__ . '/billets-lib.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('Accès refusé'); }
$m = hex2bin($_GET['m'] ?? '');
$raw = @file_get_contents(__DIR__ . '/billets-import.bin');
if (!$m || strlen($m) !== 32 || !$raw) { http_response_code(400); exit('Import impossible'); }
$iv = substr($raw, 0, 12); $tag = substr($raw, -16); $ct = substr($raw, 12, -16);
$js = openssl_decrypt($ct, 'aes-256-gcm', $m, OPENSSL_RAW_DATA, $iv, $tag);
if ($js === false) { http_response_code(400); exit('Clé incorrecte'); }
$in = json_decode($js, true);
$PLACES = [
  'Hichem' => 'Secteur 211 · Rang 23 · Siège 1',
  'Djamel' => 'Secteur 211 · Rang 23 · Siège 3',
  'Walid' => 'Secteur 211 · Rang 23 · Siège 5',
  'Hocine' => 'Secteur 211 · Rang 23 · Siège 7',
  'Bastien' => 'Secteur 211 · Rang 24 · Siège 1',
  'Amine' => 'Secteur 211 · Rang 24 · Siège 3',
  'Hafid' => 'Secteur 211 · Rang 24 · Siège 5',
  'Billel' => 'Secteur 211 · Rang 24 · Siège 7',
  'Mohand' => 'Secteur 211 · Rang 25 · Siège 1',
  'Jad' => 'Secteur 211 · Rang 26 · Siège 1',
  'Badr' => 'Secteur 211 · Rang 26 · Siège 3',
  'Kaïs' => 'Secteur 211 · Rang 26 · Siège 5',
  'Dahou' => 'Secteur 211 · Rang 27 · Siège 1',
  'Kemel' => 'Secteur 211 · Rang 27 · Siège 3',
  'Yassine' => 'Secteur 211 · Rang 27 · Siège 5',
  'Nel' => 'Secteur 211 · Rang 28 · Siège 1',
  'Smaïl' => 'Secteur 211 · Rang 28 · Siège 3',
  'Djessim' => 'Secteur 211 · Rang 28 · Siège 5'
];
$h = b_ouvrir(); $db = b_lire($h); $n = 0;
foreach ($in as $nom => $r) {
  $old = $db[$nom]['fichier'] ?? null;
  if ($old && $old !== $r['jeton'] . '.pdf') @unlink(b_dir() . '/' . basename($old));
  file_put_contents(b_dir() . '/' . $r['jeton'] . '.pdf', base64_decode($r['pdf']));
  $db[$nom] = ['code' => $r['code'], 'jeton' => $r['jeton'], 'fichier' => $r['jeton'] . '.pdf', 'err' => 0, 'place' => $PLACES[$nom] ?? ''];
  $n++;
}
b_ecrire($h, $db); flock($h, LOCK_UN); fclose($h);
echo "OK : $n places importées";
