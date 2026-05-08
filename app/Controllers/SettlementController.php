<?php
class SettlementController extends Controller {

    public function index(): void {
        Auth::require();
        $settlements = Database::fetchAll(
            "SELECT ds.id, ds.settlement_date, ds.total_amount_received,
                    d.name AS driver_name, u.username AS accountant
             FROM driver_settlements ds
             JOIN drivers d ON ds.driver_id = d.id
             LEFT JOIN users u ON ds.accountant_id = u.id
             ORDER BY ds.settlement_date DESC LIMIT 100"
        );
        $customers = Database::fetchAll(
            "SELECT c.id, c.name, c.phone,
                    COALESCE(SUM(i.due_amount),0) AS total_debt
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id = c.id AND i.status IN ('Unpaid','Partial')
             GROUP BY c.id, c.name, c.phone
             HAVING total_debt > 0
             ORDER BY total_debt DESC"
        );
        $this->layout('settlements.index', compact('settlements','customers'));
    }

    /** FIFO Debt Settlement */
    public function debtSettle(): void {
        Auth::require();
        $customerId = (int) $this->post('customer_id');
        $amount     = (float) $this->post('amount');
        checkClosedPeriod(date('Y-m-d'));

        if ($amount <= 0) {
            $this->json(['success'=>false,'message'=>'المبلغ يجب أن يكون أكبر من الصفر'],400);
        }

        // Verify not exceeding total debt
        $totalDebt = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(due_amount),0) FROM invoices
             WHERE customer_id=? AND status IN ('Unpaid','Partial')",
            [$customerId]
        );
        if ($amount > $totalDebt) {
            $this->json(['success'=>false,'message'=>"المبلغ ({$amount}) يتجاوز إجمالي الدين ({$totalDebt})"],422);
        }

        try {
            Database::beginTransaction();

            // Get unpaid invoices FIFO (oldest first)
            $invoices = Database::fetchAll(
                "SELECT id, due_amount FROM invoices
                 WHERE customer_id=? AND status IN ('Unpaid','Partial')
                 ORDER BY invoice_date ASC",
                [$customerId]
            );

            // Create settlement record (use driver from most recent trip or null)
            $lastDriverId = Database::fetchValue(
                "SELECT t.driver_id FROM invoices i JOIN trips t ON i.trip_id=t.id
                 WHERE i.customer_id=? ORDER BY i.invoice_date DESC LIMIT 1",
                [$customerId]
            );
            Database::query(
                "INSERT INTO driver_settlements (driver_id, total_amount_received, accountant_id) VALUES (?,?,?)",
                [$lastDriverId ?: null, $amount, Auth::id()]
            );
            $settlementId = (int) Database::lastInsertId();

            // Apply FIFO
            $remaining = $amount;
            foreach ($invoices as $inv) {
                if ($remaining <= 0) break;
                $allocate = min($remaining, (float)$inv['due_amount']);
                $remaining -= $allocate;

                Database::query(
                    "INSERT INTO invoice_settlements (settlement_id, invoice_id, amount_allocated) VALUES (?,?,?)",
                    [$settlementId, $inv['id'], $allocate]
                );

                $newDue = round((float)$inv['due_amount'] - $allocate, 2);
                $newStatus = $newDue <= 0 ? 'Paid' : 'Partial';
                Database::query(
                    "UPDATE invoices SET due_amount=?, paid_amount=paid_amount+?, status=? WHERE id=?",
                    [$newDue, $allocate, $newStatus, $inv['id']]
                );
            }

            // Update customer total_lifetime_paid
            Database::query(
                "UPDATE customers SET total_lifetime_paid=total_lifetime_paid+? WHERE id=?",
                [$amount, $customerId]
            );

            // Update customer account balance
            $customerAccountId = Database::fetchValue(
                "SELECT account_id FROM customers WHERE id=?", [$customerId]
            );
            if ($customerAccountId) {
                Database::query(
                    "UPDATE accounts SET current_balance=current_balance-? WHERE id=?",
                    [$amount, $customerAccountId]
                );
            }

            // Cash account
            Database::query(
                "UPDATE accounts SET current_balance=current_balance+? WHERE account_code='111'",
                [$amount]
            );

            // Journal entry
            $cashId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='111'");
            Database::query(
                "INSERT INTO journal_entries (description, reference_type, reference_id) VALUES (?,?,?)",
                ["تسديد دين زبون رقم #{$customerId} - مبلغ {$amount}", 'Payment', $settlementId]
            );
            $entryId = Database::lastInsertId();
            if ($cashId) {
                Database::query("INSERT INTO journal_details (entry_id,account_id,debit,credit) VALUES (?,?,?,0)",
                    [$entryId, $cashId, $amount]);
            }
            if ($customerAccountId) {
                Database::query("INSERT INTO journal_details (entry_id,account_id,debit,credit) VALUES (?,?,0,?)",
                    [$entryId, $customerAccountId, $amount]);
            }

            Database::commit();
            $this->json(['success'=>true,'message'=>'تم تسديد الدين بنجاح وتطبيق FIFO']);

        } catch (Exception $e) {
            Database::rollback();
            $this->json(['success'=>false,'message'=>$e->getMessage()],500);
        }
    }
}
