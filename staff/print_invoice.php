<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    exit('غير مصرح');
}
require_once '../config/Database.php';
$db = new Database();
$pdo = $db->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    exit('رقم الفاتورة غير صحيح.');
}

// REQ-035 : الفاتورة خاصة بالموظف الحالي فقط
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ? AND staff_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$inv = $stmt->fetch();

if (!$inv) {
    exit('الفاتورة غير موجودة.');
}

// تنسيق العملة
$currency_symbol = $inv['currency'] === 'USD' ? '$' : 'ل.س';
$amount_formatted = number_format($inv['amount'], 2);
$status_text = $inv['status'] == 'paid' ? 'مدفوعة' : ($inv['status'] == 'unpaid' ? 'غير مدفوعة' : 'ملغاة');
$status_class = $inv['status'] == 'paid' ? '#166534' : ($inv['status'] == 'unpaid' ? '#991b1b' : '#475569');

// ============ REQ-035 : تصدير الفاتورة (CSV / HTML قابل للتنزيل) ============
$format = $_GET['format'] ?? 'print';
$export_name = 'invoice_' . $inv['id'] . '_' . date('Ymd');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $export_name . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM لفتح العربية بشكل صحيح في Excel
    $rows = [
        ['رقم الفاتورة', $inv['id']],
        ['التاريخ', date('Y-m-d', strtotime($inv['created_at']))],
        ['اسم المريض', $inv['patient_name']],
        ['الوصف', $inv['description']],
        ['المبلغ', number_format($inv['amount'], 2)],
        ['العملة', $inv['currency']],
        ['حالة الدفع', $status_text],
    ];
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

if ($format === 'html') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $export_name . '.html"');
    header('Pragma: no-cache');
    header('Expires: 0');
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="UTF-8">';
    echo '<title>فاتورة #' . (int)$inv['id'] . '</title><style>';
    echo 'body{font-family:"Segoe UI",Tahoma,Arial,sans-serif;background:#f1f5f9;margin:0;padding:2rem}';
    echo '.wrap{max-width:760px;margin:auto;background:#fff;border-radius:16px;padding:2rem;box-shadow:0 4px 20px rgba(15,23,42,.12)}';
    echo 'h1{color:#0f172a;margin:0 0 .25rem}h2{color:#0ea5e9;font-size:1rem;font-weight:600;margin:0 0 1.5rem}';
    echo 'table{width:100%;border-collapse:collapse;margin-bottom:1.5rem}';
    echo 'th,td{padding:10px 12px;border-bottom:1px solid #e2e8f0;text-align:right}';
    echo 'th{background:#f8fafc;color:#475569;width:35%}';
    echo '.total{background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:1rem;text-align:center;font-size:1.4rem;font-weight:800;color:#0f172a}';
    echo '.muted{color:#64748b;font-size:.85rem;text-align:center;margin-top:1.5rem}';
    echo '@media print{body{background:#fff;padding:0}.wrap{box-shadow:none;border-radius:0}}';
    echo '</style></head><body><div class="wrap">';
    echo '<h1>المركز الصحي المتقدم</h1><h2>فاتورة رسمية #' . (int)$inv['id'] . '</h2>';
    echo '<table><tr><th>التاريخ</th><td>' . $e(date('Y-m-d', strtotime($inv['created_at']))) . '</td></tr>';
    echo '<tr><th>اسم المريض</th><td>' . $e($inv['patient_name']) . '</td></tr>';
    echo '<tr><th>الوصف</th><td>' . nl2br($e($inv['description'])) . '</td></tr>';
    echo '<tr><th>حالة الدفع</th><td>' . $e($status_text) . '</td></tr></table>';
    echo '<div class="total">' . $e($amount_formatted) . ' ' . $e($currency_symbol) . '</div>';
    echo '<p class="muted">شكراً لثقتكم بنا - المركز الصحي المتقدم</p>';
    echo '</div></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>فاتورة رقم <?= $inv['id'] ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Tajawal', Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .invoice-wrapper {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: fadeIn 0.4s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .invoice-header {
            background: linear-gradient(135deg, #0ea5e9, #059669);
            color: white;
            padding: 1.5rem 2rem;
            text-align: center;
        }
        .invoice-header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .invoice-header p {
            opacity: 0.9;
        }
        .invoice-body {
            padding: 2rem;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        .info-label {
            font-weight: 700;
            color: #334155;
        }
        .info-value {
            color: #1e293b;
        }
        .amount-box {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 16px;
            margin: 1.5rem 0;
            text-align: center;
            border-right: 4px solid #0ea5e9;
        }
        .amount-label {
            font-size: 1rem;
            color: #64748b;
        }
        .amount-value {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0f172a;
            direction: ltr;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 40px;
            font-weight: bold;
            background: <?= $inv['status'] == 'paid' ? '#dcfce7' : ($inv['status'] == 'unpaid' ? '#fee2e2' : '#f1f5f9') ?>;
            color: <?= $status_class ?>;
        }
        .footer {
            text-align: center;
            padding: 1rem 2rem;
            background: #f8fafc;
            color: #64748b;
            font-size: 0.85rem;
            border-top: 1px solid #e2e8f0;
        }
        .print-btn {
            display: block;
            width: 200px;
            margin: 20px auto 0;
            padding: 10px;
            background: #0ea5e9;
            color: white;
            border: none;
            border-radius: 40px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            transition: 0.2s;
        }
        .print-btn:hover {
            background: #0284c7;
            transform: scale(1.02);
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .print-btn {
                display: none !important;
            }
            .invoice-wrapper {
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
<div class="invoice-wrapper">
    <div class="invoice-header">
        <h1>🏥 المركز الصحي المتقدم</h1>
        <p>فاتورة رسمية</p>
    </div>
    <div class="invoice-body">
        <div class="info-row">
            <span class="info-label">رقم الفاتورة:</span>
            <span class="info-value">#<?= $inv['id'] ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">التاريخ:</span>
            <span class="info-value"><?= date('Y-m-d', strtotime($inv['created_at'])) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">اسم المريض:</span>
            <span class="info-value"><?= htmlspecialchars($inv['patient_name']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">الوصف:</span>
            <span class="info-value"><?= nl2br(htmlspecialchars($inv['description'])) ?></span>
        </div>
        <div class="amount-box">
            <div class="amount-label">المبلغ الإجمالي</div>
            <div class="amount-value"><?= $amount_formatted ?> <?= $currency_symbol ?></div>
        </div>
        <div class="info-row">
            <span class="info-label">حالة الدفع:</span>
            <span class="status-badge"><?= $status_text ?></span>
        </div>
    </div>
    <div class="footer">
        <p>شكراً لثقتكم بنا - المركز الصحي المتقدم</p>
        <p>هذه فاتورة إلكترونية صالحة قانونياً</p>
    </div>
    <div class="print-btns">
        <button class="print-btn" onclick="window.print();"><i class="fas fa-print"></i> طباعة / حفظ PDF</button>
        <a class="print-btn" style="display:block; background:#059669;" href="print_invoice.php?id=<?= (int)$inv['id'] ?>&format=csv">تصدير CSV</a>
        <a class="print-btn" style="display:block; background:#7c3aed;" href="print_invoice.php?id=<?= (int)$inv['id'] ?>&format=html">تصدير HTML</a>
    </div>
</div>
</body>
</html>