<div class="card">
    <h3>ملخص سريع</h3>
    <?php
    $requests_count = $pdo->prepare("SELECT COUNT(*) FROM test_requests WHERE specialist_id = ?");
    $requests_count->execute([$specialist_id]);
    $pending = $pdo->prepare("SELECT COUNT(*) FROM test_requests WHERE specialist_id = ? AND status='pending'");
    $pending->execute([$specialist_id]);
    $completed = $pdo->prepare("SELECT COUNT(*) FROM test_requests WHERE specialist_id = ? AND status='completed'");
    $completed->execute([$specialist_id]);
    $a_count = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE author_id=? AND author_type='specialist'");
    $a_count->execute([$specialist_id]);
    ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:1rem; margin-top:1rem;">
        <div style="background:#f3e8ff; padding:1rem; border-radius:16px; text-align:center;"><strong style="font-size:1.5rem;color:#7c3aed;"><?= $requests_count->fetchColumn() ?></strong><br><span style="color:#475569;">إجمالي الطلبات</span></div>
        <div style="background:#fef3c7; padding:1rem; border-radius:16px; text-align:center;"><strong style="font-size:1.5rem;color:#d97706;"><?= $pending->fetchColumn() ?></strong><br><span style="color:#475569;">قيد الانتظار</span></div>
        <div style="background:#dcfce7; padding:1rem; border-radius:16px; text-align:center;"><strong style="font-size:1.5rem;color:#16a34a;"><?= $completed->fetchColumn() ?></strong><br><span style="color:#475569;">مكتملة</span></div>
        <div style="background:#e0f2fe; padding:1rem; border-radius:16px; text-align:center;"><strong style="font-size:1.5rem;color:#0ea5e9;"><?= $a_count->fetchColumn() ?></strong><br><span style="color:#475569;">مقالاتي</span></div>
    </div>
</div>