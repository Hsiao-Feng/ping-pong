<?php
/**
 * Thin PDO wrapper that hides the sqlite/mysql differences from callers.
 */

class Database
{
    /** @var PDO */
    private $pdo;
    private $driver;

    private function __construct($pdo, $driver)
    {
        $this->pdo = $pdo;
        $this->driver = $driver;
    }

    /**
     * Build a Database from a config array.
     * For sqlite expects: driver, sqlite_path
     * For mysql expects:  driver, host, port, dbname, user, pass
     */
    public static function connect($cfg)
    {
        $driver = isset($cfg['driver']) ? $cfg['driver'] : 'sqlite';
        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        );

        if ($driver === 'sqlite') {
            $path = $cfg['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            // Enforce FK + reasonable durability for a single-writer app.
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
        } else {
            $port = isset($cfg['port']) && $cfg['port'] ? $cfg['port'] : 3306;
            $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . $port
                 . ';dbname=' . $cfg['dbname'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        }

        return new self($pdo, $driver);
    }

    public function driver()
    {
        return $this->driver;
    }

    public function pdo()
    {
        return $this->pdo;
    }

    public function run($sql, $params = array())
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch($sql, $params = array())
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll($sql, $params = array())
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function fetchColumn($sql, $params = array())
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    public function insert($sql, $params = array())
    {
        $this->run($sql, $params);
        return $this->pdo->lastInsertId();
    }

    public function createSchema()
    {
        require_once __DIR__ . '/schema.php';
        foreach (schema_statements($this->driver) as $sql) {
            $this->pdo->exec($sql);
        }
    }

    // --- settings helpers ---------------------------------------------------

    public function getSetting($key, $default = null)
    {
        $val = $this->fetchColumn('SELECT svalue FROM settings WHERE skey = ?', array($key));
        return $val === false || $val === null ? $default : $val;
    }

    public function setSetting($key, $value)
    {
        // UPSERT works the same on SQLite 3.24+ and MySQL via different syntax,
        // so do a portable delete+insert instead.
        $this->run('DELETE FROM settings WHERE skey = ?', array($key));
        $this->run('INSERT INTO settings (skey, svalue) VALUES (?, ?)', array($key, $value));
    }
}
