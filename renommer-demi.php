<?php
// Import ponctuel : la place demi-finale de Djessim passe à Kaïs, avec un nouveau code. Fichier retiré juste après.
require __DIR__ . '/billets-lib.php';
header('Content-Type: text/plain; charset=utf-8');
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('non'); }
$c = strtoupper($_GET['c'] ?? ''); if (!preg_match('/^[A-Z][0-9]{8}$/', $c)) exit('code invalide');
$h = b_ouvrir('demi'); $db = b_lire($h);
if (isset($db['Djessim'])) { $db['Kaïs'] = $db['Djessim']; unset($db['Djessim']); }
if (!isset($db['Kaïs'])) { flock($h, LOCK_UN); exit('pas de place Kaïs'); }
$db['Kaïs']['code'] = $c; $db['Kaïs']['err'] = 0; b_ecrire($h, $db); flock($h, LOCK_UN); fclose($h);
foreach ($db as $n => $r) echo $n, ' : ', !empty($r['fichier']) && is_file(b_dir() . '/' . basename($r['fichier'])) ? 'PDF ok' : 'PDF MANQUANT', ' ', empty($r['code']) ? 'sans code' : 'code ok', ' ', $r['place'] ?? '', "\n";
