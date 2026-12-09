<?php
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit; }
header('Content-Type: text/plain; charset=utf-8');
$home = dirname(__DIR__, 4);
echo "home=$home\n";
foreach (["$home/logs", "$home/logs/*", "$home/domains/daoudpadel-barcelone2026.com/logs", "$home/domains/daoudpadel-barcelone2026.com/logs/*", "$home/access-logs", "$home/access-logs/*", "$home/.logs/*"] as $p) {
  foreach (glob($p) ?: [] as $f) echo $f, is_dir($f) ? '/' : '', is_file($f) ? ' ' . filesize($f) . ' o ' . (is_readable($f) ? 'lisible' : 'illisible') : '', "\n";
}
echo "REMOTE_ADDR=", $_SERVER['REMOTE_ADDR'] ?? '', " XFF=", $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '', " CC=", $_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['HTTP_X_COUNTRY_CODE'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? '', "\n";
echo "allow_url_fopen=", ini_get('allow_url_fopen'), " curl=", function_exists('curl_init') ? 1 : 0, "\n";
