<?php
// Compteur de visites sans cookies : enregistre l'heure, l'évènement et un identifiant aléatoire de l'appareil.
header('Cache-Control: no-store');
$e = preg_replace('/[^a-z0-9:_-]/i', '', substr($_POST['e'] ?? $_GET['e'] ?? '', 0, 40));
$v = preg_replace('/[^a-z0-9]/i', '', substr($_POST['v'] ?? $_GET['v'] ?? '', 0, 24));
if ($e === '' || $v === '') { http_response_code(400); exit; }
$dir = __DIR__ . '/data';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
$now = new DateTime('now', new DateTimeZone('Europe/Paris'));
@file_put_contents($dir . '/' . $now->format('Y-m-d') . '.log', $now->format('H:i:s') . "\t" . $e . "\t" . $v . "\n", FILE_APPEND | LOCK_EX);
http_response_code(204);
