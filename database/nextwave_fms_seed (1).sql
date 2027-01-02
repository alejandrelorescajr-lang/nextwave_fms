-- NEXTWAVE TECH-CONN CORPORATION | Demonstration seed data
-- For schema(3).sql (MariaDB 10.11). Import schema first, then this file.
-- Uses INSERT IGNORE and fixed demo IDs. Review and replace sample people/amounts before production.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;

-- Branches / parties
INSERT IGNORE INTO branches (id,branch_code,branch_name,address,contact_person,status) VALUES
(1,'HQ','Main Office / NOC','Bagong Silang, Caloocan City, Metro Manila','Operations Manager','Active'),
(2,'BR-171','Barangay 171 Service Area','Barangay 171, Caloocan City','Area Operator 171','Active'),
(3,'BR-175','Barangay 175 Service Area','Barangay 175, Caloocan City','Area Operator 175','Active'),
(4,'BR-176','Barangay 176 Service Area','Barangay 176, Caloocan City','Area Operator 176','Active'),
(5,'BR-179','Barangay 179 Service Area','Barangay 179, Caloocan City','Area Operator 179','Active');

INSERT IGNORE INTO counterparties (id,party_type,party_name,tin,contact_no,email,address,is_active) VALUES
(1,'Supplier','Fiberlink Network Supplies',NULL,'09170000001','sales@example.test','Caloocan City',1),
(2,'Supplier','Metro Power and Solar Trading',NULL,'09170000002','orders@example.test','Quezon City',1),
(3,'Supplier','Northstar Bandwidth Services',NULL,'09170000003','billing@example.test','Metro Manila',1),
(4,'Customer','Demo SME Customer',NULL,'09170000004','customer@example.test','Caloocan City',1),
(5,'Area Operator','Area Operator - Barangay 171',NULL,'09170000005',NULL,'Barangay 171, Caloocan City',1),
(6,'Area Operator','Area Operator - Barangay 175',NULL,'09170000006',NULL,'Barangay 175, Caloocan City',1),
(7,'Area Operator','Area Operator - Barangay 176',NULL,'09170000007',NULL,'Barangay 176, Caloocan City',1),
(8,'Area Operator','Area Operator - Barangay 179',NULL,'09170000008',NULL,'Barangay 179, Caloocan City',1);

-- Bank / treasury accounts. Opening balances are illustrative only.
INSERT IGNORE INTO bank_accounts (id,account_name,bank_name,account_number,account_type,opening_balance,opening_date,is_active,created_by) VALUES
(1,'Security Bank - Operating','Security Bank',NULL,'Bank',150000.00,'2027-01-01',1,1),
(2,'GCash Business Collections','GCash',NULL,'E-Wallet',25000.00,'2027-01-01',1,1),
(3,'Petty Cash Fund','Cash on Hand',NULL,'Cash',10000.00,'2027-01-01',1,1);
INSERT IGNORE INTO treasury_accounts (id,account_name,account_kind,bank_name,account_last4,coa_id,is_active,created_by) VALUES
(1,'Security Bank - Operating','Bank','Security Bank',NULL,79,1,1),
(2,'GCash Business Collections','E-wallet','GCash',NULL,82,1,1),
(3,'Petty Cash Fund','Cash',NULL,NULL,77,1,1);

