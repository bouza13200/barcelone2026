<?php
// Places du Masters (finale et demi-finale) : fichiers et codes dans data/ (jamais dans le dépôt, jamais servis directement).
const BILLETS_NOMS = ['Kemel','Walid','Hichem','Djamel','Hafid','Bastien','Yassine','Kaïs','Dahou','Hocine','Jad','Amine','Billel','Nel','Smaïl','Djessim','Mohand'];
function b_dir() { $d = __DIR__ . '/data/billets'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function b_lire($h) { rewind($h); return json_decode(stream_get_contents($h), true) ?: []; }
function b_ecrire($h, $db) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($h); }
// Interrupteur : false = places masquées (« disponibles prochainement »), true = récupérables avec le code.
const BILLETS_OUVERTURE = 1797170400; // dimanche 13 déc. 2026, 15h00 (heure de Barcelone)
define('BILLETS_OUVERTS', false); // stage terminé : places fermées (l'admin peut toujours télécharger)
const BILLETS_DEMI = ['Kaïs','Bastien','Dahou','Amine','Kemel','Djessim','Jad'];
const BILLETS_OUVERTS_DEMI = false;
function b_ouverts($ev = EV) { return $ev === 'demi' ? BILLETS_OUVERTS_DEMI : BILLETS_OUVERTS; }
define('EV', (($_GET['ev'] ?? $_POST['ev'] ?? '') === 'demi') ? 'demi' : 'finale');
function b_noms($ev = EV) { return $ev === 'demi' ? BILLETS_DEMI : BILLETS_NOMS; }
function b_titre($ev = EV) { return $ev === 'demi' ? 'demi-finale' : 'finale'; }
function b_ouvrir($ev = EV) { b_dir(); $h = fopen(__DIR__ . '/data/' . ($ev === 'demi' ? 'billets-demi.json' : 'billets.json'), 'c+'); flock($h, LOCK_EX); return $h; }
function b_slug($n) { return preg_replace('/[^A-Za-z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $n)); }
