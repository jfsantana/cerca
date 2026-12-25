<?php
declare(strict_types=1);
// Uso único (CLI): convierte las IP en claro ya guardadas (customers.consent_ip, customer_access_tokens.created_ip) a su huella HMAC.
if (PHP_SAPI !== 'cli') { exit; }
require dirname(__DIR__) . '/src/bootstrap.php';
foreach ([['customers', 'consent_ip'], ['customer_access_tokens', 'created_ip']] as [$t, $c]) {
    $n = 0;
    foreach (Db::all("SELECT id, `$c` ip FROM `$t` WHERE `$c` IS NOT NULL AND `$c` <> '' AND `$c` NOT REGEXP '^[a-f0-9]{64}\$'") as $r) {
        Db::run("UPDATE `$t` SET `$c` = ? WHERE id = ?", [ip_hash($r['ip']), $r['id']]); $n++;
    }
    echo "$t.$c: $n filas convertidas\n";
}
