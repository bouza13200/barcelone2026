<?php
if (!hash_equals('ec0e1e75852d254f051850580325bcbffe0a0067b818f8bcc36f0fe34d07814d', hash('sha256', $_GET['k'] ?? ''))) { http_response_code(403); exit; }
header('Content-Type: text/plain; charset=utf-8');
foreach (['https://ipwho.is/8.8.8.8?lang=fr&fields=success,city,country', 'http://ip-api.com/json/8.8.8.8?lang=fr&fields=status,city,country'] as $u) {
  $c = curl_init($u); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4]); $o = curl_exec($c); echo $u, ' => ', $o ?: ('ERREUR ' . curl_error($c)), "\n"; curl_close($c);
}
