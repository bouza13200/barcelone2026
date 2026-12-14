<?php
// Récupération d'une place : POST nom + code -> lien de téléchargement ; GET d=<jeton> -> le PDF.
require __DIR__ . '/billets-lib.php';
header('Cache-Control: no-store');
if (isset($_GET['d'])) {
  $admin = hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''));
  $t = $_GET['d'];
  if (!preg_match('/^[a-f0-9]{32}$/', $t)) { http_response_code(404); exit('Lien invalide'); }
  foreach (['finale', 'demi'] as $ev) {
  $h = b_ouvrir($ev); $db = b_lire($h); flock($h, LOCK_UN); fclose($h);
  foreach ($db as $nom => $r) {
    if (($r['jeton'] ?? '') === $t && !empty($r['fichier'])) {
      if (!b_ouverts($ev) && !$admin) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Les places ne sont plus disponibles : le stage est terminé.'); }
      $f = b_dir() . '/' . basename($r['fichier']);
      if (!is_file($f)) break;
      header('Content-Type: application/pdf');
      header('Content-Length: ' . filesize($f));
      header('Content-Disposition: attachment; filename="place-' . ($ev === 'demi' ? 'demi-finale' : 'finale') . '-' . b_slug($nom) . '.pdf"');
      readfile($f); exit;
    }
  }
  }
  http_response_code(404); exit('Place introuvable');
}
header('Content-Type: application/json; charset=utf-8');
function fail($c, $m) { http_response_code($c); echo json_encode(['err' => $m], JSON_UNESCAPED_UNICODE); exit; }
if (!b_ouverts()) fail(403, 'Les places ne sont plus disponibles : le stage est terminé.');
$nom = $_POST['nom'] ?? ''; $code = strtoupper(preg_replace('/\s+/', '', $_POST['code'] ?? ''));
if (!in_array($nom, b_noms(), true)) fail(400, 'Choisis ton prénom.');
if ($code === '') fail(400, 'Entre ton code.');
$h = b_ouvrir(); $db = b_lire($h); $r = $db[$nom] ?? null;
if (!$r || empty($r['fichier']) || empty($r['code'])) fail(404, 'Ta place n\'est pas encore disponible. Réessaie un peu plus tard.');
if (($r['err'] ?? 0) >= 3) fail(429, 'Ta place est bloquée après 3 codes faux : demande à Smaïl ou à Djessim de la débloquer.');
if (!hash_equals(strtoupper((string)$r['code']), $code)) { $db[$nom]['err'] = ($r['err'] ?? 0) + 1; b_ecrire($h, $db); $reste = 3 - $db[$nom]['err']; fail(403, $reste > 0 ? "Code incorrect. Vérifie le code reçu sur WhatsApp ($reste essai" . ($reste > 1 ? 's' : '') . " restant" . ($reste > 1 ? 's' : '') . ")." : 'Code incorrect. Ta place est bloquée : demande à Smaïl ou à Djessim de la débloquer.'); }
if (!empty($r['err'])) { $db[$nom]['err'] = 0; b_ecrire($h, $db); }
echo json_encode(['url' => 'billet.php?d=' . $r['jeton'], 'place' => $r['place'] ?? ''], JSON_UNESCAPED_UNICODE);
