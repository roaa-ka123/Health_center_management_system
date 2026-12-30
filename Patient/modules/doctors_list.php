<?php
/**
 * REQ-004 : قائمة الأطباء (من لوحة المريض)
 * يعرض الأطباء المعتمدين فقط.
 */
$doctors = $pdo->query("SELECT id, full_name, email, phone, specialization, license_number, created_at
                         FROM doctors
                         WHERE status = 'approved'
                         ORDER BY full_name")->fetchAll();
?>
<div class="card" style="background:#fff; border-radius:24px; padding:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.05);">
    <h3 style="font-size:1.3rem; margin-bottom:1rem; border-right:4px solid #0ea5e9; padding-right:1rem;">قائمة الأطباء المعتمدين</h3>

    <?php if (empty($doctors)): ?>
        <p>لا يوجد أطباء معتمدون حالياً.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">الاسم</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">التخصص</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">رقم الجوال</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">رقم الترخيص</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($doctors as $doctor): ?>
                    <tr>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($doctor['full_name']) ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($doctor['specialization'] ?? 'غير محدد') ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($doctor['phone'] ?? 'غير متوفر') ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($doctor['license_number']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p style="margin-top:12px; font-size:.85rem; color:#64748b;">
            <?= count($doctors) ?> طبيب معتمد. يمكنك حجز موعد من صفحة
            <a href="?page=book_appointment" style="color:#0ea5e9;">حجز موعد جديد</a>.
        </p>
    <?php endif; ?>
</div>