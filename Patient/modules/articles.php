<?php
/**
 * REQ-008 : عرض المقالات (من لوحة المريض)
 * يعرض المقالات المنشورة فقط مع اسم الكاتب.
 */
$articles = $pdo->query("SELECT a.id, a.title, a.content, a.author_type, a.published_at,
                                COALESCE(d.full_name, s.full_name) AS author_name
                         FROM articles a
                         LEFT JOIN doctors d     ON a.author_id = d.id AND a.author_type = 'doctor'
                         LEFT JOIN specialists s ON a.author_id = s.id AND a.author_type = 'specialist'
                         WHERE a.status = 'active'
                         ORDER BY a.published_at DESC")->fetchAll();
?>
<div class="card" style="background:#fff; border-radius:24px; padding:1.5rem; box-shadow:0 4px 12px rgba(0,0,0,.05);">
    <h3 style="font-size:1.3rem; margin-bottom:1rem; border-right:4px solid #f59e0b; padding-right:1rem;">المقالات الصحية</h3>

    <?php if (empty($articles)): ?>
        <p>لا توجد مقالات منشورة حالياً.</p>
    <?php else: ?>
        <div style="display:grid; gap:1rem;">
            <?php foreach ($articles as $article): ?>
                <article style="border:1px solid #e2e8f0; border-radius:16px; padding:1.1rem; background:#f8fafc;">
                    <h4 style="color:#0f172a; margin-bottom:.4rem;"><?= htmlspecialchars($article['title']) ?></h4>
                    <div style="font-size:.8rem; color:#64748b; margin-bottom:.6rem;">
                        <?= htmlspecialchars($article['author_name'] ?? 'فريق المركز') ?>
                        (<?= $article['author_type'] === 'doctor' ? 'طبيب' : 'أخصائي' ?>)
                        &nbsp;|&nbsp; <?= htmlspecialchars($article['published_at']) ?>
                    </div>
                    <p style="line-height:1.9; color:#334155;"><?= nl2br(htmlspecialchars($article['content'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>