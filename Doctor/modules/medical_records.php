<div class="card">
    <h3>إضافة سجل طبي جديد</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add_medical_record">
        <div class="form-group">
            <label>المريض</label>
            <select name="patient_id" required>
                <option value="">-- اختر المريض --</option>
                <?php foreach ($patients as $p): ?>
                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>تاريخ السجل</label>
            <input type="date" name="record_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label>التشخيص</label>
            <textarea name="diagnosis" rows="3" required></textarea>
        </div>
        <div class="form-group">
            <label>العلاج</label>
            <textarea name="treatment" rows="3"></textarea>
        </div>
        <div class="form-group">
            <label>ملاحظات الطبيب</label>
            <textarea name="doctor_notes" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-success">حفظ السجل الطبي</button>
    </form>
</div>

<div class="card">
    <h3>السجلات الطبية</h3>
    <?php if (empty($medical_records)): ?>
        <p>لا توجد سجلات طبية.</p>
    <?php else: ?>
    <div style="overflow-x: auto;">
        <table>
            <thead><tr><th>المريض</th><th>التاريخ</th><th>التشخيص</th><th>العلاج</th><th>الإجراءات</th></tr></thead>
            <tbody>
                <?php foreach ($medical_records as $rec): ?>
                <tr>
                    <td><?= htmlspecialchars($rec['patient_name'] ?? 'غير محدد') ?></td>
                    <td><?= htmlspecialchars($rec['record_date']) ?></td>
                    <td><?= nl2br(htmlspecialchars($rec['diagnosis'])) ?></td>
                    <td><?= nl2br(htmlspecialchars($rec['treatment'])) ?></td>
                    <td><button class="btn btn-warning" onclick='editRecord(<?= (int)$rec['id'] ?>, <?= json_encode($rec['diagnosis'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= json_encode($rec['treatment'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>, <?= json_encode($rec['doctor_notes'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>تعديل</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($legacy_medical_records)): ?>
<div class="card">
    <h3>سجلات طبية سابقة (غير مرتبطة بطبيب)</h3>
    <p style="color:#64748b; font-size:.9rem; margin-bottom:1rem;">
        هذه السجلات أُنشئت قبل إضافة ربط السجل بالطبيب، لذلك هي للعرض فقط ولا يمكن تعديلها.
    </p>
    <div style="overflow-x: auto;">
        <table>
            <thead><tr><th>المريض</th><th>التاريخ</th><th>التشخيص</th><th>العلاج</th><th>الإجراءات</th></tr></thead>
            <tbody>
                <?php foreach ($legacy_medical_records as $rec): ?>
                <tr>
                    <td><?= htmlspecialchars($rec['patient_name'] ?? 'غير محدد') ?></td>
                    <td><?= htmlspecialchars($rec['record_date']) ?></td>
                    <td><?= nl2br(htmlspecialchars($rec['diagnosis'])) ?></td>
                    <td><?= nl2br(htmlspecialchars($rec['treatment'])) ?></td>
                    <td><span style="color:#94a3b8; font-size:.85rem;">عرض فقط</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div id="editRecordModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:2rem; border-radius:24px; width:90%; max-width:600px;">
        <h3>تحديث السجل الطبي</h3>
        <form method="POST">
            <input type="hidden" name="action" value="update_medical_record">
            <input type="hidden" name="record_id" id="edit_record_id">
            <div class="form-group"><label>التشخيص</label><textarea name="diagnosis" id="edit_diagnosis" rows="3" required></textarea></div>
            <div class="form-group"><label>العلاج</label><textarea name="treatment" id="edit_treatment" rows="3"></textarea></div>
            <div class="form-group"><label>ملاحظات الطبيب</label><textarea name="doctor_notes" id="edit_doctor_notes" rows="3"></textarea></div>
            <button type="submit" class="btn btn-success">حفظ التغييرات</button>
            <button type="button" class="btn btn-danger" onclick="document.getElementById('editRecordModal').style.display='none'">إلغاء</button>
        </form>
    </div>
</div>
<script>
function editRecord(id, diagnosis, treatment, notes) {
    document.getElementById('edit_record_id').value = id;
    document.getElementById('edit_diagnosis').value = diagnosis;
    document.getElementById('edit_treatment').value = treatment;
    document.getElementById('edit_doctor_notes').value = notes;
    document.getElementById('editRecordModal').style.display = 'flex';
}
</script>