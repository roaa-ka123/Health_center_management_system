<?php
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
$current_page_name = 'staff';

require_once '../config/Database.php';
$database = new Database();
$conn = $database->getConnection();


$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $message = 'انتهت صلاحية الجلسة. يرجى تحديث الصفحة وإعادة المحاولة.';
    }
    // ============ إضافة موظف ============
    elseif (isset($_POST['add_staff'])) {
        csrf_check();
        try {
            $full_name = trim($_POST['full_name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $position = trim($_POST['position']);
            $status = 'active';
            $password = trim($_POST['password']);

            if (empty($password)) {
                $message = "يرجى إدخال كلمة مرور للموظف.";
            } else {
                $check = $conn->prepare("SELECT id FROM staff WHERE email = ?");
                $check->execute([$email]);
                if ($check->rowCount() > 0) {
                    $message = "البريد الإلكتروني مستخدم بالفعل.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO staff (full_name, email, phone, position, status, password) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$full_name, $email, $phone, $position, $status, $hashed_password]);
                    $message = "تم إضافة الموظف بنجاح.";
                }
            }
        } catch (Exception $e) {
            $message = "حدث خطأ: " . $e->getMessage();
        }
    }
    // ============ REQ-018 : تعديل بيانات الموظف ============
    elseif (isset($_POST['edit_staff'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $position = trim($_POST['position']);
        $status = ($_POST['status'] === 'suspended') ? 'suspended' : 'active';

        try {
            $check = $conn->prepare("SELECT id FROM staff WHERE email = ? AND id != ?");
            $check->execute([$email, $id]);
            if ($check->rowCount() > 0) {
                $message = "البريد الإلكتروني مستخدم بالفعل.";
            } else {
                $stmt = $conn->prepare("UPDATE staff SET full_name=?, email=?, phone=?, position=?, status=? WHERE id=?");
                $stmt->execute([$full_name, $email, $phone, $position, $status, $id]);
                $message = "تم تحديث بيانات الموظف بنجاح.";
            }
        } catch (Exception $e) {
            $message = "حدث خطأ: " . $e->getMessage();
        }
    }
    // ============ REQ-018 : تعليق / تفعيل الحساب ============
    elseif (isset($_POST['toggle_staff_status'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $status = ($_POST['status_action'] === 'suspend') ? 'suspended' : 'active';

        $stmt = $conn->prepare("UPDATE staff SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        $message = "تم تحديث حالة الحساب.";
    }
    // ============ REQ-018 : إعادة تعيين كلمة المرور ============
    elseif (isset($_POST['reset_staff_password'])) {
        csrf_check();
        $id = (int)$_POST['id'];
        $new_password = $_POST['new_password'] ?? '';

        if (strlen($new_password) < 6) {
            $message = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE staff SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $id]);
            $message = "تم إعادة تعيين كلمة مرور الموظف بنجاح.";
        }
    }
    // ============ REQ-018 : حذف الحساب ============
    elseif (isset($_POST['delete_staff'])) {
        csrf_check();
        $id = (int)$_POST['id'];

        // invoices.staff_id و surveys.created_by معهما ON DELETE CASCADE،
        // فالحذف سيمسح فواتير واستبيانات الموظف. نمنع الحذف عند وجودها.
        $invoices_count = (int)$conn->query("SELECT COUNT(*) FROM invoices WHERE staff_id = " . $id)->fetchColumn();
        $surveys_count  = (int)$conn->query("SELECT COUNT(*) FROM surveys WHERE created_by = " . $id)->fetchColumn();

        if ($invoices_count > 0 || $surveys_count > 0) {
            $message = "لا يمكن حذف هذا الموظف لارتباطه بـ $invoices_count فاتورة و $surveys_count استبيان. "
                     . 'يمكنك إيقاف حسابه بدلاً من ذلك (تغيير الحالة إلى inactive).';
        } else {
            $stmt = $conn->prepare("DELETE FROM staff WHERE id = ?");
            $stmt->execute([$id]);
            $message = $stmt->rowCount() > 0 ? "تم حذف حساب الموظف." : "الموظف غير موجود.";
        }
    }
}


$stmt = $conn->query("SELECT id, full_name, email, phone, position, status FROM staff ORDER BY created_at DESC");
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الموظفين - المركز الصحي المتقدم</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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

        .add-staff-form {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px var(--card-shadow);
            display: none;
        }

        .add-staff-form.active {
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
            position: relative;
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

        .staff-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px var(--card-shadow);
        }

        .staff-table th {
            background: var(--border-color);
            padding: 16px;
            text-align: right;
            font-weight: 700;
            color: var(--text-color);
        }

        .staff-table td {
            padding: 16px;
            text-align: right;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
        }

        .staff-table tr:last-child td {
            border-bottom: none;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-active { background: #dcfce7; color: #166534; }
        .status-suspended { background: #fee2e2; color: #dc2626; }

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

        .activate { background: linear-gradient(135deg, #10b981, #047857); }
        .suspend { background: linear-gradient(135deg, #f59e0b, #b45309); }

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

        @media (max-width: 768px) {
            .main-content {
                margin-right: 80px;
            }
            .form-grid {
                grid-template-columns: 1fr;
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
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">إدارة الموظفين (<?= count($staff) ?>)</h1>
            <button class="btn-add" id="toggleForm">
                <span>+</span> إضافة موظف جديد
            </button>
        </div>

        <?php if ($message): ?>
            <div class="message <?= strpos($message, 'خطأ') !== false ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        
        <form class="add-staff-form" id="staffForm" method="POST">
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
                    <label for="position">المسمى الوظيفي</label>
                    <input type="text" id="position" name="position" placeholder="مثل: موظف أمن، موظف IT، إلخ" required>
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required>
                        <span class="toggle-password" onclick="togglePassword('password', this)">👁️</span>
                    </div>
                </div>
            </div>
            <input type="hidden" name="add_staff" value="1">
            <?= csrf_field() ?>
            <div class="form-actions">
                <button type="button" class="btn-cancel" id="cancelForm">إلغاء</button>
                <button type="submit" class="btn-submit">إضافة الموظف</button>
            </div>
        </form>

        
        <?php if (count($staff) > 0): ?>
        <table class="staff-table">
            <thead>
                <tr>
                    <th>الاسم الكامل</th>
                    <th>المسمى الوظيفي</th>
                    <th>رقم الجوال</th>
                    <th>البريد الإلكتروني</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staff as $employee): ?>
                <tr>
                    <td><?= htmlspecialchars($employee['full_name']) ?></td>
                    <td><?= htmlspecialchars($employee['position']) ?></td>
                    <td><?= htmlspecialchars($employee['phone'] ?? 'غير متوفر') ?></td>
                    <td><?= htmlspecialchars($employee['email']) ?></td>
                    <td><span class="status status-<?= $employee['status'] ?>"><?= $employee['status'] === 'active' ? 'فعال' : 'معلق' ?></span></td>
                    <td class="actions">
                        <?php if ($employee['status'] === 'active'): ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$employee['id'] ?>">
                                <input type="hidden" name="status_action" value="suspend">
                                <button type="submit" name="toggle_staff_status" value="1" class="btn-action suspend">تعليق</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$employee['id'] ?>">
                                <input type="hidden" name="status_action" value="activate">
                                <button type="submit" name="toggle_staff_status" value="1" class="btn-action activate">تفعيل</button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-action edit"
                                onclick='openEditStaff(<?= json_encode([
                                    'id'        => (int)$employee['id'],
                                    'full_name' => $employee['full_name'],
                                    'email'     => $employee['email'],
                                    'phone'     => $employee['phone'] ?? '',
                                    'position'  => $employee['position'],
                                    'status'    => $employee['status'],
                                ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>تعديل</button>

                        <button type="button" class="btn-action reactivate"
                                onclick='openResetStaffPassword(<?= (int)$employee['id'] ?>, <?= json_encode($employee['full_name'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>كلمة المرور</button>

                        <form method="POST" style="display:inline" onsubmit="return confirm('سيتم حذف الحساب نهائياً. هل أنت متأكد؟ (يُمنع الحذف إن كان مرتبطاً بفواتير أو استبيانات)');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$employee['id'] ?>">
                            <button type="submit" name="delete_staff" value="1" class="btn-action reject">حذف</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <h3>لا يوجد موظفين مسجلين حاليًا</h3>
            <p>يمكنك إضافة موظفين جدد باستخدام زر "إضافة موظف جديد".</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- نافذة تعديل بيانات الموظف -->
    <div id="editStaffModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:20px; width:92%; max-width:560px; max-height:90vh; overflow:auto; padding:28px;">
            <h3 style="margin-bottom:18px; color:#0f172a;">تعديل بيانات الموظف</h3>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="st_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>الاسم الكامل</label>
                        <input type="text" name="full_name" id="st_full_name" required>
                    </div>
                    <div class="form-group">
                        <label>البريد الإلكتروني</label>
                        <input type="email" name="email" id="st_email" required>
                    </div>
                    <div class="form-group">
                        <label>رقم الجوال</label>
                        <input type="tel" name="phone" id="st_phone">
                    </div>
                    <div class="form-group">
                        <label>المسمى الوظيفي</label>
                        <input type="text" name="position" id="st_position" required>
                    </div>
                    <div class="form-group">
                        <label>الحالة</label>
                        <select name="status" id="st_status">
                            <option value="active">فعال</option>
                            <option value="suspended">معلق</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('editStaffModal')">إلغاء</button>
                    <button type="submit" name="edit_staff" value="1" class="btn-submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <!-- نافذة إعادة تعيين كلمة المرور -->
    <div id="resetStaffPasswordModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:20px; width:92%; max-width:440px; padding:28px;">
            <h3 style="margin-bottom:6px; color:#0f172a;">إعادة تعيين كلمة المرور</h3>
            <p style="font-size:.9rem; color:#64748b; margin-bottom:18px;" id="resetStaffTarget"></p>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="rps2_id">
                <div class="form-group">
                    <label>كلمة المرور الجديدة</label>
                    <input type="password" name="new_password" minlength="6" required>
                    <small style="color:#64748b;">6 أحرف على الأقل</small>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('resetStaffPasswordModal')">إلغاء</button>
                    <button type="submit" name="reset_staff_password" value="1" class="btn-submit">تحديث كلمة المرور</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const staffForm = document.getElementById('staffForm');
        if (staffForm) {
            document.getElementById('toggleForm').addEventListener('click', function() {
                staffForm.classList.toggle('active');
            });
            document.getElementById('cancelForm').addEventListener('click', function() {
                staffForm.classList.remove('active');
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

        function showModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function openEditStaff(data) {
            document.getElementById('st_id').value = data.id;
            document.getElementById('st_full_name').value = data.full_name || '';
            document.getElementById('st_email').value = data.email || '';
            document.getElementById('st_phone').value = data.phone || '';
            document.getElementById('st_position').value = data.position || '';
            document.getElementById('st_status').value = data.status || 'active';
            showModal('editStaffModal');
        }

        function openResetStaffPassword(id, name) {
            document.getElementById('rps2_id').value = id;
            document.getElementById('resetStaffTarget').textContent = 'الحساب: ' + name;
            showModal('resetStaffPasswordModal');
        }

        ['editStaffModal', 'resetStaffPasswordModal'].forEach(function (id) {
            const el = document.getElementById(id);
            el.addEventListener('click', function (event) { if (event.target === el) el.style.display = 'none'; });
        });
    </script>
</body>
</html>