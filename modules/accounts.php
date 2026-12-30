<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$allowedRoles = ['Administrator','Finance Manager','Accountant'];
$canManage = in_array($_SESSION['role'] ?? '', $allowedRoles, true);
$errors = [];
$notice = '';
$editing = null;
$types = ['Asset','Liability','Equity','Revenue','Expense'];
$mappings = ['Financial Position','Comprehensive Income','Cash Flows','Other'];
$cashFlowCategories = ['Cash','Operating','Investing','Financing','Unclassified'];

function coa_normal_balance(string $type): string {
    return in_array($type, ['Liability','Equity','Revenue'], true) ? 'Credit' : 'Debit';
}
function coa_redirect(string $msg): never {
    header('Location: accounts.php?msg=' . rawurlencode($msg));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canManage) { http_response_code(403); exit('You do not have permission to manage the Chart of Accounts.'); }
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $code = trim((string)($_POST['account_code'] ?? ''));
        $name = trim((string)($_POST['account_name'] ?? ''));
        $type = (string)($_POST['account_type'] ?? '');
        $mapping = (string)($_POST['statement_mapping'] ?? 'Financial Position');
        $parentId = (int)($_POST['parent_id'] ?? 0);
        $isHeader = isset($_POST['is_header']) ? 1 : 0;
        $description = trim((string)($_POST['description'] ?? ''));
        $cashFlowCategory = (string)($_POST['cash_flow_category'] ?? 'Unclassified');
        if (!in_array($cashFlowCategory, $cashFlowCategories, true)) $errors[] = 'Select a valid cash-flow category.';
        if ($code === '' || strlen($code) > 30) $errors[] = 'Account code is required and must be 30 characters or fewer.';
        if ($name === '' || strlen($name) > 180) $errors[] = 'Account name is required and must be 180 characters or fewer.';
        if (!in_array($type, $types, true)) $errors[] = 'Select a valid account classification.';
        if (!in_array($mapping, $mappings, true)) $errors[] = 'Select a valid financial statement mapping.';
        if ($parentId === $id && $id > 0) $errors[] = 'An account cannot be its own parent.';
        if ($parentId > 0) {
            $q = db()->prepare('SELECT id,is_active,is_header FROM chart_of_accounts WHERE id=?'); $q->execute([$parentId]); $parent = $q->fetch();
            if (!$parent || !$parent['is_active']) $errors[] = 'The selected parent account does not exist or is disabled.';
            elseif (!(int)$parent['is_header']) $errors[] = 'The parent account must be marked as a header account.';
        }
        $q = db()->prepare('SELECT id FROM chart_of_accounts WHERE account_code=? AND id<>?'); $q->execute([$code,$id]);
        if ($q->fetch()) $errors[] = 'That account code is already in use.';
        if (!$errors) {
            try {
                $normal = coa_normal_balance($type);
                if ($id > 0) {
                    $q = db()->prepare('UPDATE chart_of_accounts SET account_code=?,account_name=?,account_type=?,normal_balance=?,statement_mapping=?,description=?,parent_id=?,is_header=?,cash_flow_category=? WHERE id=?');
                    $q->execute([$code,$name,$type,$normal,$mapping,$description ?: null,$parentId ?: null,$isHeader,$cashFlowCategory,$id]);
                    audit('UPDATE','accounts',$id,['account_code'=>$code,'account_name'=>$name]);
                    coa_redirect('Account updated successfully.');
                } else {
                    $q = db()->prepare('INSERT INTO chart_of_accounts(account_code,account_name,account_type,normal_balance,statement_mapping,description,parent_id,is_header,cash_flow_category,is_active) VALUES(?,?,?,?,?,?,?,?,?,1)');
                    $q->execute([$code,$name,$type,$normal,$mapping,$description ?: null,$parentId ?: null,$isHeader,$cashFlowCategory]);
                    $newId = (int)db()->lastInsertId();
                    audit('CREATE','accounts',$newId,['account_code'=>$code,'account_name'=>$name]);
                    coa_redirect('Account added successfully.');
                }
            } catch (PDOException $ex) { $errors[] = 'Unable to save account. Check that the account code is unique and the selected parent is valid.'; error_log($ex->getMessage()); }
        }
        $editing = ['id'=>$id,'account_code'=>$code,'account_name'=>$name,'account_type'=>$type,'statement_mapping'=>$mapping,'parent_id'=>$parentId,'is_header'=>$isHeader,'description'=>$description,'cash_flow_category'=>$cashFlowCategory];
    } elseif ($action === 'toggle' && $id > 0) {
        $q = db()->prepare('SELECT id,account_code,account_name,is_active,is_header FROM chart_of_accounts WHERE id=?'); $q->execute([$id]); $acct = $q->fetch();
        if (!$acct) $errors[] = 'Account not found.';
        elseif ((int)$acct['is_active'] === 1) {
            $child = db()->prepare('SELECT COUNT(*) FROM chart_of_accounts WHERE parent_id=? AND is_active=1'); $child->execute([$id]);
            if ((int)$child->fetchColumn() > 0) $errors[] = 'This account has active subaccounts. Disable or reassign them first.';
            else {
                db()->prepare('UPDATE chart_of_accounts SET is_active=0 WHERE id=?')->execute([$id]);
                audit('DISABLE','accounts',$id,['account_code'=>$acct['account_code']]);
                coa_redirect('Account disabled. Historical transactions have been retained.');
            }
        } else {
            db()->prepare('UPDATE chart_of_accounts SET is_active=1 WHERE id=?')->execute([$id]);
            audit('ENABLE','accounts',$id,['account_code'=>$acct['account_code']]);
            coa_redirect('Account enabled successfully.');
        }
    }
}

