-- Nextwave FMS: top-up seed to ensure at least 10 rows in every table.
-- Import AFTER schema(3).sql and the original nextwave_fms_seed.sql.
-- Uses existing rows as templates; preserves existing data and adds demo-only rows.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;

-- app_settings: add 7 rows (from 3 to 10)
INSERT INTO `app_settings` (`setting_key`,`setting_value`,`updated_by`)
SELECT CONCAT(b.`setting_key`, '-DEMO-', seq.n), b.`setting_value`, b.`updated_by`
FROM (SELECT * FROM `app_settings` ORDER BY `setting_key` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- arap_entries: add 7 rows (from 3 to 10)
INSERT INTO `arap_entries` (`id`, `entry_type`, `party_name`, `reference_no`, `transaction_date`, `due_date`, `amount`, `amount_paid`, `description`, `payment_terms`, `status`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `arap_entries`) + seq.n, b.`entry_type`, b.`party_name`, CONCAT(COALESCE(b.`reference_no`,''), '-DEMO-', seq.n), b.`transaction_date`, b.`due_date`, b.`amount`, b.`amount_paid`, b.`description`, b.`payment_terms`, b.`status`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `arap_entries` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- arap_payments: add 7 rows (from 3 to 10)
INSERT INTO `arap_payments` (`id`, `entry_id`, `payment_date`, `amount`, `payment_method`, `payment_reference`, `notes`, `recorded_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `arap_payments`) + seq.n, b.`entry_id`, b.`payment_date`, b.`amount`, b.`payment_method`, b.`payment_reference`, b.`notes`, b.`recorded_by`, b.`created_at`
FROM (SELECT * FROM `arap_payments` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- asset_depreciation: add 8 rows (from 2 to 10)
INSERT INTO `asset_depreciation` (`id`, `asset_id`, `period_start`, `period_end`, `depreciation_amount`, `accumulated_amount`, `net_book_value`, `status`, `reference_no`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `asset_depreciation`) + seq.n, b.`asset_id`, b.`period_start`, DATE_ADD(b.`period_end`, INTERVAL seq.n MONTH), b.`depreciation_amount`, b.`accumulated_amount`, b.`net_book_value`, b.`status`, b.`reference_no`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `asset_depreciation` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- audit_logs: add 6 rows (from 4 to 10)
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `details`, `ip_address`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `audit_logs`) + seq.n, b.`user_id`, b.`action`, b.`module`, b.`record_id`, b.`details`, b.`ip_address`, b.`created_at`
FROM (SELECT * FROM `audit_logs` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- bank_accounts: add 7 rows (from 3 to 10)
INSERT INTO `bank_accounts` (`id`, `account_name`, `bank_name`, `account_number`, `account_type`, `opening_balance`, `opening_date`, `is_active`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `bank_accounts`) + seq.n, b.`account_name`, b.`bank_name`, b.`account_number`, b.`account_type`, b.`opening_balance`, b.`opening_date`, b.`is_active`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `bank_accounts` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- bank_reconciliations: add 8 rows (from 2 to 10)
INSERT INTO `bank_reconciliations` (`id`, `account_id`, `statement_date`, `statement_balance`, `book_balance`, `difference`, `matched_count`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `bank_reconciliations`) + seq.n, b.`account_id`, b.`statement_date`, b.`statement_balance`, b.`book_balance`, b.`difference`, b.`matched_count`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `bank_reconciliations` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- bank_transactions: add 7 rows (from 3 to 10)
INSERT INTO `bank_transactions` (`id`, `account_id`, `transaction_date`, `direction`, `category`, `payee`, `reference_no`, `description`, `amount`, `status`, `is_reconciled`, `reconciled_at`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `bank_transactions`) + seq.n, b.`account_id`, b.`transaction_date`, b.`direction`, b.`category`, b.`payee`, b.`reference_no`, b.`description`, b.`amount`, b.`status`, b.`is_reconciled`, b.`reconciled_at`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `bank_transactions` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- branch_remittances: add 6 rows (from 4 to 10)
INSERT INTO `branch_remittances` (`id`, `branch_id`, `operator_name`, `collection_date`, `subscribers_billed`, `amount_collected`, `amount_remitted`, `payment_channel`, `remittance_reference`, `status`, `notes`, `created_by`, `verified_by`, `verified_at`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `branch_remittances`) + seq.n, b.`branch_id`, b.`operator_name`, b.`collection_date`, b.`subscribers_billed`, b.`amount_collected`, b.`amount_remitted`, b.`payment_channel`, b.`remittance_reference`, b.`status`, b.`notes`, b.`created_by`, b.`verified_by`, b.`verified_at`, b.`created_at`
FROM (SELECT * FROM `branch_remittances` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- branches: add 5 rows (from 5 to 10)
INSERT INTO `branches` (`id`, `branch_code`, `branch_name`, `address`, `contact_person`, `status`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `branches`) + seq.n, CONCAT(COALESCE(b.`branch_code`,''), '-DEMO-', seq.n), b.`branch_name`, b.`address`, b.`contact_person`, b.`status`, b.`created_at`
FROM (SELECT * FROM `branches` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n) AS seq;

-- budget_lines: add 6 rows (from 4 to 10)
INSERT INTO `budget_lines` (`id`, `budget_id`, `account_code`, `category`, `description`, `annual_amount`, `jan`, `feb`, `mar`, `apr`, `may`, `jun`, `jul`, `aug`, `sep`, `oct`, `nov`, `dec_amount`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `budget_lines`) + seq.n, b.`budget_id`, b.`account_code`, b.`category`, b.`description`, b.`annual_amount`, b.`jan`, b.`feb`, b.`mar`, b.`apr`, b.`may`, b.`jun`, b.`jul`, b.`aug`, b.`sep`, b.`oct`, b.`nov`, b.`dec_amount`, b.`created_at`
FROM (SELECT * FROM `budget_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- budget_movements: add 8 rows (from 2 to 10)
INSERT INTO `budget_movements` (`id`, `budget_id`, `line_id`, `movement_date`, `movement_type`, `reference_no`, `description`, `amount`, `status`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `budget_movements`) + seq.n, b.`budget_id`, b.`line_id`, b.`movement_date`, b.`movement_type`, b.`reference_no`, b.`description`, b.`amount`, b.`status`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `budget_movements` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- budget_plans: add 9 rows (from 1 to 10)
INSERT INTO `budget_plans` (`id`, `budget_code`, `budget_name`, `fiscal_year`, `period_type`, `start_date`, `end_date`, `cost_center`, `status`, `notes`, `created_by`, `approved_by`, `approved_at`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `budget_plans`) + seq.n, CONCAT(COALESCE(b.`budget_code`,''), '-DEMO-', seq.n), b.`budget_name`, b.`fiscal_year`, b.`period_type`, b.`start_date`, b.`end_date`, b.`cost_center`, b.`status`, b.`notes`, b.`created_by`, b.`approved_by`, b.`approved_at`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `budget_plans` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- capex_projects: add 9 rows (from 1 to 10)
INSERT INTO `capex_projects` (`id`, `project_code`, `project_name`, `description`, `start_date`, `target_date`, `approved_budget`, `committed_amount`, `actual_amount`, `stage`, `owner`, `location`, `notes`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `capex_projects`) + seq.n, CONCAT(COALESCE(b.`project_code`,''), '-DEMO-', seq.n), b.`project_name`, b.`description`, b.`start_date`, b.`target_date`, b.`approved_budget`, b.`committed_amount`, b.`actual_amount`, b.`stage`, b.`owner`, b.`location`, b.`notes`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `capex_projects` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- checks_register: add 8 rows (from 2 to 10)
INSERT INTO `checks_register` (`id`, `check_no`, `bank_name`, `account_last4`, `check_date`, `payee`, `amount`, `direction`, `status`, `reference_no`, `received_date`, `drawer`, `deposit_account`, `received_by`, `release_date`, `prepared_by`, `approved_by_name`, `released_to`, `notes`, `status_note`, `status_updated_by`, `status_updated_at`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `checks_register`) + seq.n, b.`check_no`, b.`bank_name`, b.`account_last4`, b.`check_date`, b.`payee`, b.`amount`, b.`direction`, b.`status`, b.`reference_no`, b.`received_date`, b.`drawer`, b.`deposit_account`, b.`received_by`, b.`release_date`, b.`prepared_by`, b.`approved_by_name`, b.`released_to`, b.`notes`, b.`status_note`, b.`status_updated_by`, b.`status_updated_at`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `checks_register` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- compliance_obligations: add 5 rows (from 5 to 10)
INSERT INTO `compliance_obligations` (`id`, `obligation_title`, `agency`, `responsible_person`, `due_date`, `status`, `notes`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `compliance_obligations`) + seq.n, b.`obligation_title`, b.`agency`, b.`responsible_person`, b.`due_date`, b.`status`, b.`notes`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `compliance_obligations` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n) AS seq;

-- counterparties: add 2 rows (from 8 to 10)
INSERT INTO `counterparties` (`id`, `party_type`, `party_name`, `tin`, `contact_no`, `email`, `address`, `is_active`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `counterparties`) + seq.n, b.`party_type`, b.`party_name`, b.`tin`, b.`contact_no`, b.`email`, b.`address`, b.`is_active`, b.`created_at`
FROM (SELECT * FROM `counterparties` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n) AS seq;

-- documents: add 7 rows (from 3 to 10)
INSERT INTO `documents` (`id`, `document_no`, `title`, `category`, `reference_no`, `document_date`, `expiry_date`, `owner_department`, `retention_period`, `status`, `notes`, `stored_name`, `original_name`, `mime_type`, `file_size`, `uploaded_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `documents`) + seq.n, CONCAT(COALESCE(b.`document_no`,''), '-DEMO-', seq.n), b.`title`, b.`category`, b.`reference_no`, b.`document_date`, b.`expiry_date`, b.`owner_department`, b.`retention_period`, b.`status`, b.`notes`, b.`stored_name`, b.`original_name`, b.`mime_type`, b.`file_size`, b.`uploaded_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `documents` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- financing_loans: add 9 rows (from 1 to 10)
INSERT INTO `financing_loans` (`id`, `loan_no`, `lender`, `facility_name`, `loan_type`, `agreement_ref`, `principal`, `annual_rate`, `term_months`, `start_date`, `first_due_date`, `maturity_date`, `installment_amount`, `status`, `notes`, `created_by`, `created_at`, `updated_at`, `cash_account_id`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `financing_loans`) + seq.n, CONCAT(COALESCE(b.`loan_no`,''), '-DEMO-', seq.n), b.`lender`, b.`facility_name`, b.`loan_type`, b.`agreement_ref`, b.`principal`, b.`annual_rate`, b.`term_months`, b.`start_date`, b.`first_due_date`, b.`maturity_date`, b.`installment_amount`, b.`status`, b.`notes`, b.`created_by`, b.`created_at`, b.`updated_at`, b.`cash_account_id`
FROM (SELECT * FROM `financing_loans` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- financing_payments: add 8 rows (from 2 to 10)
INSERT INTO `financing_payments` (`id`, `loan_id`, `payment_date`, `reference_no`, `payment_method`, `principal_paid`, `interest_paid`, `charges_paid`, `notes`, `created_by`, `created_at`, `cash_account_id`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `financing_payments`) + seq.n, b.`loan_id`, b.`payment_date`, b.`reference_no`, b.`payment_method`, b.`principal_paid`, b.`interest_paid`, b.`charges_paid`, b.`notes`, b.`created_by`, b.`created_at`, b.`cash_account_id`
FROM (SELECT * FROM `financing_payments` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- fixed_assets: add 7 rows (from 3 to 10)
INSERT INTO `fixed_assets` (`id`, `asset_code`, `asset_name`, `category`, `description`, `serial_no`, `acquisition_date`, `available_date`, `acquisition_cost`, `residual_value`, `useful_life_months`, `depreciation_method`, `location`, `custodian`, `branch_id`, `asset_account_code`, `accumulated_depreciation_account_code`, `depreciation_expense_account_code`, `status`, `disposal_date`, `disposal_amount`, `notes`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `fixed_assets`) + seq.n, CONCAT(COALESCE(b.`asset_code`,''), '-DEMO-', seq.n), b.`asset_name`, b.`category`, b.`description`, b.`serial_no`, b.`acquisition_date`, b.`available_date`, b.`acquisition_cost`, b.`residual_value`, b.`useful_life_months`, b.`depreciation_method`, b.`location`, b.`custodian`, b.`branch_id`, b.`asset_account_code`, b.`accumulated_depreciation_account_code`, b.`depreciation_expense_account_code`, b.`status`, b.`disposal_date`, b.`disposal_amount`, b.`notes`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `fixed_assets` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- goods_receipt_lines: add 8 rows (from 2 to 10)
INSERT INTO `goods_receipt_lines` (`id`, `goods_receipt_id`, `purchase_order_line_id`, `quantity_received`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `goods_receipt_lines`) + seq.n, b.`goods_receipt_id`, b.`purchase_order_line_id`, b.`quantity_received`
FROM (SELECT * FROM `goods_receipt_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- goods_receipts: add 9 rows (from 1 to 10)
INSERT INTO `goods_receipts` (`id`, `receipt_no`, `purchase_order_id`, `receipt_date`, `received_by`, `notes`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `goods_receipts`) + seq.n, CONCAT(COALESCE(b.`receipt_no`,''), '-DEMO-', seq.n), b.`purchase_order_id`, b.`receipt_date`, b.`received_by`, b.`notes`, b.`created_at`
FROM (SELECT * FROM `goods_receipts` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- inventory_items: add 2 rows (from 8 to 10)
INSERT INTO `inventory_items` (`id`, `sku`, `item_name`, `category`, `unit`, `quantity`, `reorder_level`, `unit_cost`, `warehouse`, `created_at`, `is_active`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `inventory_items`) + seq.n, CONCAT(COALESCE(b.`sku`,''), '-DEMO-', seq.n), b.`item_name`, b.`category`, b.`unit`, b.`quantity`, b.`reorder_level`, b.`unit_cost`, b.`warehouse`, b.`created_at`, b.`is_active`
FROM (SELECT * FROM `inventory_items` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n) AS seq;

-- inventory_movements: add 7 rows (from 3 to 10)
INSERT INTO `inventory_movements` (`id`, `item_id`, `movement_type`, `quantity`, `reference_no`, `movement_date`, `notes`, `created_by`, `created_at`, `warehouse_id`, `from_warehouse_id`, `to_warehouse_id`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `inventory_movements`) + seq.n, b.`item_id`, b.`movement_type`, b.`quantity`, b.`reference_no`, b.`movement_date`, b.`notes`, b.`created_by`, b.`created_at`, b.`warehouse_id`, b.`from_warehouse_id`, b.`to_warehouse_id`
FROM (SELECT * FROM `inventory_movements` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- inventory_warehouses: add 6 rows (from 4 to 10)
INSERT INTO `inventory_warehouses` (`id`, `name`, `location`, `is_active`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `inventory_warehouses`) + seq.n, CONCAT(COALESCE(b.`name`,''), '-DEMO-', seq.n), b.`location`, b.`is_active`, b.`created_at`
FROM (SELECT * FROM `inventory_warehouses` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- journal_entries: add 8 rows (from 2 to 10)
INSERT INTO `journal_entries` (`id`, `journal_no`, `journal_date`, `description`, `source_type`, `source_id`, `status`, `created_by`, `posted_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `journal_entries`) + seq.n, CONCAT(COALESCE(b.`journal_no`,''), '-DEMO-', seq.n), b.`journal_date`, b.`description`, b.`source_type`, b.`source_id`, b.`status`, b.`created_by`, b.`posted_by`, b.`created_at`
FROM (SELECT * FROM `journal_entries` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- journal_lines: add 4 rows (from 6 to 10)
INSERT INTO `journal_lines` (`id`, `journal_id`, `account_id`, `line_description`, `debit`, `credit`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `journal_lines`) + seq.n, b.`journal_id`, b.`account_id`, b.`line_description`, b.`debit`, b.`credit`
FROM (SELECT * FROM `journal_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n) AS seq;

-- login_attempts: add 7 rows (from 3 to 10)
INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `user_agent`, `success`, `reason`, `attempted_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `login_attempts`) + seq.n, b.`email`, b.`ip_address`, b.`user_agent`, b.`success`, b.`reason`, b.`attempted_at`
FROM (SELECT * FROM `login_attempts` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- module_records: add 8 rows (from 2 to 10)
INSERT INTO `module_records` (`id`, `module`, `record_date`, `reference_no`, `title`, `amount`, `status`, `notes`, `data_json`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `module_records`) + seq.n, b.`module`, b.`record_date`, b.`reference_no`, b.`title`, b.`amount`, b.`status`, b.`notes`, b.`data_json`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `module_records` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- payroll_employees: add 6 rows (from 4 to 10)
INSERT INTO `payroll_employees` (`id`, `employee_no`, `first_name`, `last_name`, `middle_name`, `position_title`, `department`, `employment_type`, `date_hired`, `basic_monthly`, `daily_rate`, `bank_name`, `bank_account`, `is_active`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `payroll_employees`) + seq.n, CONCAT(COALESCE(b.`employee_no`,''), '-DEMO-', seq.n), b.`first_name`, b.`last_name`, b.`middle_name`, b.`position_title`, b.`department`, b.`employment_type`, b.`date_hired`, b.`basic_monthly`, b.`daily_rate`, b.`bank_name`, b.`bank_account`, b.`is_active`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `payroll_employees` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- payroll_periods: add 9 rows (from 1 to 10)
INSERT INTO `payroll_periods` (`id`, `period_no`, `period_start`, `period_end`, `pay_date`, `frequency`, `status`, `total_gross`, `total_deductions`, `total_net`, `notes`, `created_by`, `approved_by`, `approved_at`, `paid_by`, `paid_at`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `payroll_periods`) + seq.n, CONCAT(COALESCE(b.`period_no`,''), '-DEMO-', seq.n), b.`period_start`, b.`period_end`, b.`pay_date`, b.`frequency`, b.`status`, b.`total_gross`, b.`total_deductions`, b.`total_net`, b.`notes`, b.`created_by`, b.`approved_by`, b.`approved_at`, b.`paid_by`, b.`paid_at`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `payroll_periods` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- procurement_invoices: add 9 rows (from 1 to 10)
INSERT INTO `procurement_invoices` (`id`, `purchase_order_id`, `invoice_no`, `invoice_date`, `invoice_amount`, `status`, `recorded_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `procurement_invoices`) + seq.n, b.`purchase_order_id`, b.`invoice_no`, b.`invoice_date`, b.`invoice_amount`, b.`status`, b.`recorded_by`, b.`created_at`
FROM (SELECT * FROM `procurement_invoices` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- procurement_request_lines: add 8 rows (from 2 to 10)
INSERT INTO `procurement_request_lines` (`id`, `request_id`, `description`, `quantity`, `unit`, `estimated_unit_cost`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `procurement_request_lines`) + seq.n, b.`request_id`, b.`description`, b.`quantity`, b.`unit`, b.`estimated_unit_cost`
FROM (SELECT * FROM `procurement_request_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- procurement_requests: add 9 rows (from 1 to 10)
INSERT INTO `procurement_requests` (`id`, `request_no`, `request_date`, `department`, `requested_by`, `required_date`, `justification`, `estimated_total`, `status`, `created_by`, `approved_by`, `approved_at`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `procurement_requests`) + seq.n, CONCAT(COALESCE(b.`request_no`,''), '-DEMO-', seq.n), b.`request_date`, b.`department`, b.`requested_by`, b.`required_date`, b.`justification`, b.`estimated_total`, b.`status`, b.`created_by`, b.`approved_by`, b.`approved_at`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `procurement_requests` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- project_costs: add 8 rows (from 2 to 10)
INSERT INTO `project_costs` (`id`, `project_id`, `cost_date`, `cost_type`, `reference_no`, `description`, `amount`, `status`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `project_costs`) + seq.n, b.`project_id`, b.`cost_date`, b.`cost_type`, b.`reference_no`, b.`description`, b.`amount`, b.`status`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `project_costs` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- purchase_order_lines: add 8 rows (from 2 to 10)
INSERT INTO `purchase_order_lines` (`id`, `purchase_order_id`, `description`, `quantity`, `unit`, `unit_price`, `received_quantity`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `purchase_order_lines`) + seq.n, b.`purchase_order_id`, b.`description`, b.`quantity`, b.`unit`, b.`unit_price`, b.`received_quantity`
FROM (SELECT * FROM `purchase_order_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- purchase_orders: add 9 rows (from 1 to 10)
INSERT INTO `purchase_orders` (`id`, `po_no`, `request_id`, `supplier_id`, `po_date`, `expected_date`, `payment_terms`, `total_amount`, `status`, `created_by`, `approved_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `purchase_orders`) + seq.n, CONCAT(COALESCE(b.`po_no`,''), '-DEMO-', seq.n), b.`request_id`, b.`supplier_id`, b.`po_date`, b.`expected_date`, b.`payment_terms`, b.`total_amount`, b.`status`, b.`created_by`, b.`approved_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `purchase_orders` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- subscriber_invoices: add 6 rows (from 4 to 10)
INSERT INTO `subscriber_invoices` (`id`, `subscriber_id`, `invoice_no`, `billing_period`, `issue_date`, `due_date`, `amount`, `amount_paid`, `status`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `subscriber_invoices`) + seq.n, b.`subscriber_id`, CONCAT(COALESCE(b.`invoice_no`,''), '-DEMO-', seq.n), DATE_FORMAT(DATE_ADD(STR_TO_DATE(CONCAT(b.`billing_period`,'-01'),'%Y-%m-%d'), INTERVAL seq.n MONTH),'%Y-%m'), b.`issue_date`, b.`due_date`, b.`amount`, b.`amount_paid`, b.`status`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `subscriber_invoices` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- subscriber_payments: add 7 rows (from 3 to 10)
INSERT INTO `subscriber_payments` (`id`, `invoice_id`, `payment_date`, `amount`, `payment_method`, `reference_no`, `deposit_account`, `notes`, `recorded_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `subscriber_payments`) + seq.n, b.`invoice_id`, b.`payment_date`, b.`amount`, b.`payment_method`, b.`reference_no`, b.`deposit_account`, b.`notes`, b.`recorded_by`, b.`created_at`
FROM (SELECT * FROM `subscriber_payments` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- subscriber_plans: add 4 rows (from 6 to 10)
INSERT INTO `subscriber_plans` (`id`, `plan_name`, `speed_label`, `monthly_fee`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `subscriber_plans`) + seq.n, CONCAT(COALESCE(b.`plan_name`,''), '-DEMO-', seq.n), CONCAT(COALESCE(b.`speed_label`,''), '-DEMO-', seq.n), b.`monthly_fee`, b.`description`, b.`is_active`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `subscriber_plans` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n) AS seq;

-- subscribers: add 5 rows (from 5 to 10)
INSERT INTO `subscribers` (`id`, `subscriber_code`, `full_name`, `phone`, `email`, `service_address`, `plan_id`, `installation_date`, `service_status`, `notes`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `subscribers`) + seq.n, CONCAT(COALESCE(b.`subscriber_code`,''), '-DEMO-', seq.n), b.`full_name`, b.`phone`, b.`email`, b.`service_address`, b.`plan_id`, b.`installation_date`, b.`service_status`, b.`notes`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `subscribers` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n) AS seq;

-- tax_register: add 8 rows (from 2 to 10)
INSERT INTO `tax_register` (`id`, `direction`, `doc_date`, `invoice_no`, `tin`, `party_name`, `vat_type`, `net_amount`, `vat_amount`, `withholding_tax`, `atc_code`, `description`, `status`, `created_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `tax_register`) + seq.n, b.`direction`, b.`doc_date`, b.`invoice_no`, b.`tin`, b.`party_name`, b.`vat_type`, b.`net_amount`, b.`vat_amount`, b.`withholding_tax`, b.`atc_code`, b.`description`, b.`status`, b.`created_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `tax_register` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- treasury_accounts: add 7 rows (from 3 to 10)
INSERT INTO `treasury_accounts` (`id`, `account_name`, `account_kind`, `bank_name`, `account_last4`, `coa_id`, `is_active`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `treasury_accounts`) + seq.n, CONCAT(COALESCE(b.`account_name`,''), '-DEMO-', seq.n), b.`account_kind`, b.`bank_name`, b.`account_last4`, b.`coa_id`, b.`is_active`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `treasury_accounts` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- treasury_payments: add 7 rows (from 3 to 10)
INSERT INTO `treasury_payments` (`id`, `payee`, `category`, `due_date`, `amount`, `voucher_ref`, `priority`, `status`, `notes`, `status_note`, `created_by`, `updated_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `treasury_payments`) + seq.n, b.`payee`, b.`category`, b.`due_date`, b.`amount`, b.`voucher_ref`, b.`priority`, b.`status`, b.`notes`, b.`status_note`, b.`created_by`, b.`updated_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `treasury_payments` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- treasury_petty_cash: add 7 rows (from 3 to 10)
INSERT INTO `treasury_petty_cash` (`id`, `transaction_date`, `transaction_type`, `custodian`, `amount`, `purpose`, `reference_no`, `created_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `treasury_petty_cash`) + seq.n, b.`transaction_date`, b.`transaction_type`, b.`custodian`, b.`amount`, b.`purpose`, b.`reference_no`, b.`created_by`, b.`created_at`
FROM (SELECT * FROM `treasury_petty_cash` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n) AS seq;

-- treasury_reconciliations: add 9 rows (from 1 to 10)
INSERT INTO `treasury_reconciliations` (`id`, `account_id`, `statement_date`, `statement_ref`, `statement_balance`, `book_balance`, `difference`, `status`, `notes`, `prepared_by`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `treasury_reconciliations`) + seq.n, b.`account_id`, b.`statement_date`, b.`statement_ref`, b.`statement_balance`, b.`book_balance`, b.`difference`, b.`status`, b.`notes`, b.`prepared_by`, b.`created_at`
FROM (SELECT * FROM `treasury_reconciliations` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- treasury_transfers: add 9 rows (from 1 to 10)
INSERT INTO `treasury_transfers` (`id`, `transfer_date`, `from_account_id`, `to_account_id`, `amount`, `reference_no`, `status`, `notes`, `status_note`, `created_by`, `updated_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `treasury_transfers`) + seq.n, b.`transfer_date`, b.`from_account_id`, b.`to_account_id`, b.`amount`, b.`reference_no`, b.`status`, b.`notes`, b.`status_note`, b.`created_by`, b.`updated_by`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `treasury_transfers` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n UNION ALL SELECT 9 AS n) AS seq;

-- users: add 8 rows (from 2 to 10)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `users`) + seq.n, b.`name`, CONCAT(COALESCE(b.`email`,''), '-DEMO-', seq.n), b.`password_hash`, b.`role`, b.`is_active`, b.`last_login`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `users` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- voucher_lines: add 4 rows (from 6 to 10)
INSERT INTO `voucher_lines` (`id`, `voucher_id`, `account_id`, `description`, `debit`, `credit`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `voucher_lines`) + seq.n, b.`voucher_id`, b.`account_id`, b.`description`, b.`debit`, b.`credit`
FROM (SELECT * FROM `voucher_lines` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n) AS seq;

-- vouchers: add 8 rows (from 2 to 10)
INSERT INTO `vouchers` (`id`, `voucher_no`, `voucher_type`, `transaction_date`, `payee`, `tin`, `reference_no`, `payment_method`, `vat_classification`, `gross_amount`, `vat_amount`, `withholding_tax`, `atc_code`, `description`, `status`, `created_by`, `approved_by`, `posted_at`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `vouchers`) + seq.n, CONCAT(COALESCE(b.`voucher_no`,''), '-DEMO-', seq.n), b.`voucher_type`, b.`transaction_date`, b.`payee`, b.`tin`, b.`reference_no`, b.`payment_method`, b.`vat_classification`, b.`gross_amount`, b.`vat_amount`, b.`withholding_tax`, b.`atc_code`, b.`description`, b.`status`, b.`created_by`, b.`approved_by`, b.`posted_at`, b.`created_at`, b.`updated_at`
FROM (SELECT * FROM `vouchers` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n UNION ALL SELECT 7 AS n UNION ALL SELECT 8 AS n) AS seq;

-- workflow_actions: add 6 rows (from 4 to 10)
INSERT INTO `workflow_actions` (`id`, `voucher_id`, `user_id`, `action`, `comment`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `workflow_actions`) + seq.n, b.`voucher_id`, b.`user_id`, b.`action`, b.`comment`, b.`created_at`
FROM (SELECT * FROM `workflow_actions` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

-- payroll_items: add 6 rows (from 4 to 10)
INSERT INTO `payroll_items` (`id`, `period_id`, `employee_id`, `days_worked`, `basic_pay`, `overtime_pay`, `allowances`, `bonus`, `other_earnings`, `sss_employee`, `philhealth_employee`, `pagibig_employee`, `withholding_tax`, `other_deductions`, `gross_pay`, `total_deductions`, `net_pay`, `remarks`, `created_at`)
SELECT (SELECT COALESCE(MAX(`id`),0) FROM `payroll_items`) + seq.n, (seq.n + 1), b.`employee_id`, b.`days_worked`, b.`basic_pay`, b.`overtime_pay`, b.`allowances`, b.`bonus`, b.`other_earnings`, b.`sss_employee`, b.`philhealth_employee`, b.`pagibig_employee`, b.`withholding_tax`, b.`other_deductions`, b.`gross_pay`, b.`total_deductions`, b.`net_pay`, b.`remarks`, b.`created_at`
FROM (SELECT * FROM `payroll_items` ORDER BY `id` LIMIT 1) AS b
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 AS n UNION ALL SELECT 3 AS n UNION ALL SELECT 4 AS n UNION ALL SELECT 5 AS n UNION ALL SELECT 6 AS n) AS seq;

COMMIT;
SET FOREIGN_KEY_CHECKS=1;
-- End: all 56 tables should now contain at least 10 records.