-- Inventory items and opening balances
INSERT IGNORE INTO inventory_items (id,sku,item_name,category,unit,quantity,reorder_level,unit_cost,warehouse,is_active) VALUES
(1,'NW-ONU-001','GPON ONU / Wi-Fi Router','CPE / ONU','pcs',50,10,1250.00,'Main Warehouse',1),
(2,'NW-OLT-001','4-Port GPON OLT','Network Equipment','pcs',3,1,18500.00,'NOC Store',1),
(3,'NW-FIB-001','Drop Fiber Cable','Fiber Materials','meter',5000,1000,8.50,'Main Warehouse',1),
(4,'NW-PCH-001','SC/APC Patch Cord','Fiber Accessories','pcs',120,25,85.00,'Main Warehouse',1),
(5,'NW-UPS-001','UPS 1500VA','Power Equipment','pcs',6,2,6500.00,'NOC Store',1),
(6,'NW-RTR-001','Gigabit Wi-Fi Router','Networking','pcs',20,5,1850.00,'Main Warehouse',1),
(7,'NW-CCTV-001','4MP IP Camera','CCTV','pcs',16,4,2200.00,'Main Warehouse',1),
(8,'NW-SOLAR-001','Solar Inverter 3kW','Solar','pcs',2,1,28500.00,'Main Warehouse',1);
INSERT IGNORE INTO inventory_item_balances (id,item_id,warehouse_id,quantity) VALUES
(1,1,1,35),(2,1,3,15),(3,2,2,3),(4,3,1,4000),(5,3,3,1000),(6,4,1,120),(7,5,2,6),(8,6,1,20),(9,7,1,16),(10,8,1,2);
INSERT IGNORE INTO inventory_movements (id,item_id,movement_type,quantity,reference_no,movement_date,notes,created_by,warehouse_id) VALUES
(1,1,'IN',50,'OPEN-2027-001','2027-01-01','Demo opening stock',1,1),
(2,3,'IN',5000,'OPEN-2027-002','2027-01-01','Demo opening stock',1,1),
(3,1,'OUT',2,'INSTALL-DEMO-001','2027-01-01','Demo subscriber installations',1,3);

-- Subscriber accounts and billing
INSERT IGNORE INTO subscribers (id,subscriber_code,full_name,phone,email,service_address,plan_id,installation_date,service_status,notes,created_by) VALUES
(1,'NW-0001','Juan Dela Cruz','09181230001','juan@example.test','Barangay 171, Caloocan City',1,'2026-12-05','Active','Demo account',1),
(2,'NW-0002','Maria Santos','09181230002','maria@example.test','Barangay 175, Caloocan City',3,'2026-12-10','Active','Demo account',1),
(3,'NW-0003','Pedro Reyes','09181230003','pedro@example.test','Barangay 176, Caloocan City',4,'2026-12-12','Active','WFH demo account',1),
(4,'NW-0004','ABC Mini Mart','09181230004','abc@example.test','Barangay 179, Caloocan City',6,'2026-12-15','Active','SME demo account',1),
(5,'NW-0005','Ana Garcia','09181230005','ana@example.test','Barangay 176, Caloocan City',2,NULL,'Pending Installation','Pending installation demo',1);
INSERT IGNORE INTO subscriber_invoices (id,subscriber_id,invoice_no,billing_period,issue_date,due_date,amount,amount_paid,status,created_by) VALUES
(1,1,'INV-2027-0001','2027-01','2027-01-01','2027-01-10',799.00,799.00,'Paid',1),
(2,2,'INV-2027-0002','2027-01','2027-01-01','2027-01-10',1099.00,500.00,'Partially Paid',1),
(3,3,'INV-2027-0003','2027-01','2027-01-01','2027-01-10',1199.00,0.00,'Unpaid',1),
(4,4,'INV-2027-0004','2027-01','2027-01-01','2027-01-10',1699.00,1699.00,'Paid',1);
INSERT IGNORE INTO subscriber_payments (id,invoice_id,payment_date,amount,payment_method,reference_no,deposit_account,notes,recorded_by) VALUES
(1,1,'2027-01-02',799.00,'GCash','GC-270102-001','GCash Business Collections','Demo full payment',1),
(2,2,'2027-01-03',500.00,'Cash','OR-270103-001','Petty Cash Fund','Demo partial payment',1),
(3,4,'2027-01-03',1699.00,'Bank Transfer','TRX-270103-004','Security Bank - Operating','Demo full payment',1);

-- Branch remittances
INSERT IGNORE INTO branch_remittances (id,branch_id,operator_name,collection_date,subscribers_billed,amount_collected,amount_remitted,payment_channel,remittance_reference,status,notes,created_by,verified_by,verified_at) VALUES
(1,2,'Area Operator - Barangay 171','2027-01-02',35,27965.00,27965.00,'Bank Transfer','REM-171-20270102','Reconciled','Illustrative daily remittance',1,1,'2027-01-03 10:00:00'),
(2,3,'Area Operator - Barangay 175','2027-01-02',42,41958.00,40000.00,'GCash','REM-175-20270102','Pending','Illustrative remittance with balance for review',1,NULL,NULL),
(3,4,'Area Operator - Barangay 176','2027-01-02',28,33572.00,33572.00,'Bank Transfer','REM-176-20270102','Reconciled','Illustrative daily remittance',1,1,'2027-01-03 11:00:00'),
(4,5,'Area Operator - Barangay 179','2027-01-02',19,32281.00,30000.00,'Cash','REM-179-20270102','Disputed','Illustrative discrepancy for demonstration',1,NULL,NULL);

