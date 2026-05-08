<?php
// ============================================================
// Cash Closing Controller
// ============================================================
class CashClosingController extends Controller {
    public function index(): void {
        Auth::require();
        $closings = Database::fetchAll(
            "SELECT cc.*, u.username AS accountant_name
             FROM cash_closings cc
             LEFT JOIN users u ON cc.closed_by=u.id
             ORDER BY cc.closing_date DESC LIMIT 30"
        );
        $this->layout('accounting.closing', compact('closings'));
    }

    public function store(): void {
        Auth::require();
        $closingDate = date('Y-m-d'); // Ideally should come from request if they can close past days, but using today
        checkClosedPeriod($closingDate);
        $opening  = (float) $this->post('opening_balance', 0);
        $expected = (float) $this->post('expected_amount', 0);
        $actual   = (float) $this->post('actual_amount', 0);
        $diff     = round($actual - $expected, 2);

        Database::beginTransaction();
        Database::query(
            "INSERT INTO cash_closings (opening_balance, expected_amount, actual_amount, difference, closed_by)
             VALUES (?,?,?,?,?)",
            [$opening, $expected, $actual, $diff, Auth::id()]
        );

        // Update cash account to reflect actual balance
        Database::query(
            "UPDATE accounts SET current_balance=? WHERE account_code='111'", [$actual]
        );

        // If difference, create adjustment journal entry
        if ($diff != 0) {
            Database::query(
                "INSERT INTO journal_entries (description, reference_type) VALUES (?,?)",
                [$diff > 0 ? "فائض في الصندوق: {$diff}" : "عجز في الصندوق: {$diff}", 'CashClosing']
            );
        }

        Database::commit();
        $this->json(['success' => true, 'message' => 'تم الإقفال اليومي بنجاح']);
    }
}

// ============================================================
// Supplier Controller
// ============================================================
class SupplierController extends Controller {
    public function index(): void {
        Auth::require();
        $suppliers = Database::fetchAll(
            "SELECT * FROM suppliers ORDER BY balance DESC"
        );
        $purchaseInvoices = Database::fetchAll(
            "SELECT pi.*, s.name AS supplier_name
             FROM purchase_invoices pi
             JOIN suppliers s ON pi.supplier_id=s.id
             ORDER BY pi.invoice_date DESC LIMIT 50"
        );
        $this->layout('accounting.suppliers', compact('suppliers', 'purchaseInvoices'));
    }

    public function store(): void {
        Auth::require();
        $name  = trim($this->post('name', ''));
        $phone = trim($this->post('phone', ''));
        if (!$name) { $this->json(['success'=>false,'message'=>'الاسم مطلوب'], 422); }

        Database::beginTransaction();
        // Create account in chart
        $lastCode = Database::fetchValue("SELECT MAX(CAST(account_code AS UNSIGNED)) FROM accounts WHERE account_code LIKE '21%'");
        $newCode  = $lastCode ? $lastCode + 1 : 2101;
        Database::query(
            "INSERT INTO accounts (account_code, account_name, account_type, parent_id, is_leaf)
             SELECT ?, ?, 'Liability', id, 1 FROM accounts WHERE account_code='21'",
            [$newCode, "حساب المورد - {$name}"]
        );
        $accountId = Database::lastInsertId();
        Database::query(
            "INSERT INTO suppliers (name, phone, account_id, balance) VALUES (?,?,?,0)",
            [$name, $phone, $accountId]
        );
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم إضافة المورد']);
    }

