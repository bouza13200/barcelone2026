<?php
// Avis de fin de stage, anonyme : ni prénom, ni identifiant d'appareil, ni adresse IP ; seule la date du jour est gardée.
header('Cache-Control: no-store'); header('Content-Type: application/json; charset=utf-8');
function fail($c, $m) { http_response_code($c); echo json_encode(['err' => $m], JSON_UNESCAPED_UNICODE); exit; }
$tz = new DateTimeZone('Europe/Paris'); $now = new DateTime('now', $tz);
if ($now < new DateTime('2026-12-13 21:00', $tz)) fail(409, 'Le questionnaire ouvrira dimanche soir.');
if ($now > new DateTime('2027-01-31 23:59', $tz)) fail(409, 'Le questionnaire est fermé.');
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) fail(400, 'Données invalides.');
$NOTES = ['global','org','entr','matchs','club','hotel','resto','masters','groupe','appli','prix'];
$TXT = ['aime','ameliorer','envie','libre','autre','servautre'];
$CH = ['revenir','servplus','services','plus','duree'];
$txt = fn($v, $max) => is_string($v) ? mb_substr(trim(strip_tags($v)), 0, $max) : '';
$r = ['date' => $now->format('Y-m-d'), 'n' => [], 'c' => [], 'ch' => [], 't' => []];
foreach ($NOTES as $k) { $v = $in['n'][$k] ?? null; if (is_int($v) && $v >= 1 && $v <= 5) $r['n'][$k] = $v; }
$v = $in['n']['nps'] ?? null; if (is_int($v) && $v >= 0 && $v <= 10) $r['n']['nps'] = $v;
if (empty($r['n']['global'])) fail(400, 'Donne au moins ta note globale.');
foreach ($NOTES as $k) { $c = $txt($in['c'][$k] ?? '', 600); if ($c !== '') $r['c'][$k] = $c; }
foreach ($CH as $k) { $v = $in['ch'][$k] ?? null; if (is_string($v)) $r['ch'][$k] = $txt($v, 80); elseif (is_array($v)) $r['ch'][$k] = array_slice(array_values(array_filter(array_map(fn($x) => $txt($x, 80), $v))), 0, 12); }
foreach ($TXT as $k) { $c = $txt($in['t'][$k] ?? '', 1500); if ($c !== '') $r['t'][$k] = $c; }
$b = $in['budget'] ?? null; if (is_int($b) && $b >= 50 && $b <= 20000) $r['budget'] = $b;
$dir = __DIR__ . '/data'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
$h = fopen($dir . '/avis.json', 'c+'); if (!$h) fail(500, 'Envoi impossible.');
flock($h, LOCK_EX); $db = json_decode(stream_get_contents($h), true) ?: [];
if (count($db) >= 200) fail(429, 'Trop de réponses.');
$db[] = $r; ftruncate($h, 0); rewind($h); fwrite($h, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($h);
echo '{"ok":1}';
