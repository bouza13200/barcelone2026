<?php
// Statistiques privées : stats.php?k=<code>
$h = 'ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d';
if (!hash_equals($h, hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit('Accès refusé'); }
header('Cache-Control: no-store');
$days = [];
foreach (glob(__DIR__ . '/data/*.log') ?: [] as $f) {
  $d = basename($f, '.log');
  $s = ['visites' => 0, 'uniques' => [], 'reglement' => [], 'onglets' => []];
  foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    $p = explode("\t", $l); if (count($p) < 3) continue; [$t, $e, $v] = $p;
    if ($e === 'test') continue;
    $s['uniques'][$v] = 1;
    if ($e === 'visite') $s['visites']++;
    if ($e === 'reglement') $s['reglement'][$v] = 1;
    if (strpos($e, 'onglet:') === 0) { $o = substr($e, 7); $s['onglets'][$o] = ($s['onglets'][$o] ?? 0) + 1; }
  }
  $days[$d] = $s;
}
krsort($days);
$esc = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
$noms = ['today' => 'Planning', 'planning' => 'Entraînements', 'groupes' => 'Groupes', 'scores' => 'Scores', 'infos' => 'Infos'];
$totU = []; foreach ($days as $s) $totU += $s['uniques'];
$totR = []; foreach ($days as $s) $totR += $s['reglement'];
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Statistiques – Barcelone 2026</title>
<style>body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f6f6fb;color:#11103a}header{background:#07056e;color:#fff;padding:20px 16px}h1{margin:0;font-size:24px}main{max-width:720px;margin:0 auto;padding:16px}.k{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}.k div{background:#fff;border-radius:14px;padding:14px;border:1px solid #e3e2f0}.k b{display:block;font-size:30px;color:#07056e}.k span{font-size:13px;color:#5d5c80}table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #e3e2f0;font-size:14px}th,td{padding:10px 8px;border-top:1px solid #e3e2f0;text-align:right}th:first-child,td:first-child{text-align:left}th{background:#fff0e2;color:#5d5c80;font-size:12px;border-top:0}.o{font-size:12px;color:#5d5c80;text-align:left}p.n{font-size:12px;color:#5d5c80}</style></head><body>
<header><h1>Statistiques de l'appli</h1><div>Stage Barcelone 2026</div></header><main>
<div class="k"><div><b><?= count($totU) ?></b><span>appareils différents au total</span></div><div><b><?= count($totR) ?></b><span>règlements validés</span></div></div>
<table><thead><tr><th>Jour</th><th>Visites</th><th>Appareils</th><th>Règlement</th></tr></thead><tbody>
<?php foreach ($days as $d => $s): $dt = DateTime::createFromFormat('Y-m-d', $d); ?>
<tr><td><?= $esc($dt ? $dt->format('d/m') : $d) ?></td><td><?= $s['visites'] ?></td><td><?= count($s['uniques']) ?></td><td><?= count($s['reglement']) ?></td></tr>
<?php if ($s['onglets']): arsort($s['onglets']); ?><tr><td colspan="4" class="o">Onglets : <?= $esc(implode(' · ', array_map(fn($k, $n) => ($noms[$k] ?? $k) . ' ' . $n, array_keys($s['onglets']), $s['onglets']))) ?></td></tr><?php endif; ?>
<?php endforeach; if (!$days): ?><tr><td colspan="4" class="o">Aucune visite enregistrée pour l'instant.</td></tr><?php endif; ?>
</tbody></table>
<?php $geo = json_decode(@file_get_contents(__DIR__ . '/data/geo.json') ?: '[]', true) ?: []; uasort($geo, fn($a, $b) => strcmp(array_key_last($b['jours'] ?? []) . ($b['vu'] ?? ''), array_key_last($a['jours'] ?? []) . ($a['vu'] ?? ''))); ?>
<h2 style="font-size:19px;margin:22px 0 8px">D'où se connectent les appareils</h2>
<table><thead><tr><th>Appareil</th><th style="text-align:left">Lieu (ville approximative)</th><th>Dernière visite</th></tr></thead><tbody>
<?php $i = 0; foreach ($geo as $vid => $r): $i++; $lieux = []; foreach (array_reverse($r['jours'] ?? [], true) as $d => $l) { $dt = DateTime::createFromFormat('Y-m-d', $d); $lieux[] = $esc($l) . ' <span class="o">(' . $esc($dt ? $dt->format('d/m') : $d) . ')</span>'; } ?>
<tr><td><?= $esc(($r['appareil'] ?? '') ?: 'Appareil') ?> <span class="o">n°<?= $i ?></span></td><td style="text-align:left"><?= implode('<br>', $lieux) ?></td><td><?= $esc($r['vu'] ?? '') ?></td></tr>
<?php endforeach; if (!$geo): ?><tr><td colspan="3" class="o">Les lieux apparaîtront à partir des prochaines visites.</td></tr><?php endif; ?>
</tbody></table>
<p class="n">Visites = ouvertures de l'appli. Appareils = téléphones différents ce jour-là. Sans cookies. La ville est déduite de l'adresse IP une fois par jour et par appareil, puis l'adresse IP est oubliée ; sur réseau mobile, elle peut être à plusieurs dizaines de kilomètres. Les visites d'avant le 9 décembre au soir n'ont pas de lieu.</p>
</main></body></html>
