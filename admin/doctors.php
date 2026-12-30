<?php
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
$current_page_name = 'doctors';

require_once '../config/Database.php';
$database = new Database();
$conn = $database->getConnection();

$message = '';

// ============ كل عمليات التعديل تتطلب POST + رمز CSRF ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $message = 'انتهت صلاحية الجلسة. يرجى تحديث الصفحة وإعادة المحاولة.';
    } elseif (isset($_POST['add_doctor'])) {
        csrf_check();
        try {
            $full_name = trim($_POST['full_name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $specialization = trim($_POST['specialization']);
            $license_number = trim($_POST['license_number']);
            $gender = $_POST['gender'];
            $password = trim($_POST['password']);

            if (empty($password)) {
                $message = "يرجى إدخال كلمة مرور للطبيب.";
            } elseif (empty($license_number)) {
                $message = "يرجى إدخال رقم الترخيص.";
            } else {
                $check = $conn->prepare("SELECT id FROM doctors WHERE email = ?");
                $check->execute([$email]);
                if ($check->rowCount() > 0) {
                    $message = "البريد الإلكتروني مستخدم بالفعل.";
                } else {
                    $check_lic = $conn->prepare("SELECT id FROM doctors WHERE license_number = ?");
                    $check_lic->execute([$license_number]);
                    if ($check_lic->rowCount() > 0) {
                        $message = "رقم الترخيص مستخدم بالفعل.";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("INSERT INTO doctors (full_name, email, phone, specialization, license_number, gender, status, password) VALUES (?, ?, ?, ?, ?, ?, 'approved', ?)");
                        $stmt->execute([$full_name, $email, $phone, $specialization, $license_number, $gender, $hashed_password]);
                        $message = "تم إضافة الطبيب بنجاح.";
                    }
                }
            }
        } catch (Exception $e) {
            $message = "حدث خطأ: " . $e->getMessage();
        }
    }
    // ============ REQ-016 : تعديل بيانات الطبيب ============
    elseif (isset($_POST['edit_doctor'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $specialization = trim($_POST['specialization']);
        $license_number = trim($_POST['license_number']);
        $gender = $_POST['gender'];
        $status = $_POST['status'];

        $allowed_status = ['pending', 'approved', 'rejected', 'suspended'];
        if (!in_array($status, $allowed_status, true)) {
            $status = 'pending';
        }

        try {
            $check = $conn->prepare("SELECT id FROM doctors WHERE email = ? AND id != ?");
            $check->execute([$email, $id]);
            if ($check->rowCount() > 0) {
                $message = "البريد الإلكتروني مستخدم بالفعل.";
            } else {
                $check_lic = $conn->prepare("SELECT id FROM doctors WHERE license_number = ? AND id != ?");
                $check_lic->execute([$license_number, $id]);
                if ($check_lic->rowCount() > 0) {
                    $message = "رقم الترخيص مستخدم بالفعل.";
                } else {
                    $stmt = $conn->prepare("UPDATE doctors SET full_name=?, email=?, phone=?, specialization=?, license_number=?, gender=?, status=? WHERE id=?");
                    $stmt->execute([$full_name, $email, $phone, $specialization, $license_number, $gender, $status, $id]);
                    $message = "تم تحديث بيانات الطبيب بنجاح.";
                }
            }
        } catch (Exception $e) {
            $message = "حدث خطأ: " . $e->getMessage();
        }
    }
    // ============ REQ-016 : تغيير حالة الحساب ============
    elseif (isset($_POST['update_doctor_status'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $action = $_POST['status_action'];

        $status = match($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'reactivate' => 'approved',
            default => null
        };

        if ($status === null) {
            $message = "إجراء غير معروف.";
        } else {
            $stmt = $conn->prepare("UPDATE doctors SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            $message = "تم تغيير حالة الحساب إلى: " . $status;
        }
    }
    // ============ REQ-016 : إعادة تعيين كلمة المرور ============
    elseif (isset($_POST['reset_doctor_password'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $new_password = $_POST['new_password'] ?? '';

        if (strlen($new_password) < 6) {
            $message = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE doctors SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $id]);
            $message = "تم إعادة تعيين كلمة مرور الطبيب بنجاح.";
        }
    }
    // ============ REQ-016 : حذف الحساب ============
    elseif (isset($_POST['delete_doctor'])) {
        csrf_check();
        $id = (int)$_POST['id'];

        $owned = $conn->prepare("SELECT COUNT(*) FROM articles WHERE author_id = ? AND author_type = 'doctor'");
        $owned->execute([$id]);
        if ($owned->fetchColumn() > 0) {
            $conn->prepare("UPDATE articles SET author_id = NULL WHERE author_id = ? AND author_type = 'doctor'")->execute([$id]);
        }

        $stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");
        $stmt->execute([$id]);
        $message = $stmt->rowCount() > 0 ? "تم حذف حساب الطبيب." : "الطبيب غير موجود.";
    }
}

// جلب قائمة الأطباء (مع كل البيانات اللازمة للتعديل)
$stmt = $conn->query("SELECT id, full_name, email, phone, specialization, license_number, gender, status FROM doctors ORDER BY created_at DESC");
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأطباء - المركز الصحي المتقدم</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* المحتوى الرئيسي */
    .main-content {
        margin-right: 260px;
        padding: 30px;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-color);
    }

    /* جدول الأطباء */
    .doctors-table {
        width: 100%;
        border-collapse: collapse;
        background: var(--card-bg);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 15px var(--card-shadow);
    }

    .doctors-table th {
        background: var(--border-color);
        padding: 16px;
        text-align: right;
        font-weight: 700;
        color: var(--text-color);
    }

    .doctors-table td {
        padding: 16px;
        text-align: right;
        border-bottom: 1px solid var(--border-color);
    }

    .doctors-table tr:last-child td {
        border-bottom: none;
    }

    .status {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .status-pending { background: #fef3c7; color: #d97706; }
    .status-approved { background: #dcfce7; color: #166534; }
    .status-rejected, .status-suspended { background: #fee2e2; color: #dc2626; }

    .btn-add {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: transform 0.2s;
    }

    .btn-add:hover {
        transform: translateY(-2px);
    }

    .add-doctor-form {
        background: var(--card-bg);
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 4px 15px var(--card-shadow);
        display: none;
    }

    .add-doctor-form.active {
        display: block;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--text-color);
    }

    .form-group input, .form-group select {
        width: 100%;
        padding: 12px;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        font-family: 'Tajawal', sans-serif;
        font-size: 1rem;
        background: var(--card-bg);
        color: var(--text-color);
    }

    .form-group input:focus, .form-group select:focus {
        outline: none;
        border-color: #0ea5e9;
    }

    .password-wrapper {
        position: relative;
    }

    .toggle-password {
        position: absolute;
        left: 12px;
        top: 10px;
        cursor: pointer;
        font-size: 18px;
        color: #94a3b8;
        user-select: none;
    }

    .toggle-password:hover {
        color: #0ea5e9;
    }

    .form-actions {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }

    .btn-submit {
        background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-cancel {
        background: var(--border-color);
        color: var(--muted-text);
        border: none;
        padding: 12px 24px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
    }

    .message {
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 20px;
        text-align: center;
        font-weight: 500;
    }

    .message.success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .message.error {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 8px 14px;
        border-radius: 8px;
        color: white;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .approve { background: linear-gradient(135deg, #10b981, #047857); }
    .reject { background: linear-gradient(135deg, #ef4444, #b91c1c); }
    .suspend { background: linear-gradient(135deg, #f59e0b, #b45309); }
    .reactivate { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }

    /* رسالة فارغ */
    .empty-state {
        background: var(--card-bg);
        padding: 40px;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 4px 15px var(--card-shadow);
    }

    .empty-state h3 {
        color: var(--text-color);
        margin-bottom: 10px;
    }

    .empty-state p {
        color: var(--muted-text);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content {
            margin-right: 80px;
        }
        .page-header {
            flex-direction: column;
            align-items: stretch;
        }
        .actions {
            justify-content: center;
        }
    }
</style>
    <?php include 'includes/theme_logic.php'; ?>
    <?php include 'includes/sidebar.php'; ?> 
</head>
<body>
    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">إدارة الأطباء (<?= count($doctors) ?>)</h1>
            <button class="btn-add" id="toggleForm">
                <span>+</span> إضافة طبيب جديد
            </button>
        </div>

        <?php if ($message): ?>
            <div class="message <?= strpos($message, 'خطأ') !== false ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- نموذج إضافة طبيب -->
        <form class="add-doctor-form" id="doctorForm" method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">الاسم الكامل</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">رقم الجوال</label>
                    <input type="tel" id="phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="specialization">التخصص</label>
                    <input type="text" id="specialization" name="specialization" placeholder="مثال: أمراض القلب" required>
                </div>
                <div class="form-group">
                    <label for="license_number">رقم الترخيص</label>
                    <input type="text" id="license_number" name="license_number" placeholder="مثال: LIC-2025-001" required>
                </div>
                <div class="form-group">
                    <label for="gender">الجنس</label>
                    <select id="gender" name="gender" required>
                        <option value="">-- اختر --</option>
                        <option value="male">ذكر</option>
                        <option value="female">أنثى</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required>
                        <span class="toggle-password" onclick="togglePassword('password', this)">👁️</span>
                    </div>
                </div>
            </div>
            <input type="hidden" name="add_doctor" value="1">
            <?= csrf_field() ?>
            <div class="form-actions">
                <button type="button" class="btn-cancel" id="cancelForm">إلغاء</button>
                <button type="submit" class="btn-submit">إضافة الطبيب</button>
            </div>
        </form>

        <!-- جدول الأطباء -->
        <?php if (count($doctors) > 0): ?>
        <table class="doctors-table">
            <thead>
                <tr>
                    <th>الاسم الكامل</th>
                    <th>التخصص</th>
                    <th>رقم الجوال</th>
                    <th>البريد الإلكتروني</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($doctors as $doc): ?>
                <tr>
                    <td><?= htmlspecialchars($doc['full_name']) ?></td>
                    <td><?= htmlspecialchars($doc['specialization']) ?></td>
                    <td><?= htmlspecialchars($doc['phone'] ?? 'غير متوفر') ?></td>
                    <td><?= htmlspecialchars($doc['email']) ?></td>
                    <td>
                        <span class="status status-<?= $doc['status'] ?>"><?= 
                            match($doc['status']) {
                                'pending' => 'بانتظار الموافقة',
                                'approved' => 'معتمد',
                                'rejected' => 'مرفوض',
                                'suspended' => 'معلق',
                                default => 'غير معروف'
                            }
                        ?></span>
                    </td>
                    <td class="actions">
                        <?php if ($doc['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="status_action" value="approve">
                                <button type="submit" name="update_doctor_status" value="1" class="btn-action approve">موافقة</button>
                            </form>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="status_action" value="reject">
                                <button type="submit" name="update_doctor_status" value="1" class="btn-action reject">رفض</button>
                            </form>
                        <?php elseif ($doc['status'] === 'approved'): ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="status_action" value="suspend">
                                <button type="submit" name="update_doctor_status" value="1" class="btn-action suspend">تعليق</button>
                            </form>
                        <?php elseif ($doc['status'] === 'suspended'): ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="status_action" value="reactivate">
                                <button type="submit" name="update_doctor_status" value="1" class="btn-action reactivate">إعادة التفعيل</button>
                            </form>
                        <?php elseif ($doc['status'] === 'rejected'): ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="status_action" value="approve">
                                <button type="submit" name="update_doctor_status" value="1" class="btn-action approve">إعادة الموافقة</button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-action edit"
                                onclick='openEditDoctor(<?= json_encode([
                                    'id'             => (int)$doc['id'],
                                    'full_name'      => $doc['full_name'],
                                    'email'          => $doc['email'],
                                    'phone'          => $doc['phone'] ?? '',
                                    'specialization' => $doc['specialization'] ?? '',
                                    'license_number' => $doc['license_number'],
                                    'gender'         => $doc['gender'],
                                    'status'         => $doc['status'],
                                ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>تعديل</button>

                        <button type="button" class="btn-action reactivate"
                                onclick='openResetPassword(<?= (int)$doc['id'] ?>, <?= json_encode($doc['full_name'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>كلمة المرور</button>

                        <form method="POST" style="display:inline" onsubmit="return confirm('هل تريد حذف حساب الطبيب نهائياً؟');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                            <button type="submit" name="delete_doctor" value="1" class="btn-action reject">حذف</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <h3>لا يوجد أطباء مسجلين حاليًا</h3>
            <p>يمكنك إضافة أول طبيب عبر نموذج "إضافة طبيب جديد" بالأعلى.</p>
        </div>
        <?php endif; ?>
    </div>

<!-- ============ نافذة تعديل بيانات الطبيب ============ -->
<div id="editDoctorModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:20px; width:92%; max-width:620px; max-height:90vh; overflow:auto; padding:28px;">
        <h3 style="margin-bottom:18px; color:#0f172a;">تعديل بيانات الطبيب</h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ed_id">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                <div class="form-group">
                    <label>الاسم الكامل</label>
                    <input type="text" name="full_name" id="ed_full_name" required>
                </div>
                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" id="ed_email" required>
                </div>
                <div class="form-group">
                    <label>رقم الجوال</label>
                    <input type="text" name="phone" id="ed_phone">
                </div>
                <div class="form-group">
                    <label>التخصص</label>
                    <input type="text" name="specialization" id="ed_specialization">
                </div>
                <div class="form-group">
                    <label>رقم الترخيص</label>
                    <input type="text" name="license_number" id="ed_license" required>
                </div>
                <div class="form-group">
                    <label>الجنس</label>
                    <select name="gender" id="ed_gender">
                        <option value="male">ذكر</option>
                        <option value="female">أنثى</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>الحالة</label>
                    <select name="status" id="ed_status">
                        <option value="pending">بانتظار الموافقة</option>
                        <option value="approved">معتمد</option>
                        <option value="rejected">مرفوض</option>
                        <option value="suspended">معلق</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('editDoctorModal')">إلغاء</button>
                <button type="submit" name="edit_doctor" value="1" class="btn-submit">حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>

<!-- ============ نافذة إعادة تعيين كلمة المرور ============ -->
<div id="resetPasswordModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:20px; width:92%; max-width:440px; padding:28px;">
        <h3 style="margin-bottom:6px; color:#0f172a;">إعادة تعيين كلمة المرور</h3>
        <p style="font-size:.9rem; color:#64748b; margin-bottom:18px;" id="resetTargetName"></p>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="rp_id">
            <div class="form-group">
                <label>كلمة المرور الجديدة</label>
                <input type="password" name="new_password" minlength="6" required>
                <small style="color:#64748b;">6 أحرف على الأقل</small>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('resetPasswordModal')">إلغاء</button>
                <button type="submit" name="reset_doctor_password" value="1" class="btn-submit">تحديث كلمة المرور</button>
            </div>
        </form>
    </div>
</div>

<script>
    const doctorForm = document.getElementById('doctorForm');
    if (doctorForm) {
        document.getElementById('toggleForm').addEventListener('click', function() {
            doctorForm.classList.toggle('active');
        });
        document.getElementById('cancelForm').addEventListener('click', function() {
            doctorForm.classList.remove('active');
        });
    }

    function togglePassword(fieldId, element) {
        const input = document.getElementById(fieldId);
        if (input.type === "password") {
            input.type = "text";
            element.textContent = "🙈";
        } else {
            input.type = "password";
            element.textContent = "👁️";
        }
    }

    function showModal(id) { const m = document.getElementById(id); m.style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    function openEditDoctor(data) {
        document.getElementById('ed_id').value = data.id;
        document.getElementById('ed_full_name').value = data.full_name || '';
        document.getElementById('ed_email').value = data.email || '';
        document.getElementById('ed_phone').value = data.phone || '';
        document.getElementById('ed_specialization').value = data.specialization || '';
        document.getElementById('ed_license').value = data.license_number || '';
        document.getElementById('ed_gender').value = data.gender || 'male';
        document.getElementById('ed_status').value = data.status || 'pending';
        showModal('editDoctorModal');
    }

    function openResetPassword(id, name) {
        document.getElementById('rp_id').value = id;
        document.getElementById('resetTargetName').textContent = 'الحساب: ' + name;
        showModal('resetPasswordModal');
    }

    document.querySelectorAll('[id^="editDoctorModal"], [id^="resetPasswordModal"]').forEach(function (el) {
        el.addEventListener('click', function (event) { if (event.target === el) el.style.display = 'none'; });
    });
</script>
</body>
</html>
