<?php
declare(strict_types=1);
// Ejecutar cada hora (Programador de tareas de Windows / cron):
//   php C:\wamp64\www\cerca\bin\cron.php
require dirname(__DIR__) . '/src/bootstrap.php';

$daily = Billing::runDaily();
$mail = Notifier::sendPendingEmails(100);
echo date('c'), ' daily=', json_encode($daily), ' emails=', json_encode($mail), PHP_EOL;
