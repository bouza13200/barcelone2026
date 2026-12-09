<?php
// Remplacement unique des codes des places (codes passés une seule fois dans l'adresse, jamais dans le dépôt).
require __DIR__ . '/billets-lib.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('Accès refusé'); }
$in = json_decode(base64_decode(strtr($_GET['d'] ?? '', '-_', '+/')), true);
if (!is_array($in)) { http_response_code(400); exit('Données invalides'); }
$h = b_ouvrir(); $db = b_lire($h); $n = 0;
foreach ($in as $nom => $c) {
  if (!isset($db[$nom]) || !preg_match('/^[A-Z][0-9]{8}$/', $c)) continue;
  $db[$nom]['code'] = $c; $db[$nom]['err'] = 0; $n++;
}
b_ecrire($h, $db); flock($h, LOCK_UN); fclose($h);
echo "OK : $n codes remplacés";
