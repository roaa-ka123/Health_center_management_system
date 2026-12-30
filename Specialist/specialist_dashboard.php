<?php
require_once 'includes/auth_check_specialist.php';
require_once '../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

$specialist_id = $_SESSION['user_id'];
$specialist_name = $_SESSION['user_name'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_test_status') {
        $request_id = (int)$_POST['request_id'];
        $new_status = $_POST['new_status'];
        $stmt = $pdo->prepare("UPDATE test_requests SET status=? WHERE id=? AND specialist_id=?");
        if ($stmt->execute([$new_status, $request_id, $specialist_id])) {
            $message = "تم تحديث حالة الطلب.";
        } else {
            $error = "فشل التحديث.";
        }
        header("Location: specialist_dashboard.php?page=test_requests");
        exit;
    }

    if ($action === 'enter_test_result') {
        $request_id = (int)$_POST['request_id'];
        $result = trim($_POST['result']);
        $stmt = $pdo->prepare("UPDATE test_requests SET result=?, status='completed' WHERE id=? AND specialist_id=?");
        if ($stmt->execute([$result, $request_id, $specialist_id])) {
            $message = "تم إدخال نتيجة التحليل.";
        } else {
            $error = "فشل إدخال النتيجة.";
        }
        header("Location: specialist_dashboard.php?page=test_requests");
        exit;
    }

    if ($action === 'add_article') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        if (!empty($title) && !empty($content)) {
            $stmt = $pdo->prepare("INSERT INTO articles (title, content, author_id, author_type) VALUES (?, ?, ?, 'specialist')");
            if ($stmt->execute([$title, $content, $specialist_id])) {
                $message = "تم إضافة المقال.";
            } else {
                $error = "فشل الإضافة.";
            }
        } else {
            $error = "العنوان والمحتوى مطلوبان.";
        }
        header("Location: specialist_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'edit_article') {
        $article_id = (int)$_POST['article_id'];
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $stmt = $pdo->prepare("UPDATE articles SET title=?, content=? WHERE id=? AND author_id=? AND author_type='specialist'");
        if ($stmt->execute([$title, $content, $article_id, $specialist_id])) {
            $message = "تم تحديث المقال.";
        } else {
            $error = "فشل التحديث.";
        }
        header("Location: specialist_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'delete_article') {
        $article_id = (int)$_POST['article_id'];
        $stmt = $pdo->prepare("DELETE FROM articles WHERE id=? AND author_id=? AND author_type='specialist'");
        if ($stmt->execute([$article_id, $specialist_id])) {
            $message = "تم حذف المقال.";
        } else {
            $error = "فشل الحذف.";
        }
        header("Location: specialist_dashboard.php?page=articles");
        exit;
    }

    if ($action === 'change_article_status') {
        $article_id = (int)$_POST['article_id'];
        $new_status = $_POST['new_status'];
        $stmt = $pdo->prepare("UPDATE articles SET status=? WHERE id=? AND author_id=? AND author_type='specialist'");
        if ($stmt->execute([$new_status, $article_id, $specialist_id])) {
            $message = "تم تغيير حالة المقال.";
        } else {
            $error = "فشل تغيير الحالة.";
        }
        header("Location: specialist_dashboard.php?page=articles");
        exit;
    }
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'test_requests', 'articles', 'profile'];
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

$test_requests = $pdo->prepare("SELECT t.*, d.full_name as doctor_name FROM test_requests t LEFT JOIN doctors d ON t.doctor_id = d.id WHERE t.specialist_id = ? OR t.specialist_id IS NULL ORDER BY t.created_at DESC");
$test_requests->execute([$specialist_id]);
$test_requests_list = $test_requests->fetchAll();

$articles = $pdo->prepare("SELECT * FROM articles WHERE author_id = ? AND author_type = 'specialist' ORDER BY published_at DESC");
$articles->execute([$specialist_id]);
$my_articles = $articles->fetchAll();

$all_articles = $pdo->query("SELECT a.*, 
    CASE WHEN a.author_type='doctor' THEN d.full_name WHEN a.author_type='specialist' THEN s.full_name END as author_name
    FROM articles a
    LEFT JOIN doctors d ON a.author_id = d.id AND a.author_type='doctor'
    LEFT JOIN specialists s ON a.author_id = s.id AND a.author_type='specialist'
    ORDER BY a.published_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الأخصائي - المركز الصحي المتقدم</title>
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
        .sidebar nav a:hover, .sidebar nav a.active { background: #8b5cf6; color: white; }
        .logout { margin-top: 2rem; border-top: 1px solid #334155; padding-top: 1rem; }
        .main-content { flex: 1; margin-right: 280px; padding: 2rem; }
        .header { background: white; border-radius: 24px; padding: 1rem 2rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .welcome h2 { font-size: 1.5rem; }
        .welcome p { color: #64748b; }
        .alert-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 12px; margin-bottom: 1rem; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 12px; margin-bottom: 1rem; border: 1px solid #fecaca; }
        .card { background: white; border-radius: 24px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .card h3 { font-size: 1.3rem; margin-bottom: 1rem; border-right: 4px solid #8b5cf6; padding-right: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: right; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; }
        .btn { padding: 6px 14px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: white; text-decoration: none; display: inline-block; }
        .btn-primary { background: #8b5cf6; }
        .btn-success { background: #10b981; }
        .btn-warning { background: #f59e0b; }
        .btn-danger { background: #dc2626; }
        .btn-info { background: #0ea5e9; }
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
                <h2>مرحباً، <?= htmlspecialchars($specialist_name) ?></h2>
                <p>لوحة تحكم الأخصائي</p>
            </div>
        </div>
        <?php if ($message): ?><div class="alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php include "modules/{$page}.php"; ?>
    </div>
</div>
</body>
</html>