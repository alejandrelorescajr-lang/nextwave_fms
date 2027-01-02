-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 01, 2027 at 02:40 PM
-- Server version: 10.11.20-MariaDB
-- PHP Version: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nextwave_fms`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_settings`
--

CREATE TABLE `app_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `app_settings`
--

INSERT INTO `app_settings` (`setting_key`, `setting_value`, `updated_by`, `updated_at`) VALUES
('company_logo', 'assets/uploads/branding/company_logo_20261230_081310.png', 'admin', '2026-12-30 07:13:10'),
('company_logo_width', '160', 'admin', '2026-12-30 07:04:34'),
('company_name', 'NEXTWAVE TECH-CONN CORPORATION', 'admin', '2026-12-30 07:04:34');

-- --------------------------------------------------------

--
-- Table structure for table `arap_entries`
--

CREATE TABLE `arap_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entry_type` enum('AR','AP') NOT NULL,
  `party_name` varchar(190) NOT NULL,
  `reference_no` varchar(100) NOT NULL,
  `transaction_date` date NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `description` varchar(255) DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `status` enum('Open','Partially Paid','Overdue','Paid','Voided') NOT NULL DEFAULT 'Open',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `arap_payments`
--

CREATE TABLE `arap_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entry_id` bigint(20) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_method` varchar(40) NOT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `asset_depreciation`
--

CREATE TABLE `asset_depreciation` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `asset_id` bigint(20) UNSIGNED NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `depreciation_amount` decimal(15,2) NOT NULL,
  `accumulated_amount` decimal(15,2) NOT NULL,
  `net_book_value` decimal(15,2) NOT NULL,
  `status` enum('Posted','Reversed') NOT NULL DEFAULT 'Posted',
  `reference_no` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `module` varchar(60) NOT NULL,
  `record_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `details`, `ip_address`, `created_at`) VALUES
(48, 1, 'UPDATE', 'settings', NULL, '{\"keys\":[\"company_name\",\"trade_name\",\"tin\",\"registration_no\",\"rdo_code\",\"industry\",\"incorporation_date\",\"registered_address\",\"city\",\"province\",\"postal_code\",\"phone\",\"email\",\"website\",\"president_ceo\",\"treasurer\",\"chief_accountant\",\"fiscal_year_end\",\"current_period\",\"period_status\",\"currency\",\"framework\",\"books_mode\",\"balanced_entries\",\"backdated_vouchers\",\"default_voucher_date\",\"auto_journal\",\"vat_status\",\"vat_frequency\",\"withholding_agent\",\"output_vat\",\"ewt_atc\",\"ewt_rate\",\"alphalist_format\",\"tax_certificates\",\"date_format\",\"number_format\",\"landing_page\",\"page_size\",\"session_timeout\",\"password_policy\",\"audit_retention\",\"approval_workflow\",\"autosave\",\"export_format\",\"series_cash_collection_prefix\",\"series_cash_collection_next\",\"series_check_collection_prefix\",\"series_check_collection_next\",\"series_cash_disbursement_prefix\",\"series_cash_disbursement_next\",\"series_check_disbursement_prefix\",\"series_check_disbursement_next\",\"series_petty_cash_prefix\",\"series_petty_cash_next\",\"series_general_journal_prefix\",\"series_general_journal_next\",\"series_journal_entry_prefix\",\"series_journal_entry_next\"]}', '::1', '2026-12-27 07:57:52');

-- --------------------------------------------------------

--
-- Table structure for table `bank_accounts`
--

CREATE TABLE `bank_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `account_type` enum('Bank','E-Wallet','Cash') NOT NULL DEFAULT 'Bank',
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opening_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bank_reconciliations`
--

CREATE TABLE `bank_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `statement_date` date NOT NULL,
  `statement_balance` decimal(15,2) NOT NULL,
  `book_balance` decimal(15,2) NOT NULL,
  `difference` decimal(15,2) NOT NULL DEFAULT 0.00,
  `matched_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bank_transactions`
--

CREATE TABLE `bank_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_date` date NOT NULL,
  `direction` enum('IN','OUT') NOT NULL,
  `category` varchar(100) NOT NULL,
  `payee` varchar(190) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('Active','Voided') NOT NULL DEFAULT 'Active',
  `is_reconciled` tinyint(1) NOT NULL DEFAULT 0,
  `reconciled_at` datetime DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_code` varchar(30) NOT NULL,
  `branch_name` varchar(150) NOT NULL,
  `address` text DEFAULT NULL,
  `contact_person` varchar(150) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branch_remittances`
--

CREATE TABLE `branch_remittances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `operator_name` varchar(150) NOT NULL,
  `collection_date` date NOT NULL,
  `subscribers_billed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `amount_collected` decimal(15,2) NOT NULL DEFAULT 0.00,
  `amount_remitted` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_channel` varchar(30) NOT NULL,
  `remittance_reference` varchar(100) DEFAULT NULL,
  `status` enum('Pending','Reconciled','Disputed','Voided') NOT NULL DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_lines`
--

CREATE TABLE `budget_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `budget_id` bigint(20) UNSIGNED NOT NULL,
  `account_code` varchar(40) DEFAULT NULL,
  `category` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `annual_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `jan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `feb` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `apr` decimal(15,2) NOT NULL DEFAULT 0.00,
  `may` decimal(15,2) NOT NULL DEFAULT 0.00,
  `jun` decimal(15,2) NOT NULL DEFAULT 0.00,
  `jul` decimal(15,2) NOT NULL DEFAULT 0.00,
  `aug` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sep` decimal(15,2) NOT NULL DEFAULT 0.00,
  `oct` decimal(15,2) NOT NULL DEFAULT 0.00,
  `nov` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dec_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_movements`
--

CREATE TABLE `budget_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `budget_id` bigint(20) UNSIGNED NOT NULL,
  `line_id` bigint(20) UNSIGNED DEFAULT NULL,
  `movement_date` date NOT NULL,
  `movement_type` enum('Actual','Commitment','Release') NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('Open','Posted','Cancelled') NOT NULL DEFAULT 'Posted',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_plans`
--

CREATE TABLE `budget_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `budget_code` varchar(40) NOT NULL,
  `budget_name` varchar(190) NOT NULL,
  `fiscal_year` smallint(5) UNSIGNED NOT NULL,
  `period_type` enum('Annual','Quarterly','Monthly') NOT NULL DEFAULT 'Annual',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `cost_center` varchar(120) NOT NULL DEFAULT 'General & Administration',
  `status` enum('Draft','For Approval','Approved','Closed','Cancelled') NOT NULL DEFAULT 'Draft',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `capex_projects`
--

