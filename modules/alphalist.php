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

function amoney($n): string { return '₱' . number_format((float)$n, 2); }

$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) $year = (int)date('Y');
$quarter = (string)($_GET['quarter'] ?? '');
if (!in_array($quarter, ['1','2','3','4',''], true)) $quarter = '';
$view = (string)($_GET['view'] ?? 'qap');
if (!in_array($view, ['qap','sawt','ewt','export'], true)) $view = 'qap';

/* CSV export of payee-level EWT schedule */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $params = [$year];
    $sql = "SELECT COALESCE(NULLIF(tin,''),'NO-TIN') AS tin, party_name,
      COALESCE(NULLIF(atc_code,''),'UNSPEC') AS atc_code,
      SUM(net_amount) AS tax_base,
      SUM(withholding_tax) AS tax_withheld,
      COUNT(*) AS txn_count
      FROM tax_register
      WHERE status<>'Cancelled' AND withholding_tax>0 AND YEAR(doc_date)=?";
    if ($quarter !== '') {
        $sql .= ' AND QUARTER(doc_date)=?';
        $params[] = (int)$quarter;
    }
    $sql .= " GROUP BY COALESCE(NULLIF(tin,''),'NO-TIN'), party_name, COALESCE(NULLIF(atc_code,''),'UNSPEC')
      ORDER BY party_name, atc_code";
    $q = $db->prepare($sql);
    $q->execute($params);
    $rows = $q->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="alphalist_ewt_' . $year . ($quarter !== '' ? '_Q' . $quarter : '') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['Year', 'Quarter', 'TIN', 'Payee Name', 'ATC', 'Tax Base', 'Tax Withheld', 'Transactions']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $year,
            $quarter !== '' ? 'Q' . $quarter : 'Annual',
            $r['tin'],
            $r['party_name'],
            $r['atc_code'],
            number_format((float)$r['tax_base'], 2, '.', ''),
            number_format((float)$r['tax_withheld'], 2, '.', ''),
            (int)$r['txn_count'],
        ]);
    }
    fclose($out);
    exit;
}

$params = [$year];
$baseWhere = "status<>'Cancelled' AND withholding_tax>0 AND YEAR(doc_date)=?";
if ($quarter !== '') {
    $baseWhere .= ' AND QUARTER(doc_date)=?';
    $params[] = (int)$quarter;
}

$payeeSql = "SELECT COALESCE(NULLIF(tin,''),'NO-TIN') AS tin, party_name,
  COALESCE(NULLIF(atc_code,''),'UNSPEC') AS atc_code,
  direction,
  SUM(net_amount) AS tax_base,
  SUM(withholding_tax) AS tax_withheld,
  COUNT(*) AS txn_count
  FROM tax_register
  WHERE $baseWhere
  GROUP BY COALESCE(NULLIF(tin,''),'NO-TIN'), party_name, COALESCE(NULLIF(atc_code,''),'UNSPEC'), direction
  ORDER BY direction, party_name, atc_code";
$payeeQ = $db->prepare($payeeSql);
$payeeQ->execute($params);
$payees = $payeeQ->fetchAll();

$atcSql = "SELECT COALESCE(NULLIF(atc_code,''),'UNSPEC') AS atc_code,
  COUNT(DISTINCT COALESCE(NULLIF(tin,''), party_name)) AS payee_count,
  SUM(net_amount) AS tax_base,
  SUM(withholding_tax) AS tax_withheld
  FROM tax_register
  WHERE $baseWhere
  GROUP BY COALESCE(NULLIF(atc_code,''),'UNSPEC')
  ORDER BY tax_withheld DESC";
$atcQ = $db->prepare($atcSql);
$atcQ->execute($params);
$atcRows = $atcQ->fetchAll();

$totals = ['base' => 0.0, 'tax' => 0.0, 'payees' => 0];
$seenPayee = [];
foreach ($payees as $p) {
    $totals['base'] += (float)$p['tax_base'];
    $totals['tax'] += (float)$p['tax_withheld'];
    $key = $p['tin'] . '|' . $p['party_name'];
    $seenPayee[$key] = true;
}
$totals['payees'] = count($seenPayee);

$detailSql = "SELECT * FROM tax_register WHERE $baseWhere ORDER BY doc_date DESC, id DESC LIMIT 200";
$detailQ = $db->prepare($detailSql);
$detailQ->execute($params);
$details = $detailQ->fetchAll();

$moduleRecordsQ = $db->prepare('SELECT id,record_date,reference_no,title,amount,status,notes,created_at FROM module_records WHERE module=? ORDER BY id DESC LIMIT 100');
$moduleRecordsQ->execute([$currentModule]);
$moduleRecords = $moduleRecordsQ->fetchAll();

