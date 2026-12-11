<?php
// Page privée de l'organisateur : billets-admin.php?k=<code des statistiques>
require __DIR__ . '/billets-lib.php';
$hk = 'ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d';
$k = $_GET['k'] ?? '';
if (!hash_equals($hk, hash('sha256', $k))) { http_response_code(403); exit('Accès refusé'); }
header('Cache-Control: no-store');
$esc = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
$msg = '';
$h = b_ouvrir(); $db = b_lire($h);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nom = $_POST['nom'] ?? '';
  $act = $_POST['act'] ?? '';
  if ($act === 'codes') {
    foreach (b_noms() as $n) if (empty($db[$n]['code'])) { $db[$n]['code'] = sprintf('%04d', random_int(0, 9999)); $db[$n]['jeton'] = $db[$n]['jeton'] ?? bin2hex(random_bytes(16)); }
    $msg = 'Codes créés pour ceux qui n\'en avaient pas.';
  } elseif (in_array($nom, b_noms(), true)) {
    $r = $db[$nom] ?? [];
    if (empty($r['jeton'])) $r['jeton'] = bin2hex(random_bytes(16));
    if ($act === 'suppr') {
      if (!empty($r['fichier'])) @unlink(b_dir() . '/' . basename($r['fichier']));
      unset($db[$nom]); $msg = "Place et code de $nom supprimés.";
    } else {
      $code = trim($_POST['code'] ?? '');
      $r['err'] = 0;
      if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9]{4,10}$/', $code)) $msg = "Code de $nom refusé : 4 à 10 chiffres ou lettres, sans espace.";
        else { $r['code'] = $code; $r['err'] = 0; }
      }
      $f = $_FILES['pdf'] ?? null;
      if ($f && $f['error'] === UPLOAD_ERR_OK) {
        $deb = file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($deb !== '%PDF-') $msg = "Le fichier envoyé pour $nom n'est pas un PDF.";
        else {
          if (!empty($r['fichier'])) @unlink(b_dir() . '/' . basename($r['fichier']));
          $r['fichier'] = $r['jeton'] . '.pdf';
          move_uploaded_file($f['tmp_name'], b_dir() . '/' . $r['fichier']);
        }
      } elseif ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) $msg = "Envoi du PDF de $nom impossible (fichier trop lourd ?).";
      $db[$nom] = $r;
      if (!$msg) $msg = "$nom enregistré.";
    }
  }
  b_ecrire($h, $db);
  flock($h, LOCK_UN); fclose($h);
  header('Location: billets-admin.php?k=' . rawurlencode($k) . (EV === 'demi' ? '&ev=demi' : '') . '&m=' . rawurlencode($msg)); exit;
}
flock($h, LOCK_UN); fclose($h);
$msg = $_GET['m'] ?? '';
$prets = 0; $liste = [];
foreach (b_noms() as $n) { $r = $db[$n] ?? []; if (!empty($r['fichier']) && !empty($r['code'])) $prets++; if (!empty($r['code'])) $liste[] = "$n : " . $r['code']; }
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Places de la finale – admin</title>
<style>body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f6f6fb;color:#11103a}header{background:#07056e;color:#fff;padding:20px 16px}h1{margin:0;font-size:24px}main{max-width:680px;margin:0 auto;padding:16px}
.c{background:#fff;border:1px solid #e3e2f0;border-radius:14px;padding:14px;margin-bottom:10px}.c h2{margin:0;font-size:18px;display:flex;justify-content:space-between;gap:8px}.ok{color:#2b8a3e;font-size:14px}.ko{color:#c92a2a;font-size:14px}
label{display:block;font-size:13px;color:#5d5c80;margin:10px 0 4px}input[type=text]{width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px 10px;border:1.5px solid #e3e2f0;border-radius:10px}input[type=file]{width:100%;font-size:14px}
button,.b{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 16px;border-radius:10px;border:0;background:#f58021;color:#fff;font:600 15px system-ui;margin-top:10px;text-decoration:none;cursor:pointer}.g{background:#fff;color:#07056e;border:1.5px solid #07056e}.r{background:#fff;color:#c92a2a;border:1.5px solid #c92a2a}
.row{display:flex;gap:8px;flex-wrap:wrap}.msg{background:#e6f4ea;border-radius:10px;padding:10px 12px;margin-bottom:12px}textarea{width:100%;box-sizing:border-box;min-height:180px;font:15px ui-monospace,monospace;border:1.5px solid #e3e2f0;border-radius:10px;padding:8px}p.t{color:#5d5c80;font-size:14px;margin:4px 0 0}</style></head><body>
<header><h1>Places de la <?= b_titre() ?></h1><nav style="margin:6px 0 8px;display:flex;gap:8px"><a href="?k=<?= rawurlencode($k) ?>" style="color:#fff;<?= EV === 'finale' ? 'font-weight:700;text-decoration:underline' : 'opacity:.75' ?>">Finale</a><a href="?k=<?= rawurlencode($k) ?>&amp;ev=demi" style="color:#fff;<?= EV === 'demi' ? 'font-weight:700;text-decoration:underline' : 'opacity:.75' ?>">Demi-finale</a></nav><div><?= $prets ?> / <?= count(b_noms()) ?> places prêtes à récupérer</div></header><main>
<?php if (!BILLETS_OUVERTS): ?><p class="msg" style="background:#fff4e6">Places masquées pour l'instant : les stagiaires voient « disponibles prochainement ». Codes et PDF sont conservés.</p><?php endif; ?>
<?php if ($msg): ?><p class="msg"><?= $esc($msg) ?></p><?php endif; ?>
<div class="c"><h2>Comment faire</h2><p class="t">Pour chaque stagiaire : choisis son code (4 à 10 chiffres ou lettres), ajoute le PDF de sa place, puis « Enregistrer ». Envoie-lui ensuite son code sur WhatsApp. Dans l'appli, il choisit son prénom, tape son code et télécharge sa place.</p>
<form method="post"><input type="hidden" name="ev" value="<?= EV ?>"><input type="hidden" name="act" value="codes"><button class="g">Créer des codes au hasard pour ceux qui n'en ont pas</button></form></div>
<?php foreach (b_noms() as $n): $r = $db[$n] ?? []; $pdf = !empty($r['fichier']) && is_file(b_dir() . '/' . basename($r['fichier'])); ?>
<div class="c"><h2><span><?= $esc($n) ?></span><span class="<?= $pdf && !empty($r['code']) ? 'ok' : 'ko' ?>"><?= $pdf && !empty($r['code']) ? 'Prête ✓' : (!$pdf ? 'PDF manquant' : 'Code manquant') ?></span></h2>
<?php if (!empty($r['place'])): ?><p class="t"><?= $esc($r['place']) ?></p><?php endif; ?>
<?php if (($r['err'] ?? 0) >= 3): ?><p class="ko">Bloqué après 3 codes faux : touche « Enregistrer » pour le débloquer.</p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="ev" value="<?= EV ?>"><input type="hidden" name="nom" value="<?= $esc($n) ?>">
<label>Code<?= !empty($r['code']) ? ' (actuel : <b>' . $esc($r['code']) . '</b>)' : '' ?></label><input type="text" name="code" autocomplete="off" autocapitalize="off" placeholder="<?= !empty($r['code']) ? 'Laisse vide pour garder le code actuel' : 'Par exemple 4821' ?>">
<label>PDF de sa place<?= $pdf ? ' (déjà ajouté, en choisir un autre pour le remplacer)' : '' ?></label><input type="file" name="pdf" accept="application/pdf,.pdf">
<div class="row"><button>Enregistrer</button><?php if ($pdf): ?><a class="b g" href="billet.php?d=<?= $esc($r['jeton']) ?>&amp;k=<?= rawurlencode($k) ?>">Voir le PDF</a><?php endif; ?></div></form>
<?php if ($r): ?><form method="post" onsubmit="return confirm('Supprimer la place et le code de <?= $esc($n) ?> ?')"><input type="hidden" name="ev" value="<?= EV ?>"><input type="hidden" name="nom" value="<?= $esc($n) ?>"><input type="hidden" name="act" value="suppr"><button class="r">Supprimer</button></form><?php endif; ?>
</div>
<?php endforeach; ?>
<div class="c"><h2>Codes à envoyer</h2><p class="t">Copie cette liste pour envoyer à chacun son code.</p><textarea readonly><?= $esc(implode("\n", $liste)) ?></textarea></div>
</main></body></html>