CREATE TABLE `capex_projects` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_code` varchar(40) NOT NULL,
  `project_name` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `approved_budget` decimal(15,2) NOT NULL DEFAULT 0.00,
  `committed_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `actual_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stage` enum('Planning','For Approval','Approved','Procurement','Implementation','Completed','On Hold','Cancelled') NOT NULL DEFAULT 'Planning',
  `owner` varchar(150) DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chart_of_accounts`
--

CREATE TABLE `chart_of_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_code` varchar(30) NOT NULL,
  `account_name` varchar(180) NOT NULL,
  `account_type` enum('Asset','Liability','Equity','Revenue','Expense') NOT NULL,
  `normal_balance` enum('Debit','Credit') NOT NULL,
  `cash_flow_category` enum('Cash','Operating','Investing','Financing','Unclassified') DEFAULT 'Unclassified',
  `statement_mapping` enum('Financial Position','Comprehensive Income','Cash Flows','Other') NOT NULL DEFAULT 'Financial Position',
  `description` text DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_header` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chart_of_accounts`
--

INSERT INTO `chart_of_accounts` (`id`, `account_code`, `account_name`, `account_type`, `normal_balance`, `cash_flow_category`, `statement_mapping`, `description`, `parent_id`, `is_header`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '1000', 'Cash on Hand', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Petty cash and undeposited cash', 29, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(2, '1010', 'Cash in Bank', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Demand deposits and bank balances', 29, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(3, '1100', 'Accounts Receivable', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Trade receivables from subscribers and customers', 30, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(4, '1200', 'Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'CPE, networking equipment and merchandise inventory', 31, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(5, '1500', 'Property and Equipment', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Network infrastructure, office equipment and other PPE at cost', 33, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(6, '2000', 'Accounts Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Trade payables to suppliers and contractors', 36, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(7, '2100', 'Taxes Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Taxes payable to government', 37, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(8, '3000', 'Share Capital', 'Equity', 'Credit', 'Financing', 'Financial Position', 'Issued and subscribed share capital', 41, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(9, '3100', 'Retained Earnings', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated profits and losses', 42, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(10, '4000', 'Internet Service Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Recurring internet access and subscription revenue', 43, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(11, '4100', 'Other Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Other operating revenue', 46, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(12, '5000', 'Cost of Services', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct costs of providing services', 24, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(13, '6000', 'Salaries and Benefits', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Salaries, wages and employee benefits', 51, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(14, '6100', 'Rent and Utilities', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Rent, electricity, water and utilities', 52, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(15, '6200', 'Repairs and Maintenance', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Repairs and maintenance', 48, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(16, '6300', 'Office and Administrative Expenses', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office and general administrative costs', 53, 0, 1, '2026-12-26 10:45:17', '2026-12-27 03:09:01'),
(17, '2200', 'Loans Payable', 'Liability', 'Credit', 'Financing', 'Financial Position', NULL, NULL, 0, 1, '2026-12-26 17:43:09', '2026-12-26 17:43:09'),
(18, '10000', 'CURRENT ASSETS', 'Asset', 'Debit', 'Unclassified', 'Financial Position', 'Current assets', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(19, '11000', 'NON-CURRENT ASSETS', 'Asset', 'Debit', 'Unclassified', 'Financial Position', 'Non-current assets', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(20, '20000', 'CURRENT LIABILITIES', 'Liability', 'Credit', 'Unclassified', 'Financial Position', 'Current liabilities', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(21, '21000', 'NON-CURRENT LIABILITIES', 'Liability', 'Credit', 'Unclassified', 'Financial Position', 'Non-current liabilities', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(22, '30000', 'EQUITY', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Equity accounts', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(23, '40000', 'REVENUE', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Revenue accounts', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(24, '50000', 'COST OF SERVICES', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct costs of providing services', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(25, '60000', 'OPERATING EXPENSES', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Operating expenses', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(26, '80000', 'INCOME TAX', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Income tax accounts', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(27, '70000', 'OTHER INCOME', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Other income accounts', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(28, '71000', 'OTHER EXPENSES', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Other non-operating expenses', NULL, 1, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(29, '10100', 'Cash and Cash Equivalents', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Cash and cash equivalents', 18, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(30, '10200', 'Receivables', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Trade and other receivables', 18, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(31, '10300', 'Inventories and Supplies', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Inventories and supplies', 18, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(32, '10400', 'Prepayments and Other Current Assets', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Prepayments and other current assets', 18, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(33, '11100', 'Property and Equipment', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Property and equipment at cost', 19, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(34, '11200', 'Accumulated Depreciation', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation and impairment', 19, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(35, '11300', 'Intangible Assets', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Intangible assets', 19, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(36, '20100', 'Trade and Other Payables', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Trade and other payables', 20, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(37, '20200', 'Taxes and Statutory Payables', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Taxes and statutory obligations', 20, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(38, '20300', 'Accrued Expenses and Customer Advances', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Accruals and contract liabilities', 20, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(39, '21100', 'Loans and Borrowings', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Long-term borrowings', 21, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(40, '21200', 'Lease Liabilities', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Lease liabilities', 21, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(41, '30100', 'Share Capital', 'Equity', 'Credit', 'Financing', 'Financial Position', 'Capital contributions', 22, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(42, '30200', 'Retained Earnings and Reserves', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Retained earnings and reserves', 22, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(43, '40100', 'Internet and Connectivity Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Internet access and connectivity services', 23, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(44, '40200', 'Installation and Technical Services Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Installation and technical services', 23, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(45, '40300', 'Equipment and Product Sales', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Sales of equipment and products', 23, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(46, '40400', 'Other Operating Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Other operating revenue', 23, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(47, '50100', 'Network and Bandwidth Costs', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct network and bandwidth costs', 24, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(48, '50200', 'Network Operations and Maintenance', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct network operations costs', 24, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(49, '50300', 'Installation Materials and Direct Labor', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct installation costs', 24, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(50, '50400', 'Cost of Goods Sold', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Cost of equipment and products sold', 24, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(51, '60100', 'Personnel Expenses', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Personnel expenses', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(52, '60200', 'Occupancy and Utilities', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office occupancy and utilities', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(53, '60300', 'Administrative Expenses', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Administrative expenses', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(54, '60400', 'Selling and Marketing Expenses', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Sales and marketing expenses', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(55, '60500', 'Transportation and Representation', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Transportation and representation', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(56, '60600', 'Depreciation and Amortization', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Depreciation and amortization', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(57, '60700', 'Finance Costs', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Interest and financing charges', 25, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(58, '70100', 'Other Income', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Non-core income', 27, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(59, '80100', 'Income Tax Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Current and deferred income tax', 26, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(60, '70200', 'Other Expenses', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Non-core expenses', 28, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(77, '1001', 'Petty Cash Fund', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Imprest petty cash fund', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(78, '1002', 'Undeposited Collections', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Cash and checks awaiting bank deposit', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(79, '1011', 'Security Bank - Operating Account', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Operating bank account', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(80, '1012', 'Asia United Bank - Operating Account', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Operating bank account', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(81, '1013', 'Other Bank Accounts', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Other company bank accounts', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(82, '1014', 'E-Wallet Balances', 'Asset', 'Debit', 'Cash', 'Financial Position', 'Business e-wallet balances', 29, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(83, '1101', 'Trade Accounts Receivable - Subscribers', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Uncollected subscriber billings', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(84, '1102', 'Accounts Receivable - Area Operators', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Amounts collectible from area operators', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(85, '1103', 'Accounts Receivable - Installation Customers', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Uncollected installation and repair billings', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(86, '1104', 'Allowance for Expected Credit Losses', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Allowance against receivables', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(87, '1105', 'Other Receivables', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Other collectible amounts', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(88, '1106', 'Advances to Employees', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Employee cash advances', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(89, '1107', 'Advances to Suppliers', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Supplier advances', 30, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(90, '1201', 'Networking Equipment Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Routers, switches, OLTs and network equipment held for sale', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(91, '1202', 'CPE and ONU Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Customer premises equipment held for deployment or sale', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(92, '1203', 'Cables, Fiber and Accessories Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Fiber cables, connectors and accessories', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(93, '1204', 'Computer Parts and Accessories Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Computer parts and accessories held for sale', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(94, '1205', 'Solar and CCTV Equipment Inventory', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Solar and CCTV goods held for sale', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(95, '1206', 'Inventory - Goods in Transit', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Goods purchased but not yet received', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(96, '1207', 'Inventory Write-down Allowance', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Allowance for obsolete or damaged inventory', 31, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(97, '1301', 'Prepaid Rent', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Rent paid in advance', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(98, '1302', 'Prepaid Insurance', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Insurance paid in advance', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(99, '1303', 'Prepaid Licenses and Permits', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Licenses, permits and subscriptions paid in advance', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(100, '1304', 'Input VAT', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Creditable input value-added tax', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(101, '1305', 'Creditable Withholding Tax', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Creditable withholding taxes', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(102, '1306', 'Advances and Deposits', 'Asset', 'Debit', 'Operating', 'Financial Position', 'Utility, lease and other refundable deposits', 32, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(103, '1501', 'Land', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Land owned by the company', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(104, '1502', 'Buildings and Improvements', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Buildings and leasehold improvements', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(105, '1503', 'Fiber Optic Network Infrastructure', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Fiber routes, poles attachments and network infrastructure', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(106, '1504', 'Network Equipment', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Routers, switches, OLTs, servers and related equipment', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(107, '1505', 'Computer and Office Equipment', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Computers, printers and office equipment', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(108, '1506', 'Furniture and Fixtures', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Office furniture and fixtures', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(109, '1507', 'Motor Vehicles', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Company vehicles', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(110, '1508', 'Tools and Installation Equipment', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Tools, testers and installation equipment', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(111, '1509', 'Solar and Power Systems', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Solar panels, inverters and battery systems', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(112, '1510', 'CCTV and Security Systems', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Capitalized CCTV and security systems', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(113, '1511', 'Construction in Progress', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Uncompleted capital projects', 33, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(114, '1591', 'Accumulated Depreciation - Buildings', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation - buildings', 34, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(115, '1592', 'Accumulated Depreciation - Network Infrastructure', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation - network infrastructure', 34, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(116, '1593', 'Accumulated Depreciation - Network Equipment', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation - network equipment', 34, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(117, '1594', 'Accumulated Depreciation - Computer Equipment', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation - computer equipment', 34, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(118, '1595', 'Accumulated Depreciation - Vehicles and Tools', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated depreciation - vehicles and tools', 34, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(119, '1601', 'Software and Systems', 'Asset', 'Debit', 'Investing', 'Financial Position', 'Capitalized software and systems', 35, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(120, '1602', 'Accumulated Amortization - Software', 'Asset', 'Credit', 'Unclassified', 'Financial Position', 'Accumulated amortization of software', 35, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(121, '2001', 'Trade Accounts Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Amounts due to suppliers', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(122, '2002', 'Accounts Payable - Contractors', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Amounts due to installation contractors', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(123, '2003', 'Accrued Expenses Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Accrued operating expenses', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(124, '2004', 'Internet Bandwidth Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Amounts due to bandwidth and leased-line providers', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(125, '2005', 'Utilities Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Utilities payable', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(126, '2006', 'Customer Refunds Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Approved customer refunds payable', 36, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(127, '2101', 'Output VAT', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Output value-added tax payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(128, '2102', 'Withholding Tax Payable - Compensation', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Withholding tax on compensation payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(129, '2103', 'Withholding Tax Payable - Expanded', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Expanded withholding tax payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(130, '2104', 'Income Tax Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Corporate income tax payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(131, '2105', 'Percentage Tax Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Percentage tax payable, if applicable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(132, '2106', 'SSS Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'SSS contributions payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(133, '2107', 'PhilHealth Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'PhilHealth contributions payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(134, '2108', 'Pag-IBIG Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Pag-IBIG contributions payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(135, '2109', 'Other Government Contributions Payable', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Other statutory deductions payable', 37, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(136, '2201', 'Unearned Subscription Revenue', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Collections for internet services not yet earned', 38, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(137, '2202', 'Customer Deposits', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Refundable customer deposits', 38, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(138, '2203', 'Accrued Salaries and Benefits', 'Liability', 'Credit', 'Operating', 'Financial Position', 'Accrued payroll and employee benefits', 38, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(139, '2301', 'Bank Loan Payable - Current Portion', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Current portion of bank loans', 39, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(140, '2302', 'Other Loans Payable - Current Portion', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Current portion of other borrowings', 39, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(141, '2401', 'Bank Loans Payable - Long Term', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Long-term bank borrowings', 39, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(142, '2402', 'Government and Agency Loans Payable', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Long-term government or agency loans', 39, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(143, '2403', 'Other Loans Payable - Long Term', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Other long-term borrowings', 39, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(144, '2501', 'Lease Liability - Current', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Current lease obligations', 40, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(145, '2502', 'Lease Liability - Non-current', 'Liability', 'Credit', 'Financing', 'Financial Position', 'Non-current lease obligations', 40, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(146, '3001', 'Common Shares - Subscribed', 'Equity', 'Credit', 'Financing', 'Financial Position', 'Subscribed common share capital', 41, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(147, '3002', 'Common Shares - Paid-up', 'Equity', 'Credit', 'Financing', 'Financial Position', 'Paid-up common share capital', 41, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(148, '3003', 'Subscription Receivable', 'Equity', 'Debit', 'Financing', 'Financial Position', 'Unpaid subscriptions presented as deduction from equity, subject to applicable reporting treatment', 41, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(149, '3101', 'Additional Paid-in Capital', 'Equity', 'Credit', 'Financing', 'Financial Position', 'Additional paid-in capital', 41, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(150, '3201', 'Retained Earnings - Unappropriated', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Unappropriated retained earnings', 42, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(151, '3202', 'Retained Earnings - Appropriated', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Appropriated retained earnings', 42, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(152, '3203', 'Current Year Profit or Loss', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Current year result closing account', 42, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(153, '3301', 'Other Comprehensive Income Reserve', 'Equity', 'Credit', 'Unclassified', 'Financial Position', 'Other comprehensive income reserve', 42, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(154, '4001', 'Monthly Internet Subscription Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Recurring monthly internet subscription charges', 43, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(155, '4002', 'Installation and Activation Fees', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Subscriber installation and activation fees', 44, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(156, '4003', 'Area Operator Revenue Share', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Revenue from area operator arrangements, as contractually earned', 43, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(157, '4004', 'Leased Line and Dedicated Internet Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Dedicated internet and leased-line services', 43, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(158, '4005', 'Network Maintenance Service Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Network maintenance services', 44, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(159, '4006', 'CCTV Installation and Repair Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'CCTV installation and repair services', 44, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(160, '4007', 'IT and Computer Repair Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'IT support and computer repair services', 44, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(161, '4008', 'Solar Installation Service Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Solar installation and related services', 44, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(162, '4009', 'Router, ONU and Network Equipment Sales', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Sales of networking equipment', 45, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(163, '4010', 'Computer Parts and Accessories Sales', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Sales of computer parts and accessories', 45, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(164, '4011', 'CCTV and Solar Product Sales', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Sales of CCTV and solar products', 45, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(165, '4012', 'Other Service Income', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Other service income', 46, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(166, '4013', 'Late Payment Charges and Reconnection Fees', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Late fees and reconnection charges', 46, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(167, '4014', 'Other Operating Revenue', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Other operating revenue', 46, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(168, '5001', 'Internet Bandwidth and Leased Line Costs', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Upstream bandwidth and leased-line charges', 47, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(169, '5002', 'Pole Rental and Right-of-Way Costs', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Pole attachment, rental and right-of-way fees', 47, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(170, '5003', 'Network Transit and Peering Costs', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Network transit and peering costs', 47, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(171, '5101', 'Network Repairs and Maintenance', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Repairs and maintenance of network assets', 48, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(172, '5102', 'Fiber, Connectors and Installation Materials Used', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct materials consumed in installations', 49, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(173, '5103', 'Installation Contractors and Technical Labor', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Direct installation labor and contractor costs', 49, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(174, '5104', 'Customer Premises Equipment Cost', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Cost of CPE issued or sold', 50, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(175, '5105', 'Networking Equipment Cost of Sales', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Cost of networking equipment sold', 50, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(176, '5106', 'Computer Parts Cost of Sales', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Cost of computer parts sold', 50, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(177, '5107', 'CCTV and Solar Equipment Cost of Sales', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Cost of CCTV and solar products sold', 50, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(178, '6001', 'Salaries and Wages', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employee salaries and wages', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(179, '6002', '13th Month Pay', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', '13th month pay expense', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(180, '6003', 'Employer SSS Contributions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employer SSS contributions', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(181, '6004', 'Employer PhilHealth Contributions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employer PhilHealth contributions', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(182, '6005', 'Employer Pag-IBIG Contributions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employer Pag-IBIG contributions', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(183, '6006', 'Allowances and Employee Benefits', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employee allowances and benefits', 51, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(184, '6101', 'Office Rent', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office and facility rent', 52, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(185, '6102', 'Electricity Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Electricity expense', 52, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(186, '6103', 'Water Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Water expense', 52, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(187, '6104', 'Internet and Telephone Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office internet and telephone expense', 52, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(188, '6105', 'Office Repairs and Maintenance', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office repairs and maintenance', 52, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(189, '6201', 'Office Supplies and Printing', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Office supplies, printing and stationery', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(190, '6202', 'Software, Cloud and Hosting Subscriptions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Software licenses, cloud and hosting subscriptions', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(191, '6203', 'Professional and Consultancy Fees', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Accounting, legal and consultancy fees', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(192, '6204', 'Permits, Licenses and Regulatory Fees', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Business permits and regulatory fees', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(193, '6205', 'Bank Charges', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Bank and payment processing charges', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(194, '6206', 'Insurance Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Business insurance expense', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(195, '6207', 'Training and Seminars', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Employee training and seminars', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(196, '6208', 'Taxes and Licenses - Non-income Tax', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Non-income taxes and licenses', 53, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(197, '6301', 'Advertising and Promotions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Advertising and promotional expenses', 54, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(198, '6302', 'Sales Commissions', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Sales commissions', 54, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(199, '6401', 'Transportation and Fuel', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Transportation, fuel and toll expenses', 55, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(200, '6402', 'Meals and Representation', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Business meals and representation', 55, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(201, '6501', 'Depreciation Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Depreciation of property and equipment', 56, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(202, '6502', 'Amortization Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Amortization of intangible assets', 56, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(203, '6601', 'Interest Expense - Bank Loans', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Interest on bank loans', 57, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(204, '6602', 'Interest Expense - Other Loans', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Interest on other borrowings', 57, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(205, '6603', 'Loan Processing and Financing Charges', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Loan fees and financing charges', 57, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(206, '7001', 'Interest Income', 'Revenue', 'Credit', 'Operating', 'Comprehensive Income', 'Interest earned on deposits and investments', 58, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(207, '7002', 'Gain on Disposal of Property and Equipment', 'Revenue', 'Credit', 'Investing', 'Comprehensive Income', 'Gain on disposal of property and equipment', 58, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(208, '7101', 'Loss on Disposal of Property and Equipment', 'Expense', 'Debit', 'Investing', 'Comprehensive Income', 'Loss on disposal of property and equipment', 60, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(209, '7102', 'Penalties and Fines', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Penalties and fines', 60, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(210, '7103', 'Bad Debt Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Expected credit losses and bad debts', 60, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(211, '8001', 'Current Income Tax Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Current income tax expense', 59, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01'),
(212, '8002', 'Deferred Income Tax Expense', 'Expense', 'Debit', 'Operating', 'Comprehensive Income', 'Deferred income tax expense', 59, 0, 1, '2026-12-27 03:09:01', '2026-12-27 03:09:01');

-- --------------------------------------------------------

--
-- Table structure for table `checks_register`
--

CREATE TABLE `checks_register` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `check_no` varchar(60) NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `account_last4` varchar(4) DEFAULT NULL,
  `check_date` date NOT NULL,
  `payee` varchar(190) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `direction` enum('Received','Issued') NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'Received - On Hand',
  `reference_no` varchar(100) DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  `drawer` varchar(190) DEFAULT NULL,
  `deposit_account` varchar(150) DEFAULT NULL,
  `received_by` varchar(150) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `prepared_by` varchar(150) DEFAULT NULL,
  `approved_by_name` varchar(150) DEFAULT NULL,
  `released_to` varchar(190) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status_note` varchar(500) DEFAULT NULL,
  `status_updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status_updated_at` datetime DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_settings`
--

CREATE TABLE `company_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_settings`
--

INSERT INTO `company_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(122, 'company_name', 'NEXTWAVE TECH-CONN CORPORATION', '2026-12-27 07:57:52'),
(123, 'trade_name', 'NEXTWAVE', '2026-12-27 07:57:52'),
(124, 'tin', '', '2026-12-27 07:57:52'),
(125, 'registration_no', '', '2026-12-27 07:57:52'),
(126, 'rdo_code', '', '2026-12-27 07:57:52'),
(127, 'industry', 'Information Technology', '2026-12-27 07:57:52'),
(128, 'incorporation_date', '', '2026-12-27 07:57:52'),
(129, 'registered_address', '', '2026-12-27 07:57:52'),
(130, 'city', '', '2026-12-27 07:57:52'),
(131, 'province', '', '2026-12-27 07:57:52'),
(132, 'postal_code', '', '2026-12-27 07:57:52'),
(133, 'phone', '', '2026-12-27 07:57:52'),
(134, 'email', '', '2026-12-27 07:57:52'),
(135, 'website', '', '2026-12-27 07:57:52'),
(136, 'president_ceo', '', '2026-12-27 07:57:52'),
(137, 'treasurer', '', '2026-12-27 07:57:52'),
(138, 'chief_accountant', '', '2026-12-27 07:57:52'),
(139, 'fiscal_year_end', '12', '2026-12-27 07:57:52'),
(140, 'current_period', 'December 2026', '2026-12-27 07:57:52'),
(141, 'period_status', 'Open', '2026-12-27 07:57:52'),
(142, 'currency', 'PHP', '2026-12-27 07:57:52'),
(143, 'framework', 'PFRS for SMEs', '2026-12-27 07:57:52'),
(144, 'books_mode', 'Computerized', '2026-12-27 07:57:52'),
(145, 'balanced_entries', 'Yes — block unbalanced posts', '2026-12-27 07:57:52'),
(146, 'backdated_vouchers', 'Within open period only', '2026-12-27 07:57:52'),
(147, 'default_voucher_date', 'System date', '2026-12-27 07:57:52'),
(148, 'auto_journal', 'On accountant approval', '2026-12-27 07:57:52'),
(149, 'vat_status', 'VAT-registered (12%)', '2026-12-27 07:57:52'),
(150, 'vat_frequency', 'Quarterly (2550Q)', '2026-12-27 07:57:52'),
(151, 'withholding_agent', 'Yes — EWT / CWT applicable', '2026-12-27 07:57:52'),
(152, 'output_vat', '12%', '2026-12-27 07:57:52'),
(153, 'ewt_atc', '', '2026-12-27 07:57:52'),
(154, 'ewt_rate', '5', '2026-12-27 07:57:52'),
(155, 'alphalist_format', 'BIR dat / CSV export', '2026-12-27 07:57:52'),
(156, 'tax_certificates', 'Generate from system', '2026-12-27 07:57:52'),
(157, 'date_format', 'YYYY-MM-DD', '2026-12-27 07:57:52'),
(158, 'number_format', '1,234,567.89 (US/PH)', '2026-12-27 07:57:52'),
(159, 'landing_page', 'Dashboard', '2026-12-27 07:57:52'),
(160, 'page_size', '25', '2026-12-27 07:57:52'),
(161, 'session_timeout', '30', '2026-12-27 07:57:52'),
(162, 'password_policy', 'Strong (8+ chars, mixed)', '2026-12-27 07:57:52'),
(163, 'audit_retention', '7 years', '2026-12-27 07:57:52'),
(164, 'approval_workflow', 'Yes — encoder → approver → accountant', '2026-12-27 07:57:52'),
(165, 'autosave', 'Enabled', '2026-12-27 07:57:52'),
(166, 'export_format', 'Excel (.xlsx)', '2026-12-27 07:57:52'),
(167, 'series_cash_collection_prefix', 'CRV', '2026-12-27 07:57:52'),
(168, 'series_cash_collection_next', '9', '2026-12-27 07:57:52'),
(169, 'series_check_collection_prefix', 'CCV', '2026-12-27 07:57:52'),
(170, 'series_check_collection_next', '1', '2026-12-27 07:57:52'),
(171, 'series_cash_disbursement_prefix', 'CDV', '2026-12-27 07:57:52'),
(172, 'series_cash_disbursement_next', '2', '2026-12-27 07:57:52'),
(173, 'series_check_disbursement_prefix', 'CKDV', '2026-12-27 07:57:52'),
(174, 'series_check_disbursement_next', '4', '2026-12-27 07:57:52'),
(175, 'series_petty_cash_prefix', 'PCDV', '2026-12-27 07:57:52'),
(176, 'series_petty_cash_next', '13', '2026-12-27 07:57:52'),
(177, 'series_general_journal_prefix', 'GJV', '2026-12-27 07:57:52'),
(178, 'series_general_journal_next', '6', '2026-12-27 07:57:52'),
(179, 'series_journal_entry_prefix', 'JE', '2026-12-27 07:57:52'),
(180, 'series_journal_entry_next', '4', '2026-12-27 07:57:52');