$periodLabel = $year . ($quarter !== '' ? ' · Q' . $quarter : ' · Annual');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System v1.7 — Alphalist / SAWT / QAP</title>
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
    <strong id="topTitle">Alphalist / SAWT / QAP</strong>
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

<section class="page" id="alphalist">
<div class="page-head">
  <div>
    <h1>Alphalist, SAWT &amp; QAP</h1>
    <p>Payee-level withholding schedules from posted tax register entries (Sales &amp; Purchases).</p>
  </div>
</div>

<form method="get" class="v14-form" style="margin-bottom:14px;grid-template-columns:repeat(4,minmax(0,1fr))">
  <label>Year
    <input type="number" name="year" min="2000" max="2100" value="<?php echo $year; ?>">
  </label>
  <label>Quarter
    <select name="quarter">
      <option value="">Annual (all)</option>
      <?php foreach (['1','2','3','4'] as $q): ?>
        <option value="<?php echo $q; ?>" <?php echo $quarter === $q ? 'selected' : ''; ?>>Q<?php echo $q; ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Schedule
    <select name="view">
      <option value="qap" <?php echo $view === 'qap' ? 'selected' : ''; ?>>QAP – Payee schedule</option>
      <option value="sawt" <?php echo $view === 'sawt' ? 'selected' : ''; ?>>SAWT – ATC summary</option>
      <option value="ewt" <?php echo $view === 'ewt' ? 'selected' : ''; ?>>EWT detail lines</option>
      <option value="export" <?php echo $view === 'export' ? 'selected' : ''; ?>>Validation &amp; export</option>
    </select>
  </label>
  <div class="v14-actions" style="align-items:end"><button type="submit">Apply</button></div>
</form>

<div class="v14-kpis">
  <div class="v14-kpi"><small>Period</small><strong><?php echo e($periodLabel); ?></strong><span>Filter above</span></div>
  <div class="v14-kpi"><small>Payees</small><strong><?php echo (int)$totals['payees']; ?></strong><span>With tax withheld</span></div>
  <div class="v14-kpi"><small>Tax base</small><strong><?php echo amoney($totals['base']); ?></strong><span>Net amounts</span></div>
  <div class="v14-kpi"><small>Tax withheld</small><strong><?php echo amoney($totals['tax']); ?></strong><span>EWT / CWT total</span></div>
</div>

<div class="report-grid" style="margin:14px 0">
  <?php
  $qs = 'year=' . $year . ($quarter !== '' ? '&quarter=' . urlencode($quarter) : '');
  $cards = [
    ['qap', '📋', 'QAP', 'Quarterly Alphalist of Payees'],
    ['sawt', '📊', 'SAWT', 'Summary Alphalist of Withholding Taxes'],
    ['ewt', '📅', 'Annual Alphalist – EWT', 'Expanded withholding tax payees'],
    ['export', '✓', 'Validation & Export', 'TIN, ATC, amounts, CSV export'],
  ];
  foreach ($cards as [$v, $icon, $title, $sub]):
  ?>
  <a class="report" href="alphalist.php?<?php echo e($qs); ?>&view=<?php echo e($v); ?>" style="text-decoration:none;color:inherit;<?php echo $view === $v ? 'outline:2px solid var(--navy-2, #1e3a5f);' : ''; ?>">
    <div class="report-icon"><?php echo $icon; ?></div>
    <b><?php echo e($title); ?></b>
    <small><?php echo e($sub); ?></small>
  </a>
  <?php endforeach; ?>
</div>

<?php if ($view === 'qap' || $view === 'ewt'): ?>
<div class="panel">
  <h2><?php echo $view === 'qap' ? 'QAP – Payee Schedule' : 'EWT Alphalist – Payee Schedule'; ?> <span class="muted" style="font-size:13px;font-weight:500"><?php echo e($periodLabel); ?></span></h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>TIN</th>
          <th>Payee name</th>
          <th>ATC</th>
          <th>Direction</th>
          <th class="num">Tax base</th>
          <th class="num">Tax withheld</th>
          <th class="num">Txns</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$payees): ?>
        <tr><td colspan="7" class="muted">No withholding entries for this period. Post EWT amounts on <a href="sales.php">Sales &amp; Purchases</a> register lines.</td></tr>
      <?php endif; ?>
      <?php foreach ($payees as $p): ?>
        <tr>
          <td><?php echo e($p['tin']); ?></td>
          <td><?php echo e($p['party_name']); ?></td>
          <td><?php echo e($p['atc_code']); ?></td>
          <td><?php echo e($p['direction']); ?></td>
          <td class="num"><?php echo amoney($p['tax_base']); ?></td>
          <td class="num"><?php echo amoney($p['tax_withheld']); ?></td>
          <td class="num"><?php echo (int)$p['txn_count']; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($payees): ?>
        <tr>
          <td colspan="4"><strong>Total</strong></td>
          <td class="num"><strong><?php echo amoney($totals['base']); ?></strong></td>
          <td class="num"><strong><?php echo amoney($totals['tax']); ?></strong></td>
          <td></td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($view === 'sawt'): ?>
