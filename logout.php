<?php
require __DIR__ . '/includes/init.php';
Auth::logout();
redirect('index.php');
