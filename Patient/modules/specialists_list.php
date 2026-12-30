<?php
/**
 * REQ-005 : قائمة الأخصائيين (من لوحة المريض)
 * يعرض الأخصائيين المعتمدين فقط.
 */
$specialists = $pdo->query("SELECT id, full_name, email, phone, field, license_number
                             FROM specialists
                             WHERE status = 'approved'
                             ORDER BY full_name")->fetchAll();
?>
<div class="card" style="background:#fff; border-radius:24px; padding:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.05);">
    <h3 style="font-size:1.3rem; margin-bottom:1rem; border-right:4px solid #059669; padding-right:1rem;">قائمة الأخصائيين المعتمدين</h3>

    <?php if (empty($specialists)): ?>
        <p>لا يوجد أخصائيون معتمدون حالياً.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">الاسم</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">المجال</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">رقم الجوال</th>
                        <th style="padding:12px; text-align:right; border-bottom:1px solid #e2e8f0;">رقم الترخيص</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($specialists as $specialist): ?>
                    <tr>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($specialist['full_name']) ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($specialist['field']) ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($specialist['phone'] ?? 'غير متوفر') ?></td>
                        <td style="padding:12px; border-bottom:1px solid #e2e8f0;"><?= htmlspecialchars($specialist['license_number']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p style="margin-top:12px; font-size:.85rem; color:#64748b;"><?= count($specialists) ?> أخصائي معتمد.</p>
    <?php endif; ?>
</div>