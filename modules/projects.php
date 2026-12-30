<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$db = db();
$userId = (int)($_SESSION['user_id'] ?? 0);
$errors = [];
$success = '';

/* Idempotent schema so existing installs work without re-running the dump */
$db->exec("CREATE TABLE IF NOT EXISTS capex_projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_code VARCHAR(40) NOT NULL UNIQUE,
  project_name VARCHAR(190) NOT NULL,
  description TEXT NULL,
  start_date DATE NULL,
  target_date DATE NULL,
  approved_budget DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  committed_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  actual_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  stage ENUM('Planning','For Approval','Approved','Procurement','Implementation','Completed','On Hold','Cancelled') NOT NULL DEFAULT 'Planning',
  owner VARCHAR(150) NULL,
  location VARCHAR(150) NULL,
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_capex_stage (stage),
  INDEX idx_capex_target (target_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("CREATE TABLE IF NOT EXISTS project_costs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  cost_date DATE NOT NULL,
  cost_type ENUM('Materials','Labor','Contractor','Permits','Equipment','Other') NOT NULL DEFAULT 'Materials',
  reference_no VARCHAR(100) NULL,
  description VARCHAR(255) NULL,
  amount DECIMAL(15,2) NOT NULL,
  status ENUM('Draft','Posted','Cancelled') NOT NULL DEFAULT 'Posted',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_project_cost_project FOREIGN KEY (project_id) REFERENCES capex_projects(id) ON DELETE RESTRICT,
  INDEX idx_project_cost_date (cost_date),
  INDEX idx_project_cost_type (cost_type),
  INDEX idx_project_cost_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$stages = ['Planning','For Approval','Approved','Procurement','Implementation','Completed','On Hold','Cancelled'];
$costTypes = ['Materials','Labor','Contractor','Permits','Equipment','Other'];
$activeStages = ['Planning','For Approval','Approved','Procurement','Implementation','On Hold'];

function pmoney($n): string { return '₱' . number_format((float)$n, 2); }
function predirect(string $q = ''): never {
    header('Location: projects.php' . ($q !== '' ? '?' . $q : ''));
    exit;
}
function pdate(string $v, string $label, bool $required = true): ?string {
    $v = trim($v);
    if ($v === '') {
        if ($required) throw new RuntimeException('Enter a valid ' . $label . '.');
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) throw new RuntimeException('Enter a valid ' . $label . '.');
    return $v;
}
function pamount($v, string $label): float {
    if (!is_numeric($v) || (float)$v < 0) throw new RuntimeException($label . ' must be zero or greater.');
    return round((float)$v, 2);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save_project') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['project_name'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $owner = trim((string)($_POST['owner'] ?? ''));
            $location = trim((string)($_POST['location'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));
            $budget = pamount($_POST['approved_budget'] ?? 0, 'Approved budget');
            $committed = pamount($_POST['committed_amount'] ?? 0, 'Committed amount');
            $start = pdate((string)($_POST['start_date'] ?? ''), 'start date', false);
            $target = pdate((string)($_POST['target_date'] ?? ''), 'target date', false);
            $stage = (string)($_POST['stage'] ?? 'Planning');

            if ($name === '' || mb_strlen($name) > 190) throw new RuntimeException('Project name is required (max 190 characters).');
            if (!in_array($stage, $stages, true)) throw new RuntimeException('Invalid project stage.');
            if ($start && $target && $target < $start) throw new RuntimeException('Target date cannot precede start date.');
            if ($committed > $budget && $budget > 0) throw new RuntimeException('Committed amount cannot exceed approved budget.');

            if ($id > 0) {
                $q = $db->prepare('SELECT id, actual_amount, stage FROM capex_projects WHERE id=?');
                $q->execute([$id]);
                $existing = $q->fetch();
                if (!$existing) throw new RuntimeException('Project not found.');
                if (in_array($existing['stage'], ['Completed','Cancelled'], true) && $stage !== $existing['stage']) {
                    /* allow reopen only from On Hold / Completed to Implementation etc. via stage change */
                }
                $db->prepare('UPDATE capex_projects SET project_name=?, description=?, start_date=?, target_date=?, approved_budget=?, committed_amount=?, stage=?, owner=?, location=?, notes=? WHERE id=?')
                    ->execute([$name, $desc ?: null, $start, $target, $budget, $committed, $stage, $owner ?: null, $location ?: null, $notes ?: null, $id]);
                audit('UPDATE', 'projects', $id, ['project_name' => $name, 'stage' => $stage]);
                predirect('saved=project');
            }

            $code = 'NW-PRJ-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $db->prepare('INSERT INTO capex_projects (project_code, project_name, description, start_date, target_date, approved_budget, committed_amount, actual_amount, stage, owner, location, notes, created_by) VALUES (?,?,?,?,?,?,?,0,?,?,?,?,?)')
                ->execute([$code, $name, $desc ?: null, $start, $target, $budget, $committed, $stage, $owner ?: null, $location ?: null, $notes ?: null, $userId]);
            $newId = (int)$db->lastInsertId();
            audit('CREATE', 'projects', $newId, ['project_code' => $code, 'project_name' => $name]);
            predirect('saved=project');
        }

        if ($action === 'add_cost') {
            $projectId = (int)($_POST['project_id'] ?? 0);
            $costType = (string)($_POST['cost_type'] ?? 'Materials');
            $ref = trim((string)($_POST['reference_no'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $amount = pamount($_POST['amount'] ?? 0, 'Cost amount');
            $costDate = pdate((string)($_POST['cost_date'] ?? date('Y-m-d')), 'cost date');

            if ($projectId <= 0) throw new RuntimeException('Select a project.');
            if (!in_array($costType, $costTypes, true)) throw new RuntimeException('Invalid cost type.');
            if ($amount <= 0) throw new RuntimeException('Cost amount must be greater than zero.');
            if ($ref === '') throw new RuntimeException('Reference (voucher / issue slip / PO) is required.');

            $q = $db->prepare('SELECT id, project_name, approved_budget, actual_amount, stage FROM capex_projects WHERE id=? FOR UPDATE');
            $db->beginTransaction();
            $q->execute([$projectId]);
            $proj = $q->fetch();
            if (!$proj) {
                $db->rollBack();
                throw new RuntimeException('Project not found.');
            }
            if (in_array($proj['stage'], ['Cancelled'], true)) {
                $db->rollBack();
                throw new RuntimeException('Cannot post costs to a cancelled project.');
            }

            $db->prepare('INSERT INTO project_costs (project_id, cost_date, cost_type, reference_no, description, amount, status, created_by) VALUES (?,?,?,?,?,?,"Posted",?)')
                ->execute([$projectId, $costDate, $costType, $ref, $desc ?: null, $amount, $userId]);
            $costId = (int)$db->lastInsertId();

            $newActual = round((float)$proj['actual_amount'] + $amount, 2);
            $db->prepare('UPDATE capex_projects SET actual_amount=? WHERE id=?')->execute([$newActual, $projectId]);

            audit('CREATE', 'project_costs', $costId, [
                'project_id' => $projectId,
                'project_name' => $proj['project_name'],
                'cost_type' => $costType,
                'amount' => $amount,
                'reference_no' => $ref,
            ]);
            $db->commit();
            predirect('saved=cost');
        }

        if ($action === 'cancel_cost') {
            $costId = (int)($_POST['cost_id'] ?? 0);
            $db->beginTransaction();
            $q = $db->prepare('SELECT c.*, p.actual_amount, p.stage FROM project_costs c JOIN capex_projects p ON p.id = c.project_id WHERE c.id=? FOR UPDATE');
            $q->execute([$costId]);
            $row = $q->fetch();
            if (!$row) {
                $db->rollBack();
                throw new RuntimeException('Cost entry not found.');
            }
            if ($row['status'] !== 'Posted') {
                $db->rollBack();
                throw new RuntimeException('Only posted costs can be cancelled.');
            }
            $db->prepare('UPDATE project_costs SET status="Cancelled" WHERE id=?')->execute([$costId]);
            $newActual = max(0, round((float)$row['actual_amount'] - (float)$row['amount'], 2));
            $db->prepare('UPDATE capex_projects SET actual_amount=? WHERE id=?')->execute([$newActual, (int)$row['project_id']]);
            audit('CANCEL', 'project_costs', $costId, ['project_id' => (int)$row['project_id'], 'amount' => (float)$row['amount']]);
            $db->commit();
            predirect('saved=cancel');
        }

        throw new RuntimeException('Unknown action.');
    } catch (Throwable $ex) {
        if ($db->inTransaction()) $db->rollBack();
        $errors[] = $ex->getMessage();
    }
}

/* Flash messages from redirects */
if (isset($_GET['saved'])) {
    $map = [
        'project' => 'Project saved successfully.',
        'cost' => 'Project cost posted and actual amount updated.',
        'cancel' => 'Cost entry cancelled and actual amount reversed.',
    ];
    $success = $map[$_GET['saved']] ?? 'Saved.';
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $q = $db->prepare('SELECT * FROM capex_projects WHERE id=?');
    $q->execute([$editId]);
    $edit = $q->fetch() ?: null;
}

$projects = $db->query('SELECT * FROM capex_projects ORDER BY FIELD(stage,"Implementation","Procurement","Approved","For Approval","Planning","On Hold","Completed","Cancelled"), target_date IS NULL, target_date, id DESC')->fetchAll();

$kpi = $db->query("SELECT
  SUM(CASE WHEN stage NOT IN ('Completed','Cancelled') THEN 1 ELSE 0 END) AS active_count,
  COALESCE(SUM(CASE WHEN stage NOT IN ('Cancelled') THEN approved_budget ELSE 0 END),0) AS total_budget,
  COALESCE(SUM(CASE WHEN stage NOT IN ('Cancelled') THEN actual_amount ELSE 0 END),0) AS total_actual,
  COALESCE(SUM(CASE WHEN stage NOT IN ('Cancelled') THEN committed_amount ELSE 0 END),0) AS total_committed
FROM capex_projects")->fetch();

$activeCount = (int)($kpi['active_count'] ?? 0);
$totalBudget = (float)($kpi['total_budget'] ?? 0);
$totalActual = (float)($kpi['total_actual'] ?? 0);
$totalCommitted = (float)($kpi['total_committed'] ?? 0);
$remaining = max(0, $totalBudget - $totalActual);
$remainingPct = $totalBudget > 0 ? round(($remaining / $totalBudget) * 100) : 0;

/* Cost breakdown by category (posted only) */
$breakdownQ = $db->query("SELECT cost_type, COALESCE(SUM(amount),0) AS total
  FROM project_costs WHERE status='Posted' GROUP BY cost_type ORDER BY total DESC");
$breakdown = $breakdownQ->fetchAll(PDO::FETCH_KEY_PAIR);

/* Budget by category is not stored separately; show actual vs overall remaining as guidance */
$categoryBudgetHints = [
    'Materials' => 0.32,
    'Equipment' => 0.26,
    'Labor' => 0.22,
    'Contractor' => 0.10,
    'Permits' => 0.08,
    'Other' => 0.02,
];

$recentCosts = $db->query("SELECT c.*, p.project_code, p.project_name
  FROM project_costs c
  JOIN capex_projects p ON p.id = c.project_id
  ORDER BY c.id DESC LIMIT 25")->fetchAll();

$selectableProjects = $db->query("SELECT id, project_code, project_name, stage FROM capex_projects
  WHERE stage NOT IN ('Cancelled') ORDER BY project_name")->fetchAll();

/* Generic module_records block (consistent with other modules) */
$moduleRecordsQ = $db->prepare('SELECT id,record_date,reference_no,title,amount,status,notes,created_at FROM module_records WHERE module=? ORDER BY id DESC LIMIT 100');
$moduleRecordsQ->execute([$currentModule]);
$moduleRecords = $moduleRecordsQ->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System v1.7 — Project Costing & Network Expansion</title>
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
    <strong id="topTitle">Project Costing & Network Expansion</strong>
    <span class="breadcrumb" id="breadcrumb">Project Controls</span>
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
<div class="v14-note" style="background:var(--danger-bg, #fde8e8);color:var(--danger, #b91c1c);">
  <?php foreach ($errors as $err): ?><div><?php echo e($err); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($success): ?>
<div class="v14-note" style="background:var(--success-bg, #e8f8ef);color:var(--success, #047857);"><?php echo e($success); ?></div>
<?php endif; ?>

<section class="page" id="projects">
<div class="page-head">
  <div>
    <h1>Project Costing &amp; Network Expansion</h1>
    <p>Track project budgets, purchase commitments, materials issued, labor, contractors, and cost per barangay / network build.</p>
  </div>
  <a class="btn" href="projects.php?edit=0#project-form">＋ New Project</a>
</div>

<div class="v14-kpis">
  <div class="v14-kpi"><small>Active projects</small><strong><?php echo $activeCount; ?></strong><span>Open stages</span></div>
  <div class="v14-kpi"><small>Approved budgets</small><strong><?php echo pmoney($totalBudget); ?></strong><span>Combined</span></div>
  <div class="v14-kpi"><small>Actual project costs</small><strong><?php echo pmoney($totalActual); ?></strong><span>Posted costs</span></div>
  <div class="v14-kpi"><small>Budget remaining</small><strong><?php echo pmoney($remaining); ?></strong>
    <span class="<?php echo $remainingPct >= 25 ? 'pill-good' : ($remainingPct >= 10 ? 'pill-warning' : ''); ?>"><?php echo $remainingPct; ?>% remaining</span>
  </div>
</div>

<div class="v14-grid">
  <div class="panel">
    <h2>Project Cost Breakdown</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Cost category</th><th class="num">Budget guide</th><th class="num">Actual</th><th class="num">Variance</th></tr></thead>
        <tbody>
        <?php
        $hasAny = false;
        foreach ($categoryBudgetHints as $cat => $share):
            $actual = (float)($breakdown[$cat] ?? 0);
            $guide = round($totalBudget * $share, 2);
            $var = $guide - $actual;
            if ($actual > 0 || $totalBudget > 0) $hasAny = true;
        ?>
          <tr>
            <td><?php echo e($cat); ?></td>
            <td class="num"><?php echo pmoney($guide); ?></td>
            <td class="num"><?php echo pmoney($actual); ?></td>
            <td class="num"><?php echo pmoney($var); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$hasAny): ?>
          <tr><td colspan="4" class="muted">No posted project costs yet. Use the form to capture costs against a project.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <p class="muted" style="font-size:12px;margin-top:8px">Budget guide is an indicative allocation of total approved budgets (not a hard line budget). Actuals come from posted project costs.</p>
  </div>

  <div class="panel">
    <h2>Project Cost Capture</h2>
    <form class="v14-form" method="post" action="projects.php">
      <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
      <input type="hidden" name="action" value="add_cost">
      <label>Project
        <select name="project_id" required>
          <option value="">— Select project —</option>
          <?php foreach ($selectableProjects as $sp): ?>
            <option value="<?php echo (int)$sp['id']; ?>"><?php echo e($sp['project_code'] . ' — ' . $sp['project_name'] . ' (' . $sp['stage'] . ')'); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Cost type
        <select name="cost_type">
          <?php foreach ($costTypes as $ct): ?><option><?php echo e($ct); ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Cost date
        <input type="date" name="cost_date" value="<?php echo date('Y-m-d'); ?>" required>
      </label>
      <label>Reference
        <input name="reference_no" placeholder="Voucher / issue slip / PO" required maxlength="100">
      </label>
      <label>Amount (₱)
        <input type="number" name="amount" min="0.01" step="0.01" required>
      </label>
      <label class="wide">Description
        <input name="description" placeholder="Optional detail" maxlength="255">
      </label>
      <div class="wide v14-actions">
        <button type="submit">Add Project Cost</button>
      </div>
    </form>
    <div class="v14-note">Every cost should trace to an approved source document and project code. Posting updates the project’s actual cost immediately.</div>
  </div>
</div>

<div class="panel" style="margin-top:15px" id="project-form">
  <h2><?php echo $edit ? 'Edit Project' : 'New Project'; ?></h2>
  <form class="v14-form" method="post" action="projects.php">
    <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="action" value="save_project">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <label>Project name
      <input name="project_name" required maxlength="190" value="<?php echo e($edit['project_name'] ?? ''); ?>" placeholder="e.g. Barangay 171 FTTH Expansion">
    </label>
    <label>Stage
      <select name="stage">
        <?php foreach ($stages as $s): ?>
          <option <?php echo (($edit['stage'] ?? 'Planning') === $s) ? 'selected' : ''; ?>><?php echo e($s); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Start date
      <input type="date" name="start_date" value="<?php echo e($edit['start_date'] ?? ''); ?>">
    </label>
    <label>Target date
      <input type="date" name="target_date" value="<?php echo e($edit['target_date'] ?? ''); ?>">
    </label>
    <label>Approved budget (₱)
      <input type="number" name="approved_budget" min="0" step="0.01" value="<?php echo e((string)($edit['approved_budget'] ?? '0')); ?>">
    </label>
    <label>Committed (₱)
      <input type="number" name="committed_amount" min="0" step="0.01" value="<?php echo e((string)($edit['committed_amount'] ?? '0')); ?>">
    </label>
    <label>Project owner
      <input name="owner" maxlength="150" value="<?php echo e($edit['owner'] ?? ''); ?>" placeholder="Responsible person">
    </label>
    <label>Location / Barangay
      <input name="location" maxlength="150" value="<?php echo e($edit['location'] ?? ''); ?>" placeholder="Service area">
    </label>
    <label class="wide">Description
      <textarea name="description" rows="2"><?php echo e($edit['description'] ?? ''); ?></textarea>
    </label>
    <label class="wide">Notes
      <textarea name="notes" rows="2"><?php echo e($edit['notes'] ?? ''); ?></textarea>
    </label>
    <div class="wide v14-actions">
      <button type="submit"><?php echo $edit ? 'Update Project' : 'Create Project'; ?></button>
      <?php if ($edit): ?><a class="btn secondary" href="projects.php">Cancel</a><?php endif; ?>
    </div>
  </form>
  <?php if ($edit): ?>
  <p class="muted" style="margin-top:8px;font-size:12px">
    Code: <strong><?php echo e($edit['project_code']); ?></strong> ·
    Actual cost (from posted entries): <strong><?php echo pmoney($edit['actual_amount']); ?></strong>
    — actuals are maintained by cost postings, not this form.
  </p>
  <?php endif; ?>
</div>

<div class="panel" style="margin-top:15px">
  <h2>Project Register</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Project</th>
          <th>Location</th>
          <th>Target</th>
          <th class="num">Budget</th>
          <th class="num">Committed</th>
          <th class="num">Actual</th>
          <th class="num">Remaining</th>
          <th>Stage</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$projects): ?>
        <tr><td colspan="9" class="muted">No projects yet. Create the first network or CAPEX project above.</td></tr>
      <?php endif; ?>
      <?php foreach ($projects as $p):
          $rem = max(0, (float)$p['approved_budget'] - (float)$p['actual_amount']);
      ?>
        <tr>
          <td>
            <strong><?php echo e($p['project_code']); ?></strong><br>
            <?php echo e($p['project_name']); ?>
            <?php if ($p['owner']): ?><br><small class="muted"><?php echo e($p['owner']); ?></small><?php endif; ?>
          </td>
          <td><?php echo e($p['location'] ?: '—'); ?></td>
          <td><?php echo e($p['target_date'] ?: '—'); ?></td>
          <td class="num"><?php echo pmoney($p['approved_budget']); ?></td>
          <td class="num"><?php echo pmoney($p['committed_amount']); ?></td>
          <td class="num"><?php echo pmoney($p['actual_amount']); ?></td>
          <td class="num"><?php echo pmoney($rem); ?></td>
          <td><?php echo e($p['stage']); ?></td>
          <td><a href="projects.php?edit=<?php echo (int)$p['id']; ?>#project-form">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel" style="margin-top:15px">
  <h2>Recent Project Costs</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Project</th>
          <th>Type</th>
          <th>Reference</th>
          <th>Description</th>
          <th class="num">Amount</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$recentCosts): ?>
        <tr><td colspan="8" class="muted">No cost entries posted yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($recentCosts as $c): ?>
        <tr>
          <td><?php echo e($c['cost_date']); ?></td>
          <td><strong><?php echo e($c['project_code']); ?></strong><br><small class="muted"><?php echo e($c['project_name']); ?></small></td>
          <td><?php echo e($c['cost_type']); ?></td>
          <td><?php echo e($c['reference_no'] ?? ''); ?></td>
          <td><?php echo e($c['description'] ?? ''); ?></td>
          <td class="num"><?php echo pmoney($c['amount']); ?></td>
          <td><?php echo e($c['status']); ?></td>
          <td>
            <?php if ($c['status'] === 'Posted'): ?>
            <form method="post" action="projects.php" style="display:inline" onsubmit="return confirm('Cancel this cost entry and reverse the project actual?');">
              <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="action" value="cancel_cost">
              <input type="hidden" name="cost_id" value="<?php echo (int)$c['id']; ?>">
              <button type="submit" class="btn secondary" style="padding:4px 8px;font-size:12px">Cancel</button>
            </form>
            <?php else: ?>—<?php endif; ?>
          </td>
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
<script src="../assets/js/app.js"></script>
</body>
</html>