    public function storeInvoice(): void {
        Auth::require();
        checkClosedPeriod(date('Y-m-d'));
        $supplierId  = (int)   $this->post('supplier_id');
        $total       = (float) $this->post('total_amount', 0);
        $paid        = (float) $this->post('paid_amount',  0);
        $due         = round($total - $paid, 2);
        $status      = $due <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');

        if ($total <= 0) { $this->json(['success'=>false,'message'=>'المبلغ غير صحيح'], 422); }

        Database::beginTransaction();
        Database::query(
            "INSERT INTO purchase_invoices (supplier_id, total_amount, paid_amount, due_amount, status)
             VALUES (?,?,?,?,?)",
            [$supplierId, $total, $paid, $due, $status]
        );
        $invId = Database::lastInsertId();

        // Update supplier balance
        Database::query("UPDATE suppliers SET balance=balance+? WHERE id=?", [$due, $supplierId]);

        // Debit: Inventory/Expense account, Credit: Supplier or Cash
        $supplierAccountId = Database::fetchValue("SELECT account_id FROM suppliers WHERE id=?", [$supplierId]);
        $cashId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='111'");

        Database::query(
            "INSERT INTO journal_entries (description,reference_type,reference_id) VALUES (?,?,?)",
            ["فاتورة شراء من مورد #{$supplierId}", 'PurchaseInvoice', $invId]
        );
        $entryId = Database::lastInsertId();

        // TODO: debit Inventory account (simplified: expense)
        if ($paid > 0 && $cashId) {
            Database::query(
                "UPDATE accounts SET current_balance=current_balance-? WHERE account_code='111'", [$paid]
            );
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,?,0)",
                [$entryId, $cashId, $paid]);
        }
        if ($due > 0 && $supplierAccountId) {
            Database::query("UPDATE accounts SET current_balance=current_balance+? WHERE id=?",
                [$due, $supplierAccountId]);
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,0,?)",
                [$entryId, $supplierAccountId, $due]);
        }
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم تسجيل فاتورة الشراء']);
    }

    public function pay(): void {
        Auth::require();
        checkClosedPeriod(date('Y-m-d'));
        $supplierId = (int)   $this->post('supplier_id');
        $amount     = (float) $this->post('amount', 0);
        if ($amount <= 0) { $this->json(['success'=>false,'message'=>'المبلغ غير صحيح'], 422); }

        Database::beginTransaction();
        Database::query("UPDATE suppliers SET balance=GREATEST(0, balance-?) WHERE id=?", [$amount, $supplierId]);

        // Update unpaid invoices
        $invoices = Database::fetchAll(
            "SELECT id, due_amount FROM purchase_invoices
             WHERE supplier_id=? AND status IN ('Unpaid','Partial')
             ORDER BY invoice_date ASC", [$supplierId]
        );
        $remaining = $amount;
        foreach ($invoices as $inv) {
            if ($remaining <= 0) break;
            $alloc  = min($remaining, (float)$inv['due_amount']);
            $remaining -= $alloc;
            $newDue = round((float)$inv['due_amount'] - $alloc, 2);
            Database::query(
                "UPDATE purchase_invoices SET paid_amount=paid_amount+?, due_amount=?, status=? WHERE id=?",
                [$alloc, $newDue, $newDue<=0?'Paid':'Partial', $inv['id']]
            );
        }

        // Journal
        $cashId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='111'");
        $supAccId = Database::fetchValue("SELECT account_id FROM suppliers WHERE id=?", [$supplierId]);
        Database::query("UPDATE accounts SET current_balance=current_balance-? WHERE account_code='111'", [$amount]);
        Database::query("INSERT INTO journal_entries(description,reference_type) VALUES(?,?)",
            ["سداد مستحقات مورد #{$supplierId}", 'SupplierPayment']);
        $eid = Database::lastInsertId();
        if ($supAccId) {
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,?,0)",[$eid,$supAccId,$amount]);
            Database::query("UPDATE accounts SET current_balance=current_balance-? WHERE id=?",[$amount,$supAccId]);
        }
        if ($cashId) {
            Database::query("INSERT INTO journal_details(entry_id,account_id,debit,credit) VALUES(?,?,0,?)",[$eid,$cashId,$amount]);
        }
        Database::commit();
        $this->json(['success'=>true,'message'=>'تم السداد']);
    }
}
