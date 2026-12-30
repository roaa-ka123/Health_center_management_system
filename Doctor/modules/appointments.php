<div class="card">
    <h3>إدارة المواعيد</h3>
    <?php if (empty($appointments)): ?>
        <p>لا توجد مواعيد.</p>
    <?php else: ?>
    <div style="overflow-x: auto;">
        <table>
            <thead><tr><th>المريض</th><th>التاريخ</th><th>الوقت</th><th>الحالة</th><th>ملاحظات</th><th>الإجراءات</th></tr></thead>
            <tbody>
                <?php foreach ($appointments as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app['patient_name'] ?? 'غير محدد') ?></td>
                    <td><?= htmlspecialchars($app['appointment_date']) ?></td>
                    <td><?= htmlspecialchars($app['appointment_time']) ?></td>
                    <td class="status-<?= $app['status'] ?>"><?= ['pending'=>'قيد الانتظار','confirmed'=>'مؤكد','cancelled'=>'ملغي','completed'=>'مكتمل'][$app['status']] ?? $app['status'] ?></td>
                    <td><?= htmlspecialchars($app['notes']) ?></td>
                    <td>
                        <?php if ($app['status'] == 'pending'): ?>
                        <button class="btn btn-success" onclick="updateStatus(<?= $app['id'] ?>, 'confirmed')">تأكيد</button>
                        <button class="btn btn-danger" onclick="updateStatus(<?= $app['id'] ?>, 'cancelled')">إلغاء</button>
                        <?php elseif ($app['status'] == 'confirmed'): ?>
                        <button class="btn btn-info" onclick="updateStatus(<?= $app['id'] ?>, 'completed')">إتمام</button>
                        <button class="btn btn-danger" onclick="updateStatus(<?= $app['id'] ?>, 'cancelled')">إلغاء</button>
                        <?php else: ?>
                        <span><?= $app['status'] == 'completed' ? 'مكتمل' : 'ملغي' ?></span>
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
    <input type="hidden" name="action" value="update_appointment_status">
    <input type="hidden" name="appointment_id" id="status_appointment_id">
    <input type="hidden" name="new_status" id="status_new_status">
</form>
<script>
function updateStatus(id, status) {
    if (confirm('تأكيد تغيير حالة الموعد؟')) {
        document.getElementById('status_appointment_id').value = id;
        document.getElementById('status_new_status').value = status;
        document.getElementById('statusForm').submit();
    }
}
</script>