<div class="panel">
  <h2>SAWT – ATC Summary <span class="muted" style="font-size:13px;font-weight:500"><?php echo e($periodLabel); ?></span></h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ATC code</th>
          <th class="num">Payees</th>
          <th class="num">Tax base</th>
          <th class="num">Tax withheld</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$atcRows): ?>
        <tr><td colspan="4" class="muted">No ATC totals for this period.</td></tr>
      <?php endif; ?>
      <?php
      $sBase = 0; $sTax = 0;
      foreach ($atcRows as $a):
        $sBase += (float)$a['tax_base'];
        $sTax += (float)$a['tax_withheld'];
      ?>
        <tr>
          <td><?php echo e($a['atc_code']); ?></td>
          <td class="num"><?php echo (int)$a['payee_count']; ?></td>
          <td class="num"><?php echo amoney($a['tax_base']); ?></td>
          <td class="num"><?php echo amoney($a['tax_withheld']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($atcRows): ?>
        <tr>
          <td colspan="2"><strong>Total</strong></td>
          <td class="num"><strong><?php echo amoney($sBase); ?></strong></td>
          <td class="num"><strong><?php echo amoney($sTax); ?></strong></td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="muted" style="font-size:12px;margin-top:8px">ATC codes come from the tax register. Use standard BIR ATC values (e.g. WI010) when posting purchases.</p>
</div>
<?php endif; ?>

<?php if ($view === 'export'): ?>
<div class="panel">
  <h2>Validation &amp; Export</h2>
  <div class="v14-note">
    Schedules are built from posted tax register rows where withholding tax &gt; 0.
    Missing TIN shows as <strong>NO-TIN</strong>; missing ATC as <strong>UNSPEC</strong> — fix those in
    <a href="sales.php">Sales &amp; Purchases</a> before official filing.
  </div>
  <div class="table-wrap" style="margin-top:12px">
    <table>
      <thead><tr><th>Check</th><th>Result</th></tr></thead>
      <tbody>
        <?php
        $noTin = 0; $noAtc = 0;
        foreach ($payees as $p) {
            if ($p['tin'] === 'NO-TIN') $noTin++;
            if ($p['atc_code'] === 'UNSPEC') $noAtc++;
        }
        ?>
        <tr><td>Payee groups with withholding</td><td><?php echo count($payees); ?></td></tr>
        <tr><td>Groups missing TIN</td><td><?php echo $noTin ? '<span class="pill-warning">' . $noTin . '</span>' : '<span class="pill-good">0</span>'; ?></td></tr>
        <tr><td>Groups missing ATC</td><td><?php echo $noAtc ? '<span class="pill-warning">' . $noAtc . '</span>' : '<span class="pill-good">0</span>'; ?></td></tr>
        <tr><td>Total tax withheld</td><td><?php echo amoney($totals['tax']); ?></td></tr>
      </tbody>
    </table>
  </div>
  <div class="v14-actions" style="margin-top:14px">
    <a class="btn" href="alphalist.php?<?php echo e($qs); ?>&export=csv">Download CSV (Alphalist EWT)</a>
    <a class="btn secondary" href="sales.php">Open Sales &amp; Purchases</a>
    <a class="btn secondary" href="tax.php?year=<?php echo $year; ?>">Tax Compliance</a>
  </div>
</div>
<?php endif; ?>

<?php if ($view === 'ewt' || $view === 'qap'): ?>
<div class="panel" style="margin-top:15px">
  <h2>Source transactions <span class="muted" style="font-size:13px;font-weight:500">(withholding &gt; 0)</span></h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Invoice</th>
          <th>Party</th>
          <th>TIN</th>
          <th>ATC</th>
          <th class="num">Net</th>
          <th class="num">Withheld</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$details): ?>
        <tr><td colspan="7" class="muted">No detail lines.</td></tr>
      <?php endif; ?>
      <?php foreach ($details as $d): ?>
        <tr>
          <td><?php echo e($d['doc_date']); ?></td>
          <td><?php echo e($d['invoice_no']); ?></td>
          <td><?php echo e($d['party_name']); ?></td>
          <td><?php echo e($d['tin'] ?: '—'); ?></td>
          <td><?php echo e($d['atc_code'] ?: '—'); ?></td>
          <td class="num"><?php echo amoney($d['net_amount']); ?></td>
          <td class="num"><?php echo amoney($d['withholding_tax']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="notice warn" style="margin-top:18px">
  <span>⚠</span>
  <span>These schedules support preparation only. Validate TIN, ATC, rates, and formats against current BIR alphalist / DAT specifications before submission. This module does not generate official DAT files or e-file.</span>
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
</body>
</html>
