<?php
/**
 * Public status page. Lists each device's latest heartbeat and online state.
 * If password access is on, requires login.
 */

require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('web');

if (password_access_on($db) && !$auth->check()) {
    header('Location: login.php');
    exit;
}

$siteTitle = $db->getSetting('site_title', 'Ping Pong');
$now = time();

// One query per device for its latest ping keeps this simple and index-friendly.
$devices = $db->fetchAll('SELECT * FROM devices ORDER BY name');
$rows = array();
foreach ($devices as $d) {
    $last = $db->fetch(
        'SELECT received_at, payload FROM pings WHERE device_id = ? ORDER BY received_at DESC LIMIT 1',
        array($d['id'])
    );
    $lastSeen = $last ? (int) $last['received_at'] : null;
    $payload  = ($last && $last['payload'] !== '') ? json_decode($last['payload'], true) : array();
    $status = device_status($lastSeen, (int) $d['interval_seconds'], (int) $d['grace_seconds'], $now);
    $rows[] = array('d' => $d, 'last' => $lastSeen, 'status' => $status, 'payload' => $payload);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo h($siteTitle); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
    <header class="topbar">
        <h1><?php echo h($siteTitle); ?></h1>
        <nav>
            <?php if ($auth->check()): ?>
                <span class="muted">Hi, <?php echo h($_SESSION['username']); ?></span>
                <?php if ($auth->isAdmin()): ?><a href="admin.php">Admin</a><?php endif; ?>
                <a href="logout.php">Log out</a>
            <?php elseif (password_access_on($db)): ?>
                <a href="login.php">Log in</a>
            <?php endif; ?>
        </nav>
    </header>

    <?php if (!$rows): ?>
        <div class="card muted">No devices yet.<?php if ($auth->isAdmin()): ?> Add one in <a href="admin.php">Admin</a>.<?php endif; ?></div>
    <?php endif; ?>

    <div class="grid">
        <?php foreach ($rows as $r): $d = $r['d']; ?>
            <div class="card status-<?php echo h($r['status']); ?>">
                <div class="card-head">
                    <span class="dot"></span>
                    <strong><?php echo h($d['name']); ?></strong>
                    <span class="badge"><?php echo h(strtoupper($r['status'])); ?></span>
                </div>
                <div class="card-body">
                    <div>Last heartbeat: <strong><?php echo h(ago($r['last'], $now)); ?></strong></div>
                    <?php if ($r['last'] !== null): ?>
                        <div class="muted"><?php echo h(date('Y-m-d H:i:s', $r['last'])); ?></div>
                    <?php endif; ?>
                    <?php if (isset($r['payload']['battery'])): ?>
                        <div>Battery: <?php echo h($r['payload']['battery']); ?>%</div>
                    <?php endif; ?>
                    <?php if (isset($r['payload']['message']) && $r['payload']['message'] !== ''): ?>
                        <div>Message: <br/><?php echo h($r['payload']['message']); ?></div>
                    <?php endif; ?>
                    <div class="muted">Expected every <?php echo h(round($d['interval_seconds'] / 60)); ?> min (+<?php echo h(round($d['grace_seconds'] / 60)); ?> min grace)</div>
                    <?php if ($d['note'] !== '' && $d['note'] !== null): ?>
                        <div class="note"><?php echo h($d['note']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <footer class="muted small">
        <p>
            Updated <?php echo h(date('Y-m-d H:i:s', $now)); ?> · <a href="api.php">API</a>
        </p>
        <p>
            Powered by <a href="https://github.com/Hsiao-Feng/ping-pong"><i>Ping Pong</i></a>
        </p>
    </footer>
</main>
</body>
</html>
