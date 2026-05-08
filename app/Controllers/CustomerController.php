<?php
class CustomerController extends Controller {

    public function index(): void {
        Auth::require();
        $customers = Database::fetchAll(
            "SELECT c.*,
                    COALESCE(SUM(CASE WHEN i.status IN ('Unpaid','Partial') THEN i.due_amount ELSE 0 END),0) AS current_debt,
                    COUNT(DISTINCT i.id) AS invoice_count,
                    MAX(i.invoice_date)  AS last_order
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id = c.id
             GROUP BY c.id, c.name, c.phone, c.neighborhood, c.account_id, c.total_lifetime_paid
             ORDER BY current_debt DESC"
        );
        $debtLimit = (int) Database::setting('debt_limit_alert', 5000);
        $this->layout('customers.index', compact('customers','debtLimit'));
    }

    public function show(): void {
        Auth::require();
        $id = (int) $this->get('id');
        $customer = Database::fetchOne("SELECT * FROM customers WHERE id=?", [$id]);
        if (!$customer) { http_response_code(404); exit('زبون غير موجود'); }

        $invoices = Database::fetchAll(
            "SELECT i.*, t.trip_date, d.name AS driver_name
             FROM invoices i
             JOIN trips t ON i.trip_id = t.id
             JOIN drivers d ON t.driver_id = d.id
             WHERE i.customer_id=? ORDER BY i.invoice_date DESC",
            [$id]
        );
        $settlements = Database::fetchAll(
            "SELECT ds.settlement_date, is2.amount_allocated, inv.invoice_date AS invoice_ref
             FROM invoice_settlements is2
             JOIN driver_settlements ds ON is2.settlement_id = ds.id
             JOIN invoices inv ON is2.invoice_id = inv.id
             WHERE inv.customer_id=? ORDER BY ds.settlement_date DESC",
            [$id]
        );
        $this->layout('customers.show', compact('customer','invoices','settlements'));
    }

    public function store(): void {
        Auth::require();
        $name  = trim($this->post('name',''));
        $phone = trim($this->post('phone',''));
        $neighborhood = trim($this->post('neighborhood',''));

        if (!$name) { $this->json(['success'=>false,'message'=>'الاسم مطلوب'],422); }

        Database::beginTransaction();
        // Create account in chart
        $lastCode = Database::fetchValue("SELECT MAX(CAST(account_code AS UNSIGNED)) FROM accounts WHERE account_code LIKE '112%'");
        $newCode = ($lastCode ? $lastCode + 1 : 1124);
        Database::query(
            "INSERT INTO accounts (account_code, account_name, account_type, parent_id, is_leaf)
             SELECT ?, ?, 'Asset', id, 1 FROM accounts WHERE account_code='112'",
            [$newCode, "حساب الزبون - {$name}"]
        );
        $accountId = Database::lastInsertId();
        Database::query(
            "INSERT INTO customers (name,phone,neighborhood,account_id) VALUES (?,?,?,?)",
            [$name,$phone,$neighborhood,$accountId]
        );
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم إضافة الزبون بنجاح']);
    }

    public function update(): void {
        Auth::require();
        $id   = (int) $this->post('id');
        $name = trim($this->post('name',''));
        $phone= trim($this->post('phone',''));
        $neighborhood = trim($this->post('neighborhood',''));
        Database::query(
            "UPDATE customers SET name=?,phone=?,neighborhood=? WHERE id=?",
            [$name,$phone,$neighborhood,$id]
        );
        $this->json(['success'=>true,'message'=>'تم التحديث']);
    }

    public function search(): void {
        Auth::require();
        $q = trim($this->get('q',''));
        $results = Database::fetchAll(
            "SELECT c.id, c.name, c.phone, c.neighborhood,
                    COALESCE(SUM(CASE WHEN i.status IN ('Unpaid','Partial') THEN i.due_amount ELSE 0 END),0) AS current_debt
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id=c.id
             WHERE c.name LIKE ? OR c.phone LIKE ?
             GROUP BY c.id, c.name, c.phone, c.neighborhood
             LIMIT 10",
            ["%{$q}%", "%{$q}%"]
        );
        $this->json($results);
    }
}
