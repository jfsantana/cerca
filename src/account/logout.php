<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { CustomerAuth::logout(); }
redirect(account_url('login'));
