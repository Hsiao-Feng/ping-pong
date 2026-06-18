<?php
/**
 * Authentication, session handling, CSRF, and login auditing.
 */

class Auth
{
    /** @var Database */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public static function startSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Harden the session cookie. secure flag is auto-set when over HTTPS.
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params(0, '/', '', $secure, true);
        session_name('PINGPONGSESS');
        session_start();
    }

    /** Attempt login. Returns the user row on success, null otherwise. */
    public function login($username, $password)
    {
        $user = $this->db->fetch('SELECT * FROM users WHERE username = ?', array($username));
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        // Rehash if the cost/algorithm has changed.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $this->db->run('UPDATE users SET password_hash = ? WHERE id = ?', array($newHash, $user['id']));
        }

        session_regenerate_id(true);
        $_SESSION['uid'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $this->db->run(
            'INSERT INTO login_logs (user_id, username, ip, user_agent, logged_at) VALUES (?, ?, ?, ?, ?)',
            array($user['id'], $user['username'], client_ip(), client_ua(), time())
        );
        return $user;
    }

    public function logout()
    {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function check()
    {
        return isset($_SESSION['uid']);
    }

    public function isAdmin()
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    public function user()
    {
        if (!$this->check()) {
            return null;
        }
        return $this->db->fetch('SELECT * FROM users WHERE id = ?', array($_SESSION['uid']));
    }

    // --- CSRF ---------------------------------------------------------------

    public function csrfToken()
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = random_token(16);
        }
        return $_SESSION['csrf'];
    }

    public function checkCsrf($token)
    {
        return !empty($_SESSION['csrf']) && is_string($token)
            && hash_equals($_SESSION['csrf'], $token);
    }
}
