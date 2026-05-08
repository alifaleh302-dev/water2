<?php
class DriverController extends Controller {
    public function index(): void {
        Auth::require();
        $drivers = Database::fetchAll(
            "SELECT d.*,
                    COUNT(DISTINCT t.id) AS trip_count,
                    COALESCE(SUM(t.commission_amount),0) AS total_commission,
                    COUNT(DISTINCT dcp.customer_id) AS customer_count
             FROM drivers d
             LEFT JOIN trips t ON t.driver_id=d.id
             LEFT JOIN driver_customer_portfolio dcp ON dcp.driver_id=d.id
             GROUP BY d.id, d.account_id, d.name, d.phone, d.is_active
             ORDER BY d.is_active DESC, d.name"
        );
        $this->layout('drivers.index', compact('drivers'));
    }
    public function store(): void {
        Auth::require();
        $name  = trim($this->post('name',''));
        $phone = trim($this->post('phone',''));
        if (!$name) { $this->json(['success'=>false,'message'=>'الاسم مطلوب'],422); }
        Database::beginTransaction();
        $lastCode = Database::fetchValue("SELECT MAX(CAST(account_code AS UNSIGNED)) FROM accounts WHERE account_code LIKE '112%'");
        $newCode = ($lastCode ? $lastCode + 1 : 1121);
        Database::query(
            "INSERT INTO accounts (account_code, account_name, account_type, parent_id, is_leaf)
             SELECT ?, ?, 'Asset', id, 1 FROM accounts WHERE account_code='112'",
            [$newCode, "حساب السائق - {$name}"]
        );
        $accountId = Database::lastInsertId();
        Database::query("INSERT INTO drivers (account_id,name,phone) VALUES (?,?,?)",[$accountId,$name,$phone]);
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم إضافة السائق']);
    }
    public function update(): void {
        Auth::require();
        $id    = (int)$this->post('id');
        $name  = trim($this->post('name',''));
        $phone = trim($this->post('phone',''));
        $active= (int)$this->post('is_active',1);
        Database::query("UPDATE drivers SET name=?,phone=?,is_active=? WHERE id=?",[$name,$phone,$active,$id]);
        $this->json(['success'=>true,'message'=>'تم التحديث']);
    }
}

class TruckController extends Controller {
    public function index(): void {
        Auth::require();
        $trucks = Database::fetchAll(
            "SELECT tk.*,
                    COUNT(DISTINCT t.id) AS trip_count,
                    COALESCE(SUM(e.amount),0) AS total_expenses
             FROM trucks tk
             LEFT JOIN trips t ON t.truck_id=tk.id
             LEFT JOIN expenses e ON e.truck_id=tk.id
             GROUP BY tk.id, tk.account_id, tk.plate_number, tk.capacity_m3, tk.is_active
             ORDER BY tk.is_active DESC, tk.plate_number"
        );
        $this->layout('trucks.index', compact('trucks'));
    }
    public function store(): void {
        Auth::require();
        $plate    = trim($this->post('plate_number',''));
        $capacity = (float)$this->post('capacity_m3',6);
        if (!$plate) { $this->json(['success'=>false,'message'=>'رقم اللوحة مطلوب'],422); }
        Database::query("INSERT INTO trucks (plate_number,capacity_m3) VALUES (?,?)",[$plate,$capacity]);
        $this->json(['success'=>true,'message'=>'تم إضافة الناقلة']);
    }
}