-- --------------------------------------------------------

--
-- Table structure for table `compliance_obligations`
--

CREATE TABLE `compliance_obligations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `obligation_title` varchar(190) NOT NULL,
  `agency` varchar(120) DEFAULT NULL,
  `responsible_person` varchar(150) DEFAULT NULL,
  `due_date` date NOT NULL,
  `status` enum('Scheduled','In Progress','Filed','Completed','Overdue','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `counterparties`
--

CREATE TABLE `counterparties` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `party_type` enum('Customer','Supplier','Employee','Area Operator','Other') NOT NULL,
  `party_name` varchar(190) NOT NULL,
  `tin` varchar(30) DEFAULT NULL,
  `contact_no` varchar(50) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_no` varchar(40) NOT NULL,
  `title` varchar(190) NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT 'Other',
  `reference_no` varchar(120) DEFAULT NULL,
  `document_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `owner_department` varchar(120) DEFAULT NULL,
  `retention_period` varchar(100) DEFAULT NULL,
  `status` enum('Active','For Review','Pending','Verified','Expired','Archived') NOT NULL DEFAULT 'For Review',
  `notes` text DEFAULT NULL,
  `stored_name` varchar(255) DEFAULT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financing_loans`
--

CREATE TABLE `financing_loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `loan_no` varchar(50) NOT NULL,
  `lender` varchar(190) NOT NULL,
  `facility_name` varchar(190) NOT NULL,
  `loan_type` varchar(60) NOT NULL DEFAULT 'Term Loan',
  `agreement_ref` varchar(100) DEFAULT NULL,
  `principal` decimal(15,2) NOT NULL,
  `annual_rate` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `term_months` int(10) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `first_due_date` date NOT NULL,
  `maturity_date` date DEFAULT NULL,
  `installment_amount` decimal(15,2) DEFAULT NULL,
  `status` enum('Draft','Active','Fully Paid','On Hold','Cancelled') NOT NULL DEFAULT 'Active',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financing_payments`
