<?php
/**
 * ترحيل قاعدة البيانات - Health Center Management System
 * ---------------------------------------------------------------
 * دالة run_migrations() تضيف كل الأعمدة والجداول التي تعتمد عليها
 * المتطلبات ولم تكن موجودة في health_center_db.sql :
 *   - doctors.password / specialists.password   (REQ-001)
 *   - test_requests (طالبي الفحص)               (REQ-042..046)
 *   - articles.status                           (REQ-054)
 *   - password_resets                           (REQ-011)
 *   - medical_records.doctor_id                 (REQ-047..050)
 *   - ratings فهرس تفرّد                        (REQ-027 / REQ-028)
 *
 * الدالة آمنة للتكرار (idempotent) وتُستدعى تلقائياً من config/Database.php
 * عند أول اتصال، ويمكن تشغيلها يدوياً بزيارة migrate_db.php من المتصفح.
 */

if (!function_exists('run_migrations')) {

    function migration_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables
                                   WHERE table_schema = DATABASE() AND table_name = ?");
            $stmt->execute([$table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    function migration_column_exists(PDO $pdo, string $table, string $column): bool
    {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    function migration_index_exists(PDO $pdo, string $table, string $index): bool
    {
        try {
            $stmt = $pdo->query("SHOW INDEX FROM `$table` WHERE Key_name = '$index'");
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    function run_migrations(PDO $pdo, bool $verbose = false): array
    {
        $log = [];
        $add = function (string $message) use (&$log, $verbose) {
            $log[] = $message;
            if ($verbose) {
                echo $message . PHP_EOL;
            }
        };

        // 1) كلمة مرور الطبيب  -> REQ-001
        if (!migration_column_exists($pdo, 'doctors', 'password')) {
            $pdo->exec("ALTER TABLE doctors ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT '' AFTER email");
            $add("Added password to doctors");
        }

        // 2) كلمة مرور الأخصائي -> REQ-001
        if (!migration_column_exists($pdo, 'specialists', 'password')) {
            $pdo->exec("ALTER TABLE specialists ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT '' AFTER email");
            $add("Added password to specialists");
        }

        // 3) جدول طلبات الفحص -> REQ-042..046
        if (!migration_table_exists($pdo, 'test_requests')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS test_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                patient_name VARCHAR(100) NOT NULL,
                patient_id INT,
                doctor_id INT,
                specialist_id INT,
                test_type VARCHAR(100) NOT NULL,
                status ENUM('pending','in_progress','completed','cancelled') DEFAULT 'pending',
                result TEXT,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            $add("Created test_requests table");
        }

        if (!migration_column_exists($pdo, 'test_requests', 'patient_id')) {
            $pdo->exec("ALTER TABLE test_requests ADD COLUMN patient_id INT AFTER patient_name");
            $add("Added patient_id to test_requests");
        }
        if (!migration_column_exists($pdo, 'test_requests', 'doctor_id')) {
            $pdo->exec("ALTER TABLE test_requests ADD COLUMN doctor_id INT AFTER patient_id");
            $add("Added doctor_id to test_requests");
        }

        // 4) حالة المقال -> REQ-054
        if (!migration_column_exists($pdo, 'articles', 'status')) {
            $pdo->exec("ALTER TABLE articles ADD COLUMN status ENUM('active','inactive') DEFAULT 'active' AFTER content");
            $add("Added status to articles");
        }

        // 5) جدول استرجاع كلمة المرور -> REQ-011
        if (!migration_table_exists($pdo, 'password_resets')) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_type ENUM('admin','doctor','specialist','staff','patient') NOT NULL,
                user_id INT NOT NULL,
                email VARCHAR(100) NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_token_hash (token_hash),
                KEY idx_lookup (user_type, email)
            )");
            $add("Created password_resets table");
        }

        // 6) مالك السجل الطبي -> REQ-047..050 (تقييد التعديل على الطبيب صاحبه)
        if (!migration_column_exists($pdo, 'medical_records', 'doctor_id')) {
            $pdo->exec("ALTER TABLE medical_records ADD COLUMN doctor_id INT DEFAULT NULL AFTER patient_id");
            $add("Added doctor_id to medical_records");
        }
        try {
            $pdo->exec("ALTER TABLE medical_records
                ADD CONSTRAINT fk_medical_records_doctor
                FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL");
            $add("Added FK medical_records.doctor_id -> doctors.id");
        } catch (Throwable $e) {
            // القيد موجود مسبقاً
        }

        // 7) منع تكرار تقييم نفس الكيان من نفس المريض -> REQ-027 / REQ-028
        if (!migration_index_exists($pdo, 'ratings', 'uniq_patient_entity')) {
            // حذف التقييمات المكررة القديمة حتى لا يفشل إنشاء الفهرس
            $pdo->exec("DELETE r1 FROM ratings r1
                        JOIN ratings r2
                          ON r1.patient_id = r2.patient_id
                         AND r1.entity_type = r2.entity_type
                         AND r1.entity_id = r2.entity_id
                         AND r1.id > r2.id");
            $pdo->exec("ALTER TABLE ratings
                        ADD UNIQUE KEY uniq_patient_entity (patient_id, entity_type, entity_id)");
            $add("Added unique key uniq_patient_entity on ratings");
        }

        // 8) تفرّد بريد المريض (منع تكرار الحساب) -> REQ-020
        if (!migration_index_exists($pdo, 'patients', 'uniq_email')) {
            // لا يمكن إنشاء الفهرس الفريد إن وُجدت بريد مكررة.
            // لا نغيّر بيانات المرضى (يؤدي فقدان إمكانية الدخول)، بل ننبّه admins
            // ونتخطى القيد؛ التحقق من التكرار يبقى موجوداً في register.php.
            $dupes = $pdo->query("SELECT email, COUNT(*) c, GROUP_CONCAT(id) ids
                                  FROM patients
                                  WHERE email IS NOT NULL AND email <> ''
                                  GROUP BY email
                                  HAVING c > 1")->fetchAll();
            if ($dupes) {
                foreach ($dupes as $dupe) {
                    $log[] = 'SKIPPED uniq_email on patients: duplicate email ' . $dupe['email']
                           . ' (patient ids: ' . $dupe['ids'] . ')';
                }
            } else {
                $pdo->exec("ALTER TABLE patients
                            ADD UNIQUE KEY uniq_email (email)");
                $add("Added unique key uniq_email on patients");
            }
        }

        return $log;
    }
}

// ---------- التنفيذ اليدوي عند Visiting migrate_db.php ----------
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'migrate_db.php') {
    require_once __DIR__ . '/config/Database.php';

    $db = new Database();
    $pdo = $db->getConnection();

    echo "<!DOCTYPE html><html lang='ar' dir='rtl'><meta charset='utf-8'>";
    echo "<h2>ترحيل قاعدة البيانات</h2><ul style='font-family:sans-serif;line-height:1.9'>";

    try {
        $changes = run_migrations($pdo, false);
        if (empty($changes)) {
            echo "<li>قاعدة البيانات محدَّثة بالكامل - لا تغييرات مطلوبة.</li>";
        } else {
            foreach ($changes as $change) {
                echo "<li>" . htmlspecialchars($change) . "</li>";
            }
        }
    } catch (Throwable $e) {
        echo "<li style='color:#b91c1c'>خطأ: " . htmlspecialchars($e->getMessage()) . "</li>";
    }

    echo "</ul><p><a href='index.php'>العودة للصفحة الرئيسية</a></p></html>";
}