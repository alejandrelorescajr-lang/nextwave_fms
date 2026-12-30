<?php
declare(strict_types=1);
function start_secure_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
    session_start();
}
function app_url(string $path=''): string { return rtrim(APP_BASE_URL,'/') . '/' . ltrim($path,'/'); }
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid or expired security token. Please go back and retry.'); } }
function audit(string $action, string $module, ?int $recordId=null, array $details=[]): void {
    try { $q=db()->prepare('INSERT INTO audit_logs(user_id,action,module,record_id,details,ip_address) VALUES(?,?,?,?,?,?)'); $q->execute([$_SESSION['user_id']??null,$action,$module,$recordId,json_encode($details,JSON_UNESCAPED_UNICODE),$_SERVER['REMOTE_ADDR']??null]); } catch(Throwable $ex) { error_log($ex->getMessage()); }
}
function require_role(array $roles): void { if (!in_array($_SESSION['role']??'', $roles, true)) { http_response_code(403); exit('You do not have permission to perform this action.'); } }
function module_label(string $slug): string { return ucwords(str_replace(['-','_'],' ',$slug)); }