--

CREATE TABLE `financing_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `loan_id` bigint(20) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Bank Transfer',
  `principal_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `charges_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fixed_assets`
--

CREATE TABLE `fixed_assets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `asset_code` varchar(40) NOT NULL,
  `asset_name` varchar(190) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `serial_no` varchar(100) DEFAULT NULL,
  `acquisition_date` date NOT NULL,
  `available_date` date DEFAULT NULL,
  `acquisition_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `residual_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `useful_life_months` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `depreciation_method` enum('Straight Line','None') NOT NULL DEFAULT 'Straight Line',
  `location` varchar(150) DEFAULT NULL,
  `custodian` varchar(150) DEFAULT NULL,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `asset_account_code` varchar(30) DEFAULT NULL,
  `accumulated_depreciation_account_code` varchar(30) DEFAULT NULL,
  `depreciation_expense_account_code` varchar(30) DEFAULT NULL,
  `status` enum('Draft','In Service','Under Maintenance','Disposed','Retired') NOT NULL DEFAULT 'Draft',
  `disposal_date` date DEFAULT NULL,
  `disposal_amount` decimal(15,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipts`
--

CREATE TABLE `goods_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `receipt_no` varchar(40) NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `receipt_date` date NOT NULL,
  `received_by` bigint(20) UNSIGNED NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipt_lines`