-- Budget and capital project
INSERT IGNORE INTO budget_plans (id,budget_code,budget_name,fiscal_year,period_type,start_date,end_date,cost_center,status,notes,created_by,approved_by,approved_at) VALUES
(1,'BUD-2027-GA','FY 2027 Operating Budget',2027,'Annual','2027-01-01','2027-12-31','General & Administration','Approved','Demonstration budget; amounts are illustrative.',1,1,'2027-01-01 09:00:00');
INSERT IGNORE INTO budget_lines (id,budget_id,account_code,category,description,annual_amount,jan,feb,mar,apr,may,jun,jul,aug,sep,oct,nov,dec_amount) VALUES
(1,1,'5001','Bandwidth and Leased Line','Monthly upstream bandwidth',360000.00,30000,30000,30000,30000,30000,30000,30000,30000,30000,30000,30000,30000),
(2,1,'60100','Salaries and Benefits','Personnel costs',600000.00,50000,50000,50000,50000,50000,50000,50000,50000,50000,50000,50000,50000),
(3,1,'60200','Rent and Utilities','Office and NOC utilities',180000.00,15000,15000,15000,15000,15000,15000,15000,15000,15000,15000,15000,15000),
(4,1,'50100','Network Maintenance','Preventive and corrective maintenance',120000.00,10000,10000,10000,10000,10000,10000,10000,10000,10000,10000,10000,10000);
INSERT IGNORE INTO budget_movements (id,budget_id,line_id,movement_date,movement_type,reference_no,description,amount,status,created_by) VALUES
(1,1,1,'2027-01-01','Commitment','COM-2027-001','January bandwidth commitment',30000,'Posted',1),
(2,1,3,'2027-01-02','Actual','ACT-2027-001','January utilities paid',8500,'Posted',1);
INSERT IGNORE INTO capex_projects (id,project_code,project_name,description,start_date,target_date,approved_budget,committed_amount,actual_amount,stage,owner,location,notes,created_by) VALUES
(1,'CAP-2027-001','FTTH Expansion - Barangay 176','Fiber distribution and subscriber connection expansion','2027-01-05','2027-03-31',450000.00,125000.00,45000.00,'Implementation','Network Operations','Barangay 176, Caloocan City','Demonstration project',1);
INSERT IGNORE INTO project_costs (id,project_id,cost_date,cost_type,reference_no,description,amount,status,created_by) VALUES
(1,1,'2027-01-05','Materials','PC-2027-001','Fiber cable and accessories',30000.00,'Posted',1),
(2,1,'2027-01-06','Labor','PC-2027-002','Installation labor',15000.00,'Posted',1);

-- Procurement workflow
INSERT IGNORE INTO procurement_requests (id,request_no,request_date,department,requested_by,required_date,justification,estimated_total,status,created_by,approved_by,approved_at) VALUES
(1,'PR-2027-0001','2027-01-02','Network Operations','Network Operations Team','2027-01-12','Replenishment of subscriber CPE and fiber materials',87500.00,'Approved',1,1,'2027-01-03 09:00:00');
INSERT IGNORE INTO procurement_request_lines (id,request_id,description,quantity,unit,estimated_unit_cost) VALUES
(1,1,'GPON ONU / Wi-Fi Router',50,'pcs',1250.00),
(2,1,'Drop Fiber Cable',2500,'meter',8.50);
INSERT IGNORE INTO purchase_orders (id,po_no,request_id,supplier_id,po_date,expected_date,payment_terms,total_amount,status,created_by,approved_by) VALUES
(1,'PO-2027-0001',1,1,'2027-01-04','2027-01-12','30 days',83750.00,'Partially Received',1,1);
INSERT IGNORE INTO purchase_order_lines (id,purchase_order_id,description,quantity,unit,unit_price,received_quantity) VALUES
(1,1,'GPON ONU / Wi-Fi Router',50,'pcs',1250.00,20),
(2,1,'Drop Fiber Cable',2500,'meter',8.50,1000);
INSERT IGNORE INTO goods_receipts (id,receipt_no,purchase_order_id,receipt_date,received_by,notes) VALUES
(1,'GR-2027-0001',1,'2027-01-12',1,'Partial delivery received for demonstration.');
INSERT IGNORE INTO goods_receipt_lines (id,goods_receipt_id,purchase_order_line_id,quantity_received) VALUES (1,1,1,20),(2,1,2,1000);
INSERT IGNORE INTO procurement_invoices (id,purchase_order_id,invoice_no,invoice_date,invoice_amount,status,recorded_by) VALUES
(1,1,'SUP-INV-270112','2027-01-12',33500.00,'Matched',1);

