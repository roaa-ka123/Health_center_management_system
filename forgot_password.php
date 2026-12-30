<?php
/**
 * REQ-011 - Recover password (الخطوة 1: طلب رابط الاستعادة)
 * يستقبل البريد الإلكتروني + نوع الحساب، ينشئ رمزاً (token) واحداً،
 * يخزّن بصمته (hash) في جدول password_resets، ثم يعرض رابط الاستعادة.
 */
session_start();
require_once 'config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

$message = '';
$error = '';
$reset_link = '';
$masked_email = '';

// خريطة الدور -> جدول الحسابات
$role_tables = [
    'patient'   => ['patients',   'مريض'],
    'doctor'    => ['doctors',    'طبيب'],
    'specialist'=> ['specialists','أخصائي'],
    'staff'     => ['staff',      'موظف'],
    'admin'     => ['admins',     'مدير النظام'],
];

// تنظيف الرموز المنتهية قبل كل طلب
try {
    $pdo->exec("DELETE FROM password_resets WHERE expires_at < NOW() OR used_at IS NOT NULL");
} catch (Throwable $e) {
    // غير حرج
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email     = trim($_POST['email'] ?? '');
    $user_type = trim($_POST['user_type'] ?? '');
    $user_type = strtolower($user_type);

    if ($email === '' || !isset($role_tables[$user_type])) {
        $error = 'يرجى إدخال بريد إلكتروني صحيح واختيار نوع الحساب.';
    } else {
        [$table, $role_label] = $role_tables[$user_type];

        $stmt = $pdo->prepare("SELECT id, email FROM `$table` WHERE email = ?");
        $stmt->execute([$email]);
        $account = $stmt->fetch();

        if (!$account) {
            // لا نكشف وجود الحساب من عدمه (رسالة موحّدة)
            $message = 'إذا كان البريد الإلكتروني مسجلاً لدينا فسيصلك رابط إعادة تعيين كلمة المرور.';
        } else {
            $token     = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires   = date('Y-m-d H:i:s', time() + 3600); // ساعة واحدة

            // إلغاء أي رموز سابقة لنفس الحساب
            $pdo->prepare("UPDATE password_resets SET used_at = NOW()
                           WHERE user_type = ? AND user_id = ? AND used_at IS NULL")
                ->execute([$user_type, $account['id']]);

            $insert = $pdo->prepare("INSERT INTO password_resets
                                     (user_type, user_id, email, token_hash, expires_at)
                                     VALUES (?, ?, ?, ?, ?)");
            $insert->execute([$user_type, $account['id'], $account['email'], $tokenHash, $expires]);

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
            // المسار الفعلي للملف داخل التطبيق (يدعم التثبيت في مجلد فرعي)
            $self     = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/forgot_password.php');
            $base_dir = rtrim(str_replace('/forgot_password.php', '', $self), '/');
            $link     = "$protocol://$host$base_dir/reset_password.php?token=$token&type=" . rawurlencode($user_type);

            $reset_link  = $link;
            $masked_email = substr($account['email'], 0, 2) . '***@' . explode('@', $account['email'])[1];

            $message = "تم إنشاء رابط إعادة تعيين كلمة المرور لحساب [$role_label] بالبريد $masked_email. "
                     . 'الصلاحية ساعة واحدة من الآن.';

            // إرسال بالبريد إن كانت خدمة البريد مفعّلة على الخادم
            if (function_exists('mail')) {
                @mail(
                    $account['email'],
                    'إعادة تعيين كلمة المرور - المركز الصحي المتقدم',
                    "مرحباً،\n\nلإعادة تعيين كلمة المرور اضغط على الرابط التالي:\n$link\n\n"
                    . 'الرجاء تجاهل هذه الرسالة إن لم تطلب إعادة التعيين.'
                );
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور - المركز الصحي المتقدم</title>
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
        input, select { width:100%; padding:12px 14px; border:2px solid #e2e8f0; border-radius:12px;
                        font-family:inherit; font-size:1rem; margin-bottom:18px; }
        input:focus, select:focus { outline:none; border-color:#0ea5e9; }
        button { width:100%; padding:14px; border:none; border-radius:12px; background:#059669;
                 color:#fff; font-size:1.05rem; font-weight:700; cursor:pointer; font-family:inherit; }
        button:hover { background:#047857; }
        .alert { padding:14px 16px; border-radius:12px; margin-bottom:18px; font-size:.95rem; line-height:1.7; }
        .alert-ok  { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
        .alert-err { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
        .reset-box { margin-top:18px; padding:14px; background:#f0f9ff; border:1px dashed #0ea5e9;
                     border-radius:12px; word-break:break-all; font-size:.85rem; direction:ltr; text-align:left; }
        .reset-box a { color:#0369a1; }
        .hint { font-size:.82rem; color:#64748b; margin-top:6px; }
        .links { text-align:center; margin-top:22px; font-size:.92rem; }
        .links a { color:#0ea5e9; text-decoration:none; display:block; margin-top:8px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <div class="icon">🔑</div>
            <h1>استعادة كلمة المرور</h1>
            <p style="font-size:.9rem; opacity:.9;">أدخل بريدك الإلكتروني لتصلك رابط إعادة التعيين</p>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-ok"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-err"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($reset_link): ?>
                <div class="reset-box">
                    <strong>رابط إعادة التعيين (صالح ساعة واحدة):</strong><br>
                    <a href="<?= htmlspecialchars($reset_link) ?>"><?= htmlspecialchars($reset_link) ?></a>
                    <div class="hint">في بيئة الإنتاج يُرسل هذا الرابط إلى البريد تلقائياً عبر mail().</div>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <label for="user_type">نوع الحساب</label>
                <select id="user_type" name="user_type" required>
                    <?php foreach ($role_tables as $key => [$table, $label]): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="email">البريد الإلكتروني</label>
                <input type="email" id="email" name="email" placeholder="example@healthcenter.com" required>

                <button type="submit">إرسال رابط الاستعادة</button>
            </form>

            <div class="links">
                <a href="login.php">← العودة إلى تسجيل الدخول</a>
                <a href="index.php">← الصفحة الرئيسية</a>
            </div>
        </div>
    </div>
</body>
</html>