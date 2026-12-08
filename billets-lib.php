<?php
// Places de la finale : fichiers et codes dans data/ (jamais dans le dépôt, jamais servis directement).
const BILLETS_NOMS = ['Kemel','Walid','Hichem','Djamel','Hafid','Bastien','Badr','Yassine','Kaïs','Dahou','Hocine','Jad','Amine','Billel','Nel','Smaïl','Djessim','Mohand'];
function b_dir() { $d = __DIR__ . '/data/billets'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function b_lire($h) { rewind($h); return json_decode(stream_get_contents($h), true) ?: []; }
function b_ecrire($h, $db) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($db, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); fflush($h); }
function b_ouvrir() { b_dir(); $h = fopen(__DIR__ . '/data/billets.json', 'c+'); flock($h, LOCK_EX); return $h; }
function b_slug($n) { return preg_replace('/[^A-Za-z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $n)); }
