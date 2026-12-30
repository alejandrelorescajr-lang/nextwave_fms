<?php
/**
 * NEXTWAVE FMS — Projects module migration
 *
 * Safe to run multiple times. Creates / upgrades tables used by
 * modules/projects.php (and CAPEX project tracking in assets.php):
 *   - capex_projects
 *   - project_costs
 *
 * Usage (CLI):
 *   php database/migrate_projects.php
 *
 * Usage (browser, Administrator only):
 *   http://your-host/nextwave/database/migrate_projects.php
 *
 * After a successful run you may delete or restrict this file on production.
 */
declare(strict_types=1);

$isCli = (PHP_SAPI === 'cli');

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!$isCli) {
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . app_url('login.php'));
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'Administrator') {
        http_response_code(403);
        exit('Only an Administrator may run database migrations.');
    }
}

$log = [];
$ok = true;

function migrate_log(array &$log, string $msg, string $level = 'info'): void
{
    $log[] = ['level' => $level, 'message' => $msg];
}

try {
    $db = db();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    /* ------------------------------------------------------------------
     * 1. capex_projects (shared with Fixed Assets / CAPEX)
     * ------------------------------------------------------------------ */
    $db->exec("CREATE TABLE IF NOT EXISTS capex_projects (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      project_code VARCHAR(40) NOT NULL,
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
      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    migrate_log($log, 'Table capex_projects is present.');

    /* Indexes / unique key — ignore if already exist */
    $indexStatements = [
        "ALTER TABLE capex_projects ADD UNIQUE KEY project_code (project_code)",
        "ALTER TABLE capex_projects ADD KEY idx_capex_stage (stage)",
        "ALTER TABLE capex_projects ADD KEY idx_capex_target (target_date)",
    ];
    foreach ($indexStatements as $sql) {
        try {
            $db->exec($sql);
            migrate_log($log, 'Applied: ' . $sql);
        } catch (PDOException $e) {
            // 1061 = duplicate key name, 1060 = duplicate column
            if (!in_array((int)$e->errorInfo[1], [1060, 1061], true)) {
                throw $e;
            }
            migrate_log($log, 'Already exists (skipped): ' . $sql);
        }
    }

    /* Ensure expected columns exist on older installs */
    $capexColumns = [
        'description'       => "ALTER TABLE capex_projects ADD COLUMN description TEXT NULL AFTER project_name",
        'start_date'        => "ALTER TABLE capex_projects ADD COLUMN start_date DATE NULL AFTER description",
        'target_date'       => "ALTER TABLE capex_projects ADD COLUMN target_date DATE NULL AFTER start_date",
        'approved_budget'   => "ALTER TABLE capex_projects ADD COLUMN approved_budget DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER target_date",
        'committed_amount'  => "ALTER TABLE capex_projects ADD COLUMN committed_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER approved_budget",
        'actual_amount'     => "ALTER TABLE capex_projects ADD COLUMN actual_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER committed_amount",
        'stage'             => "ALTER TABLE capex_projects ADD COLUMN stage ENUM('Planning','For Approval','Approved','Procurement','Implementation','Completed','On Hold','Cancelled') NOT NULL DEFAULT 'Planning' AFTER actual_amount",
        'owner'             => "ALTER TABLE capex_projects ADD COLUMN owner VARCHAR(150) NULL AFTER stage",
        'location'          => "ALTER TABLE capex_projects ADD COLUMN location VARCHAR(150) NULL AFTER owner",
        'notes'             => "ALTER TABLE capex_projects ADD COLUMN notes TEXT NULL AFTER location",
        'created_by'        => "ALTER TABLE capex_projects ADD COLUMN created_by BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER notes",
        'created_at'        => "ALTER TABLE capex_projects ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER created_by",
        'updated_at'        => "ALTER TABLE capex_projects ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    ];
    $existing = $db->query("SHOW COLUMNS FROM capex_projects")->fetchAll(PDO::FETCH_COLUMN);
    $existing = array_map('strtolower', $existing);
    foreach ($capexColumns as $col => $alter) {
        if (!in_array(strtolower($col), $existing, true)) {
            $db->exec($alter);
            migrate_log($log, "Added missing column capex_projects.{$col}");
        }
    }

    /* ------------------------------------------------------------------
     * 2. project_costs (detailed cost capture for Project Costing module)
     * ------------------------------------------------------------------ */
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
      INDEX idx_project_cost_date (cost_date),
      INDEX idx_project_cost_type (cost_type),
      INDEX idx_project_cost_project (project_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    migrate_log($log, 'Table project_costs is present.');

    /* Foreign key — add only if missing */
    $fkCheck = $db->query("SELECT CONSTRAINT_NAME
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'project_costs'
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
          AND CONSTRAINT_NAME = 'fk_project_cost_project'")->fetchColumn();
    if (!$fkCheck) {
        try {
            $db->exec("ALTER TABLE project_costs
                ADD CONSTRAINT fk_project_cost_project
                FOREIGN KEY (project_id) REFERENCES capex_projects(id)
                ON DELETE RESTRICT ON UPDATE CASCADE");
            migrate_log($log, 'Added foreign key fk_project_cost_project.');
        } catch (PDOException $e) {
            migrate_log($log, 'Could not add FK (data may not match): ' . $e->getMessage(), 'warn');
        }
    } else {
        migrate_log($log, 'Foreign key fk_project_cost_project already exists.');
    }

    /* Ensure project_costs columns on partial installs */
    $costColumns = [
        'cost_date'     => "ALTER TABLE project_costs ADD COLUMN cost_date DATE NOT NULL AFTER project_id",
        'cost_type'     => "ALTER TABLE project_costs ADD COLUMN cost_type ENUM('Materials','Labor','Contractor','Permits','Equipment','Other') NOT NULL DEFAULT 'Materials' AFTER cost_date",
        'reference_no'  => "ALTER TABLE project_costs ADD COLUMN reference_no VARCHAR(100) NULL AFTER cost_type",
        'description'   => "ALTER TABLE project_costs ADD COLUMN description VARCHAR(255) NULL AFTER reference_no",
        'amount'        => "ALTER TABLE project_costs ADD COLUMN amount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER description",
        'status'        => "ALTER TABLE project_costs ADD COLUMN status ENUM('Draft','Posted','Cancelled') NOT NULL DEFAULT 'Posted' AFTER amount",
        'created_by'    => "ALTER TABLE project_costs ADD COLUMN created_by BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER status",
        'created_at'    => "ALTER TABLE project_costs ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER created_by",
    ];
    $existingCost = $db->query("SHOW COLUMNS FROM project_costs")->fetchAll(PDO::FETCH_COLUMN);
    $existingCost = array_map('strtolower', $existingCost);
    foreach ($costColumns as $col => $alter) {
        if (!in_array(strtolower($col), $existingCost, true)) {
            $db->exec($alter);
            migrate_log($log, "Added missing column project_costs.{$col}");
        }
    }

    /* ------------------------------------------------------------------
     * 3. Optional: recompute actual_amount from posted costs (repair)
     * ------------------------------------------------------------------ */
    $db->exec("UPDATE capex_projects p
        SET p.actual_amount = (
          SELECT COALESCE(SUM(c.amount), 0)
          FROM project_costs c
          WHERE c.project_id = p.id AND c.status = 'Posted'
        )");
    migrate_log($log, 'Recomputed capex_projects.actual_amount from posted project_costs.');

    migrate_log($log, 'Projects migration completed successfully.', 'ok');

} catch (Throwable $e) {
    $ok = false;
    migrate_log($log, 'Migration failed: ' . $e->getMessage(), 'error');
}

/* Output */
if ($isCli) {
    foreach ($log as $row) {
        $prefix = match ($row['level']) {
            'error' => '[ERROR] ',
            'warn'  => '[WARN]  ',
            'ok'    => '[OK]    ',
            default => '[INFO]  ',
        };
        echo $prefix . $row['message'] . PHP_EOL;
    }
    exit($ok ? 0 : 1);
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXTWAVE · Projects Migration</title>
<link rel="stylesheet" href="../assets/css/styles.css">
<style>
  body { max-width: 760px; margin: 40px auto; padding: 20px; }
  .panel { padding: 24px; }
  .log { font-family: ui-monospace, monospace; font-size: 13px; line-height: 1.5; margin-top: 16px; }
  .log div { padding: 4px 0; border-bottom: 1px solid var(--border, #e5e7eb); }
  .lvl-error { color: #b91c1c; }
  .lvl-warn { color: #b45309; }
  .lvl-ok { color: #047857; font-weight: 600; }
</style>
</head>
<body>
<div class="panel">
  <h1>Projects module migration</h1>
  <p>Creates and upgrades <code>capex_projects</code> and <code>project_costs</code> for Project Costing.</p>
  <?php if ($ok): ?>
    <div class="v14-note" style="background:#e8f8ef;color:#047857;">Migration finished successfully.</div>
  <?php else: ?>
    <div class="v14-note" style="background:#fde8e8;color:#b91c1c;">Migration reported errors. Review the log below.</div>
  <?php endif; ?>
  <div class="log">
    <?php foreach ($log as $row): ?>
      <div class="lvl-<?php echo htmlspecialchars($row['level']); ?>">
        [<?php echo strtoupper($row['level']); ?>] <?php echo htmlspecialchars($row['message']); ?>
      </div>
    <?php endforeach; ?>
  </div>
  <p style="margin-top:18px">
    <a href="../modules/projects.php">Open Project Costing</a> ·
    <a href="../index.php">Dashboard</a>
  </p>
  <p class="muted" style="font-size:12px;margin-top:12px">
    This script is idempotent. On production, restrict or remove
    <code>database/migrate_projects.php</code> after use.
  </p>
</div>
</body>
</html>