-- Payables / receivables
INSERT IGNORE INTO arap_entries (id,entry_type,party_name,reference_no,transaction_date,due_date,amount,amount_paid,description,payment_terms,status,created_by) VALUES
(1,'AR','Demo SME Customer','AR-2027-0001','2027-01-02','2027-01-17',1699.00,0.00,'SME monthly subscription','15 days','Open',1),
(2,'AP','Northstar Bandwidth Services','AP-2027-0001','2027-01-01','2027-01-15',30000.00,0.00,'January upstream bandwidth','15 days','Open',1),
(3,'AP','Fiberlink Network Supplies','AP-2027-0002','2027-01-12','2027-02-11',33500.00,0.00,'Partial delivery of ONU and fiber materials','30 days','Open',1);

-- Bank activity / checks
INSERT IGNORE INTO bank_transactions (id,account_id,transaction_date,direction,category,payee,reference_no,description,amount,status,is_reconciled,created_by) VALUES
(1,1,'2027-01-03','IN','Subscriber Collections','ABC Mini Mart','TRX-270103-004','SME subscriber payment',1699.00,'Active',0,1),
(2,1,'2027-01-05','OUT','Bandwidth','Northstar Bandwidth Services','BANK-270105-001','Bandwidth payment',30000.00,'Active',0,1),
(3,2,'2027-01-02','IN','Subscriber Collections','Juan Dela Cruz','GC-270102-001','Subscriber collection',799.00,'Active',0,1);
INSERT IGNORE INTO checks_register (id,check_no,bank_name,account_last4,check_date,payee,amount,direction,status,reference_no,received_date,drawer,deposit_account,received_by,release_date,prepared_by,approved_by_name,released_to,notes,created_by) VALUES
(1,'000145','Security Bank',NULL,'2027-01-15','Northstar Bandwidth Services',30000.00,'Issued','For Release','CKDV-2027-0001',NULL,NULL,NULL,NULL,NULL,'Treasury Officer','Finance Manager',NULL,'Demo issued check awaiting release',1),
(2,'000087','BDO',NULL,'2027-01-10','NEXTWAVE TECH-CONN CORPORATION',12500.00,'Received','Received - On Hand','COL-2027-0001','2027-01-10','Demo Customer','Security Bank - Operating','Treasury Officer',NULL,NULL,NULL,NULL,'Demo customer check',1);

-- Treasury cash management
INSERT IGNORE INTO treasury_payments (id,payee,category,due_date,amount,voucher_ref,priority,status,notes,created_by) VALUES
(1,'Northstar Bandwidth Services','Bandwidth','2027-01-15',30000.00,'CDV-2027-0001','Critical','Approved','Monthly upstream bandwidth',1),
(2,'Office Landlord','Rent','2027-01-05',15000.00,'CDV-2027-0002','High','Scheduled','Monthly office rent - demo',1),
(3,'Meralco','Utilities','2027-01-20',8500.00,'CDV-2027-0003','Normal','Paid','Electricity - demo',1);
INSERT IGNORE INTO treasury_petty_cash (id,transaction_date,transaction_type,custodian,amount,purpose,reference_no,created_by) VALUES
(1,'2027-01-03','Cash Advance','Field Team Lead',3000.00,'Field installation transportation','PCV-2027-0001',1),
(2,'2027-01-04','Expense Liquidation','Field Team Lead',2450.00,'Liquidation of field transportation and meals','PCV-2027-0002',1),
(3,'2027-01-05','Cash Return','Field Team Lead',550.00,'Return of unused cash advance','PCV-2027-0003',1);
INSERT IGNORE INTO treasury_transfers (id,transfer_date,from_account_id,to_account_id,amount,reference_no,status,notes,created_by) VALUES
(1,'2027-01-06',1,2,5000.00,'TRF-2027-0001','Completed','Demo transfer to collection e-wallet',1);
INSERT IGNORE INTO treasury_reconciliations (id,account_id,statement_date,statement_ref,statement_balance,book_balance,difference,status,notes,prepared_by) VALUES
(1,1,'2027-01-31','STMT-2027-01',121699.00,121699.00,0.00,'Reconciled','Illustrative month-end reconciliation',1);

