<?php
// Page privée des coachs : niveau-coach.php?k=<code des statistiques>
$h = 'ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d';
$k = $_GET['k'] ?? '';
if (!hash_equals($h, hash('sha256', $k))) { http_response_code(403); exit('Accès refusé'); }
header('Cache-Control: no-store');
$f = __DIR__ . '/data/niveau.json';
$Q = ['Coup droit','Revers','Jeu','Retour','Vitre de fond','Double vitres','Lob','Volée','Bandeja ou víbora','Finition','Placement','Choix du coup'];
$fh = @fopen($f, 'c+');
$db = [];
if ($fh) {
  flock($fh, LOCK_EX);
  $db = json_decode(stream_get_contents($fh), true) ?: [];
  $act = $_GET['reset'] ?? $_GET['del'] ?? null;
  if ($act !== null && isset($db[$act])) {
    if (isset($_GET['reset'])) { $db[$act]['code'] = null; $db[$act]['err'] = 0; } else unset($db[$act]);
    ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($fh);
    flock($fh, LOCK_UN); fclose($fh);
    header('Location: niveau-coach.php?k=' . rawurlencode($k)); exit;
  }
  flock($fh, LOCK_UN); fclose($fh);
}
$test = fn($n) => substr($n, -5) === ' test' || $n === 'Test';
$esc = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
$moy = fn($v) => $v ? round(array_sum($v) / count($v), 1) : null;
$fr = fn($n) => $n === null ? '–' : str_replace('.', ',', (string)$n);
uksort($db, fn($a, $b) => $test($a) <=> $test($b) ?: strcoll($a, $b));
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Niveaux – Barcelone 2026</title>
<style>body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f6f6fb;color:#11103a}header{background:#07056e;color:#fff;padding:20px 16px}h1{margin:0;font-size:24px}main{max-width:760px;margin:0 auto;padding:16px}
details{background:#fff;border:1px solid #e3e2f0;border-radius:14px;margin-bottom:10px}summary{display:grid;grid-template-columns:1fr auto auto auto;gap:12px;align-items:center;padding:14px;cursor:pointer;list-style:none}summary::-webkit-details-marker{display:none}
summary b{font-size:17px}.n{font-variant-numeric:tabular-nums;text-align:right;min-width:52px}.n small{display:block;font-size:11px;color:#5d5c80}.g{color:#f58021;font-weight:700}
table{width:100%;border-collapse:collapse;font-size:14px}td,th{padding:7px 14px;border-top:1px solid #e3e2f0;text-align:right}td:first-child,th:first-child{text-align:left}th{font-size:12px;color:#5d5c80}
.act{padding:10px 14px;border-top:1px solid #e3e2f0;font-size:13px;display:flex;gap:16px}.act a{color:#07056e}.act a.del{color:#c92a2a}p.n0{font-size:13px;color:#5d5c80;text-align:left}.t{font-size:12px;color:#5d5c80}</style></head><body>
<header><h1>Niveaux des stagiaires</h1><div>Stage Barcelone 2026 · page réservée aux coachs</div></header><main>
<p class="n0"><?= count(array_filter(array_keys($db), fn($n) => !$test($n))) ?> stagiaire(s) ont répondu. Touchez un prénom pour voir le détail.</p>
<?php foreach ($db as $nom => $r): $d = $r['depart']['v'] ?? null; $fi = $r['final']['v'] ?? null; $md = $moy($d); $mf = $moy($fi); ?>
<details><summary><b><?= $esc($nom) ?><?= $test($nom) ? ' <span class="t">(essai organisateur)</span>' : '' ?></b><span class="n"><?= $fr($md) ?><small>départ</small></span><span class="n"><?= $fr($mf) ?><small>final</small></span><span class="n g"><?= ($md !== null && $mf !== null) ? (($mf - $md >= 0 ? '+' : '') . $fr(round($mf - $md, 1))) : '' ?><small>gain</small></span></summary>
<table><thead><tr><th>Compétence</th><th>Départ</th><th>Final</th></tr></thead><tbody>
<?php foreach ($Q as $i => $q): ?><tr><td><?= $esc($q) ?></td><td><?= $d ? $d[$i] : '–' ?></td><td><?= $fi ? $fi[$i] : '–' ?></td></tr><?php endforeach; ?>
</tbody></table>
<div class="act"><span class="t"><?= $esc(trim(($r['depart']['t'] ?? '') . ($r['final']['t'] ?? '' ? ' · ' . $r['final']['t'] : ''), ' ·')) ?></span><a href="?k=<?= rawurlencode($k) ?>&amp;reset=<?= rawurlencode($nom) ?>" onclick="return confirm('Réinitialiser le code de <?= $esc($nom) ?> ? Il pourra en choisir un nouveau.')">Réinitialiser le code</a><a class="del" href="?k=<?= rawurlencode($k) ?>&amp;del=<?= rawurlencode($nom) ?>" onclick="return confirm('Effacer tous les résultats de <?= $esc($nom) ?> ?')">Effacer</a></div></details>
<?php endforeach; if (!$db): ?><p class="n0">Aucun bilan pour l'instant.</p><?php endif; ?>
</main></body></html>
