<?php
require_once 'includes/auth_check_doctor.php';
require_once '../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

$doctor_id = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_appointment_status') {
        $appointment_id = (int)$_POST['appointment_id'];
        $new_status = $_POST['new_status'] ?? '';

        // appointments تحفظ اسم الطبيب (doctor_name) لا الـ id، فنقصر التحديث
        // على مواعيد هذا الطبيب + نتحقق من الحالة المسموحة.
        if (!in_array($new_status, ['pending', 'confirmed', 'cancelled', 'completed'], true)) {
            $error = "حالة غير صالحة.";
        } else {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_name = ?");
            if ($stmt->execute([$new_status, $appointment_id, $doctor_name]) && $stmt->rowCount() > 0) {
                $message = "تم تحديث حالة الموعد.";
            } else {
                $error = "فشل التحديث: الموعد غير موجود أو لا يخصك.";
            }
        }
        header("Location: doctor_dashboard.php?page=appointments");
        exit;
    }

    if ($action === 'add_medical_record') {
        $patient_id = (int)$_POST['patient_id'];
        $record_date = $_POST['record_date'];
        $diagnosis = trim($_POST['diagnosis']);
        $treatment = trim($_POST['treatment']);
        $doctor_notes = trim($_POST['doctor_notes']);

        // REQ-047 : يُسجَّل الطبيب صاحب السجل (doctor_id) لتقييد التعديل لاحقاً
        $stmt = $pdo->prepare("INSERT INTO medical_records (patient_id, doctor_id, record_date, diagnosis, treatment, doctor_notes) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$patient_id, $doctor_id, $record_date, $diagnosis, $treatment, $doctor_notes])) {
            $message = "تم إضافة السجل الطبي.";
        } else {
            $error = "فشل الإضافة.";
        }
        header("Location: doctor_dashboard.php?page=medical_records");
        exit;
    }

    if ($action === 'update_medical_record') {
        $record_id = (int)$_POST['record_id'];
        $diagnosis = trim($_POST['diagnosis']);
        $treatment = trim($_POST['treatment']);
        $doctor_notes = trim($_POST['doctor_notes']);

        // REQ-048 / REQ-050 : التعديل مسموح للطبيب صاحب السجل فقط
        $stmt = $pdo->prepare("UPDATE medical_records
                               SET diagnosis=?, treatment=?, doctor_notes=?
                               WHERE id=? AND doctor_id = ?");
        if ($stmt->execute([$diagnosis, $treatment, $doctor_notes, $record_id, $doctor_id]) && $stmt->rowCount() > 0) {
            $message = "تم تحديث السجل الطبي.";
        } else {
            $error = "فشل التحديث: السجل غير موجود أو لا يخصك.";
        }
        header("Location: doctor_dashboard.php?page=medical_records");
        exit;
    }

    if ($action === 'add_article') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        if (!empty($title) && !empty($content)) {
            $stmt = $pdo->prepare("INSERT INTO articles (title, content, author_id, author_type) VALUES (?, ?, ?, 'doctor')");
            if ($stmt->execute([$title, $content, $doctor_id])) {
                $message = "تم إضافة المقال.";
            } else {
                $error = "فشل الإضافة.";
            }
        } else {
            $error = "العنوان والمحتوى مطلوبان.";
        }
        header("Location: doctor_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'edit_article') {
        $article_id = (int)$_POST['article_id'];
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $stmt = $pdo->prepare("UPDATE articles SET title=?, content=? WHERE id=? AND author_id=? AND author_type='doctor'");
        if ($stmt->execute([$title, $content, $article_id, $doctor_id])) {
            $message = "تم تحديث المقال.";
        } else {
            $error = "فشل التحديث.";
        }
        header("Location: doctor_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'delete_article') {
        $article_id = (int)$_POST['article_id'];
        $stmt = $pdo->prepare("DELETE FROM articles WHERE id=? AND author_id=? AND author_type='doctor'");
        if ($stmt->execute([$article_id, $doctor_id])) {
            $message = "تم حذف المقال.";
        } else {
            $error = "فشل الحذف.";
        }
        header("Location: doctor_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'change_article_status') {
        $article_id = (int)$_POST['article_id'];
        $new_status = $_POST['new_status'];
        $stmt = $pdo->prepare("UPDATE articles SET status=? WHERE id=? AND author_id=? AND author_type='doctor'");
        if ($stmt->execute([$new_status, $article_id, $doctor_id])) {
            $message = "تم تغيير حالة المقال.";
        } else {
            $error = "فشل تغيير الحالة.";
        }
        header("Location: doctor_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'add_test_request') {
        $patient_id = (int)$_POST['patient_id'];
        $patient_name = trim($_POST['patient_name']);
        $test_type = trim($_POST['test_type']);
        $specialist_id = !empty($_POST['specialist_id']) ? (int)$_POST['specialist_id'] : null;
        $notes = trim($_POST['notes']);
        if (!empty($patient_name) && !empty($test_type)) {
            $stmt = $pdo->prepare("INSERT INTO test_requests (patient_name, patient_id, doctor_id, test_type, specialist_id, notes) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$patient_name, $patient_id, $doctor_id, $test_type, $specialist_id, $notes])) {
                $message = "تم إضافة طلب التحليل.";
            } else {
                $error = "فشل الإضافة.";
            }
        } else {
            $error = "اسم المريض ونوع التحليل مطلوبان.";
        }
        header("Location: doctor_dashboard.php?page=test_requests");
        exit;
    }

    if ($action === 'edit_test_request') {
        $request_id = (int)$_POST['request_id'];
        $patient_name = trim($_POST['patient_name']);
        $test_type = trim($_POST['test_type']);
        $specialist_id = !empty($_POST['specialist_id']) ? (int)$_POST['specialist_id'] : null;
        $notes = trim($_POST['notes']);
        $stmt = $pdo->prepare("UPDATE test_requests SET patient_name=?, test_type=?, specialist_id=?, notes=? WHERE id=? AND doctor_id=?");
        if ($stmt->execute([$patient_name, $test_type, $specialist_id, $notes, $request_id, $doctor_id])) {
            $message = "تم تحديث طلب التحليل.";
        } else {
            $error = "فشل التحديث.";
        }
        header("Location: doctor_dashboard.php?page=test_requests");
        exit;
    }

    // ============ REQ-043 : تغيير حالة طلب التحليل (الطبيب) ============
    if ($action === 'change_test_status') {
        $request_id = (int)$_POST['request_id'];
        $new_status = $_POST['new_status'] ?? '';

        // الانتقالات المسموحة من الطبيب: pending -> in_progress | cancelled
        $allowed_transitions = [
            'pending'     => ['in_progress', 'cancelled'],
            'in_progress' => ['cancelled'],
        ];

        $check = $pdo->prepare("SELECT status FROM test_requests WHERE id = ? AND doctor_id = ?");
        $check->execute([$request_id, $doctor_id]);
        $current_status = $check->fetchColumn();

        if ($current_status === false) {
            $error = "طلب التحليل غير موجود.";
        } elseif (!in_array($new_status, $allowed_transitions[$current_status] ?? [], true)) {
            $error = "لا يمكن الانتقال من حالة ($current_status) إلى ($new_status).";
        } else {
            $stmt = $pdo->prepare("UPDATE test_requests SET status = ? WHERE id = ? AND doctor_id = ?");
            if ($stmt->execute([$new_status, $request_id, $doctor_id])) {
                $message = "تم تحديث حالة طلب التحليل.";
            } else {
                $error = "فشل التحديث.";
            }
        }
        header("Location: doctor_dashboard.php?page=test_requests");
        exit;
    }

    if ($action === 'delete_test_request') {
        $request_id = (int)$_POST['request_id'];
        $stmt = $pdo->prepare("DELETE FROM test_requests WHERE id=? AND doctor_id=?");
        if ($stmt->execute([$request_id, $doctor_id])) {
            $message = "تم حذف طلب التحليل.";
        } else {
            $error = "فشل الحذف.";
        }
        header("Location: doctor_dashboard.php?page=test_requests");
        exit;
    }
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'appointments', 'medical_records', 'test_requests', 'articles', 'profile'];
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

// عرض مواعيد هذا الطبيب فقط (المحددة باسمه في الجدول)
$appointments_stmt = $pdo->prepare("SELECT a.*, p.full_name as patient_name
                                    FROM appointments a
                                    LEFT JOIN patients p ON a.patient_id = p.id
                                    WHERE a.doctor_name = ?
                                    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$appointments_stmt->execute([$doctor_name]);
$appointments = $appointments_stmt->fetchAll();

$patients = $pdo->query("SELECT id, full_name FROM patients ORDER BY full_name")->fetchAll();

// REQ-048 / REQ-050 : عرض سجلات هذا الطبيب فقط (قابلة للتعديل)
$medical_stmt = $pdo->prepare("SELECT m.*, p.full_name as patient_name
                               FROM medical_records m
                               LEFT JOIN patients p ON m.patient_id = p.id
                               WHERE m.doctor_id = ?
                               ORDER BY m.record_date DESC");
$medical_stmt->execute([$doctor_id]);
$medical_records = $medical_stmt->fetchAll();
$medical_list = $medical_records;

// سجلات قديمة أُنشئت قبل إضافة حقل doctor_id : للعرض فقط (غير قابلة للتعديل)
$legacy_stmt = $pdo->prepare("SELECT m.*, p.full_name as patient_name
                              FROM medical_records m
                              LEFT JOIN patients p ON m.patient_id = p.id
                              WHERE m.doctor_id IS NULL
                              ORDER BY m.record_date DESC");
$legacy_stmt->execute();
$legacy_medical_records = $legacy_stmt->fetchAll();

$articles = $pdo->prepare("SELECT * FROM articles WHERE author_id = ? AND author_type = 'doctor' ORDER BY published_at DESC");
$articles->execute([$doctor_id]);
$my_articles = $articles->fetchAll();

$all_articles = $pdo->query("SELECT a.*, 
    CASE WHEN a.author_type='doctor' THEN d.full_name WHEN a.author_type='specialist' THEN s.full_name END as author_name
    FROM articles a
    LEFT JOIN doctors d ON a.author_id = d.id AND a.author_type='doctor'
    LEFT JOIN specialists s ON a.author_id = s.id AND a.author_type='specialist'
    ORDER BY a.published_at DESC")->fetchAll();

$test_requests = $pdo->prepare("SELECT t.*, s.full_name as specialist_name FROM test_requests t LEFT JOIN specialists s ON t.specialist_id = s.id WHERE t.doctor_id = ? ORDER BY t.created_at DESC");
$test_requests->execute([$doctor_id]);
$doctor_test_requests = $test_requests->fetchAll();

$specialists_list = $pdo->query("SELECT id, full_name, field FROM specialists WHERE status = 'approved' ORDER BY full_name")->fetchAll();
$patients_list = $pdo->query("SELECT id, full_name FROM patients ORDER BY full_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الطبيب - المركز الصحي المتقدم</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #f1f5f9; color: #1e293b; }
        .dashboard-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); color: white; padding: 2rem 1.5rem; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar h3 { font-size: 1.5rem; margin-bottom: 2rem; text-align: center; border-bottom: 1px solid #334155; padding-bottom: 0.5rem; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #cbd5e1; text-decoration: none; border-radius: 12px; margin-bottom: 8px; transition: all 0.3s; }
        .sidebar nav a i { width: 24px; }
        .sidebar nav a:hover, .sidebar nav a.active { background: #0ea5e9; color: white; }
        .logout { margin-top: 2rem; border-top: 1px solid #334155; padding-top: 1rem; }
        .main-content { flex: 1; margin-right: 280px; padding: 2rem; }
        .header { background: white; border-radius: 24px; padding: 1rem 2rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .welcome h2 { font-size: 1.5rem; }
        .welcome p { color: #64748b; }
        .alert-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 12px; margin-bottom: 1rem; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 12px; margin-bottom: 1rem; border: 1px solid #fecaca; }
        .card { background: white; border-radius: 24px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .card h3 { font-size: 1.3rem; margin-bottom: 1rem; border-right: 4px solid #0ea5e9; padding-right: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: right; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; }
        .btn { padding: 6px 14px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: white; text-decoration: none; display: inline-block; }
        .btn-primary { background: #0ea5e9; }
        .btn-success { background: #10b981; }
        .btn-warning { background: #f59e0b; }
        .btn-danger { background: #dc2626; }
        .btn-info { background: #8b5cf6; }
        .status-pending { color: #d97706; }
        .status-confirmed { color: #166534; }
        .status-cancelled { color: #dc2626; }
        .status-completed { color: #0ea5e9; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: 'Tajawal', sans-serif; }
        @media (max-width: 768px) { .sidebar { display: none; } .main-content { margin-right: 0; } }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="sidebar">
        <h3>🏥 المركز الصحي</h3>
        <nav>
            <a href="?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-tachometer-alt"></i> لوحة التحكم</a>
            <a href="?page=appointments" class="<?= $page == 'appointments' ? 'active' : '' ?>"><i class="fas fa-calendar-check"></i> المواعيد</a>
            <a href="?page=medical_records" class="<?= $page == 'medical_records' ? 'active' : '' ?>"><i class="fas fa-notes-medical"></i> السجلات الطبية</a>
            <a href="?page=test_requests" class="<?= $page == 'test_requests' ? 'active' : '' ?>"><i class="fas fa-flask"></i> طلبات التحاليل</a>
            <a href="?page=articles" class="<?= $page == 'articles' ? 'active' : '' ?>"><i class="fas fa-newspaper"></i> المقالات</a>
            <a href="?page=profile" class="<?= $page == 'profile' ? 'active' : '' ?>"><i class="fas fa-user-circle"></i> ملفي الشخصي</a>
        </nav>
        <div class="logout">
            <a href="logout.php" style="color:#f87171;"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a>
        </div>
    </div>
    <div class="main-content">
        <div class="header">
            <div class="welcome">
                <h2>مرحباً، د. <?= htmlspecialchars($doctor_name) ?></h2>
                <p>لوحة تحكم الطبيب</p>
            </div>
        </div>
        <?php if ($message): ?><div class="alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php include "modules/{$page}.php"; ?>
    </div>
</div>
</body>
</html>