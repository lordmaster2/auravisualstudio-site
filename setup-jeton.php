<?php
// Usage unique : dépose le jeton Mail API hors du dossier public, puis ce fichier est supprimé du dépôt.
header('Content-Type: application/json');
$dest = dirname(__DIR__) . '/.aura_mail_token';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
if (!hash_equals('06cb97a7e851fda152fa9c7e576f500a7628c1084391019e57ee18538651ccce', hash('sha256', (string)($_POST['key'] ?? '')))) { http_response_code(403); exit('{"ok":false}'); }
$tok = trim((string)($_POST['token'] ?? ''));
if (strlen($tok) < 20) { http_response_code(422); exit('{"ok":false}'); }
$ok = file_put_contents($dest, $tok) !== false; @chmod($dest, 0600);
// test d'accès à l'API depuis le serveur
$ch = curl_init('https://api.mail.hostinger.com/api/v1/me');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok], CURLOPT_USERAGENT => 'aura-site/1.0', CURLOPT_TIMEOUT => 10]);
curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
echo json_encode(['ok' => $ok, 'api' => $code, 'outside_webroot' => strpos($dest, '/public_html') === false]);
