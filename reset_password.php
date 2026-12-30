<?php
/**
 * REQ-011 - Recover password (الخطوة 2: تعيين كلمة مرور جديدة)
 * يتحقق من الرمز (token) ومن صلاحيته، ثم يحدّث كلمة المرور
 * ويبطل الرمز بعد الاستخدام.
 */
session_start();
require_once 'config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

$role_tables = [
    'patient'   => ['patients',   'مريض'],
    'doctor'    => ['doctors',    'طبيب'],
    'specialist'=> ['specialists','أخصائي'],
    'staff'     => ['staff',      'موظف'],
    'admin'     => ['admins',     'مدير النظام'],
];

$token     = trim($_GET['token'] ?? $_POST['token'] ?? '');
$user_type = strtolower(trim($_GET['type'] ?? $_POST['user_type'] ?? ''));

$message = '';
$error   = '';
$valid_token = false;
$token_row  = null;

// التحقق من الرمز
if ($token !== '' && isset($role_tables[$user_type])) {
    $stmt = $pdo->prepare("SELECT * FROM password_resets
                           WHERE token_hash = ? AND user_type = ?
                             AND used_at IS NULL AND expires_at > NOW()
                           LIMIT 1");
    $stmt->execute([hash('sha256', $token), $user_type]);
    $token_row = $stmt->fetch();

    if ($token_row) {
        $valid_token = true;
    } else {
        $error = 'الرابط غير صالح أو منتهي الصلاحية. يرجى طلب رابط جديد.';
    }
} elseif ($token === '') {
    $error = 'يرجى فتح الرابط المرسل إليك أو طلب رابط استعادة جديد.';
} else {
    $error = 'نوع الحساب غير معروف في الرابط.';
}

// تعيين كلمة المرور الجديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    } elseif ($password !== $password_confirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } else {
        [$table, $role_label] = $role_tables[$user_type];
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $update = $pdo->prepare("UPDATE `$table` SET password = ? WHERE id = ?");
        $update->execute([$hashed, $token_row['user_id']]);

        // إبطال الرمز وكل الرموز السابقة لنفس الحساب
        $pdo->prepare("UPDATE password_resets SET used_at = NOW()
                       WHERE user_type = ? AND user_id = ?")
            ->execute([$user_type, $token_row['user_id']]);

        $valid_token = false;
        $message = "تم تحديث كلمة مرور حساب [$role_label] بنجاح. يمكنك تسجيل الدخول الآن.";
        unset($token_row);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعيين كلمة مرور جديدة - المركز الصحي المتقدم</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Tajawal',sans-serif; }
        body { min-height:100vh; display:flex; align-items:center; justify-content:center;
               background:linear-gradient(135deg,#0ea5e9,#059669); padding:20px; }
        .card { background:#fff; border-radius:24px; box-shadow:0 20px 50px rgba(0,0,0,.18);
                width:100%; max-width:520px; overflow:hidden; }
        .card-header { background:linear-gradient(135deg,#0ea5e9,#059669); color:#fff;
                       padding:32px; text-align:center; }
        .card-header .icon { font-size:46px; }
        .card-header h1 { font-size:1.5rem; margin-top:8px; }
        .card-body { padding:28px 32px 32px; }
        label { display:block; font-weight:700; margin-bottom:8px; color:#0f172a; }
        input { width:100%; padding:12px 14px; border:2px solid #e2e8f0; border-radius:12px;
                font-family:inherit; font-size:1rem; margin-bottom:18px; }
        input:focus { outline:none; border-color:#0ea5e9; }
        button { width:100%; padding:14px; border:none; border-radius:12px; background:#059669;
                 color:#fff; font-size:1.05rem; font-weight:700; cursor:pointer; font-family:inherit; }
        .alert { padding:14px 16px; border-radius:12px; margin-bottom:18px; font-size:.95rem; line-height:1.7; }
        .alert-ok  { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
        .alert-err { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
        .links { text-align:center; margin-top:22px; font-size:.92rem; }
        .links a { color:#0ea5e9; text-decoration:none; display:block; margin-top:8px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <div class="icon">🔐</div>
            <h1>تعيين كلمة مرور جديدة</h1>
            <p style="font-size:.9rem; opacity:.9;">اختر كلمة مرور قوية لحسابك</p>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-ok"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-err"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($valid_token && $token_row): ?>
                <form method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <input type="hidden" name="user_type" value="<?= htmlspecialchars($user_type) ?>">

                    <label for="password">كلمة المرور الجديدة</label>
                    <input type="password" id="password" name="password" minlength="6" required>

                    <label for="password_confirm">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="6" required>

                    <button type="submit">حفظ كلمة المرور</button>
                </form>
            <?php endif; ?>

            <div class="links">
                <a href="login.php">← تسجيل الدخول</a>
                <a href="forgot_password.php">← طلب رابط استعادة جديد</a>
            </div>
        </div>
    </div>
</body>
</html>