class ExpenseController extends Controller {
    public function index(): void {
        Auth::require();
        $expenses = Database::fetchAll(
            "SELECT e.*, ec.category_name, d.name AS driver_name, tk.plate_number
             FROM expenses e
             JOIN expense_categories ec ON e.category_id=ec.id
             LEFT JOIN drivers d ON e.driver_id=d.id
             LEFT JOIN trucks tk ON e.truck_id=tk.id
             ORDER BY e.expense_date DESC LIMIT 100"
        );
        $categories = Database::fetchAll("SELECT * FROM expense_categories ORDER BY category_name");
        $drivers    = Database::fetchAll("SELECT id,name FROM drivers WHERE is_active=1 ORDER BY name");
        $trucks     = Database::fetchAll("SELECT id,plate_number FROM trucks WHERE is_active=1");
        $this->layout('expenses.index', compact('expenses','categories','drivers','trucks'));
    }
    public function store(): void {
        Auth::require();
        $catId    = (int)$this->post('category_id');
        $amount   = (float)$this->post('amount',0);
        $driverId = $this->post('driver_id') ?: null;
        $truckId  = $this->post('truck_id') ?: null;
        $tripId   = $this->post('trip_id') ?: null;
        $notes    = trim($this->post('notes',''));

        if ($amount <= 0) { $this->json(['success'=>false,'message'=>'المبلغ غير صحيح'],422); }

        Database::beginTransaction();
        Database::query(
            "INSERT INTO expenses (category_id,driver_id,truck_id,trip_id,amount,notes) VALUES (?,?,?,?,?,?)",
            [$catId,$driverId,$truckId,$tripId,$amount,$notes]
        );
        // Debit expense account, Credit cash
        $cashId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='111'");
        $expCode = match($catId) { 1=>'51', 2=>'52', 7=>'53', default=>'52' };
        $expAccountId = Database::fetchValue("SELECT id FROM accounts WHERE account_code=?",[$expCode]);
        Database::query(
            "UPDATE accounts SET current_balance=current_balance-? WHERE account_code='111'",[$amount]
        );
        Database::query(
            "INSERT INTO journal_entries (description,reference_type) VALUES (?,?)",
            ["مصروف: {$notes}", 'Expense']
        );
        $entryId = Database::lastInsertId();
        if ($expAccountId) {
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,?,0)",[$entryId,$expAccountId,$amount]);
            Database::query("UPDATE accounts SET current_balance=current_balance+? WHERE id=?",[$amount,$expAccountId]);
        }
        if ($cashId) {
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,0,?)",[$entryId,$cashId,$amount]);
        }
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم تسجيل المصروف']);
    }
}

class InventoryController extends Controller {
    public function index(): void {
        Auth::require();
        $items = Database::fetchAll("SELECT * FROM items ORDER BY item_type, name");
        $customerAssets = Database::fetchAll(
            "SELECT ca.*, c.name AS customer_name, i.name AS item_name
             FROM customer_assets ca
             JOIN customers c ON ca.customer_id=c.id
             JOIN items i ON ca.item_id=i.id
             ORDER BY ca.status, ca.placement_date DESC"
        );
        $this->layout('inventory.index', compact('items','customerAssets'));
    }
    public function purchase(): void {
        Auth::require();
        $itemId   = (int)$this->post('item_id');
        $qty      = (int)$this->post('quantity',0);
        $price    = (float)$this->post('unit_price',0);
        $total    = $qty * $price;
        Database::beginTransaction();
        Database::query(
            "INSERT INTO inventory_purchases(item_id,quantity,unit_price,total_amount) VALUES(?,?,?,?)",
            [$itemId,$qty,$price,$total]
        );
        Database::query("UPDATE items SET current_stock=current_stock+? WHERE id=?",[$qty,$itemId]);
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم تسجيل الشراء وتحديث المخزون']);
    }
    public function issue(): void {
        Auth::require();
        $itemId = (int)$this->post('item_id');
        $qty    = (int)$this->post('quantity',0);
        $type   = $this->post('transaction_type','Issue');
        $stock  = (int)Database::fetchValue("SELECT current_stock FROM items WHERE id=?",[$itemId]);
        if ($qty > $stock) { $this->json(['success'=>false,'message'=>'الكمية المطلوبة أكبر من المخزون'],422); }
        Database::query("INSERT INTO inventory_transactions(item_id,transaction_type,quantity) VALUES(?,?,?)",[$itemId,$type,$qty]);
        Database::query("UPDATE items SET current_stock=current_stock-? WHERE id=?",[$qty,$itemId]);
        $this->json(['success'=>true,'message'=>'تم صرف الكمية']);
    }
}

