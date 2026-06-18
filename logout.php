<?php
require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('web');
$auth->logout();
header('Location: index.php');
exit;