--

CREATE TABLE `goods_receipt_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goods_receipt_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_line_id` bigint(20) UNSIGNED NOT NULL,
  `quantity_received` decimal(15,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_items`
--

CREATE TABLE `inventory_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sku` varchar(60) NOT NULL,
  `item_name` varchar(190) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `unit` varchar(30) DEFAULT 'pcs',
  `quantity` decimal(15,3) DEFAULT 0.000,
  `reorder_level` decimal(15,3) DEFAULT 0.000,
  `unit_cost` decimal(15,2) DEFAULT 0.00,
  `warehouse` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_item_balances`
--

CREATE TABLE `inventory_item_balances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `item_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT 0.000,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_movements`
--

CREATE TABLE `inventory_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `item_id` bigint(20) UNSIGNED NOT NULL,
  `movement_type` enum('IN','OUT','ADJUSTMENT','TRANSFER') NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `movement_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_warehouse_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_warehouses`
--

CREATE TABLE `inventory_warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(190) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_warehouses`
--

INSERT INTO `inventory_warehouses` (`id`, `name`, `location`, `is_active`, `created_at`) VALUES
(1, 'Main Warehouse', 'Main Office', 1, '2026-12-27 04:28:38'),
(2, 'NOC Store', 'Network Operations Center', 1, '2026-12-27 04:28:38'),
(3, 'Field Team Stock', 'Field Operations', 1, '2026-12-27 04:28:38'),
(4, 'Area Operator Custody', 'Area Operations', 1, '2026-12-27 04:28:38');

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `journal_no` varchar(50) NOT NULL,
  `journal_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Draft','Posted','Reversed') DEFAULT 'Draft',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `journal_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `line_description` varchar(255) DEFAULT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `ip_address` varchar(64) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `reason` varchar(120) DEFAULT NULL,
  `attempted_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `user_agent`, `success`, `reason`, `attempted_at`) VALUES
(1, 'admin@nextwavetechconn.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 1, 'ok', '2026-12-30 07:23:21'),
(2, 'admin@nextwavetechconn.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 1, 'ok', '2026-12-30 09:53:12'),
(3, 'admin@nextwavetechconn.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 1, 'ok', '2027-01-01 13:38:46');

-- --------------------------------------------------------

--
-- Table structure for table `module_records`
--

CREATE TABLE `module_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module` varchar(60) NOT NULL,
  `record_date` date DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(50) NOT NULL DEFAULT 'Open',
  `notes` text DEFAULT NULL,
  `data_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_json`)),
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_employees`
--

CREATE TABLE `payroll_employees` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_no` varchar(40) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `position_title` varchar(120) DEFAULT NULL,
  `department` varchar(120) DEFAULT NULL,
  `employment_type` varchar(40) NOT NULL DEFAULT 'Regular',
  `date_hired` date DEFAULT NULL,
  `basic_monthly` decimal(15,2) NOT NULL DEFAULT 0.00,
  `daily_rate` decimal(15,2) NOT NULL DEFAULT 0.00,
  `bank_name` varchar(120) DEFAULT NULL,
  `bank_account` varchar(80) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_items`
--

CREATE TABLE `payroll_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `period_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `days_worked` decimal(7,2) NOT NULL DEFAULT 0.00,
  `basic_pay` decimal(15,2) NOT NULL DEFAULT 0.00,
  `overtime_pay` decimal(15,2) NOT NULL DEFAULT 0.00,
  `allowances` decimal(15,2) NOT NULL DEFAULT 0.00,
  `bonus` decimal(15,2) NOT NULL DEFAULT 0.00,
  `other_earnings` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sss_employee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `philhealth_employee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `pagibig_employee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `withholding_tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `other_deductions` decimal(15,2) NOT NULL DEFAULT 0.00,
  `gross_pay` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(15,2) NOT NULL DEFAULT 0.00,
  `net_pay` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_periods`
--

CREATE TABLE `payroll_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `period_no` varchar(60) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `pay_date` date NOT NULL,
  `frequency` varchar(30) NOT NULL DEFAULT 'Monthly',
  `status` enum('Draft','For Approval','Approved','Paid','Cancelled') NOT NULL DEFAULT 'Draft',
  `total_gross` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_net` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_by` bigint(20) UNSIGNED DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `procurement_invoices`
--

CREATE TABLE `procurement_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(100) NOT NULL,
  `invoice_date` date NOT NULL,
  `invoice_amount` decimal(15,2) NOT NULL,
  `status` enum('Recorded','Matched','Vouchered','Paid','Disputed','Cancelled') NOT NULL DEFAULT 'Recorded',
  `recorded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `procurement_requests`
--

CREATE TABLE `procurement_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_no` varchar(40) NOT NULL,
  `request_date` date NOT NULL,
  `department` varchar(120) NOT NULL,
  `requested_by` varchar(150) NOT NULL,
  `required_date` date NOT NULL,
  `justification` text DEFAULT NULL,
  `estimated_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('Submitted','Approved','Rejected','Ordered','Cancelled') NOT NULL DEFAULT 'Submitted',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `procurement_request_lines`
--

CREATE TABLE `procurement_request_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'pcs',
  `estimated_unit_cost` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_costs`
--

CREATE TABLE `project_costs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `cost_date` date NOT NULL,
  `cost_type` enum('Materials','Labor','Contractor','Permits','Equipment','Other') NOT NULL DEFAULT 'Materials',
  `reference_no` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('Draft','Posted','Cancelled') NOT NULL DEFAULT 'Posted',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `po_no` varchar(40) NOT NULL,
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `po_date` date NOT NULL,
  `expected_date` date NOT NULL,
  `payment_terms` varchar(120) DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('Issued','Partially Received','Received','Cancelled') NOT NULL DEFAULT 'Issued',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_lines`
--

CREATE TABLE `purchase_order_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'pcs',
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `received_quantity` decimal(15,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

CREATE TABLE `subscribers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscriber_code` varchar(50) NOT NULL,
  `full_name` varchar(190) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `service_address` text NOT NULL,
  `plan_id` bigint(20) UNSIGNED NOT NULL,
  `installation_date` date DEFAULT NULL,
  `service_status` enum('Active','Suspended','Disconnected','Pending Installation') NOT NULL DEFAULT 'Active',
  `notes` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriber_invoices`
--

CREATE TABLE `subscriber_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscriber_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(80) NOT NULL,
  `billing_period` char(7) NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `amount_paid` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('Unpaid','Partially Paid','Paid','Voided') NOT NULL DEFAULT 'Unpaid',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriber_payments`
--

CREATE TABLE `subscriber_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` enum('Cash','GCash','Bank Transfer','Check','Authorized Collection Partner','Other') NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `deposit_account` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriber_plans`
--

CREATE TABLE `subscriber_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plan_name` varchar(120) NOT NULL,
  `speed_label` varchar(80) NOT NULL,
  `monthly_fee` decimal(14,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriber_plans`
--

INSERT INTO `subscriber_plans` (`id`, `plan_name`, `speed_label`, `monthly_fee`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Residential', '35 Mbps', 799.00, 'Residential internet plan', 1, '2026-12-27 03:47:34', NULL),
(2, 'Residential', '60 Mbps', 999.00, 'Residential internet plan', 1, '2026-12-27 03:47:34', NULL),
(3, 'Residential', '90 Mbps', 1099.00, 'Residential internet plan', 1, '2026-12-27 03:47:34', NULL),
(4, 'WFH', '100 Mbps', 1199.00, 'Work-from-home plan', 1, '2026-12-27 03:47:34', NULL),
(5, 'WFH', '200 Mbps', 1399.00, 'Work-from-home plan', 1, '2026-12-27 03:47:34', NULL),
(6, 'SME', '300 Mbps', 1699.00, 'Small business plan', 1, '2026-12-27 03:47:34', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tax_register`
--

CREATE TABLE `tax_register` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `direction` enum('Sales','Purchase') NOT NULL,
  `doc_date` date NOT NULL,
  `invoice_no` varchar(60) NOT NULL,
  `tin` varchar(30) DEFAULT NULL,
  `party_name` varchar(190) NOT NULL,
  `vat_type` enum('VATable','Zero-rated','Exempt','Non-VAT') NOT NULL DEFAULT 'VATable',
  `net_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `withholding_tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `atc_code` varchar(40) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` enum('Open','Posted','Cancelled') NOT NULL DEFAULT 'Posted',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `treasury_accounts`
--

CREATE TABLE `treasury_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_kind` enum('Bank','Cash','E-wallet') NOT NULL DEFAULT 'Bank',
  `bank_name` varchar(150) DEFAULT NULL,
  `account_last4` char(4) DEFAULT NULL,
  `coa_id` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `treasury_payments`
--

CREATE TABLE `treasury_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `payee` varchar(190) NOT NULL,
  `category` varchar(60) NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `voucher_ref` varchar(100) DEFAULT NULL,
  `priority` enum('Normal','High','Critical') NOT NULL DEFAULT 'Normal',
  `status` enum('Scheduled','Approved','Paid','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `status_note` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `treasury_petty_cash`
--

CREATE TABLE `treasury_petty_cash` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_date` date NOT NULL,
  `transaction_type` enum('Cash Advance','Expense Liquidation','Cash Return','Replenishment','Direct Expense') NOT NULL,
  `custodian` varchar(150) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `treasury_reconciliations`
--

CREATE TABLE `treasury_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `statement_date` date NOT NULL,
  `statement_ref` varchar(100) NOT NULL,
  `statement_balance` decimal(15,2) NOT NULL,
  `book_balance` decimal(15,2) NOT NULL,
  `difference` decimal(15,2) NOT NULL,
  `status` enum('Draft','Reviewed','Reconciled') NOT NULL DEFAULT 'Draft',
  `notes` text DEFAULT NULL,
  `prepared_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `treasury_transfers`
--

CREATE TABLE `treasury_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transfer_date` date NOT NULL,
  `from_account_id` bigint(20) UNSIGNED NOT NULL,
  `to_account_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference_no` varchar(100) NOT NULL,
  `status` enum('In Transit','Completed','Cancelled') NOT NULL DEFAULT 'In Transit',
  `notes` text DEFAULT NULL,
  `status_note` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Administrator','Finance Manager','Accountant','Treasury Officer','Encoder','Auditor','Viewer') NOT NULL DEFAULT 'Encoder',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@nextwavetechconn.com', '$2y$12$WxOko9eyn8440z3Yx5yVhOKlzN.k3k7Q2e4/657dbF2PEdaz.QpUi', 'Administrator', 1, '2027-01-01 21:38:46', '2026-12-26 10:45:17', '2027-01-01 13:38:46'),
(2, 'Alejandre A. Loresca Jr.', 'alejandre.lorescajr@nextwavetechconn.com', '$2y$12$WxOko9eyn8440z3Yx5yVhOKlzN.k3k7Q2e4/657dbF2PEdaz.QpUi', 'Accountant', 1, NULL, '2026-12-26 17:21:35', '2026-12-30 09:30:59');

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `voucher_type` varchar(60) NOT NULL,
  `transaction_date` date NOT NULL,
  `payee` varchar(190) NOT NULL,
  `tin` varchar(30) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `payment_method` varchar(40) DEFAULT NULL,
  `vat_classification` varchar(50) DEFAULT NULL,
  `gross_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `withholding_tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `atc_code` varchar(40) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Draft','Submitted','For review','Approved','Posted','Rejected','Voided') NOT NULL DEFAULT 'Submitted',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `voucher_lines`
--

CREATE TABLE `voucher_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `voucher_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workflow_actions`
--

CREATE TABLE `workflow_actions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `voucher_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_settings`
--
ALTER TABLE `app_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `arap_entries`
--
ALTER TABLE `arap_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_arap_type_reference` (`entry_type`,`reference_no`),
  ADD KEY `idx_arap_type_status` (`entry_type`,`status`),
  ADD KEY `idx_arap_due_date` (`due_date`),
  ADD KEY `idx_arap_party` (`party_name`);

--
-- Indexes for table `arap_payments`
--
ALTER TABLE `arap_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_arap_payment_entry` (`entry_id`),
  ADD KEY `idx_arap_payment_date` (`payment_date`);

--
-- Indexes for table `asset_depreciation`
--
ALTER TABLE `asset_depreciation`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_asset_period` (`asset_id`,`period_end`),
  ADD KEY `idx_asset_depr_period` (`period_end`),
  ADD KEY `idx_asset_depr_status` (`status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_module` (`module`),
  ADD KEY `idx_audit_date` (`created_at`),
  ADD KEY `fk_audit_user` (`user_id`);

--
-- Indexes for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bank_active` (`is_active`),
  ADD KEY `idx_bank_name` (`account_name`);

--
-- Indexes for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bank_rec_account_date` (`account_id`,`statement_date`);

--
-- Indexes for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bank_txn_account_date` (`account_id`,`transaction_date`),
  ADD KEY `idx_bank_txn_reconcile` (`account_id`,`is_reconciled`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_code` (`branch_code`);

--
-- Indexes for table `branch_remittances`
--
ALTER TABLE `branch_remittances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_branch_remit_date` (`collection_date`),
  ADD KEY `idx_branch_remit_branch` (`branch_id`);

--
-- Indexes for table `budget_lines`
--
ALTER TABLE `budget_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_budget_lines_budget` (`budget_id`),
  ADD KEY `idx_budget_line_category` (`category`),
  ADD KEY `idx_budget_line_account` (`account_code`);

--
-- Indexes for table `budget_movements`
--
ALTER TABLE `budget_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_budget_movements_budget` (`budget_id`),
  ADD KEY `idx_budget_movements_line` (`line_id`),
  ADD KEY `idx_budget_move_date` (`movement_date`),
  ADD KEY `idx_budget_move_type` (`movement_type`),
  ADD KEY `idx_budget_move_status` (`status`);

--
-- Indexes for table `budget_plans`
--
ALTER TABLE `budget_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_budget_plans_code` (`budget_code`),
  ADD KEY `idx_budget_year` (`fiscal_year`),
  ADD KEY `idx_budget_status` (`status`);

--
-- Indexes for table `capex_projects`
--
ALTER TABLE `capex_projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `project_code` (`project_code`),
  ADD KEY `idx_capex_stage` (`stage`),
  ADD KEY `idx_capex_target` (`target_date`);

--
-- Indexes for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_code` (`account_code`),
  ADD KEY `fk_coa_parent` (`parent_id`);

--
-- Indexes for table `checks_register`
--
ALTER TABLE `checks_register`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_check_no` (`check_no`),
  ADD KEY `idx_checks_direction_status` (`direction`,`status`),
  ADD KEY `idx_checks_bank_number` (`bank_name`,`check_no`);

--
-- Indexes for table `company_settings`
--
ALTER TABLE `company_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_compliance_due` (`due_date`),
  ADD KEY `idx_compliance_status` (`status`),
  ADD KEY `fk_compliance_user` (`created_by`);

--
-- Indexes for table `counterparties`
--
ALTER TABLE `counterparties`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_party_name` (`party_name`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_no` (`document_no`),
  ADD KEY `idx_documents_category` (`category`),
  ADD KEY `idx_documents_status` (`status`),
  ADD KEY `idx_documents_expiry` (`expiry_date`),
  ADD KEY `idx_documents_title` (`title`),
  ADD KEY `fk_documents_user` (`uploaded_by`);

--
-- Indexes for table `financing_loans`
--
ALTER TABLE `financing_loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loan_no` (`loan_no`),
  ADD KEY `idx_financing_status` (`status`),
  ADD KEY `idx_financing_lender` (`lender`);

--
-- Indexes for table `financing_payments`
--
ALTER TABLE `financing_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_financing_payment_loan` (`loan_id`),
  ADD KEY `idx_financing_payment_date` (`payment_date`);

--
-- Indexes for table `fixed_assets`
--
ALTER TABLE `fixed_assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_code` (`asset_code`),
  ADD KEY `idx_fixed_asset_status` (`status`),
  ADD KEY `idx_fixed_asset_category` (`category`),
  ADD KEY `idx_fixed_asset_date` (`acquisition_date`);

--
-- Indexes for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_goods_receipt_no` (`receipt_no`),
  ADD KEY `idx_goods_receipt_po` (`purchase_order_id`);

--
-- Indexes for table `goods_receipt_lines`
--
ALTER TABLE `goods_receipt_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_gr_lines_receipt` (`goods_receipt_id`),
  ADD KEY `idx_gr_lines_po_line` (`purchase_order_line_id`);

--
-- Indexes for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `inventory_item_balances`
--
ALTER TABLE `inventory_item_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inventory_item_warehouse` (`item_id`,`warehouse_id`),
  ADD KEY `idx_inventory_balance_warehouse` (`warehouse_id`);

--
-- Indexes for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_movement_item` (`item_id`);

--
-- Indexes for table `inventory_warehouses`
--
ALTER TABLE `inventory_warehouses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inventory_warehouse_name` (`name`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_no` (`journal_no`),
  ADD KEY `fk_journal_creator` (`created_by`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_jline_journal` (`journal_id`),
  ADD KEY `fk_jline_account` (`account_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempted_at`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

--
-- Indexes for table `module_records`
--
ALTER TABLE `module_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_module_date` (`module`,`record_date`),
  ADD KEY `idx_module_ref` (`module`,`reference_no`),
  ADD KEY `fk_modrec_user` (`created_by`);

--
-- Indexes for table `payroll_employees`
--
ALTER TABLE `payroll_employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_no` (`employee_no`),
  ADD KEY `idx_payroll_employee_name` (`last_name`,`first_name`),
  ADD KEY `idx_payroll_employee_active` (`is_active`);

--
-- Indexes for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payroll_period_employee` (`period_id`,`employee_id`),
  ADD KEY `idx_payroll_item_employee` (`employee_id`);

--
-- Indexes for table `payroll_periods`
--
ALTER TABLE `payroll_periods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `period_no` (`period_no`),
  ADD KEY `idx_payroll_period_dates` (`period_start`,`period_end`),
  ADD KEY `idx_payroll_period_status` (`status`);

--
-- Indexes for table `procurement_invoices`
--
ALTER TABLE `procurement_invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_proc_invoice_po` (`purchase_order_id`),
  ADD KEY `idx_proc_invoice_status` (`status`);

--
-- Indexes for table `procurement_requests`
--
ALTER TABLE `procurement_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_procurement_request_no` (`request_no`),
  ADD KEY `idx_procurement_request_status` (`status`),
  ADD KEY `idx_procurement_request_date` (`request_date`);

--
-- Indexes for table `procurement_request_lines`
--
ALTER TABLE `procurement_request_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_lines_request` (`request_id`);

--
-- Indexes for table `project_costs`
--
ALTER TABLE `project_costs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_project_cost_date` (`cost_date`),
  ADD KEY `idx_project_cost_type` (`cost_type`),
  ADD KEY `idx_project_cost_project` (`project_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_purchase_order_no` (`po_no`),
  ADD KEY `idx_po_request` (`request_id`),
  ADD KEY `idx_po_supplier` (`supplier_id`),
  ADD KEY `idx_po_status` (`status`);

--
-- Indexes for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_po_lines_order` (`purchase_order_id`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subscriber_code` (`subscriber_code`),
  ADD KEY `idx_subscriber_name` (`full_name`),
  ADD KEY `idx_subscriber_status` (`service_status`),
  ADD KEY `fk_subscribers_plan` (`plan_id`);

--
-- Indexes for table `subscriber_invoices`
--
ALTER TABLE `subscriber_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subscriber_invoice_period` (`subscriber_id`,`billing_period`),
  ADD UNIQUE KEY `uq_subscriber_invoice_no` (`invoice_no`),
  ADD KEY `idx_sub_invoice_due` (`due_date`,`status`),
  ADD KEY `idx_sub_invoice_period` (`billing_period`);

--
-- Indexes for table `subscriber_payments`
--
ALTER TABLE `subscriber_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sub_payment_date` (`payment_date`),
  ADD KEY `idx_sub_payment_invoice` (`invoice_id`);

--
-- Indexes for table `subscriber_plans`
--
ALTER TABLE `subscriber_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sub_plan_name_speed` (`plan_name`,`speed_label`);

--
-- Indexes for table `tax_register`
--
ALTER TABLE `tax_register`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tax_reg_dir_date` (`direction`,`doc_date`),
  ADD KEY `idx_tax_reg_vat` (`vat_type`),
  ADD KEY `idx_tax_reg_status` (`status`),
  ADD KEY `idx_tax_reg_tin` (`tin`);

--
-- Indexes for table `treasury_accounts`
--
ALTER TABLE `treasury_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_treasury_account_coa` (`coa_id`,`account_name`),
  ADD KEY `fk_treasury_account_user` (`created_by`);

--
-- Indexes for table `treasury_payments`
--
ALTER TABLE `treasury_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_treasury_payment_due` (`due_date`,`status`),
  ADD KEY `fk_treasury_payment_creator` (`created_by`),
  ADD KEY `fk_treasury_payment_updater` (`updated_by`);

--
-- Indexes for table `treasury_petty_cash`
--
ALTER TABLE `treasury_petty_cash`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_treasury_petty_date` (`transaction_date`),
  ADD KEY `idx_treasury_petty_custodian` (`custodian`),
  ADD KEY `fk_treasury_petty_creator` (`created_by`);

--
-- Indexes for table `treasury_reconciliations`
--
ALTER TABLE `treasury_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_treasury_recon_date` (`statement_date`),
  ADD KEY `fk_treasury_recon_account` (`account_id`),
  ADD KEY `fk_treasury_recon_user` (`prepared_by`);

--
-- Indexes for table `treasury_transfers`
--
ALTER TABLE `treasury_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_treasury_transfer_date` (`transfer_date`),
  ADD KEY `idx_treasury_transfer_status` (`status`),
  ADD KEY `fk_treasury_transfer_from` (`from_account_id`),
  ADD KEY `fk_treasury_transfer_to` (`to_account_id`),
  ADD KEY `fk_treasury_transfer_creator` (`created_by`),
  ADD KEY `fk_treasury_transfer_updater` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_no` (`voucher_no`),
  ADD KEY `idx_voucher_date` (`transaction_date`),
  ADD KEY `idx_voucher_status` (`status`),
  ADD KEY `fk_voucher_creator` (`created_by`),
  ADD KEY `fk_voucher_approver` (`approved_by`);

--
-- Indexes for table `voucher_lines`
--
ALTER TABLE `voucher_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vline_voucher` (`voucher_id`),
  ADD KEY `fk_vline_account` (`account_id`);

--
-- Indexes for table `workflow_actions`
--
ALTER TABLE `workflow_actions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_workflow_voucher` (`voucher_id`),
  ADD KEY `idx_workflow_created` (`created_at`),
  ADD KEY `fk_workflow_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `arap_entries`
--
ALTER TABLE `arap_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `arap_payments`
--
ALTER TABLE `arap_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `asset_depreciation`
--
ALTER TABLE `asset_depreciation`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branch_remittances`
--
ALTER TABLE `branch_remittances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_lines`
--
ALTER TABLE `budget_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_movements`
--
ALTER TABLE `budget_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_plans`
--
ALTER TABLE `budget_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `capex_projects`
--
ALTER TABLE `capex_projects`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=213;

--
-- AUTO_INCREMENT for table `checks_register`
--
ALTER TABLE `checks_register`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `company_settings`
--
ALTER TABLE `company_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=181;

--
-- AUTO_INCREMENT for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `counterparties`
--
ALTER TABLE `counterparties`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `financing_loans`
--
ALTER TABLE `financing_loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `financing_payments`
--
ALTER TABLE `financing_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fixed_assets`
--
ALTER TABLE `fixed_assets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `goods_receipt_lines`
--
ALTER TABLE `goods_receipt_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_items`
--
ALTER TABLE `inventory_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_item_balances`
--
ALTER TABLE `inventory_item_balances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_warehouses`
--
ALTER TABLE `inventory_warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `module_records`
--
ALTER TABLE `module_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payroll_employees`
--
ALTER TABLE `payroll_employees`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_periods`
--
ALTER TABLE `payroll_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `procurement_invoices`
--
ALTER TABLE `procurement_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `procurement_requests`
--
ALTER TABLE `procurement_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `procurement_request_lines`
--
ALTER TABLE `procurement_request_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_costs`
--
ALTER TABLE `project_costs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriber_invoices`
--
ALTER TABLE `subscriber_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriber_payments`
--
ALTER TABLE `subscriber_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriber_plans`
--
ALTER TABLE `subscriber_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tax_register`
--
ALTER TABLE `tax_register`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `treasury_accounts`
--
ALTER TABLE `treasury_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `treasury_payments`
--
ALTER TABLE `treasury_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `treasury_petty_cash`
--
ALTER TABLE `treasury_petty_cash`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `treasury_reconciliations`
--
ALTER TABLE `treasury_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `treasury_transfers`
--
ALTER TABLE `treasury_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `voucher_lines`
--
ALTER TABLE `voucher_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `workflow_actions`
--
ALTER TABLE `workflow_actions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `arap_payments`
--
ALTER TABLE `arap_payments`
  ADD CONSTRAINT `fk_arap_payment_entry` FOREIGN KEY (`entry_id`) REFERENCES `arap_entries` (`id`);

--
-- Constraints for table `asset_depreciation`
--
ALTER TABLE `asset_depreciation`
  ADD CONSTRAINT `fk_asset_depr_asset` FOREIGN KEY (`asset_id`) REFERENCES `fixed_assets` (`id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bank_reconciliations`
--
ALTER TABLE `bank_reconciliations`
  ADD CONSTRAINT `fk_bank_rec_account` FOREIGN KEY (`account_id`) REFERENCES `bank_accounts` (`id`);

--
-- Constraints for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  ADD CONSTRAINT `fk_bank_txn_account` FOREIGN KEY (`account_id`) REFERENCES `bank_accounts` (`id`);

--
-- Constraints for table `branch_remittances`
--
ALTER TABLE `branch_remittances`
  ADD CONSTRAINT `fk_branch_remit_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `budget_lines`
--
ALTER TABLE `budget_lines`
  ADD CONSTRAINT `fk_budget_line_plan` FOREIGN KEY (`budget_id`) REFERENCES `budget_plans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `budget_movements`
--
ALTER TABLE `budget_movements`
  ADD CONSTRAINT `fk_budget_move_line` FOREIGN KEY (`line_id`) REFERENCES `budget_lines` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_budget_move_plan` FOREIGN KEY (`budget_id`) REFERENCES `budget_plans` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD CONSTRAINT `fk_coa_parent` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_obligations`
--
ALTER TABLE `compliance_obligations`
  ADD CONSTRAINT `fk_compliance_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `fk_documents_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `financing_payments`
--
ALTER TABLE `financing_payments`
  ADD CONSTRAINT `fk_financing_payment_loan` FOREIGN KEY (`loan_id`) REFERENCES `financing_loans` (`id`);

--
-- Constraints for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD CONSTRAINT `fk_goods_receipt_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`);

--
-- Constraints for table `goods_receipt_lines`
--
ALTER TABLE `goods_receipt_lines`
  ADD CONSTRAINT `fk_gr_lines_po_line` FOREIGN KEY (`purchase_order_line_id`) REFERENCES `purchase_order_lines` (`id`),
  ADD CONSTRAINT `fk_gr_lines_receipt` FOREIGN KEY (`goods_receipt_id`) REFERENCES `goods_receipts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_item_balances`
--
ALTER TABLE `inventory_item_balances`
  ADD CONSTRAINT `fk_inventory_balance_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `fk_inventory_balance_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `inventory_warehouses` (`id`);

--
-- Constraints for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD CONSTRAINT `fk_movement_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`);

--
-- Constraints for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `fk_journal_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `fk_jline_account` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`),
  ADD CONSTRAINT `fk_jline_journal` FOREIGN KEY (`journal_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `module_records`
--
ALTER TABLE `module_records`
  ADD CONSTRAINT `fk_modrec_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD CONSTRAINT `fk_payroll_item_employee` FOREIGN KEY (`employee_id`) REFERENCES `payroll_employees` (`id`),
  ADD CONSTRAINT `fk_payroll_item_period` FOREIGN KEY (`period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `procurement_invoices`
--
ALTER TABLE `procurement_invoices`
  ADD CONSTRAINT `fk_proc_invoice_po` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`);

--
-- Constraints for table `procurement_request_lines`
--
ALTER TABLE `procurement_request_lines`
  ADD CONSTRAINT `fk_pr_lines_request` FOREIGN KEY (`request_id`) REFERENCES `procurement_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `project_costs`
--
ALTER TABLE `project_costs`
  ADD CONSTRAINT `fk_project_cost_project` FOREIGN KEY (`project_id`) REFERENCES `capex_projects` (`id`);

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `fk_po_request` FOREIGN KEY (`request_id`) REFERENCES `procurement_requests` (`id`),
  ADD CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `counterparties` (`id`);

--
-- Constraints for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD CONSTRAINT `fk_po_lines_order` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD CONSTRAINT `fk_subscribers_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscriber_plans` (`id`);

--
-- Constraints for table `subscriber_invoices`
--
ALTER TABLE `subscriber_invoices`
  ADD CONSTRAINT `fk_sub_invoice_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`);

--
-- Constraints for table `subscriber_payments`
--
ALTER TABLE `subscriber_payments`
  ADD CONSTRAINT `fk_sub_payment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `subscriber_invoices` (`id`);

--
-- Constraints for table `treasury_accounts`
--
ALTER TABLE `treasury_accounts`
  ADD CONSTRAINT `fk_treasury_account_coa` FOREIGN KEY (`coa_id`) REFERENCES `chart_of_accounts` (`id`),
  ADD CONSTRAINT `fk_treasury_account_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `treasury_payments`
--
ALTER TABLE `treasury_payments`
  ADD CONSTRAINT `fk_treasury_payment_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_treasury_payment_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `treasury_petty_cash`
--
ALTER TABLE `treasury_petty_cash`
  ADD CONSTRAINT `fk_treasury_petty_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `treasury_reconciliations`
--
ALTER TABLE `treasury_reconciliations`
  ADD CONSTRAINT `fk_treasury_recon_account` FOREIGN KEY (`account_id`) REFERENCES `treasury_accounts` (`id`),
  ADD CONSTRAINT `fk_treasury_recon_user` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `treasury_transfers`
--
ALTER TABLE `treasury_transfers`
  ADD CONSTRAINT `fk_treasury_transfer_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_treasury_transfer_from` FOREIGN KEY (`from_account_id`) REFERENCES `treasury_accounts` (`id`),
  ADD CONSTRAINT `fk_treasury_transfer_to` FOREIGN KEY (`to_account_id`) REFERENCES `treasury_accounts` (`id`),
  ADD CONSTRAINT `fk_treasury_transfer_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD CONSTRAINT `fk_voucher_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_voucher_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `voucher_lines`
--
ALTER TABLE `voucher_lines`
  ADD CONSTRAINT `fk_vline_account` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`),
  ADD CONSTRAINT `fk_vline_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workflow_actions`
--
ALTER TABLE `workflow_actions`
  ADD CONSTRAINT `fk_workflow_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_workflow_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
