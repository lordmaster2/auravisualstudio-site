<?php
// Formulaire d'audit -> contact@auravisualstudio.fr
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
function out($code, $arr) { http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false]);

$f = fn($k, $max = 300) => trim(mb_substr(str_replace(["\r", "\0"], '', (string)($_POST[$k] ?? '')), 0, $max));
// Anti-spam : champ piège rempli -> on fait semblant d'accepter
if ($f('site_web') !== '') out(200, ['ok' => true]);

$nom = $f('nom', 120); $email = $f('email', 160);
if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) out(422, ['ok' => false, 'error' => 'Merci d’indiquer au moins votre nom et un e-mail valide.']);

// Limite simple : 5 envois par IP et par heure
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$rl = sys_get_temp_dir() . '/aura_rl_' . md5($ip);
$hits = array_filter((array)@json_decode(@file_get_contents($rl), true), fn($x) => $x > time() - 3600);
if (count($hits) >= 5) out(429, ['ok' => false, 'error' => 'Trop d’envois depuis votre connexion. Écrivez-nous directement à contact@auravisualstudio.fr.']);
$hits[] = time(); @file_put_contents($rl, json_encode(array_values($hits)));

$ent = $f('entreprise', 160);
$lines = [
  'Nom : ' . $nom,
  'Entreprise : ' . $ent,
  'E-mail : ' . $email,
  'Téléphone : ' . $f('tel', 40),
  'Secteur : ' . $f('secteur', 80),
  'Objectif : ' . $f('objectif', 80),
  'Instagram / site : ' . $f('lien', 200),
  '',
  'Message :',
  $f('message', 4000),
  '',
  '—',
  'Envoyé depuis auravisualstudio.fr (' . ($_SERVER['HTTP_REFERER'] ?? '') . ') le ' . date('d/m/Y H:i'),
];
$to = 'contact@auravisualstudio.fr';
$subject = "Demande d'audit — " . ($ent !== '' ? $ent : $nom);
$text = implode("\n", $lines);
$h = fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8');
$html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222">'
  . '<p style="font-size:16px;margin:0 0 12px"><strong>Nouvelle demande d’audit</strong> — répondre à : <a href="mailto:' . $h($email) . '?subject=' . rawurlencode('Re: ' . $subject) . '">' . $h($email) . '</a></p>'
  . '<pre style="font-family:inherit;white-space:pre-wrap;margin:0">' . $h($text) . '</pre></div>';

// 1) Envoi via la Mail API Hostinger (signé DKIM, arrive en boîte de réception)
$sent = false;
$tokFile = dirname(__DIR__) . '/.aura_mail_token';
if (is_readable($tokFile) && function_exists('curl_init')) {
  $tok = trim(file_get_contents($tokFile));
  $payload = json_encode(['to' => [$to], 'displayName' => 'Site Aura Visual Studio', 'subject' => $subject . ' · ' . $email, 'text' => "Répondre à : $email\n\n" . $text, 'html' => $html], JSON_UNESCAPED_UNICODE);
  $ch = curl_init('https://api.mail.hostinger.com/api/v1/mailboxes/AC305adbba457a6b5903abddc89d47/send');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_USERAGENT => 'aura-site/1.0',
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'Accept: application/json']]);
  curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $sent = $code >= 200 && $code < 300;
}
// 2) Secours : mail() PHP
if (!$sent) {
  $enc = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
  $safeName = preg_replace('/[^\p{L}\p{N} .\'-]/u', '', $nom);
  $headers = implode("\r\n", ['From: ' . $enc('Site Aura Visual Studio') . ' <contact@auravisualstudio.fr>', 'Reply-To: ' . $enc($safeName) . ' <' . $email . '>',
    'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit']);
  $sent = @mail($to, $enc($subject), $text, $headers, '-fcontact@auravisualstudio.fr');
}
// 3) Journal hors dossier public (aucune demande perdue)
@file_put_contents(dirname(__DIR__) . '/aura_demandes.log', date('c') . ' | ' . ($sent ? 'OK' : 'ECHEC') . ' | ' . str_replace("\n", ' ¦ ', $text) . "\n", FILE_APPEND | LOCK_EX);
out($sent ? 200 : 500, ['ok' => $sent]);
