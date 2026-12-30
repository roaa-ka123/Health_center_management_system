<div class="card">
    <h3>ملخص سريع</h3>
    <?php
    $appointments_count = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
    $today_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();
    $patients_count = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $records_count = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-top: 1rem;">
        <div style="background: #e0f2fe; padding: 1rem; border-radius: 16px; text-align: center;"><strong style="font-size: 1.5rem; color: #0ea5e9;"><?= $appointments_count ?></strong><br><span style="color: #475569;">إجمالي المواعيد</span></div>
        <div style="background: #dcfce7; padding: 1rem; border-radius: 16px; text-align: center;"><strong style="font-size: 1.5rem; color: #16a34a;"><?= $today_appointments ?></strong><br><span style="color: #475569;">مواعيد اليوم</span></div>
        <div style="background: #fef3c7; padding: 1rem; border-radius: 16px; text-align: center;"><strong style="font-size: 1.5rem; color: #d97706;"><?= $patients_count ?></strong><br><span style="color: #475569;">إجمالي المرضى</span></div>
        <div style="background: #f3e8ff; padding: 1rem; border-radius: 16px; text-align: center;"><strong style="font-size: 1.5rem; color: #7c3aed;"><?= $records_count ?></strong><br><span style="color: #475569;">السجلات الطبية</span></div>
    </div>
</div>