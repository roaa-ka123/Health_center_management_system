<?php
/**
 * حماية CSRF لصفحات لوحة المشرف
 * تُستخدم في كل النماذج التي تغيّر الحالة (إضافة/تعديل/حذف).
 */
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /** حقل مخفي جاهز للإدراج داخل أي نموذج */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
    }
}

if (!function_exists('csrf_check')) {
    /** يتحقق من الرمز، ويوقف التنفيذ فوراً عند الفشل */
    function csrf_check(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            http_response_code(419);
            exit('انتهت صلاحية الجلسة أو رمز الحماية غير صحيح. يرجى تحديث الصفحة وإعادة المحاولة.');
        }
    }
}

if (!function_exists('csrf_valid')) {
    /** نسخة غير قاتلة للاختيار داخل شروط */
    function csrf_valid(): bool
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return is_string($token) && hash_equals(csrf_token(), $token);
    }
}
?>