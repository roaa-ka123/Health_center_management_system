<div class="card">
    <h3>إضافة طلب تحليل جديد</h3>
    <form method="POST" action="../staff/staff_dashboard.php?page=test_requests" style="display:none;"></form>
    <p style="color:#64748b;">يتم إضافة طلبات التحاليل عبر موظف الاستقبال. هنا يمكنك إدارة الطلبات المخصصة لك.</p>
</div>

<div class="card">
    <h3>طلبات التحاليل</h3>
    <?php if (empty($test_requests_list)): ?>
        <p>لا توجد طلبات تحاليل.</p>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table>
            <thead><tr><th>المريض</th><th>نوع التحليل</th><th>الطبيب الطالب</th><th>الحالة</th><th>النتيجة</th><th>التاريخ</th><th>الإجراءات</th></tr></thead>
            <tbody>
                <?php foreach ($test_requests_list as $req): ?>
                <tr>
                    <td><?= htmlspecialchars($req['patient_name']) ?></td>
                    <td><?= htmlspecialchars($req['test_type']) ?></td>
                    <td><?= htmlspecialchars($req['doctor_name'] ?? '-') ?></td>
                    <td><?= ['pending'=>'قيد الانتظار','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','cancelled'=>'ملغي'][$req['status']] ?? $req['status'] ?></td>
                    <td><?= nl2br(htmlspecialchars($req['result'] ?? '-')) ?></td>
                    <td><?= date('Y-m-d', strtotime($req['created_at'])) ?></td>
                    <td>
                        <?php if ($req['status'] == 'pending'): ?>
                            <button class="btn btn-primary" onclick="changeStatus(<?= $req['id'] ?>, 'in_progress')">بدء التنفيذ</button>
                        <?php elseif ($req['status'] == 'in_progress'): ?>
                            <button class="btn btn-success" onclick="enterResult(<?= $req['id'] ?>)">إدخال النتيجة</button>
                        <?php elseif ($req['status'] == 'completed'): ?>
                            <span style="color:#16a34a;">مكتمل</span>
                        <?php endif; ?>
                        <?php if ($req['status'] != 'completed' && $req['status'] != 'cancelled'): ?>
                            <button class="btn btn-danger" onclick="changeStatus(<?= $req['id'] ?>, 'cancelled')">إلغاء</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<form method="POST" id="statusForm">
    <input type="hidden" name="action" value="change_test_status">
    <input type="hidden" name="request_id" id="status_request_id">
    <input type="hidden" name="new_status" id="status_new_status">
</form>

<div id="resultModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:2rem; border-radius:24px; width:90%; max-width:500px;">
        <h3>إدخال نتيجة التحليل</h3>
        <form method="POST">
            <input type="hidden" name="action" value="enter_test_result">
            <input type="hidden" name="request_id" id="result_request_id">
            <div class="form-group"><label>النتيجة</label><textarea name="result" id="result_text" rows="4" required></textarea></div>
            <button type="submit" class="btn btn-success">حفظ النتيجة</button>
            <button type="button" class="btn btn-danger" onclick="document.getElementById('resultModal').style.display='none'">إلغاء</button>
        </form>
    </div>
</div>

<script>
function changeStatus(id, status) {
    if (confirm('تأكيد تغيير حالة الطلب؟')) {
        document.getElementById('status_request_id').value = id;
        document.getElementById('status_new_status').value = status;
        document.getElementById('statusForm').submit();
    }
}
function enterResult(id) {
    document.getElementById('result_request_id').value = id;
    document.getElementById('result_text').value = '';
    document.getElementById('resultModal').style.display = 'flex';
}
</script>