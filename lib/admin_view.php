<?php
/**
 * Admin view template. Expects vars from admin.php:
 * $siteTitle $pwAccess $csrf $devices $users $logs $me $isAdmin $notice $error $base
 */
if (!defined('CONFIG_FILE')) { http_response_code(403); exit('Forbidden'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin · <?php echo h($siteTitle); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
    <header class="topbar">
        <h1>Admin</h1>
        <nav>
            <span class="muted"><?php echo h($me['username']); ?> (<?php echo h($me['role']); ?>)</span>
            <a href="index.php">Status</a>
            <a href="logout.php">Log out</a>
        </nav>
    </header>

    <?php if ($notice): ?><div class="card status-online"><?php echo h($notice); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="card status-offline"><?php echo h($error); ?></div><?php endif; ?>

    <section class="card">
        <h2>Your API key</h2>
        <p class="muted">Use this to call the API when password access is on. Send it as <code>X-API-Key</code> header or <code>?key=</code>.</p>
        <code class="key"><?php echo h($me['api_key']); ?></code>
        <form method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="regen_key">
            <button type="submit" class="ghost">Regenerate</button>
        </form>
    </section>

<?php if ($isAdmin): ?>
    <section class="card">
        <h2>Access</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="set_password_access">
            <label class="inline">
                <input type="checkbox" name="enabled" <?php echo $pwAccess ? 'checked' : ''; ?>>
                Require login to view status / require API key for the API
            </label>
            <button type="submit">Save</button>
        </form>
    </section>

    <section class="card">
        <h2>Add device</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="add_device">
            <label>Name <input type="text" name="name" required></label>
            <div class="row">
                <label>Expected interval (min) <input type="number" name="interval_min" value="60" min="1"></label>
                <label>Grace (min) <input type="number" name="grace_min" value="15" min="0"></label>
                <label>Keep last N heartbeats <input type="number" name="max_pings" value="0" min="0"></label>
            </div>
            <p class="muted small">Keep last N: oldest heartbeats are pruned on each new ping. 0 = keep all.</p>
            <label>Note (optional) <input type="text" name="note"></label>
            <button type="submit">Add device</button>
        </form>
    </section>

    <section class="card">
        <h2>Devices</h2>
        <?php if (!$devices): ?><p class="muted">No devices yet.</p><?php endif; ?>
        <?php foreach ($devices as $d): ?>
            <div class="item">
                <div>
                    <strong><?php echo h($d['name']); ?></strong>
                    <div class="muted small">every <?php echo h(round($d['interval_seconds']/60)); ?>m +<?php echo h(round($d['grace_seconds']/60)); ?>m grace · keep <?php echo ((int)$d['max_pings'] === 0 ? 'all' : h($d['max_pings'])); ?></div>
                    <div class="muted small">Ping token: <code><?php echo h($d['ping_token']); ?></code></div>
                    <div class="muted small">Example: <code>curl -d "token=<?php echo h($d['ping_token']); ?>&amp;message=ok&amp;battery=80" <?php echo h($base); ?>/ping.php</code></div>
                </div>
                <div class="item-actions">
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                        <input type="hidden" name="action" value="regen_device_token">
                        <input type="hidden" name="device_id" value="<?php echo h($d['id']); ?>">
                        <button type="submit" class="ghost">New token</button>
                    </form>
                    <form method="post" class="inline-form" onsubmit="return confirm('Delete this device and its heartbeats?');">
                        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                        <input type="hidden" name="action" value="delete_device">
                        <input type="hidden" name="device_id" value="<?php echo h($d['id']); ?>">
                        <button type="submit" class="danger">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <h2>Viewer accounts</h2>
        <form method="post" class="row">
            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="add_user">
            <label>Username <input type="text" name="username"></label>
            <label>Password <input type="password" name="password"></label>
            <button type="submit">Add viewer</button>
        </form>
        <table class="table">
            <thead><tr><th>User</th><th>Role</th><th>Created</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo h($u['username']); ?></td>
                    <td><?php echo h($u['role']); ?></td>
                    <td class="muted small"><?php echo h(date('Y-m-d H:i', $u['created_at'])); ?></td>
                    <td>
                        <?php if ($u['role'] !== 'admin' && (int)$u['id'] !== (int)$me['id']): ?>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?php echo h($u['id']); ?>">
                            <button type="submit" class="danger small">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>Login history <span class="muted small">(last 100)</span></h2>
        <table class="table">
            <thead><tr><th>When</th><th>User</th><th>IP</th><th>User agent</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="small"><?php echo h(date('Y-m-d H:i:s', $l['logged_at'])); ?></td>
                    <td><?php echo h($l['username']); ?></td>
                    <td class="small"><?php echo h($l['ip']); ?></td>
                    <td class="small muted"><?php echo h($l['user_agent']); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?><tr><td colspan="4" class="muted">No logins recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
</main>
</body>
</html>