if (isset($_GET['edit']) && !$editing) {
    $q = db()->prepare('SELECT * FROM chart_of_accounts WHERE id=?'); $q->execute([(int)$_GET['edit']]); $editing = $q->fetch() ?: null;
}
$filter = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? 'all');
$where = []; $params = [];
if ($filter !== '') { $where[] = '(a.account_code LIKE ? OR a.account_name LIKE ? OR a.description LIKE ?)'; $params = ["%$filter%","%$filter%","%$filter%"]; }
if ($statusFilter === 'active') $where[] = 'a.is_active=1'; elseif ($statusFilter === 'disabled') $where[] = 'a.is_active=0';
$sql = 'SELECT a.*,p.account_name AS parent_name,(SELECT COUNT(*) FROM voucher_lines vl WHERE vl.account_id=a.id)+(SELECT COUNT(*) FROM journal_lines jl WHERE jl.account_id=a.id) AS usage_count FROM chart_of_accounts a LEFT JOIN chart_of_accounts p ON p.id=a.parent_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ',$where);
$sql .= ' ORDER BY a.account_code ASC';
$stmt = db()->prepare($sql); $stmt->execute($params); $accounts = $stmt->fetchAll();
$parents = db()->query('SELECT id,account_code,account_name FROM chart_of_accounts WHERE is_active=1 AND is_header=1 ORDER BY account_code')->fetchAll();
$totals = db()->query('SELECT COUNT(*) total, SUM(is_active=1) active, SUM(is_active=0) disabled FROM chart_of_accounts')->fetch();
$msg = (string)($_GET['msg'] ?? '');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NEXTWAVE FMS — Chart of Accounts</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.coa-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}.coa-kpi{background:var(--panel,rgba(255,255,255,.03));border:1px solid var(--border);border-radius:12px;padding:15px}.coa-kpi small{display:block;color:var(--muted);margin-bottom:6px}.coa-kpi strong{font-size:24px}.coa-layout{display:grid;grid-template-columns:minmax(300px,.85fr) minmax(0,1.6fr);gap:16px;align-items:start}.coa-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.coa-form-grid .wide{grid-column:1/-1}.coa-form-grid label{display:block;font-size:12px;color:var(--muted);margin-bottom:6px}.coa-form-grid input,.coa-form-grid select,.coa-form-grid textarea,.coa-toolbar input,.coa-toolbar select{width:100%;box-sizing:border-box}.coa-check{display:flex;align-items:center;gap:9px}.coa-check input{width:auto}.coa-actions{display:flex;gap:7px;flex-wrap:wrap}.coa-actions form{display:inline}.coa-pill{display:inline-block;padding:4px 8px;border-radius:20px;font-size:11px;background:rgba(59,130,246,.13)}.coa-pill.off{background:rgba(148,163,184,.15);color:var(--muted)}.coa-toolbar{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:14px}.coa-toolbar input{max-width:280px}.coa-toolbar select{max-width:150px}.coa-alert{padding:11px 14px;border-radius:9px;margin:12px 0;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35)}.coa-success{background:rgba(34,197,94,.12);border-color:rgba(34,197,94,.3)}.coa-muted{color:var(--muted);font-size:12px}@media(max-width:1050px){.coa-layout{grid-template-columns:1fr}}@media(max-width:600px){.coa-kpis{grid-template-columns:1fr}.coa-form-grid{grid-template-columns:1fr}.coa-form-grid .wide{grid-column:auto}}
</style></head>
<body data-module-base="../modules/"><div class="app">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main"><header class="topbar"><div class="topbar-left"><strong>Chart of Accounts</strong><span class="breadcrumb">Accounting</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span class="period-badge">Period: December 2026</span><span><?=e($_SESSION['user_name']??'User')?></span><a href="../logout.php" style="margin-left:10px">Sign out</a></div></header>
<div class="content"><div class="page-head"><div><h1>Chart of Accounts</h1><p>Manage account codes, account hierarchy, classifications and financial statement mapping.</p></div></div>
<?php if ($msg): ?><div class="coa-alert coa-success"><?=e($msg)?></div><?php endif; ?>
<?php if ($errors): ?><div class="coa-alert"><strong>Please correct the following:</strong><ul><?php foreach($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="coa-kpis"><div class="coa-kpi"><small>Total accounts</small><strong><?=number_format((int)$totals['total'])?></strong></div><div class="coa-kpi"><small>Active accounts</small><strong><?=number_format((int)$totals['active'])?></strong></div><div class="coa-kpi"><small>Disabled accounts</small><strong><?=number_format((int)$totals['disabled'])?></strong></div></div>
<div class="coa-layout"><section class="panel"><h2><?=$editing ? 'Edit Account' : 'Add New Account'?></h2><p class="coa-muted">Account codes must be unique. Normal balance is assigned based on account classification.</p>
<form method="post" class="coa-form-grid"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e((string)($editing['id']??0))?>">
<div><label for="account_code">Account Code *</label><input id="account_code" name="account_code" maxlength="30" required placeholder="e.g. 1000" value="<?=e($editing['account_code']??'')?>"></div>
<div><label for="account_name">Account Name *</label><input id="account_name" name="account_name" maxlength="180" required placeholder="e.g. Cash in Bank" value="<?=e($editing['account_name']??'')?>"></div>
<div><label for="account_type">Classification *</label><select id="account_type" name="account_type" required><?php foreach($types as $t): ?><option value="<?=e($t)?>" <?=($editing['account_type']??'Asset')===$t?'selected':''?>><?=e($t)?></option><?php endforeach; ?></select></div>
<div><label for="normal_preview">Normal Balance</label><input id="normal_preview" readonly value="<?=e($editing['normal_balance']??coa_normal_balance($editing['account_type']??'Asset'))?>"></div>
<div><label for="cash_flow_category">Cash Flow Classification *</label><select id="cash_flow_category" name="cash_flow_category"><?php foreach($cashFlowCategories as $c): ?><option value="<?=e($c)?>" <?=($editing['cash_flow_category']??'Unclassified')===$c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select><div class="coa-muted">Use Cash for bank/cash accounts; classify counterpart accounts as Operating, Investing or Financing.</div></div>
<div><label for="statement_mapping">Financial Statement Mapping *</label><select id="statement_mapping" name="statement_mapping"><?php foreach($mappings as $m): ?><option <?=($editing['statement_mapping']??'Financial Position')===$m?'selected':''?>><?=e($m)?></option><?php endforeach; ?></select></div>
<div><label for="parent_id">Parent / Header Account</label><select id="parent_id" name="parent_id"><option value="0">— No parent (main account) —</option><?php foreach($parents as $pa): if ((int)$pa['id']===(int)($editing['id']??0)) continue; ?><option value="<?=$pa['id']?>" <?=((int)($editing['parent_id']??0)===(int)$pa['id'])?'selected':''?>><?=e($pa['account_code'].' — '.$pa['account_name'])?></option><?php endforeach; ?></select></div>
<div class="wide"><label class="coa-check"><input type="checkbox" name="is_header" value="1" <?=!empty($editing['is_header'])?'checked':''?>> Header account (grouping account; not intended for direct posting)</label></div>
<div class="wide"><label for="description">Description / Usage Notes</label><textarea id="description" name="description" rows="3" placeholder="Describe the purpose and transactions recorded under this account."><?=e($editing['description']??'')?></textarea></div>
<div class="wide coa-actions"><button class="btn" type="submit">＋ <?=$editing?'Update Account':'Save Account'?></button><?php if($editing): ?><a class="btn btn-secondary" href="accounts.php">Cancel</a><?php endif; ?></div></form></section>
<section class="panel"><h2>Account Register</h2><form method="get" class="coa-toolbar"><input type="search" name="q" placeholder="Search code, name or description" value="<?=e($filter)?>"><select name="status"><option value="all" <?=$statusFilter==='all'?'selected':''?>>All accounts</option><option value="active" <?=$statusFilter==='active'?'selected':''?>>Active only</option><option value="disabled" <?=$statusFilter==='disabled'?'selected':''?>>Disabled only</option></select><button class="btn" type="submit">Filter</button><a class="btn btn-secondary" href="accounts.php">Reset</a></form>
<div class="table-wrap"><table><thead><tr><th>Code</th><th>Account Name</th><th>Classification</th><th>Normal</th><th>Statement</th><th>Cash Flow</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if(!$accounts): ?><tr><td colspan="8" class="muted">No accounts found. Add your first account using the form.</td></tr><?php endif; ?>
<?php foreach($accounts as $a): ?><tr><td><strong><?=e($a['account_code'])?></strong></td><td><?=!empty($a['is_header'])?'<strong>':''?><?=e($a['account_name'])?><?=!empty($a['is_header'])?'</strong>':''?><?php if($a['parent_name']): ?><div class="coa-muted">↳ <?=e($a['parent_name'])?></div><?php endif; ?><?php if($a['description']): ?><div class="coa-muted"><?=e($a['description'])?></div><?php endif; ?></td><td><?=e($a['account_type'])?><?=!empty($a['is_header'])?' · Header':''?></td><td><?=e($a['normal_balance'])?></td><td><?=e($a['statement_mapping'])?></td><td><?=e($a['cash_flow_category']??'Unclassified')?></td><td><span class="coa-pill <?=$a['is_active']?'':'off'?>"><?=$a['is_active']?'Active':'Disabled'?></span></td><td><div class="coa-actions"><a class="btn btn-secondary" href="accounts.php?edit=<?=$a['id']?>">Edit</a><?php if($canManage): ?><form method="post" onsubmit="return confirm('<?=$a['is_active']?'Disable':'Enable'?> this account?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$a['id']?>"><button class="btn btn-secondary" type="submit"><?=$a['is_active']?'Disable':'Enable'?></button></form><?php endif; ?></div><?php if((int)$a['usage_count']>0): ?><div class="coa-muted">Used in <?=$a['usage_count']?> transaction line(s)</div><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>
<div class="footer">NEXTWAVE Financial Management System · Chart of Accounts · Account changes are audit logged; accounts are disabled, never deleted.</div></div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/app.js"></script><script>
document.getElementById('account_type')?.addEventListener('change',function(){document.getElementById('normal_preview').value=['Liability','Equity','Revenue'].includes(this.value)?'Credit':'Debit';});
</script></body></html>
