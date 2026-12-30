<?php
/**
 * REQ-007 : قائمة الأقسام (من لوحة المريض)
 * يعرض الأقسام النشطة فقط.
 */
$departments = $pdo->query("SELECT id, name, description, icon
                            FROM departments
                            WHERE status = 'active'
                            ORDER BY name")->fetchAll();
?>
<div class="card" style="background:#fff; border-radius:24px; padding:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.05);">
    <h3 style="font-size:1.3rem; margin-bottom:1rem; border-right:4px solid #8b5cf6; padding-right:1rem;">أقسام المركز</h3>

    <?php if (empty($departments)): ?>
        <p>لا توجد أقسام نشطة حالياً.</p>
    <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:1rem;">
            <?php foreach ($departments as $department): ?>
                <div style="border:1px solid #e2e8f0; border-radius:16px; padding:1rem; background:#f8fafc;">
                    <div style="font-size:2rem;"><?= htmlspecialchars($department['icon'] ?? '🏥') ?></div>
                    <h4 style="margin:.4rem 0; color:#0f172a;"><?= htmlspecialchars($department['name']) ?></h4>
                    <p style="font-size:.85rem; color:#64748b; line-height:1.7;"><?= htmlspecialchars($department['description'] ?? '') ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>