class AccountingController extends Controller {
    public function chart(): void {
        Auth::require();
        $accounts = Database::fetchAll(
            "SELECT a.*, p.account_name AS parent_name
             FROM accounts a
             LEFT JOIN accounts p ON a.parent_id=p.id
             ORDER BY a.account_code"
        );
        $this->layout('accounting.chart', compact('accounts'));
    }
    public function journal(): void {
        Auth::require();
        $from = $this->get('from', date('Y-m-01'));
        $to   = $this->get('to',   date('Y-m-d'));
        $entries = Database::fetchAll(
            "SELECT je.id, je.entry_date, je.description, je.reference_type,
                    SUM(jd.debit) AS total_debit, SUM(jd.credit) AS total_credit
             FROM journal_entries je
             LEFT JOIN journal_details jd ON jd.entry_id=je.id
             WHERE DATE(je.entry_date) BETWEEN ? AND ?
             GROUP BY je.id, je.entry_date, je.description, je.reference_type
             ORDER BY je.entry_date DESC",
            [$from,$to]
        );
        $this->layout('accounting.journal', compact('entries','from','to'));
    }
}

class ReportController extends Controller {
    public function sales(): void {
        Auth::require();
        $from = $this->get('from', date('Y-m-01'));
        $to   = $this->get('to',   date('Y-m-d'));
        $rows = Database::fetchAll(
            "SELECT DATE(i.invoice_date) AS day,
                    COUNT(*) AS count,
                    SUM(i.net_amount) AS total,
                    SUM(i.paid_amount) AS paid,
                    SUM(i.due_amount) AS due
             FROM invoices i
             WHERE DATE(i.invoice_date) BETWEEN ? AND ?
             GROUP BY DATE(i.invoice_date) ORDER BY day",
            [$from,$to]
        );
        $this->layout('reports.sales', compact('rows','from','to'));
    }
    public function customers(): void {
        Auth::require();
        $rows = Database::fetchAll(
            "SELECT c.id, c.name, c.phone, c.neighborhood,
                    COUNT(i.id) AS invoices,
                    COALESCE(SUM(i.net_amount),0) AS total_sales,
                    COALESCE(SUM(CASE WHEN i.status IN ('Unpaid','Partial') THEN i.due_amount ELSE 0 END),0) AS debt
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id=c.id
             GROUP BY c.id, c.name, c.phone, c.neighborhood
             ORDER BY total_sales DESC"
        );
        $this->layout('reports.customers', compact('rows'));
    }
    public function drivers(): void {
        Auth::require();
        $rows = Database::fetchAll(
            "SELECT d.name, d.phone,
                    COUNT(DISTINCT t.id) AS trips,
                    COALESCE(SUM(t.commission_amount),0) AS commissions,
                    COALESCE(SUM(i.net_amount),0) AS sales
             FROM drivers d
             LEFT JOIN trips t ON t.driver_id=d.id
             LEFT JOIN invoices i ON i.trip_id=t.id
             GROUP BY d.id, d.name, d.phone
             ORDER BY sales DESC"
        );
        $this->layout('reports.drivers', compact('rows'));
    }
    public function crm(): void {
        Auth::require();
        $inactiveDays = (int)Database::setting('inactive_days_alert',7);
        $rows = Database::fetchAll(
            "SELECT c.name, c.phone, c.neighborhood,
                    d.name AS primary_driver,
                    dcp.total_services_count,
                    dcp.last_service_date,
                    DATEDIFF(NOW(), dcp.last_service_date) AS days_since
             FROM driver_customer_portfolio dcp
             JOIN customers c ON dcp.customer_id=c.id
             JOIN drivers d ON dcp.driver_id=d.id
             ORDER BY days_since IS NULL ASC, days_since DESC"
        );
        $this->layout('reports.crm', compact('rows','inactiveDays'));
    }

