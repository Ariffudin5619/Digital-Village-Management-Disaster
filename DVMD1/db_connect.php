<?php
// DB connection with SQLite fallback for local dev
$DB_DRIVER = getenv('DVMD_DB_DRIVER') ?: 'mysqli';
$DB_HOST = getenv('DVMD_DB_HOST') ?: '127.0.0.1';
$DB_PORT = getenv('DVMD_DB_PORT') ?: '3307';
$DB_USER = getenv('DVMD_DB_USER') ?: 'root';
$DB_PASS = getenv('DVMD_DB_PASS') ?: '';
$DB_NAME = getenv('DVMD_DB_NAME') ?: 'dvmd_db';

$conn = null;

if ($DB_DRIVER === 'mysqli') {
    try {
        // Use mysqli_init + explicit connect timeout to avoid uncaught exceptions
        mysqli_report(MYSQLI_REPORT_OFF);
        $mysqli = mysqli_init();
        // Set short connection timeout (seconds)
        @mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        if (!@mysqli_real_connect($mysqli, $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, (int)$DB_PORT)) {
            throw new Exception('MySQL connect failed: ' . mysqli_connect_error());
        }
        $mysqli->set_charset('utf8mb4');
        $conn = $mysqli;
            // Ensure auxiliary tables exist in MySQL as well (idempotent)
            $create_actions = "CREATE TABLE IF NOT EXISTS emergency_actions (
              id INT AUTO_INCREMENT PRIMARY KEY,
              emergency_id INT NOT NULL,
              action VARCHAR(50) NOT NULL,
              remarks TEXT,
              performed_by INT,
              forwarded_to VARCHAR(100),
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (emergency_id) REFERENCES emergencies(id) ON DELETE CASCADE,
              FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            @$mysqli->query($create_actions);
                        $create_complaint_actions = "CREATE TABLE IF NOT EXISTS complaint_actions (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            complaint_id INT NOT NULL,
                            action VARCHAR(50) NOT NULL,
                            remarks TEXT,
                            performed_by INT,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
                            FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
                        @$mysqli->query($create_complaint_actions);
    } catch (Throwable $e) {
        // fall through to sqlite
        error_log('MySQL connect failed, falling back to SQLite: ' . $e->getMessage());
    }
}

if (! $conn) {
    // Setup SQLite fallback using PDO and provide a lightweight shim compatible with mysqli usage in this app
    $sqliteFile = __DIR__ . '/database/dvmd.sqlite';
    if (!is_dir(dirname($sqliteFile))) mkdir(dirname($sqliteFile), 0755, true);
    // Ensure the PDO sqlite driver is available before attempting to use it.
    $availableDrivers = PDO::getAvailableDrivers();
    if (!in_array('sqlite', $availableDrivers, true)) {
        error_log('SQLite PDO driver not available. PDO drivers: ' . implode(',', $availableDrivers));
        throw new Exception('No available DB driver: MySQL connection failed and PDO SQLite driver is not enabled.\n' .
            'If you use XAMPP, start MySQL/MariaDB from the XAMPP control panel.\n' .
            'Alternatively enable the pdo_sqlite extension in your php.ini and restart Apache.');
    }

    try {
        $pdo = new PDO('sqlite:' . $sqliteFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } catch (PDOException $e) {
        error_log('Failed to open SQLite DB: ' . $e->getMessage());
        throw $e;
    }

    // Create tables if they don't exist (simple SQLite-compatible schema)
    $pdo->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS villages (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      sub_district TEXT,
      district TEXT,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'villager',
      village_id INTEGER,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY(village_id) REFERENCES villages(id) ON DELETE SET NULL
    );
        CREATE TABLE IF NOT EXISTS complaints (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            village_id INTEGER NOT NULL,
            title TEXT,
            description TEXT,
            status TEXT DEFAULT 'in_progress',
            priority TEXT DEFAULT 'medium',
            villager_view INTEGER DEFAULT 0,
            ketuaKampung_view INTEGER DEFAULT 0,
            penghulu_view INTEGER DEFAULT 0,
            pejabatDaerah_view INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY(village_id) REFERENCES villages(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS emergencies (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reporter_id INTEGER NOT NULL,
            village_id INTEGER NOT NULL,
            type TEXT NOT NULL CHECK(type IN ('SOS','Resolve')),
            lat REAL,
            lng REAL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(reporter_id) REFERENCES users(id),
            FOREIGN KEY(village_id) REFERENCES villages(id)
        );
    CREATE TABLE IF NOT EXISTS messages (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      from_user INTEGER,
      to_user INTEGER,
      subject TEXT,
      body TEXT,
      read_flag INTEGER DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS audit_log (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      user_id INTEGER,
      action TEXT,
      meta TEXT,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
        CREATE TABLE IF NOT EXISTS emergency_actions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            emergency_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            remarks TEXT,
            performed_by INTEGER,
            forwarded_to TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS complaint_actions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            complaint_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            remarks TEXT,
            performed_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS notices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            type TEXT DEFAULT 'general',
            description TEXT,
            created_by INTEGER,
            village_id INTEGER DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS households (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            village_id INTEGER NOT NULL,
            head_name TEXT NOT NULL,
            members_count INTEGER DEFAULT 1,
            address TEXT,
            assistance_needed INTEGER DEFAULT 0,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL
        );
    SQL
    );

    // mimic mysqli interface used in the app
    class DBShim {
        private $pdo;
        public function __construct($pdo) { $this->pdo = $pdo; }
        public function begin_transaction() { $this->pdo->beginTransaction(); }
        public function commit() { $this->pdo->commit(); }
        public function rollback() { $this->pdo->rollBack(); }
        public function set_charset($c) {}
        public function real_escape_string($s) { return addslashes($s); }
        public function query($sql) {
            $stmt = $this->pdo->query($sql);
            if ($stmt === false) return false;
            return new ResultSetShim($stmt);
        }
        public function prepare($sql) {
            $stmt = $this->pdo->prepare($sql);
            return new StatementShim($stmt, $this->pdo);
        }
        public function __get($name) {
            if ($name === 'insert_id') return $this->pdo->lastInsertId();
            return null;
        }
    }

    class StatementShim {
        private $stmt;
        private $pdo;
        private $params = [];
        public function __construct($stmt, $pdo) { $this->stmt = $stmt; $this->pdo = $pdo; }
        public function bind_param() {
            $args = func_get_args();
            // drop types string, capture remaining by value
            array_shift($args);
            $this->params = $args;
            return true;
        }
        public function execute() { return $this->stmt->execute(array_values($this->params)); }
        public function get_result() { return new ResultSetShim($this->stmt); }
        public function fetch_assoc() { $r = $this->stmt->fetch(PDO::FETCH_ASSOC); return $r === false ? null : $r; }
        public function close() { $this->stmt = null; }
        public function __get($name) { if ($name === 'insert_id') return $this->pdo->lastInsertId(); }
    }

    class ResultSetShim {
        private $stmt;
        private $rows;
        private $pos = 0;
        public function __construct($stmt) { $this->stmt = $stmt; }
        public function fetch_assoc() {
            if ($this->rows === null) {
                $this->rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            if ($this->pos >= count($this->rows)) return null;
            return $this->rows[$this->pos++];
        }
        public function num_rows() {
            if ($this->rows === null) $this->rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            return count($this->rows);
        }
        public function fetchAllAssoc() {
            if ($this->rows === null) $this->rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            return $this->rows;
        }
    }

    $conn = new DBShim($pdo);
}

?>
