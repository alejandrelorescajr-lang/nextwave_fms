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

$db->exec("CREATE TABLE IF NOT EXISTS compliance_obligations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  obligation_title VARCHAR(190) NOT NULL,
  agency VARCHAR(120) NULL,
  responsible_person VARCHAR(150) NULL,
  due_date DATE NOT NULL,
  status ENUM('Scheduled','In Progress','Filed','Completed','Overdue','Cancelled') NOT NULL DEFAULT 'Scheduled',
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_compliance_due (due_date),
  INDEX idx_compliance_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$obStatuses = ['Scheduled','In Progress','Filed','Completed','Overdue','Cancelled'];

function tmoney($n): string { return '₱' . number_format((float)$n, 2); }
function tredirect(string $q = ''): never {
    header('Location: tax.php' . ($q !== '' ? '?' . $q : ''));
    exit;
}
function tdate(string $v): string {
    $d = DateTime::createFromFormat('!Y-m-d', trim($v));
    if (!$d || $d->format('Y-m-d') !== trim($v)) throw new RuntimeException('Enter a valid due date.');
    return $v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save_obligation') {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['obligation_title'] ?? ''));
            $agency = trim((string)($_POST['agency'] ?? ''));
            $person = trim((string)($_POST['responsible_person'] ?? ''));
            $due = tdate((string)($_POST['due_date'] ?? ''));
            $status = (string)($_POST['status'] ?? 'Scheduled');
            $notes = trim((string)($_POST['notes'] ?? ''));
            if ($title === '' || mb_strlen($title) > 190) throw new RuntimeException('Obligation title is required.');
            if (!in_array($status, $obStatuses, true)) throw new RuntimeException('Invalid status.');

            if ($id > 0) {
                $q = $db->prepare('SELECT id FROM compliance_obligations WHERE id=?');
                $q->execute([$id]);
                if (!$q->fetchColumn()) throw new RuntimeException('Obligation not found.');
                $db->prepare('UPDATE compliance_obligations SET obligation_title=?, agency=?, responsible_person=?, due_date=?, status=?, notes=? WHERE id=?')
                    ->execute([$title, $agency ?: null, $person ?: null, $due, $status, $notes ?: null, $id]);
                audit('UPDATE', 'tax', $id, ['obligation' => $title]);
            } else {
                $db->prepare('INSERT INTO compliance_obligations (obligation_title, agency, responsible_person, due_date, status, notes, created_by) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$title, $agency ?: null, $person ?: null, $due, $status, $notes ?: null, $userId]);
                audit('CREATE', 'tax', (int)$db->lastInsertId(), ['obligation' => $title]);
            }
            tredirect('saved=obligation');
        }

        if ($action === 'mark_filed') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $db->prepare('SELECT id FROM compliance_obligations WHERE id=?');
            $q->execute([$id]);
            if (!$q->fetchColumn()) throw new RuntimeException('Obligation not found.');
            $db->prepare('UPDATE compliance_obligations SET status="Filed" WHERE id=?')->execute([$id]);
            audit('FILED', 'tax', $id, []);
            tredirect('saved=filed');
        }

        throw new RuntimeException('Unknown action.');
    } catch (Throwable $ex) {
        $errors[] = $ex->getMessage();
    }
}

if (isset($_GET['saved'])) {
    $success = match ($_GET['saved']) {
        'filed' => 'Obligation marked as Filed.',
        default => 'Compliance obligation saved.',
    };
}

$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) $year = (int)date('Y');

