<?php
$stmt = $pdo->prepare("SELECT full_name, email, phone, specialization, password FROM doctors WHERE id = ?");
$stmt->execute([$doctor_id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

$profile_message = '';
$profile_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $stmt = $pdo->prepare("UPDATE doctors SET full_name=?, email=?, phone=?, specialization=? WHERE id=?");
    if ($stmt->execute([$full_name, $email, $phone, $specialization, $doctor_id])) {
        $_SESSION['user_name'] = $full_name;
        $profile_message = "تم تحديث البيانات.";
    } else {
        $profile_error = "فشل التحديث.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    if (!password_verify($current, $doc['password'])) {
        $profile_error = "كلمة المرور الحالية غير صحيحة.";
    } elseif ($new !== $confirm) {
        $profile_error = "كلمة المرور غير متطابقة.";
    } elseif (strlen($new) < 6) {
        $profile_error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
    } else {
        $stmt = $pdo->prepare("UPDATE doctors SET password=? WHERE id=?");
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $doctor_id]);
        $profile_message = "تم تغيير كلمة المرور.";
        $doc['password'] = password_hash($new, PASSWORD_DEFAULT);
    }
}
?>
<div class="card">
    <h3>الملف الشخصي</h3>
    <?php if ($profile_message): ?><div class="alert-success"><?= htmlspecialchars($profile_message) ?></div><?php endif; ?>
    <?php if ($profile_error): ?><div class="alert-error"><?= htmlspecialchars($profile_error) ?></div><?php endif; ?>
    <form method="POST">
        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:1rem;">
            <div class="form-group"><label>الاسم الكامل</label><input type="text" name="full_name" value="<?= htmlspecialchars($doc['full_name']) ?>" required></div>
            <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" value="<?= htmlspecialchars($doc['email']) ?>" required></div>
            <div class="form-group"><label>رقم الهاتف</label><input type="tel" name="phone" value="<?= htmlspecialchars($doc['phone']) ?>"></div>
            <div class="form-group"><label>التخصص</label><input type="text" name="specialization" value="<?= htmlspecialchars($doc['specialization']) ?>"></div>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary" style="margin-top:1rem;">حفظ التغييرات</button>
    </form>
</div>

<div class="card">
    <h3>تغيير كلمة المرور</h3>
    <form method="POST" style="max-width:400px;">
        <div class="form-group"><label>كلمة المرور الحالية</label><input type="password" name="current_password" required></div>
        <div class="form-group"><label>كلمة المرور الجديدة</label><input type="password" name="new_password" required minlength="6"></div>
        <div class="form-group"><label>تأكيد كلمة المرور</label><input type="password" name="confirm_password" required></div>
        <button type="submit" name="change_password" class="btn btn-warning">تغيير كلمة المرور</button>
    </form>
</div>