<?php
// Résultats du questionnaire de fin de stage : avis-resultats.php?k=<code des statistiques>
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('Accès refusé'); }
header('Cache-Control: no-store');
$db = json_decode(@file_get_contents(__DIR__ . '/data/avis.json') ?: '[]', true) ?: [];
$e = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
$fr = fn($x) => str_replace('.', ',', (string)$x);
$NOTES = ['global' => 'Note globale du stage', 'org' => "L'organisation générale", 'entr' => 'Les entraînements et le coaching', 'matchs' => 'Les matchs supervisés et le classement', 'club' => 'Le club', 'hotel' => "L'hôtel", 'resto' => 'Les restaurants du soir', 'masters' => 'Le Masters', 'groupe' => "L'ambiance du groupe", 'appli' => "L'application de suivi du stage", 'prix' => 'Le rapport qualité / prix'];
$CH = ['revenir' => 'Reviendrait à un prochain stage', 'servplus' => 'Prêt à payer plus pour davantage de services', 'services' => 'Services qui intéressent (plusieurs choix)', 'plus' => 'Aimerait d\'autre (plusieurs choix)', 'duree' => 'Durée idéale'];
$TXT = ['aime' => 'Ce qu\'ils ont préféré', 'ameliorer' => 'À améliorer en priorité', 'servautre' => 'Autres services qui les intéresseraient', 'autre' => 'Autres idées pour le prochain stage', 'envie' => 'Destinations ou périodes qui font envie', 'libre' => 'Derniers mots'];
$n = count($db);
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Avis du stage – résultats</title>
<style>body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f6f6fb;color:#11103a}header{background:#07056e;color:#fff;padding:20px 16px}h1{margin:0;font-size:24px}main{max-width:720px;margin:0 auto;padding:16px}
.c{background:#fff;border:1px solid #e3e2f0;border-radius:14px;padding:14px;margin-bottom:12px}h2{font-size:19px;margin:0 0 10px}.row{display:grid;grid-template-columns:1fr 70px;gap:10px;align-items:center;padding:8px 0;border-top:1px solid #eee}.row:first-of-type{border-top:0}
.bar{height:8px;background:#eee;border-radius:5px;overflow:hidden;margin-top:4px}.bar i{display:block;height:100%;background:#f58021}.v{text-align:right;font-weight:700;font-variant-numeric:tabular-nums}.v small{display:block;font-weight:400;color:#5d5c80;font-size:12px}
.big{font-size:40px;font-weight:800}.m{color:#5d5c80;font-size:14px}blockquote{margin:8px 0;padding:8px 12px;background:#f6f6fb;border-left:3px solid #f58021;border-radius:6px;white-space:pre-wrap}details summary{cursor:pointer;color:#07056e;font-size:14px;margin-top:4px}</style></head><body>
<header><h1>Avis du stage Barcelone 2026</h1><div><?= $n ?> réponse<?= $n > 1 ? 's' : '' ?> · anonymes</div></header><main>
<?php if (!$n): ?><div class="c">Aucune réponse pour l'instant. Le questionnaire s'ouvre dimanche à 21h.</div><?php else:
$moy = function ($k) use ($db) { $v = array_filter(array_map(fn($r) => $r['n'][$k] ?? null, $db), 'is_int'); return $v ? [round(array_sum($v) / count($v), 1), count($v)] : [null, 0]; };
$nps = array_filter(array_map(fn($r) => $r['n']['nps'] ?? null, $db), 'is_int');
[$g, $gc] = $moy('global'); ?>
<div class="c"><h2>En résumé</h2><div class="big"><?= $fr($g) ?> / 5</div><div class="m">Note globale moyenne (<?= $gc ?> réponses)</div>
<?php if ($nps): $pro = count(array_filter($nps, fn($x) => $x >= 9)); $det = count(array_filter($nps, fn($x) => $x <= 6)); ?><p style="margin:10px 0 0">Recommandation à un ami : <b><?= $fr(round(array_sum($nps) / count($nps), 1)) ?> / 10</b> en moyenne · <?= $pro ?> très enthousiastes (9-10), <?= $det ?> réservés (0-6)</p><?php endif; ?></div>
<div class="c"><h2>Notes point par point (sur 5)</h2>
<?php foreach ($NOTES as $k => $l): if ($k === 'global') continue; [$m, $c] = $moy($k); $com = array_values(array_filter(array_map(fn($r) => $r['c'][$k] ?? null, $db))); ?>
<div class="row"><div><?= $e($l) ?><div class="bar"><i style="width:<?= $m ? $m / 5 * 100 : 0 ?>%"></i></div><?php if ($com): ?><details><summary><?= count($com) ?> commentaire<?= count($com) > 1 ? 's' : '' ?></summary><?php foreach ($com as $x): ?><blockquote><?= $e($x) ?></blockquote><?php endforeach; ?></details><?php endif; ?></div><div class="v"><?= $m === null ? '–' : $fr($m) ?><small><?= $c ?> notes</small></div></div>
<?php endforeach; ?></div>
<div class="c"><h2>Les choix</h2>
<?php foreach ($CH as $k => $l): $cpt = []; foreach ($db as $r) { $v = $r['ch'][$k] ?? null; foreach ((array)$v as $o) if ($o !== '') $cpt[$o] = ($cpt[$o] ?? 0) + 1; } arsort($cpt); ?>
<p style="margin:14px 0 4px;font-weight:700"><?= $e($l) ?></p><?php if (!$cpt): ?><p class="m">Pas de réponse.</p><?php endif; foreach ($cpt as $o => $c): ?>
<div class="row"><div><?= $e($o) ?><div class="bar"><i style="width:<?= round($c / $n * 100) ?>%"></i></div></div><div class="v"><?= $c ?><small><?= round($c / $n * 100) ?> %</small></div></div><?php endforeach; endforeach; ?></div>
<?php $bud = array_values(array_filter(array_map(fn($r) => $r['budget'] ?? null, $db), 'is_int')); sort($bud); ?>
<div class="c"><h2>Budget maximum pour un stage haut de gamme</h2><?php if (!$bud): ?><p class="m">Pas de réponse.</p><?php else: $mid = $bud[intdiv(count($bud), 2)]; ?>
<div class="big"><?= number_format(round(array_sum($bud) / count($bud)), 0, ',', ' ') ?> €</div><div class="m">en moyenne (<?= count($bud) ?> réponses) · médiane <?= number_format($mid, 0, ',', ' ') ?> € · de <?= number_format($bud[0], 0, ',', ' ') ?> à <?= number_format(end($bud), 0, ',', ' ') ?> €</div>
<p class="m" style="margin-top:8px">Toutes les réponses : <?= implode(' · ', array_map(fn($x) => number_format($x, 0, ',', ' ') . ' €', $bud)) ?></p><?php endif; ?></div>
<?php foreach ($TXT as $k => $l): $t = array_values(array_filter(array_map(fn($r) => $r['t'][$k] ?? null, $db))); if (!$t) continue; ?>
<div class="c"><h2><?= $e($l) ?> (<?= count($t) ?>)</h2><?php foreach ($t as $x): ?><blockquote><?= $e($x) ?></blockquote><?php endforeach; ?></div>
<?php endforeach; endif; ?>
</main></body></html>