    public function profit(): void {
        Auth::require();
        $from = $this->get('from', date('Y-01-01'));
        $to   = $this->get('to',   date('Y-m-d'));

        // Revenue by month
        $revenue = Database::fetchAll(
            "SELECT DATE_FORMAT(invoice_date,'%Y-%m') AS month,
                    SUM(net_amount) AS total_revenue,
                    SUM(paid_amount) AS collected,
                    SUM(due_amount)  AS uncollected
             FROM invoices
             WHERE DATE(invoice_date) BETWEEN ? AND ?
             GROUP BY DATE_FORMAT(invoice_date,'%Y-%m')
             ORDER BY month",
            [$from, $to]
        );

        // Expenses by month
        $expenses = Database::fetchAll(
            "SELECT DATE_FORMAT(expense_date,'%Y-%m') AS month,
                    SUM(amount) AS total_expenses
             FROM expenses
             WHERE DATE(expense_date) BETWEEN ? AND ?
             GROUP BY DATE_FORMAT(expense_date,'%Y-%m')
             ORDER BY month",
            [$from, $to]
        );

        // Supplier payments (cost) by month
        $purchases = Database::fetchAll(
            "SELECT DATE_FORMAT(invoice_date,'%Y-%m') AS month,
                    SUM(paid_amount) AS total_purchases
             FROM purchase_invoices
             WHERE DATE(invoice_date) BETWEEN ? AND ?
             GROUP BY DATE_FORMAT(invoice_date,'%Y-%m')
             ORDER BY month",
            [$from, $to]
        );

        // Merge into combined rows by month
        $months = array_unique(array_merge(
            array_column($revenue, 'month'),
            array_column($expenses, 'month'),
            array_column($purchases, 'month')
        ));
        sort($months);

        $revMap = array_column($revenue,  null, 'month');
        $expMap = array_column($expenses, null, 'month');
        $purMap = array_column($purchases,null, 'month');

        $rows = [];
        foreach ($months as $m) {
            $rev  = (float)($revMap[$m]['total_revenue']   ?? 0);
            $exp  = (float)($expMap[$m]['total_expenses']  ?? 0);
            $pur  = (float)($purMap[$m]['total_purchases'] ?? 0);
            $rows[] = [
                'month'     => $m,
                'revenue'   => $rev,
                'expenses'  => $exp,
                'purchases' => $pur,
                'profit'    => round($rev - $exp - $pur, 2),
            ];
        }

        $this->layout('reports.profit', compact('rows','from','to'));
    }
}

class SettingsController extends Controller {
    public function index(): void {
        Auth::requireAdmin();
        $settings = Database::fetchAll("SELECT * FROM settings ORDER BY setting_key");
        $users    = Database::fetchAll("SELECT id,username,role,is_active FROM users ORDER BY id");
        $this->layout('settings.index', compact('settings','users'));
    }

    public function update(): void {
        Auth::requireAdmin();
        $updates = $this->post('settings',[]);
        foreach ($updates as $key => $val) {
            $val = trim($val);
            $exists = Database::fetchValue("SELECT 1 FROM settings WHERE setting_key=?", [$key]);
            if ($exists) {
                Database::query("UPDATE settings SET setting_value=? WHERE setting_key=?", [$val, $key]);
            } else {
                Database::query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
            }
        }
        $this->json(['success'=>true,'message'=>'تم حفظ الإعدادات']);
    }

    public function userStore(): void {
        Auth::requireAdmin();
        $username = trim($this->post('username',''));
        $password = trim($this->post('password',''));
        $role     = $this->post('role','Accountant');
        if (!$username || !$password) {
            $this->json(['success'=>false,'message'=>'اسم المستخدم وكلمة المرور مطلوبان'],422);
        }
        $exists = Database::fetchValue("SELECT id FROM users WHERE username=?",[$username]);
        if ($exists) {
            $this->json(['success'=>false,'message'=>'اسم المستخدم موجود مسبقاً'],422);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::query(
            "INSERT INTO users (username,password_hash,role) VALUES (?,?,?)",
            [$username, $hash, $role]
        );
        $this->json(['success'=>true,'message'=>'تم إضافة المستخدم بنجاح']);
    }

    public function userPassword(): void {
        Auth::requireAdmin();
        $uid      = (int)$this->post('user_id');
        $password = trim($this->post('password',''));
        if (!$password || strlen($password) < 4) {
            $this->json(['success'=>false,'message'=>'كلمة المرور قصيرة جداً (4 أحرف على الأقل)'],422);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::query("UPDATE users SET password_hash=? WHERE id=?",[$hash,$uid]);
        $this->json(['success'=>true,'message'=>'تم تغيير كلمة المرور']);
    }

    public function userToggle(): void {
        Auth::requireAdmin();
        $uid    = (int)$this->post('user_id');
        $active = (int)$this->post('is_active',0);
        // Prevent disabling yourself
        if ($uid === Auth::id()) {
            $this->json(['success'=>false,'message'=>'لا يمكنك إيقاف حسابك الخاص'],422);
        }
        Database::query("UPDATE users SET is_active=? WHERE id=?",[$active,$uid]);
        $this->json(['success'=>true,'message'=> $active ? 'تم تفعيل المستخدم' : 'تم إيقاف المستخدم']);
    }
}
