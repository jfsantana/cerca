<?php
declare(strict_types=1);
// /f/<token>/contacto/<n>.vcf  -> tarjeta de contacto generada desde la BD
require __DIR__ . '/src/bootstrap.php';
$token = (string) ($_GET['t'] ?? ''); $pos = (int) ($_GET['i'] ?? 0);
$c = preg_match('/^[a-f0-9]{32}$/', $token) ? Db::one("SELECT c.*, p.short_name FROM profile_contacts c JOIN profiles p ON p.id = c.profile_id WHERE p.public_token = ? AND p.status = 'active' AND c.position = ?", [$token, $pos]) : null;
if (!$c) { http_response_code(404); exit; }
$esc = static fn (string $v): string => addcslashes(clean_line($v), ",;\\");
$c['name'] = clean_line((string) $c['name']); $c['relationship'] = clean_line((string) $c['relationship']); $c['short_name'] = clean_line((string) $c['short_name']);
$c['phone'] = preg_replace('/[^\d+]/', '', (string) $c['phone']); $c['email'] = $c['email'] && filter_var($c['email'], FILTER_VALIDATE_EMAIL) ? $c['email'] : null;
$parts = explode(' ', $c['name'], 2);
$lines = ['BEGIN:VCARD', 'VERSION:3.0', 'N:' . $esc($parts[1] ?? '') . ';' . $esc($parts[0]) . ';;;', 'FN:' . $esc($c['name']),
    'TEL;TYPE=CELL,VOICE:' . $c['phone']];
if ($c['email']) { $lines[] = 'EMAIL;TYPE=INTERNET:' . $c['email']; }
$lines[] = 'NOTE:' . $esc($c['relationship'] . ' de ' . $c['short_name']);
$lines[] = 'END:VCARD';
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="contacto-' . $pos . '.vcf"');
header('X-Robots-Tag: noindex');
echo implode("\r\n", $lines), "\r\n";
