<?php require __DIR__."/vendor/autoload.php"; $app = require __DIR__."/bootstrap/app.php"; $u = App\Models\User::first(); echo $u ? $u->email."\n" : "no users\n";