-- Payroll (illustrative; statutory deductions are placeholders, not payroll advice)
INSERT IGNORE INTO payroll_employees (id,employee_no,first_name,last_name,middle_name,position_title,department,employment_type,date_hired,basic_monthly,daily_rate,is_active) VALUES
(1,'NW-EMP-001','Alejandre','Loresca','A.','General Manager / Managing Director','Management','Regular','2027-01-01',25000.00,1136.36,1),
(2,'NW-EMP-002','Roxanne','Pascua','Pampanga','Treasurer','Finance','Regular','2027-01-01',18000.00,818.18,1),
(3,'NW-EMP-003','Jowen','Mina','Decano','Corporate Secretary','Administration','Regular','2027-01-01',18000.00,818.18,1),
(4,'NW-EMP-004','Demo','Technician',NULL,'Field Technician','Network Operations','Regular','2027-01-01',16000.00,727.27,1);
INSERT IGNORE INTO payroll_periods (id,period_no,period_start,period_end,pay_date,frequency,status,total_gross,total_deductions,total_net,notes,created_by) VALUES
(1,'PAY-2027-01','2027-01-01','2027-01-31','2027-01-31','Monthly','Draft',77000.00,0.00,77000.00,'Demo payroll period. Verify statutory computations before approval.',1);
INSERT IGNORE INTO payroll_items (id,period_id,employee_id,days_worked,basic_pay,overtime_pay,allowances,bonus,other_earnings,sss_employee,philhealth_employee,pagibig_employee,withholding_tax,other_deductions,gross_pay,total_deductions,net_pay,remarks) VALUES
(1,1,1,22,25000,0,0,0,0,0,0,0,0,0,25000,0,25000,'Demo only - deductions to be calculated'),
(2,1,2,22,18000,0,0,0,0,0,0,0,0,0,18000,0,18000,'Demo only - deductions to be calculated'),
(3,1,3,22,18000,0,0,0,0,0,0,0,0,0,18000,0,18000,'Demo only - deductions to be calculated'),
(4,1,4,22,16000,0,0,0,0,0,0,0,0,0,16000,0,16000,'Demo only - deductions to be calculated');

-- Fixed assets / depreciation
INSERT IGNORE INTO fixed_assets (id,asset_code,asset_name,category,description,serial_no,acquisition_date,available_date,acquisition_cost,residual_value,useful_life_months,depreciation_method,location,custodian,branch_id,asset_account_code,accumulated_depreciation_account_code,depreciation_expense_account_code,status,created_by) VALUES
(1,'FA-2027-001','Core Router CCR2216','Network Equipment','Core internet routing equipment',NULL,'2026-12-15','2026-12-20',185000.00,0.00,60,'Straight Line','Main NOC','Network Operations',1,'1504','1593','60600','In Service',1),
(2,'FA-2027-002','NOC Server','Computer Equipment','Network monitoring and management server',NULL,'2026-12-18','2026-12-20',95000.00,5000.00,60,'Straight Line','Main NOC','Network Operations',1,'1507','1594','60600','In Service',1),
(3,'FA-2027-003','Office Workstations','Office Equipment','Office computers and peripherals',NULL,'2026-12-20','2026-12-22',120000.00,0.00,48,'Straight Line','Main Office','Administration',1,'1507','1594','60600','In Service',1);
INSERT IGNORE INTO asset_depreciation (id,asset_id,period_start,period_end,depreciation_amount,accumulated_amount,net_book_value,status,reference_no,created_by) VALUES
(1,1,'2027-01-01','2027-01-31',3083.33,3083.33,181916.67,'Posted','DEP-2027-01-001',1),
(2,2,'2027-01-01','2027-01-31',1500.00,1500.00,93500.00,'Posted','DEP-2027-01-002',1);

