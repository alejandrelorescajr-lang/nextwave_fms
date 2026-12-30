<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['Administrator']);
$pdo = db();
$allowedRoles = ['Administrator','Finance Manager','Accountant','Treasury Officer','Encoder','Auditor','Viewer'];
$notice = ''; $error = '';
function users_audit(PDO $pdo, string $action, int $id, array $details = []): void {
    try {
        $q = $pdo->prepare('INSERT INTO audit_logs(user_id,action,module,record_id,details,ip_address) VALUES(?,?,?,?,?,?)');
        $q->execute([$_SESSION['user_id'] ?? null, $action, 'users', $id, json_encode($details, JSON_UNESCAPED_UNICODE), $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) { error_log('User audit: '.$e->getMessage()); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $role = $_POST['role'] ?? 'Encoder';
            $password = (string)($_POST['password'] ?? '');
            if ($name === '' || mb_strlen($name) > 150) throw new RuntimeException('Enter a valid name (maximum 150 characters).');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new RuntimeException('Enter a valid email address.');
            if (!in_array($role, $allowedRoles, true)) throw new RuntimeException('Invalid user role selected.');
            $dupe = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1'); $dupe->execute([$email,$id]);
            if ($dupe->fetch()) throw new RuntimeException('That email address is already assigned to another user.');
            if ($id > 0) {
                $oldQ=$pdo->prepare('SELECT id,name,email,role,is_active FROM users WHERE id=?'); $oldQ->execute([$id]); $old=$oldQ->fetch();
                if (!$old) throw new RuntimeException('User record was not found.');
                if ($id === (int)$_SESSION['user_id'] && $role !== 'Administrator') throw new RuntimeException('You cannot remove your own Administrator role.');
                if ($password !== '') {
                    if (strlen($password) < 10) throw new RuntimeException('New password must contain at least 10 characters.');
                    $q=$pdo->prepare('UPDATE users SET name=?,email=?,role=?,password_hash=? WHERE id=?');
                    $q->execute([$name,$email,$role,password_hash($password,PASSWORD_DEFAULT),$id]);
                } else {
                    $q=$pdo->prepare('UPDATE users SET name=?,email=?,role=? WHERE id=?'); $q->execute([$name,$email,$role,$id]);
                }
                users_audit($pdo,'UPDATE',$id,['before'=>$old,'after'=>['name'=>$name,'email'=>$email,'role'=>$role],'password_changed'=>$password!=='']);
                $notice='User account updated successfully.';
            } else {
                if (strlen($password) < 10) throw new RuntimeException('A password of at least 10 characters is required for new users.');
                $q=$pdo->prepare('INSERT INTO users(name,email,password_hash,role,is_active) VALUES(?,?,?,?,1)');
                $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]); $newId=(int)$pdo->lastInsertId();
                users_audit($pdo,'CREATE',$newId,['name'=>$name,'email'=>$email,'role'=>$role]);
                $notice='New user account created successfully.';
            }
        } elseif ($action === 'toggle') {
            $id=(int)($_POST['id']??0); if ($id === (int)$_SESSION['user_id']) throw new RuntimeException('You cannot deactivate your own account.');
            $q=$pdo->prepare('SELECT name,email,is_active FROM users WHERE id=?'); $q->execute([$id]); $u=$q->fetch();
            if (!$u) throw new RuntimeException('User record was not found.');
            $new=(int)!((int)$u['is_active']);
            if ($new===0) {
                $admins=$pdo->query("SELECT COUNT(*) FROM users WHERE role='Administrator' AND is_active=1")->fetchColumn();
                if ($u['is_active'] && $admins <= 1 && $pdo->query("SELECT role FROM users WHERE id=".(int)$id)->fetchColumn()==='Administrator') throw new RuntimeException('The last active Administrator cannot be deactivated.');
            }
            $pdo->prepare('UPDATE users SET is_active=? WHERE id=?')->execute([$new,$id]);
            users_audit($pdo,$new?'ACTIVATE':'DEACTIVATE',$id,['name'=>$u['name'],'email'=>$u['email']]);
            $notice=$new?'User account activated.':'User account deactivated.';
        } elseif ($action === 'reset_password') {
            $id=(int)($_POST['id']??0); $password=(string)($_POST['password']??'');
            if (strlen($password)<10) throw new RuntimeException('Password must contain at least 10 characters.');
            $q=$pdo->prepare('SELECT id,name FROM users WHERE id=?'); $q->execute([$id]); $u=$q->fetch(); if(!$u) throw new RuntimeException('User record was not found.');
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
            users_audit($pdo,'PASSWORD_RESET',$id,['name'=>$u['name']]); $notice='Password updated successfully.';
        } else { throw new RuntimeException('Unknown request.'); }
    } catch (Throwable $e) { $error=$e instanceof PDOException ? 'Unable to save user. Check that the email is unique and the database is available.' : $e->getMessage(); }
}
$search=trim($_GET['q']??''); $roleFilter=trim($_GET['role']??''); $statusFilter=$_GET['status']??'';
$sql='SELECT id,name,email,role,is_active,last_login,created_at,updated_at FROM users WHERE 1=1'; $params=[];
if($search!==''){ $sql.=' AND (name LIKE ? OR email LIKE ?)'; $params[]='%'.$search.'%'; $params[]='%'.$search.'%'; }
if(in_array($roleFilter,$allowedRoles,true)){ $sql.=' AND role=?'; $params[]=$roleFilter; }
if($statusFilter==='active'||$statusFilter==='inactive'){ $sql.=' AND is_active=?'; $params[]=$statusFilter==='active'?1:0; }
$sql.=' ORDER BY is_active DESC,name ASC'; $q=$pdo->prepare($sql); $q->execute($params); $users=$q->fetchAll(PDO::FETCH_ASSOC);
$stats=$pdo->query('SELECT COUNT(*) total, SUM(is_active=1) active, SUM(is_active=0) inactive, SUM(role="Administrator" AND is_active=1) admins FROM users')->fetch(PDO::FETCH_ASSOC);
$logs=$pdo->query("SELECT a.id,a.action,a.record_id,a.details,a.ip_address,a.created_at,u.name AS actor FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.module='users' ORDER BY a.id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$editUser=null; if(isset($_GET['edit'])){ $q=$pdo->prepare('SELECT id,name,email,role,is_active FROM users WHERE id=?');$q->execute([(int)$_GET['edit']]);$editUser=$q->fetch(PDO::FETCH_ASSOC)?:null; }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Users & Audit Trail · NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.user-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0}.user-stat{padding:16px;border:1px solid var(--border);border-radius:12px;background:var(--panel)}.user-stat strong{display:block;font-size:24px}.user-stat span{font-size:12px;color:var(--muted)}.user-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.user-form .field{min-width:0}.user-form input,.user-form select,.filters input,.filters select{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--panel);color:var(--text)}.user-actions{display:flex;gap:6px;flex-wrap:wrap}.user-actions form{display:inline}.pill{display:inline-block;border-radius:20px;padding:4px 9px;font-size:11px;background:#dcfce7;color:#166534}.pill.off{background:#fee2e2;color:#991b1b}.filters{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.filters input{flex:1;min-width:180px}.muted{color:var(--muted)}.alert{padding:12px;border-radius:8px;margin:12px 0}.alert.ok{background:#dcfce7;color:#166534}.alert.err{background:#fee2e2;color:#991b1b}.modal-hint{font-size:12px;color:var(--muted)}@media(max-width:800px){.user-stats{grid-template-columns:repeat(2,1fr)}}@media(max-width:560px){.user-form{grid-template-columns:1fr}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__.'/sidebar.php'; ?><main class="main"><header class="topbar"><div class="topbar-left"><strong>Users & Audit Trail</strong><span class="breadcrumb">Administration</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'Administrator'); ?></span><a href="../logout.php">Sign out</a></div></header><div class="content">
<div class="page-head"><div><h1>Users &amp; Audit Trail</h1><p>Manage employee accounts, role-based access and traceable account changes.</p></div><a class="btn" href="users.php#user-form">＋ Add User</a></div>
<?php if($notice): ?><div class="alert ok"><?php echo e($notice); ?></div><?php endif; ?><?php if($error): ?><div class="alert err"><?php echo e($error); ?></div><?php endif; ?>
<div class="user-stats"><div class="user-stat"><strong><?php echo (int)$stats['total']; ?></strong><span>Total accounts</span></div><div class="user-stat"><strong><?php echo (int)$stats['active']; ?></strong><span>Active accounts</span></div><div class="user-stat"><strong><?php echo (int)$stats['inactive']; ?></strong><span>Inactive accounts</span></div><div class="user-stat"><strong><?php echo (int)$stats['admins']; ?></strong><span>Active administrators</span></div></div>
<section class="panel" id="user-form"><h2><?php echo $editUser?'Edit User Account':'Create User Account'; ?></h2><p class="modal-hint">Passwords are securely hashed. New passwords must be at least 10 characters.</p><form method="post" class="user-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int)($editUser['id']??0); ?>"><div class="field"><label>Full name</label><input name="name" maxlength="150" required value="<?php echo e($editUser['name']??''); ?>" placeholder="Employee full name"></div><div class="field"><label>Email address / Username</label><input type="email" name="email" maxlength="190" required value="<?php echo e($editUser['email']??''); ?>" placeholder="name@company.com"></div><div class="field"><label>System role</label><select name="role" required><?php foreach($allowedRoles as $r): ?><option value="<?php echo e($r); ?>" <?php echo (($editUser['role']??'Encoder')===$r)?'selected':''; ?>><?php echo e($r); ?></option><?php endforeach; ?></select></div><div class="field"><label><?php echo $editUser?'New password (leave blank to keep current)':'Initial password'; ?></label><input type="password" name="password" minlength="10" <?php echo $editUser?'':'required'; ?> autocomplete="new-password" placeholder="Minimum 10 characters"></div><div class="actions" style="grid-column:1/-1"><button class="btn" type="submit"><?php echo $editUser?'Save User Changes':'Create User'; ?></button><?php if($editUser): ?><a class="btn secondary" href="users.php#user-form">Cancel edit</a><?php endif; ?></div></form></section>
<section class="panel" style="margin-top:18px"><h2>System Users</h2><form class="filters" method="get"><input name="q" value="<?php echo e($search); ?>" placeholder="Search name or email"><select name="role"><option value="">All roles</option><?php foreach($allowedRoles as $r): ?><option <?php echo $roleFilter===$r?'selected':''; ?> value="<?php echo e($r); ?>"><?php echo e($r); ?></option><?php endforeach; ?></select><select name="status"><option value="">All statuses</option><option value="active" <?php echo $statusFilter==='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $statusFilter==='inactive'?'selected':''; ?>>Inactive</option></select><button class="btn secondary">Filter</button><a class="btn secondary" href="users.php">Reset</a></form><div class="table-wrap"><table><thead><tr><th>Name / Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Created</th><th>Actions</th></tr></thead><tbody><?php if(!$users): ?><tr><td colspan="6" class="muted">No user accounts match your search.</td></tr><?php endif; ?><?php foreach($users as $u): ?><tr><td><strong><?php echo e($u['name']); ?></strong><br><small class="muted"><?php echo e($u['email']); ?></small><?php if((int)$u['id']===(int)$_SESSION['user_id']): ?> <small>(You)</small><?php endif; ?></td><td><?php echo e($u['role']); ?></td><td><span class="pill <?php echo $u['is_active']?'':'off'; ?>"><?php echo $u['is_active']?'Active':'Inactive'; ?></span></td><td><?php echo e($u['last_login']?:'Never'); ?></td><td><?php echo e($u['created_at']); ?></td><td><div class="user-actions"><a class="btn secondary" href="?edit=<?php echo (int)$u['id']; ?>#user-form">Edit</a><?php if((int)$u['id']!==(int)$_SESSION['user_id']): ?><form method="post" onsubmit="return confirm('Change this account access status?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>"><button class="btn secondary" type="submit"><?php echo $u['is_active']?'Deactivate':'Activate'; ?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel" style="margin-top:18px"><h2>User Audit Trail</h2><p class="muted">Latest 100 user-account events. Password values are never recorded.</p><div class="table-wrap"><table><thead><tr><th>Date / Time</th><th>Performed by</th><th>Action</th><th>Target User ID</th><th>Details</th><th>IP Address</th></tr></thead><tbody><?php if(!$logs): ?><tr><td colspan="6" class="muted">No user audit events recorded yet.</td></tr><?php endif; ?><?php foreach($logs as $log): $details=json_decode($log['details']??'',true)?:[]; ?><tr><td><?php echo e($log['created_at']); ?></td><td><?php echo e($log['actor']??'Deleted / unknown user'); ?></td><td><?php echo e($log['action']); ?></td><td><?php echo (int)$log['record_id']; ?></td><td><?php echo e(json_encode($details,JSON_UNESCAPED_UNICODE)); ?></td><td><?php echo e($log['ip_address']??''); ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<div class="footer">NEXTWAVE Financial Management System · User Administration</div></div></main></div><script src="../assets/js/app.js"></script></body></html>
