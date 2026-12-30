<div class="card">
    <h3>إضافة طلب تحليل جديد</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add_test_request">
        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:1rem;">
            <div class="form-group">
                <label>المريض</label>
                <select name="patient_id" id="patient_select" onchange="document.getElementById('patient_name_input').value=this.options[this.selectedIndex].text">
                    <option value="">-- اختر المريض --</option>
                    <?php foreach ($patients_list as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>اسم المريض (نص)</label>
                <input type="text" name="patient_name" id="patient_name_input" required>
            </div>
            <div class="form-group">
                <label>نوع التحليل</label>
                <input type="text" name="test_type" required placeholder="مثال: تحليل دم كامل">
            </div>
            <div class="form-group">
                <label>الأخصائي المسؤول</label>
                <select name="specialist_id">
                    <option value="">-- اختر الأخصائي --</option>
                    <?php foreach ($specialists_list as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['field']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>ملاحظات</label>
            <textarea name="notes" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-success">إضافة الطلب</button>
    </form>
</div>

<div class="card">
    <h3>طلبات التحاليل التي أضفتها</h3>
    <?php if (empty($doctor_test_requests)): ?>
        <p>لا توجد طلبات تحاليل مضافة.</p>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table>
            <thead><tr><th>المريض</th><th>نوع التحليل</th><th>الأخصائي</th><th>الحالة</th><th>النتيجة</th><th>التاريخ</th><th>تغيير الحالة</th><th>الإجراءات</th></tr>
                    </thead>
            <tbody>
                <?php foreach ($doctor_test_requests as $req): ?>
                <tr>
                    <td><?= htmlspecialchars($req['patient_name']) ?></td>
                    <td><?= htmlspecialchars($req['test_type']) ?></td>
                    <td><?= htmlspecialchars($req['specialist_name'] ?? 'غير محدد') ?></td>
                    <td><?= ['pending'=>'قيد الانتظار','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','cancelled'=>'ملغي'][$req['status']] ?? $req['status'] ?></td>
                    <td><?= nl2br(htmlspecialchars($req['result'] ?? '-')) ?></td>
                    <td><?= date('Y-m-d', strtotime($req['created_at'])) ?></td>
                    <td>
                        <?php // REQ-043 : تغيير حالة طلب التحليل من الطبيب ?>
                        <form method="POST" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="action" value="change_test_status">
                            <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                            <select name="new_status" style="padding:6px; border-radius:8px; border:1px solid #cbd5e1;">
                                <option value="pending"   <?= $req['status'] === 'pending'   ? 'selected' : '' ?>>قيد الانتظار</option>
                                <option value="in_progress" <?= $req['status'] === 'in_progress' ? 'selected' : '' ?>>قيد التنفيذ</option>
                                <option value="completed" <?= $req['status'] === 'completed' ? 'selected' : '' ?>>مكتمل</option>
                                <option value="cancelled" <?= $req['status'] === 'cancelled' ? 'selected' : '' ?>>ملغي</option>
                            </select>
                            <button type="submit" class="btn" style="padding:6px 12px;">تحديث</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($req['status'] == 'pending'): ?>
                            <button class="btn btn-warning" onclick='editRequest(<?= (int)$req['id'] ?>, <?= json_encode($req['patient_name'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= json_encode($req['test_type'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= $req['specialist_id'] !== null ? (int)$req['specialist_id'] : 'null' ?>, <?= json_encode($req['notes'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>تعديل</button>
                            <button class="btn btn-danger" onclick="deleteRequest(<?= (int)$req['id'] ?>)">حذف</button>
                        <?php elseif ($req['status'] == 'completed'): ?>
                            <span style="color:#16a34a;">مكتمل</span>
                        <?php elseif ($req['status'] == 'cancelled'): ?>
                            <span style="color:#dc2626;">ملغي</span>
                        <?php else: ?>
                            <span style="color:#d97706;">قيد التنفيذ</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="action" value="delete_test_request">
    <input type="hidden" name="request_id" id="delete_request_id">
</form>

<div id="editRequestModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:2rem; border-radius:24px; width:90%; max-width:500px;">
        <h3>تعديل طلب التحليل</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_test_request">
            <input type="hidden" name="request_id" id="edit_request_id">
            <div class="form-group"><label>اسم المريض</label><input type="text" name="patient_name" id="edit_patient_name" required></div>
            <div class="form-group"><label>نوع التحليل</label><input type="text" name="test_type" id="edit_test_type" required></div>
            <div class="form-group">
                <label>الأخصائي المسؤول</label>
                <select name="specialist_id" id="edit_specialist_id">
                    <option value="">-- اختر الأخصائي --</option>
                    <?php foreach ($specialists_list as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>ملاحظات</label><textarea name="notes" id="edit_notes" rows="2"></textarea></div>
            <button type="submit" class="btn btn-success">حفظ التغييرات</button>
            <button type="button" class="btn btn-danger" onclick="document.getElementById('editRequestModal').style.display='none'">إلغاء</button>
        </form>
    </div>
</div>

<script>
function deleteRequest(id) {
    if (confirm('حذف طلب التحليل؟')) {
        document.getElementById('delete_request_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
function editRequest(id, patientName, testType, specialistId, notes) {
    document.getElementById('edit_request_id').value = id;
    document.getElementById('edit_patient_name').value = patientName;
    document.getElementById('edit_test_type').value = testType;
    document.getElementById('edit_specialist_id').value = specialistId || '';
    document.getElementById('edit_notes').value = notes;
    document.getElementById('editRequestModal').style.display = 'flex';
}
</script>