-- Documents / compliance
INSERT IGNORE INTO documents (id,document_no,title,category,reference_no,document_date,expiry_date,owner_department,retention_period,status,notes,uploaded_by) VALUES
(1,'DOC-2027-001','SEC Certificate of Incorporation','Corporate','SEC-REG-DEMO','2025-11-04',NULL,'Corporate','Permanent','Verified','Demo metadata record; attach actual file separately.',1),
(2,'DOC-2027-002','NTC Registration / DTIP File','Regulatory','DTIP-2026-2038','2026-06-01','2031-05-31','Compliance','Until expiry + 10 years','For Review','Verify against the actual issued permit/document.',1),
(3,'DOC-2027-003','Security Bank Statement - January 2027','Banking','STMT-2027-01','2027-01-31',NULL,'Finance','10 years','Pending','Demo metadata only; no statement attached.',1);
INSERT IGNORE INTO compliance_obligations (id,obligation_title,agency,responsible_person,due_date,status,notes,created_by) VALUES
(1,'Monthly SSS Contribution and Loan Remittance','SSS','Treasurer','2027-02-15','Scheduled','Confirm current official deadline and amount.',1),
(2,'Monthly PhilHealth Premium Remittance','PhilHealth','Treasurer','2027-02-15','Scheduled','Confirm current official deadline and amount.',1),
(3,'Monthly Pag-IBIG Contribution Remittance','Pag-IBIG Fund','Treasurer','2027-02-15','Scheduled','Confirm current official deadline and amount.',1),
(4,'Quarterly VAT Return (2550Q)','BIR','Accountant','2027-04-25','Scheduled','Illustrative due date; validate against BIR calendar.',1),
(5,'Annual General Information Sheet','SEC','Corporate Secretary','2027-05-04','Scheduled','Confirm filing window based on actual annual meeting.',1);

-- Vouchers and balanced sample journals (COA IDs refer to supplied chart of accounts)
INSERT IGNORE INTO vouchers (id,voucher_no,voucher_type,transaction_date,payee,reference_no,payment_method,vat_classification,gross_amount,vat_amount,withholding_tax,description,status,created_by,approved_by,posted_at) VALUES
(1,'CRV-2027-0001','Cash Receipt','2027-01-02','Juan Dela Cruz','GC-270102-001','GCash','VATable',799.00,85.61,0.00,'January subscriber collection','Posted',1,1,'2027-01-02 10:00:00'),
(2,'CDV-2027-0001','Cash Disbursement','2027-01-05','Northstar Bandwidth Services','BANK-270105-001','Bank Transfer','VATable',30000.00,3214.29,0.00,'January bandwidth payment','Posted',1,1,'2027-01-05 15:00:00');
INSERT IGNORE INTO voucher_lines (id,voucher_id,account_id,description,debit,credit) VALUES
(1,1,82,'GCash collection',799.00,0.00),(2,1,154,'Monthly internet subscription',0.00,713.39),(3,1,127,'Output VAT',0.00,85.61),
(4,2,168,'Bandwidth expense',26785.71,0.00),(5,2,100,'Input VAT',3214.29,0.00),(6,2,2,'Bank payment',0.00,30000.00);
INSERT IGNORE INTO journal_entries (id,journal_no,journal_date,description,source_type,source_id,status,created_by,posted_by) VALUES
(1,'GJV-2027-0001','2027-01-02','Record subscriber collection','Voucher',1,'Posted',1,1),
(2,'GJV-2027-0002','2027-01-05','Record bandwidth payment','Voucher',2,'Posted',1,1);
INSERT IGNORE INTO journal_lines (id,journal_id,account_id,line_description,debit,credit) VALUES
(1,1,82,'GCash collection',799.00,0.00),(2,1,154,'Subscription revenue net of VAT',0.00,713.39),(3,1,127,'Output VAT',0.00,85.61),
(4,2,168,'Bandwidth expense net of VAT',26785.71,0.00),(5,2,100,'Input VAT',3214.29,0.00),(6,2,2,'Bank payment',0.00,30000.00);
INSERT IGNORE INTO workflow_actions (id,voucher_id,user_id,action,comment) VALUES
(1,1,1,'Approved','Demo voucher approved.'),(2,1,1,'Posted','Demo voucher posted.'),(3,2,1,'Approved','Demo voucher approved.'),(4,2,1,'Posted','Demo voucher posted.');

