<?php
/**
 * Login page. Records a row in login_logs on success (the station master
 * can review who has been looking).
 */

require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('web');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->checkCsrf(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $error = 'Invalid session token, please try again.';
    } else {
        $u = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $p = isset($_POST['password']) ? $_POST['password'] : '';
        if ($auth->login($u, $p)) {
            header('Location: index.php');
            exit;
        }
        $error = 'Wrong username or password.';
    }
}

if ($auth->check()) {
    header('Location: index.php');
    exit;
}

$siteTitle = $db->getSetting('site_title', 'Ping Pong');
$csrf = $auth->csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in · <?php echo h($siteTitle); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap narrow">
    <h1><?php echo h($siteTitle); ?></h1>
    <?php if ($error): ?><div class="card status-offline"><?php echo h($error); ?></div><?php endif; ?>
    <form method="post" class="card">
        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
        <label>Username <input type="text" name="username" autofocus></label>
        <label>Password <input type="password" name="password"></label>
        <button type="submit">Log in</button>
    </form>
</main>
</body>
</html>
