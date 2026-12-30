<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'health_center_db';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            die("خطأ في الاتصال: " . $e->getMessage());
        }

        $this->runPendingMigrations($this->conn);

        return $this->conn;
    }

    /**
     * تشغيل الترحيل التلقائي (idempotent) حتى لا تعتمد أي ميزة
     * على زيارة migrate_db.php يدوياً.
     * أي خطأ هنا لا يوقف التطبيق لأن بعض الصلاحيات قد لا تسمح بـ DDL.
     */
    private function runPendingMigrations(PDO $pdo): void {
        static $migrationsChecked = false;

        if ($migrationsChecked) {
            return;
        }
        $migrationsChecked = true;

        try {
            require_once __DIR__ . '/../migrate_db.php';
            run_migrations($pdo, false);
        } catch (Throwable $e) {
            error_log('Migration check failed: ' . $e->getMessage());
        }
    }
}
?>