-- Tax register
INSERT IGNORE INTO tax_register (id,direction,doc_date,invoice_no,tin,party_name,vat_type,net_amount,vat_amount,withholding_tax,atc_code,description,status,created_by) VALUES
(1,'Sales','2027-01-02','SI-2027-0001',NULL,'Juan Dela Cruz','VATable',713.39,85.61,0.00,NULL,'Internet subscription collection','Posted',1),
(2,'Purchase','2027-01-05','NS-2027-0001',NULL,'Northstar Bandwidth Services','VATable',26785.71,3214.29,0.00,NULL,'Bandwidth expense','Posted',1);

-- General module activity / audit trail
INSERT IGNORE INTO module_records (id,module,record_date,reference_no,title,amount,status,notes,data_json,created_by) VALUES
(1,'Operations','2027-01-01','OPS-2027-001','January network readiness review',0.00,'Completed','Demo operational record','{"scope":"NOC and FTTH readiness"}',1),
(2,'Management','2027-01-03','MGT-2027-001','Weekly management review',0.00,'Scheduled','Demo management record','{"agenda":["collections","network expansion","cash position"]}',1);
INSERT IGNORE INTO audit_logs (id,user_id,action,module,record_id,details,ip_address) VALUES
(1001,1,'SEED','system',NULL,'{"description":"Demonstration seed data imported"}','127.0.0.1');

-- Additional coverage: AR/AP payment history, bank reconciliation and financing.
-- These complete the four tables not previously populated by the demo seed.
INSERT IGNORE INTO arap_payments
(id,entry_id,payment_date,amount,payment_method,payment_reference,notes,recorded_by) VALUES
(1,1,'2027-01-08',500.00,'GCash','AR-PAY-2027-0001','Illustrative partial collection from Demo SME Customer',1),
(2,2,'2027-01-10',10000.00,'Bank Transfer','AP-PAY-2027-0001','Illustrative partial payment to Northstar Bandwidth Services',1),
(3,3,'2027-01-15',33500.00,'Bank Transfer','AP-PAY-2027-0002','Illustrative settlement of supplier invoice',1);
UPDATE arap_entries SET amount_paid=500.00,status='Partially Paid' WHERE id=1 AND reference_no='AR-2027-0001';
UPDATE arap_entries SET amount_paid=10000.00,status='Partially Paid' WHERE id=2 AND reference_no='AP-2027-0001';
UPDATE arap_entries SET amount_paid=33500.00,status='Paid' WHERE id=3 AND reference_no='AP-2027-0002';

INSERT IGNORE INTO bank_reconciliations
(id,account_id,statement_date,statement_balance,book_balance,difference,matched_count,created_by) VALUES
(1,1,'2027-01-31',121699.00,121699.00,0.00,3,1),
(2,2,'2027-01-31',25799.00,25799.00,0.00,1,1);

INSERT IGNORE INTO financing_loans
(id,loan_no,lender,facility_name,loan_type,agreement_ref,principal,annual_rate,term_months,start_date,first_due_date,maturity_date,installment_amount,status,notes,created_by,cash_account_id) VALUES
(1,'LOAN-2027-001','Small Business Corporation','Illustrative Business Expansion Facility','Term Loan','DEMO-SBCORP-2027',1000000.00,8.0000,36,'2027-01-01','2027-02-01','2029-12-01',31336.00,'Active','Demonstration only. Not an actual loan approval or financing commitment; replace with executed loan terms.',1,1);

INSERT IGNORE INTO financing_payments
(id,loan_id,payment_date,reference_no,payment_method,principal_paid,interest_paid,charges_paid,notes,created_by,cash_account_id) VALUES
(1,1,'2027-02-01','LOAN-PMT-2027-001','Bank Transfer',24669.33,6666.67,0.00,'Illustrative first installment; verify against actual lender amortization schedule.',1,1),
(2,1,'2027-03-01','LOAN-PMT-2027-002','Bank Transfer',24833.79,6502.21,0.00,'Illustrative second installment; verify against actual lender amortization schedule.',1,1);

-- End of complete demonstration seed data (all 56 schema tables are covered
-- by this file and/or the starter rows included in schema(3).sql).

COMMIT;
SET FOREIGN_KEY_CHECKS=1;
