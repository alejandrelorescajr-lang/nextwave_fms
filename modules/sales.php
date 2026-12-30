<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$db = db();
$userId = (int)($_SESSION['user_id'] ?? 0);
$errors = [];
$success = '';

$db->exec("CREATE TABLE IF NOT EXISTS tax_register (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  direction ENUM('Sales','Purchase') NOT NULL,
  doc_date DATE NOT NULL,
  invoice_no VARCHAR(60) NOT NULL,
  tin VARCHAR(30) NULL,
  party_name VARCHAR(190) NOT NULL,
  vat_type ENUM('VATable','Zero-rated','Exempt','Non-VAT') NOT NULL DEFAULT 'VATable',
  net_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  vat_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  withholding_tax DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  atc_code VARCHAR(40) NULL,
  description VARCHAR(255) NULL,
  status ENUM('Open','Posted','Cancelled') NOT NULL DEFAULT 'Posted',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tax_reg_dir_date (direction, doc_date),
  INDEX idx_tax_reg_vat (vat_type),
  INDEX idx_tax_reg_status (status),
  INDEX idx_tax_reg_tin (tin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$vatTypes = ['VATable','Zero-rated','Exempt','Non-VAT'];
$directions = ['Sales','Purchase'];

function smoney($n): string { return '₱' . number_format((float)$n, 2); }
function sredirect(string $q = ''): never {
    header('Location: sales.php' . ($q !== '' ? '?' . $q : ''));
    exit;
}
function sdate(string $v): string {
    $d = DateTime::createFromFormat('!Y-m-d', trim($v));
    if (!$d || $d->format('Y-m-d') !== trim($v)) throw new RuntimeException('Enter a valid document date.');
    return $v;
}
function samount($v, string $label): float {
    if (!is_numeric($v) || (float)$v < 0) throw new RuntimeException($label . ' must be zero or greater.');
    return round((float)$v, 2);
}

$tab = (string)($_GET['tab'] ?? 'sales-reg');
if (!in_array($tab, ['sales-reg','purchase-reg','vat-sales','vat-purchases','slsp'], true)) $tab = 'sales-reg';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save_entry') {
            $id = (int)($_POST['id'] ?? 0);
            $direction = (string)($_POST['direction'] ?? 'Sales');
            $docDate = sdate((string)($_POST['doc_date'] ?? ''));
            $invoice = trim((string)($_POST['invoice_no'] ?? ''));
            $tin = trim((string)($_POST['tin'] ?? ''));
            $party = trim((string)($_POST['party_name'] ?? ''));
            $vatType = (string)($_POST['vat_type'] ?? 'VATable');
            $net = samount($_POST['net_amount'] ?? 0, 'Net amount');
            $vat = samount($_POST['vat_amount'] ?? 0, 'VAT amount');
            $wt = samount($_POST['withholding_tax'] ?? 0, 'Withholding tax');
            $atc = trim((string)($_POST['atc_code'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $status = (string)($_POST['status'] ?? 'Posted');

            if (!in_array($direction, $directions, true)) throw new RuntimeException('Invalid direction.');
            if ($invoice === '' || mb_strlen($invoice) > 60) throw new RuntimeException('Invoice / document number is required.');
            if ($party === '' || mb_strlen($party) > 190) throw new RuntimeException('Customer / supplier name is required.');
            if (!in_array($vatType, $vatTypes, true)) throw new RuntimeException('Invalid VAT type.');
            if (!in_array($status, ['Open','Posted','Cancelled'], true)) throw new RuntimeException('Invalid status.');
            if ($vatType === 'VATable' && $vat <= 0 && $net > 0) {
                $vat = round($net * 0.12, 2);
            }
            if (in_array($vatType, ['Zero-rated','Exempt','Non-VAT'], true)) $vat = 0.0;

            if ($id > 0) {
                $q = $db->prepare('SELECT id FROM tax_register WHERE id=?');
                $q->execute([$id]);
                if (!$q->fetchColumn()) throw new RuntimeException('Register entry not found.');
                $db->prepare('UPDATE tax_register SET direction=?, doc_date=?, invoice_no=?, tin=?, party_name=?, vat_type=?, net_amount=?, vat_amount=?, withholding_tax=?, atc_code=?, description=?, status=? WHERE id=?')
                    ->execute([$direction, $docDate, $invoice, $tin ?: null, $party, $vatType, $net, $vat, $wt, $atc ?: null, $desc ?: null, $status, $id]);
                audit('UPDATE', 'sales', $id, ['invoice_no' => $invoice, 'direction' => $direction]);
            } else {
                $db->prepare('INSERT INTO tax_register (direction, doc_date, invoice_no, tin, party_name, vat_type, net_amount, vat_amount, withholding_tax, atc_code, description, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$direction, $docDate, $invoice, $tin ?: null, $party, $vatType, $net, $vat, $wt, $atc ?: null, $desc ?: null, $status, $userId]);
                $id = (int)$db->lastInsertId();
                audit('CREATE', 'sales', $id, ['invoice_no' => $invoice, 'direction' => $direction]);
            }
            sredirect('tab=' . urlencode($tab) . '&saved=1');
        }

        if ($action === 'cancel_entry') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $db->prepare('SELECT id, status FROM tax_register WHERE id=?');
            $q->execute([$id]);
            $row = $q->fetch();
            if (!$row) throw new RuntimeException('Entry not found.');
            if ($row['status'] === 'Cancelled') throw new RuntimeException('Entry is already cancelled.');
            $db->prepare('UPDATE tax_register SET status="Cancelled" WHERE id=?')->execute([$id]);
            audit('CANCEL', 'sales', $id, []);
            sredirect('tab=' . urlencode($tab) . '&saved=cancel');
        }

        throw new RuntimeException('Unknown action.');
    } catch (Throwable $ex) {
        $errors[] = $ex->getMessage();
    }
}

if (isset($_GET['saved'])) {
    $success = $_GET['saved'] === 'cancel' ? 'Entry cancelled.' : 'Register entry saved.';
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $q = $db->prepare('SELECT * FROM tax_register WHERE id=?');
    $q->execute([$editId]);
    $edit = $q->fetch() ?: null;
}

$year = (int)($_GET['year'] ?? date('Y'));
$month = (string)($_GET['month'] ?? '');

$where = '1=1';
$params = [];
if ($year >= 2000 && $year <= 2100) {
    $where .= ' AND YEAR(doc_date)=?';
    $params[] = $year;
}
if ($month !== '' && preg_match('/^(0[1-9]|1[0-2])$/', $month)) {
    $where .= ' AND MONTH(doc_date)=?';
    $params[] = (int)$month;
}

$filterDir = null;
$filterVatOnly = false;
if ($tab === 'sales-reg' || $tab === 'vat-sales') $filterDir = 'Sales';
if ($tab === 'purchase-reg' || $tab === 'vat-purchases') $filterDir = 'Purchase';
if (in_array($tab, ['vat-sales','vat-purchases'], true)) $filterVatOnly = true;

$sql = "SELECT * FROM tax_register WHERE $where";
if ($filterDir) { $sql .= ' AND direction=?'; $params[] = $filterDir; }
if ($filterVatOnly) $sql .= " AND status<>'Cancelled'";
$sql .= ' ORDER BY doc_date DESC, id DESC LIMIT 500';
$q = $db->prepare($sql);
$q->execute($params);
$rows = $q->fetchAll();

/* SLSP aggregates */
$slspQ = $db->prepare("SELECT direction, vat_type,
  COUNT(*) cnt,
  COALESCE(SUM(CASE WHEN status<>'Cancelled' THEN net_amount ELSE 0 END),0) net_total,
  COALESCE(SUM(CASE WHEN status<>'Cancelled' THEN vat_amount ELSE 0 END),0) vat_total
  FROM tax_register WHERE $where GROUP BY direction, vat_type ORDER BY direction, vat_type");
$slspQ->execute(array_slice($params, 0, $month !== '' ? 2 : 1));
$slsp = $slspQ->fetchAll();

$moduleRecordsQ = $db->prepare('SELECT id,record_date,reference_no,title,amount,status,notes,created_at FROM module_records WHERE module=? ORDER BY id DESC LIMIT 100');
$moduleRecordsQ->execute([$currentModule]);
$moduleRecords = $moduleRecordsQ->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System v1.7 — Sales & Purchases</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body data-module-base="../modules/">
<div class="app">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main">
<header class="topbar">
  <div class="topbar-left">
    <strong id="topTitle">Sales & Purchases</strong>
    <span class="breadcrumb" id="breadcrumb">Tax & Compliance</span>
  </div>
  <div class="user-area">
    <button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
    <span class="period-badge">Period: December 2026</span>
    <span><?php echo e($_SESSION['user_name'] ?? 'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a>
    <div class="avatar">AD</div>
  </div>
</header>
<div class="content">

<?php if ($errors): ?>
<div class="v14-note" style="background:#fde8e8;color:#b91c1c;"><?php foreach ($errors as $err): ?><div><?php echo e($err); ?></div><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="v14-note" style="background:#e8f8ef;color:#047857;"><?php echo e($success); ?></div>
<?php endif; ?>

<section class="page" id="sales">
<div class="page-head">
  <div>
    <h1>Sales &amp; Purchase Registers</h1>
    <p>Invoice-level records for VAT sales/purchases, SLSP, and tax compliance.</p>
  </div>
</div>

<form method="get" class="v14-form" style="margin-bottom:12px;grid-template-columns:repeat(4,minmax(0,1fr));">
  <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
  <label>Year <input type="number" name="year" min="2000" max="2100" value="<?php echo (int)$year; ?>"></label>
  <label>Month
    <select name="month">
      <option value="">All months</option>
      <?php for ($m = 1; $m <= 12; $m++): $mv = str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?>
        <option value="<?php echo $mv; ?>" <?php echo $month === $mv ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
      <?php endfor; ?>
    </select>
  </label>
  <div class="wide v14-actions" style="grid-column:span 2"><button type="submit">Filter</button></div>
</form>

<div class="tabs" id="salesTabs">
  <?php
  $tabs = [
    'sales-reg' => 'Sales Register',
    'purchase-reg' => 'Purchase Register',
    'vat-sales' => 'VAT Sales',
    'vat-purchases' => 'VAT Purchases',
    'slsp' => 'SLSP',
  ];
  foreach ($tabs as $k => $label):
    $href = 'sales.php?tab=' . urlencode($k) . '&year=' . $year . ($month !== '' ? '&month=' . urlencode($month) : '');
  ?>
    <a class="btn <?php echo $tab === $k ? '' : 'secondary'; ?>" href="<?php echo e($href); ?>" style="text-decoration:none;margin-right:6px;margin-bottom:6px;display:inline-block"><?php echo e($label); ?></a>
  <?php endforeach; ?>
</div>

<?php if ($tab !== 'slsp'): ?>
<div class="panel" style="margin-top:12px">
  <h2><?php echo e($tabs[$tab] ?? 'Register'); ?></h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Invoice No.</th>
          <th>TIN</th>
          <th>Customer / Supplier</th>
          <th>VAT Type</th>
          <th class="num">Net</th>
          <th class="num">VAT</th>
          <th class="num">EWT</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="10" class="muted">No register entries for this filter. Add one below.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo e($r['doc_date']); ?></td>
          <td><?php echo e($r['invoice_no']); ?></td>
          <td><?php echo e($r['tin'] ?: '—'); ?></td>
          <td><?php echo e($r['party_name']); ?></td>
          <td><?php echo e($r['vat_type']); ?></td>
          <td class="num"><?php echo smoney($r['net_amount']); ?></td>
          <td class="num"><?php echo smoney($r['vat_amount']); ?></td>
          <td class="num"><?php echo smoney($r['withholding_tax']); ?></td>
          <td><?php echo e($r['status']); ?></td>
          <td>
            <a href="sales.php?tab=<?php echo e(urlencode($tab)); ?>&edit=<?php echo (int)$r['id']; ?>#entry-form">Edit</a>
            <?php if ($r['status'] !== 'Cancelled'): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('Cancel this entry?');">
              <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="action" value="cancel_entry">
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <button type="submit" class="btn secondary" style="padding:2px 8px;font-size:12px">Cancel</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<div class="panel" style="margin-top:12px">
  <h2>Summary List of Sales and Purchases (SLSP)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Direction</th><th>VAT Type</th><th class="num">Count</th><th class="num">Net Total</th><th class="num">VAT Total</th></tr></thead>
      <tbody>
      <?php if (!$slsp): ?>
        <tr><td colspan="5" class="muted">No posted amounts for this period.</td></tr>
      <?php endif; ?>
      <?php
      $sumNet = 0; $sumVat = 0;
      foreach ($slsp as $s):
        $sumNet += (float)$s['net_total'];
        $sumVat += (float)$s['vat_total'];
      ?>
        <tr>
          <td><?php echo e($s['direction']); ?></td>
          <td><?php echo e($s['vat_type']); ?></td>
          <td class="num"><?php echo (int)$s['cnt']; ?></td>
          <td class="num"><?php echo smoney($s['net_total']); ?></td>
          <td class="num"><?php echo smoney($s['vat_total']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($slsp): ?>
        <tr><td colspan="3"><strong>Total</strong></td><td class="num"><strong><?php echo smoney($sumNet); ?></strong></td><td class="num"><strong><?php echo smoney($sumVat); ?></strong></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="muted" style="font-size:12px;margin-top:8px">SLSP aggregates posted (non-cancelled) tax register entries for the selected year/month.</p>
</div>
<?php endif; ?>

<div class="panel" style="margin-top:15px" id="entry-form">
  <h2><?php echo $edit ? 'Edit Register Entry' : 'Add Sales / Purchase Entry'; ?></h2>
  <form class="v14-form" method="post" action="sales.php?tab=<?php echo e(urlencode($tab)); ?>">
    <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="action" value="save_entry">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <label>Direction
      <select name="direction">
        <?php foreach ($directions as $d): ?>
          <option <?php echo (($edit['direction'] ?? ($filterDir ?: 'Sales')) === $d) ? 'selected' : ''; ?>><?php echo e($d); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Document date
      <input type="date" name="doc_date" required value="<?php echo e($edit['doc_date'] ?? date('Y-m-d')); ?>">
    </label>
    <label>Invoice / Doc No.
      <input name="invoice_no" required maxlength="60" value="<?php echo e($edit['invoice_no'] ?? ''); ?>" placeholder="SI-000125">
    </label>
    <label>TIN
      <input name="tin" maxlength="30" value="<?php echo e($edit['tin'] ?? ''); ?>" placeholder="000-000-000-000">
    </label>
    <label>Customer / Supplier
      <input name="party_name" required maxlength="190" value="<?php echo e($edit['party_name'] ?? ''); ?>">
    </label>
    <label>VAT type
      <select name="vat_type" id="vatType">
        <?php foreach ($vatTypes as $vt): ?>
          <option <?php echo (($edit['vat_type'] ?? 'VATable') === $vt) ? 'selected' : ''; ?>><?php echo e($vt); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Net amount (₱)
      <input type="number" name="net_amount" id="netAmount" min="0" step="0.01" required value="<?php echo e((string)($edit['net_amount'] ?? '0')); ?>">
    </label>
    <label>VAT amount (₱)
      <input type="number" name="vat_amount" id="vatAmount" min="0" step="0.01" value="<?php echo e((string)($edit['vat_amount'] ?? '0')); ?>">
    </label>
    <label>Withholding tax (₱)
      <input type="number" name="withholding_tax" min="0" step="0.01" value="<?php echo e((string)($edit['withholding_tax'] ?? '0')); ?>">
    </label>
    <label>ATC code
      <input name="atc_code" maxlength="40" value="<?php echo e($edit['atc_code'] ?? ''); ?>" placeholder="e.g. WI010">
    </label>
    <label>Status
      <select name="status">
        <?php foreach (['Open','Posted','Cancelled'] as $st): ?>
          <option <?php echo (($edit['status'] ?? 'Posted') === $st) ? 'selected' : ''; ?>><?php echo e($st); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="wide">Description
      <input name="description" maxlength="255" value="<?php echo e($edit['description'] ?? ''); ?>">
    </label>
    <div class="wide v14-actions">
      <button type="submit"><?php echo $edit ? 'Update Entry' : 'Save Entry'; ?></button>
      <?php if ($edit): ?><a class="btn secondary" href="sales.php?tab=<?php echo e(urlencode($tab)); ?>">Cancel</a><?php endif; ?>
    </div>
  </form>
  <p class="muted" style="font-size:12px;margin-top:8px">For VATable entries, if VAT is left at 0 the system suggests 12% of net on save when net &gt; 0.</p>
</div>
</section>

<div class="panel" style="margin:18px 0;border:1px solid var(--border)">
 <h2>Database Records <span class="muted" style="font-size:12px;font-weight:500">Persistent MySQL records for this module</span></h2>
 <form method="post" action="../actions/save_module_record.php" class="form-grid" style="margin:12px 0">
  <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="module" value="<?php echo e($currentModule); ?>">
  <div class="field"><label>Date</label><input type="date" name="record_date" value="<?php echo date('Y-m-d'); ?>"></div>
  <div class="field"><label>Reference No.</label><input name="reference_no" maxlength="100" placeholder="Reference / document no."></div>
  <div class="field"><label>Record Title</label><input name="title" maxlength="190" required placeholder="Enter record title"></div>
  <div class="field"><label>Amount (₱)</label><input type="number" name="amount" min="0" step="0.01" value="0"></div>
  <div class="field"><label>Status</label><select name="status"><option>Open</option><option>Pending</option><option>For review</option><option>Approved</option><option>Completed</option><option>Paid</option><option>Cancelled</option></select></div>
  <div class="field wide"><label>Notes</label><textarea name="notes" rows="2" placeholder="Additional details"></textarea></div>
  <div class="actions"><button class="btn" type="submit">＋ Save Database Record</button></div>
 </form>
 <div class="table-wrap"><table><thead><tr><th>Date</th><th>Reference</th><th>Description</th><th class="num">Amount</th><th>Status</th><th>Created</th></tr></thead><tbody>
 <?php if (!$moduleRecords): ?><tr><td colspan="6" class="muted">No saved records yet.</td></tr><?php endif; ?>
 <?php foreach ($moduleRecords as $r): ?><tr><td><?php echo e($r['record_date'] ?? ''); ?></td><td><?php echo e($r['reference_no'] ?? ''); ?></td><td><?php echo e($r['title']); ?></td><td class="num">₱<?php echo number_format((float)$r['amount'], 2); ?></td><td><?php echo e($r['status']); ?></td><td><?php echo e($r['created_at']); ?></td></tr><?php endforeach; ?>
 </tbody></table></div>
</div>

<div class="footer">NEXTWAVE Financial Management System · v1.7 · PHP + MySQL edition · Database-backed records</div>
</div>
</main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/app.js"></script>
<script>
(function(){
  const net=document.getElementById('netAmount'), vat=document.getElementById('vatAmount'), type=document.getElementById('vatType');
  if(!net||!vat||!type) return;
  function suggest(){
    if(type.value==='VATable'){
      const n=Number(net.value)||0;
      if(n>0 && (Number(vat.value)||0)===0) vat.value=(n*0.12).toFixed(2);
    } else { vat.value='0.00'; }
  }
  type.addEventListener('change', suggest);
  net.addEventListener('blur', suggest);
})();
</script>
</body>
</html>