/* KPI aggregates from tax_register for selected year */
$kpi = $db->prepare("SELECT
  COALESCE(SUM(CASE WHEN direction='Sales' AND status<>'Cancelled' THEN vat_amount ELSE 0 END),0) AS output_vat,
  COALESCE(SUM(CASE WHEN direction='Purchase' AND status<>'Cancelled' THEN vat_amount ELSE 0 END),0) AS input_vat,
  COALESCE(SUM(CASE WHEN direction='Purchase' AND status<>'Cancelled' THEN withholding_tax ELSE 0 END),0) AS ewt_payable,
  COALESCE(SUM(CASE WHEN direction='Sales' AND status<>'Cancelled' THEN withholding_tax ELSE 0 END),0) AS cwt_receivable
  FROM tax_register WHERE YEAR(doc_date)=?");
$kpi->execute([$year]);
$k = $kpi->fetch() ?: ['output_vat'=>0,'input_vat'=>0,'ewt_payable'=>0,'cwt_receivable'=>0];

$outputVat = (float)$k['output_vat'];
$inputVat = (float)$k['input_vat'];
$ewt = (float)$k['ewt_payable'];
$cwt = (float)$k['cwt_receivable'];
$netVat = $outputVat - $inputVat;

/* Quarterly VAT for chart */
$qVat = $db->prepare("SELECT QUARTER(doc_date) q,
  COALESCE(SUM(CASE WHEN direction='Sales' AND status<>'Cancelled' THEN vat_amount ELSE 0 END),0) output_vat,
  COALESCE(SUM(CASE WHEN direction='Purchase' AND status<>'Cancelled' THEN vat_amount ELSE 0 END),0) input_vat
  FROM tax_register WHERE YEAR(doc_date)=? GROUP BY QUARTER(doc_date)");
$qVat->execute([$year]);
$byQ = [1=>['o'=>0,'i'=>0],2=>['o'=>0,'i'=>0],3=>['o'=>0,'i'=>0],4=>['o'=>0,'i'=>0]];
foreach ($qVat->fetchAll() as $row) {
    $q = (int)$row['q'];
    if (isset($byQ[$q])) {
        $byQ[$q]['o'] = (float)$row['output_vat'];
        $byQ[$q]['i'] = (float)$row['input_vat'];
    }
}
$chartOutput = array_map(fn($x) => $x['o'], $byQ);
$chartInput = array_map(fn($x) => $x['i'], $byQ);

/* Auto-flag overdue */
$db->exec("UPDATE compliance_obligations SET status='Overdue'
  WHERE status IN ('Scheduled','In Progress') AND due_date < CURDATE()");

$editObId = (int)($_GET['edit_ob'] ?? 0);
$editOb = null;
if ($editObId > 0) {
    $q = $db->prepare('SELECT * FROM compliance_obligations WHERE id=?');
    $q->execute([$editObId]);
    $editOb = $q->fetch() ?: null;
}

$obligations = $db->query("SELECT * FROM compliance_obligations
  ORDER BY FIELD(status,'Overdue','In Progress','Scheduled','Filed','Completed','Cancelled'), due_date ASC
  LIMIT 100")->fetchAll();

$recent = $db->prepare("SELECT * FROM tax_register WHERE YEAR(doc_date)=? AND status<>'Cancelled' ORDER BY doc_date DESC, id DESC LIMIT 15");
$recent->execute([$year]);
$recentRows = $recent->fetchAll();

$moduleRecordsQ = $db->prepare('SELECT id,record_date,reference_no,title,amount,status,notes,created_at FROM module_records WHERE module=? ORDER BY id DESC LIMIT 100');
$moduleRecordsQ->execute([$currentModule]);
$moduleRecords = $moduleRecordsQ->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System v1.7 — BIR Tax Compliance</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../assets/css/styles.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
</head>
<body data-module-base="../modules/">
<div class="app">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main">
<header class="topbar">
  <div class="topbar-left">
    <strong id="topTitle">BIR Tax Compliance</strong>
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

<section class="page" id="tax">
<div class="page-head">
  <div>
    <h1>BIR Tax Compliance Center</h1>
    <p>Tax registers, withholding monitoring, return preparation, and reconciliation — driven by Sales &amp; Purchase register data.</p>
  </div>
  <form method="get" style="display:flex;gap:8px;align-items:end">
    <label style="font-size:12px;color:var(--muted)">Year
      <input type="number" name="year" min="2000" max="2100" value="<?php echo $year; ?>" style="display:block;padding:8px;border-radius:8px;border:1px solid var(--line)">
    </label>
    <button class="btn" type="submit">Apply</button>
  </form>
</div>

<div class="cards">
  <div class="card">
    <div class="metric-label">Output VAT</div>
    <div class="metric"><?php echo tmoney($outputVat); ?></div>
    <div class="metric-note">Year <?php echo $year; ?> · from sales register</div>
  </div>
  <div class="card">
    <div class="metric-label">Input VAT</div>
    <div class="metric"><?php echo tmoney($inputVat); ?></div>
    <div class="metric-note">Year <?php echo $year; ?> · from purchases</div>
  </div>
  <div class="card">
    <div class="metric-label">EWT Payable</div>
    <div class="metric"><?php echo tmoney($ewt); ?></div>
    <div class="metric-note">Expanded withholding on purchases</div>
  </div>
  <div class="card">
    <div class="metric-label">CWT Receivable</div>
    <div class="metric"><?php echo tmoney($cwt); ?></div>
    <div class="metric-note">Creditable withholding on sales</div>
  </div>
</div>

<div class="v14-kpis" style="margin-top:8px">
  <div class="v14-kpi"><small>Net VAT position</small><strong><?php echo tmoney($netVat); ?></strong><span><?php echo $netVat >= 0 ? 'Payable (output − input)' : 'Credit position'; ?></span></div>
  <div class="v14-kpi"><small>Register source</small><strong><a href="sales.php">Sales &amp; Purchases</a></strong><span>Post invoices there to update KPIs</span></div>
</div>

<div class="chart-grid">
  <div class="panel">
    <div class="chart-toolbar">
      <h2>VAT Position (Quarterly · <?php echo $year; ?>)</h2>
      <button class="btn secondary sm" onclick="resetChartZoom('vat')" type="button">Reset zoom</button>
    </div>
    <div class="chart-box"><canvas id="chartVat"></canvas></div>
    <div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div>
  </div>
  <div class="panel">
    <h2>Withholding Tax Overview (<?php echo $year; ?>)</h2>
    <div class="chart-box"><canvas id="chartWithholding"></canvas></div>
  </div>
</div>

<div class="panel">
  <h2>Tax Reports &amp; Returns</h2>
  <div class="report-grid">
    <a class="report" href="sales.php?tab=vat-sales&year=<?php echo $year; ?>" style="text-decoration:none;color:inherit">
      <div class="report-icon">₱</div>
      <b>VAT Summary / 2550Q</b>
      <small>Output <?php echo tmoney($outputVat); ?> · Input <?php echo tmoney($inputVat); ?></small>
    </a>
    <a class="report" href="alphalist.php?year=<?php echo $year; ?>" style="text-decoration:none;color:inherit">
      <div class="report-icon">📄</div>
      <b>EWT / 0619-E / 1601-EQ</b>
      <small>EWT payable <?php echo tmoney($ewt); ?> — open Alphalist</small>
    </a>
    <div class="report" onclick="showToast('Compensation withholding is tracked in Payroll. Link when payroll WT is posted.','info')">
      <div class="report-icon">👤</div>
      <b>Compensation / 1601-C</b>
      <small>Payroll withholding tax</small>
    </div>
    <a class="report" href="alphalist.php?year=<?php echo $year; ?>" style="text-decoration:none;color:inherit">
      <div class="report-icon">📅</div>
      <b>Annual Returns</b>
      <small>Alphalist / SAWT / QAP schedules</small>
    </a>
    <div class="report" onclick="showToast('Issue BIR Form 2307 from posted EWT entries in Alphalist when certificate printing is enabled.','info')">
      <div class="report-icon">📜</div>
      <b>Tax Certificates</b>
      <small>2307, 2316, and applicable certificates</small>
    </div>
    <a class="report" href="sales.php?tab=slsp&year=<?php echo $year; ?>" style="text-decoration:none;color:inherit">
      <div class="report-icon">🔄</div>
      <b>Tax Reconciliation</b>
      <small>SLSP vs register · Net VAT <?php echo tmoney($netVat); ?></small>
    </a>
  </div>
  <div class="notice warn" style="margin-top:18px">
    <span>⚠</span>
    <span>Figures come from the internal tax register. Validate against current BIR rules, books, and official forms before filing. This system does not e-file returns.</span>
  </div>
</div>

<div class="v14-grid" style="margin-top:15px">
  <div class="panel" id="ob-form">
    <h2><?php echo $editOb ? 'Edit Compliance Obligation' : 'Add Compliance Obligation'; ?></h2>
    <form class="v14-form" method="post">
      <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
      <input type="hidden" name="action" value="save_obligation">
      <input type="hidden" name="id" value="<?php echo (int)($editOb['id'] ?? 0); ?>">
      <label class="wide">Title
        <input name="obligation_title" required maxlength="190" value="<?php echo e($editOb['obligation_title'] ?? ''); ?>" placeholder="e.g. File 2550Q for Q4">
      </label>
      <label>Agency
        <input name="agency" maxlength="120" value="<?php echo e($editOb['agency'] ?? 'BIR'); ?>" placeholder="BIR / LGU / SSS">
      </label>
      <label>Responsible
        <input name="responsible_person" maxlength="150" value="<?php echo e($editOb['responsible_person'] ?? ''); ?>">
      </label>
      <label>Due date
        <input type="date" name="due_date" required value="<?php echo e($editOb['due_date'] ?? ''); ?>">
      </label>
      <label>Status
        <select name="status">
          <?php foreach ($obStatuses as $s): ?>
            <option <?php echo (($editOb['status'] ?? 'Scheduled') === $s) ? 'selected' : ''; ?>><?php echo e($s); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="wide">Notes
        <textarea name="notes" rows="2"><?php echo e($editOb['notes'] ?? ''); ?></textarea>
      </label>
      <div class="wide v14-actions">
        <button type="submit"><?php echo $editOb ? 'Update' : 'Save Obligation'; ?></button>
        <?php if ($editOb): ?><a class="btn secondary" href="tax.php">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="panel">
    <h2>Filing Calendar</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Due</th><th>Obligation</th><th>Agency</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$obligations): ?>
          <tr><td colspan="5" class="muted">No obligations yet. Add BIR filing deadlines above.</td></tr>
        <?php endif; ?>
        <?php foreach ($obligations as $o): ?>
          <tr>
            <td><?php echo e($o['due_date']); ?></td>
            <td>
              <strong><?php echo e($o['obligation_title']); ?></strong>
              <?php if ($o['responsible_person']): ?><br><small class="muted"><?php echo e($o['responsible_person']); ?></small><?php endif; ?>
            </td>
            <td><?php echo e($o['agency'] ?: '—'); ?></td>
            <td><?php echo e($o['status']); ?></td>
            <td>
              <a href="tax.php?edit_ob=<?php echo (int)$o['id']; ?>#ob-form">Edit</a>
              <?php if (!in_array($o['status'], ['Filed','Completed','Cancelled'], true)): ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="mark_filed">
                <input type="hidden" name="id" value="<?php echo (int)$o['id']; ?>">
                <button type="submit" class="btn secondary" style="padding:2px 8px;font-size:12px">Mark filed</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:15px">
  <h2>Recent Tax Register Entries (<?php echo $year; ?>)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Dir</th><th>Invoice</th><th>Party</th><th>VAT Type</th><th class="num">Net</th><th class="num">VAT</th><th class="num">EWT</th></tr></thead>
      <tbody>
      <?php if (!$recentRows): ?>
        <tr><td colspan="8" class="muted">No tax register data for <?php echo $year; ?>. <a href="sales.php">Add sales/purchase entries</a>.</td></tr>
      <?php endif; ?>
      <?php foreach ($recentRows as $r): ?>
        <tr>
          <td><?php echo e($r['doc_date']); ?></td>
          <td><?php echo e($r['direction']); ?></td>
          <td><?php echo e($r['invoice_no']); ?></td>
          <td><?php echo e($r['party_name']); ?></td>
          <td><?php echo e($r['vat_type']); ?></td>
          <td class="num"><?php echo tmoney($r['net_amount']); ?></td>
          <td class="num"><?php echo tmoney($r['vat_amount']); ?></td>
          <td class="num"><?php echo tmoney($r['withholding_tax']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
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
<script>
window.NW_TAX_CHART = {
  output: <?php echo json_encode(array_values($chartOutput)); ?>,
  input: <?php echo json_encode(array_values($chartInput)); ?>,
  ewt: <?php echo json_encode($ewt); ?>,
  cwt: <?php echo json_encode($cwt); ?>,
  comp: 0
};
</script>
<script src="../assets/js/app.js"></script>
<script>
(function(){
  const d = window.NW_TAX_CHART;
  if (!d || typeof Chart === 'undefined') return;
  // Override default demo charts with live data once app.js has initialized
  setTimeout(function(){
    if (window.chartInstances && chartInstances.vat) {
      chartInstances.vat.data.datasets[0].data = d.output;
      chartInstances.vat.data.datasets[1].data = d.input;
      chartInstances.vat.update();
    }
    if (window.chartInstances && chartInstances.withholding) {
      chartInstances.withholding.data.datasets[0].data = [d.ewt, d.cwt, d.comp];
      chartInstances.withholding.update();
    }
  }, 200);
})();
</script>
</body>
</html>
