<?php
// Mon niveau : enregistre le bilan de départ et le bilan final de chaque joueur (prénom + code à 4 chiffres).
// Les réponses sont dans data/niveau.json, jamais servi au public. Seuls le joueur et les coachs y ont accès.
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
const JOUEURS = ['Hichem','Djamel','Walid','Hocine','Jad','Badr','Kaïs','Bastien','Amine','Hafid','Dahou','Kemel','Yassine','Billel','Nel','Kader'];
const TESTS = ['Djessim test','Smaail test'];
function fail($c, $m) { http_response_code($c); echo json_encode(['err' => $m], JSON_UNESCAPED_UNICODE); exit; }
$tz = new DateTimeZone('Europe/Paris');
$now = new DateTime('now', $tz);
$OUV = new DateTime('2026-12-10 10:00', $tz);
$DEPFIN = new DateTime('2026-12-11 14:30', $tz);
$FINAL = new DateTime('2026-12-13 21:00', $tz);
$a = $_POST['a'] ?? '';
$nom = $_POST['nom'] ?? '';
$code = $_POST['code'] ?? '';
if (!in_array($nom, JOUEURS, true)) fail(400, 'Prénom inconnu');
$dir = __DIR__ . '/data';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$h = fopen($dir . '/niveau.json', 'c+');
if (!$h) fail(500, 'Enregistrement impossible');
flock($h, LOCK_EX);
$db = json_decode(stream_get_contents($h), true) ?: [];
$put = function ($db) use ($h) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($h); };
// les joueurs de test (organisateurs) peut être effacé à tout moment
if ($a === 'del') { if (!in_array($nom, TESTS, true)) fail(403, 'Non autorisé'); unset($db[$nom]); $put($db); echo '{"ok":1}'; exit; }
$norm = fn($x) => strtolower(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $x)));
$code = trim($code);
$r = $db[$nom] ?? ['code' => null, 'err' => 0, 'depart' => null, 'final' => null];
if (($r['err'] ?? 0) >= 10) fail(429, 'Trop d\'essais. Demande à Djessim ou à Smaïl de réinitialiser ton code.');
if ($r['code']) {
  // code personnel déjà choisi : le prénom ne suffit plus
  if (!preg_match('/^\d{4}$/', $code) || !password_verify($code, $r['code'])) { $r['err'] = ($r['err'] ?? 0) + 1; $db[$nom] = $r; $put($db); fail(403, 'Code incorrect pour ce prénom.'); }
} else {
  // première connexion : le code est le prénom
  if ($norm($code) === '' || $norm($code) !== $norm($nom)) { $r['err'] = ($r['err'] ?? 0) + 1; $db[$nom] = $r; $put($db); fail(403, 'La première fois, ton code est ton prénom.'); }
}
if (!empty($r['err'])) { $r['err'] = 0; $db[$nom] = $r; $put($db); }
if ($a === 'setcode') {
  $nv = $_POST['nouveau'] ?? '';
  if (!preg_match('/^\d{4}$/', $nv)) fail(400, 'Ton nouveau code doit avoir 4 chiffres.');
  $r['code'] = password_hash($nv, PASSWORD_DEFAULT); $r['err'] = 0; $db[$nom] = $r; $put($db);
  echo '{"ok":1}'; exit;
}
if (!$r['code']) {
  if ($a === 'save') fail(403, 'Choisis d\'abord ton code personnel.');
  echo '{"nouveau":1,"depart":null,"final":null}'; exit;
}
if ($a === 'save') {
  $ph = $_POST['phase'] ?? '';
  if ($ph !== 'depart' && $ph !== 'final') fail(400, 'Données invalides');
  $v = json_decode($_POST['v'] ?? '', true);
  if (!is_array($v) || count($v) !== 12) fail(400, 'Données invalides');
  foreach ($v as $x) if (!is_int($x) || $x < 0 || $x > 10) fail(400, 'Données invalides');
  if (!in_array($nom, TESTS, true)) {
    if ($ph === 'depart' && ($now < $OUV || $now >= $DEPFIN)) fail(409, 'Le bilan de départ est fermé : il n\'a pas pu être envoyé aux coachs.');
    if ($ph === 'final' && $now < $FINAL) fail(409, 'Le bilan final n\'est pas encore ouvert.');
    if ($r[$ph]) fail(409, 'Ce bilan était déjà enregistré.');
  }
  $r[$ph] = ['v' => $v, 't' => $now->format('Y-m-d H:i')];
  $db[$nom] = $r; $put($db);
}
echo json_encode(['depart' => $r['depart']['v'] ?? null, 'final' => $r['final']['v'] ?? null]);
