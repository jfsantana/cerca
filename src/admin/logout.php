<?php
declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { Auth::logout(); }
redirect(admin_url('login'));
