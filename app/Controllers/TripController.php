<?php
class TripController extends Controller {

    public function index(): void {
        Auth::require();
        $trips = Database::fetchAll(
            "SELECT t.id, t.trip_date, t.status, t.commission_amount,
                    d.name AS driver_name, tk.plate_number, tk.capacity_m3,
                    COUNT(i.id)           AS invoice_count,
                    COALESCE(SUM(i.net_amount),0)  AS total_sales,
                    COALESCE(SUM(i.paid_amount),0) AS total_paid,
                    COALESCE(SUM(i.due_amount),0)  AS total_due
             FROM trips t
             JOIN drivers d  ON t.driver_id = d.id
             JOIN trucks  tk ON t.truck_id  = tk.id
             LEFT JOIN invoices i ON i.trip_id = t.id
             GROUP BY t.id, t.trip_date, t.status, t.commission_amount, d.name, tk.plate_number, tk.capacity_m3
             ORDER BY t.trip_date DESC
             LIMIT 100"
        );
        $drivers  = Database::fetchAll("SELECT id, name FROM drivers WHERE is_active=1 ORDER BY name");
        $trucks   = Database::fetchAll("SELECT id, plate_number, capacity_m3 FROM trucks WHERE is_active=1 ORDER BY plate_number");
        $customers= Database::fetchAll("SELECT id, name, phone, neighborhood FROM customers ORDER BY name");
        $waterPrice = (float) Database::setting('water_price_m3', 1000);

        $this->layout('trips.index', compact('trips','drivers','trucks','customers','waterPrice'));
    }

    public function store(): void {
        Auth::require();
        checkClosedPeriod(date('Y-m-d'));
        $driverId  = (int) $this->post('driver_id');
        $truckId   = (int) $this->post('truck_id');
        $commission= (float) $this->post('commission_amount', 0);

        Database::query(
            "INSERT INTO trips (driver_id, truck_id, commission_amount, status) VALUES (?,?,?,'Open')",
            [$driverId, $truckId, $commission]
        );
        $this->json(['success' => true, 'message' => 'تم إنشاء الرحلة بنجاح']);
    }

    public function settle(): void {
        Auth::require();
        checkClosedPeriod(date('Y-m-d'));
        $tripId  = (int) $this->post('trip_id');
        $entries = json_decode($this->post('entries', '[]'), true);

        if (empty($entries)) {
            $this->json(['success' => false, 'message' => 'لا توجد بيانات'], 400);
        }

        try {
            Database::beginTransaction();
            $waterPrice = (float) Database::setting('water_price_m3', 1000);

            foreach ($entries as $row) {
                $customerId  = (int) $row['customer_id'];
                $quantity    = (float) $row['quantity_m3'];
                $total       = isset($row['total_amount']) ? (float)$row['total_amount'] : round($quantity * $waterPrice, 2);
                $paid        = (float) ($row['paid_amount'] ?? 0);
                $due         = round($total - $paid, 2);
                $status      = $due <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');

                Database::query(
                    "INSERT INTO invoices
                     (trip_id, customer_id, quantity_m3, total_amount, net_amount, paid_amount, due_amount, status)
                     VALUES (?,?,?,?,?,?,?,?)",
                    [$tripId, $customerId, $quantity, $total, $total, $paid, max(0,$due), $status]
                );
                $invoiceId = (int) Database::lastInsertId();

                // Update portfolio
                Database::query(
                    "INSERT INTO driver_customer_portfolio (driver_id, customer_id, last_service_date, total_services_count)
                     SELECT driver_id, ?, CURRENT_DATE, 1 FROM trips WHERE id = ?
                     ON DUPLICATE KEY UPDATE
                       last_service_date = CURRENT_DATE,
                       total_services_count = total_services_count + 1",
                    [$customerId, $tripId]
                );

                // Journal entry for invoice
                $this->createInvoiceJournalEntry($invoiceId, $customerId, $total, $paid, $due);
            }

            // Settlement record
            $totalReceived = array_sum(array_column($entries, 'paid_amount'));
            if ($totalReceived > 0) {
                $tripDriverId = Database::fetchValue("SELECT driver_id FROM trips WHERE id=?", [$tripId]);
                Database::query(
                    "INSERT INTO driver_settlements (driver_id, total_amount_received, accountant_id) VALUES (?,?,?)",
                    [$tripDriverId, $totalReceived, Auth::id()]
                );
            }

            // Cash account update
            Database::query(
                "UPDATE accounts SET current_balance = current_balance + ? WHERE account_code = '111'",
                [$totalReceived]
            );

            Database::commit();
            $this->json(['success' => true, 'message' => 'تم تسجيل التحصيل بنجاح']);

        } catch (Exception $e) {
            Database::rollback();
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function close(): void {
        Auth::require();
        $tripId = (int) $this->post('trip_id');
        Database::query("UPDATE trips SET status='Closed' WHERE id=?", [$tripId]);
        $this->json(['success' => true, 'message' => 'تم إغلاق الرحلة']);
    }

    private function createInvoiceJournalEntry(int $invoiceId, int $customerId, float $total, float $paid, float $due): void {
        $customerAccountId = Database::fetchValue(
            "SELECT account_id FROM customers WHERE id=?", [$customerId]
        );
        $cashAccountId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='111'");
        $revenueAccountId = Database::fetchValue("SELECT id FROM accounts WHERE account_code='41'");

        Database::query(
            "INSERT INTO journal_entries (description, reference_type, reference_id) VALUES (?,?,?)",
            ["فاتورة بيع رقم #{$invoiceId}", 'Invoice', $invoiceId]
        );
        $entryId = (int) Database::lastInsertId();

        // Debit: Cash (paid)
        if ($paid > 0 && $cashAccountId) {
            Database::query(
                "INSERT INTO journal_details (entry_id, account_id, debit, credit) VALUES (?,?,?,0)",
                [$entryId, $cashAccountId, $paid]
            );
            Database::query("UPDATE accounts SET current_balance=current_balance+? WHERE id=?", [$paid, $cashAccountId]);
        }
        // Debit: Customer AR (due)
        if ($due > 0 && $customerAccountId) {
            Database::query(
                "INSERT INTO journal_details (entry_id, account_id, debit, credit) VALUES (?,?,?,0)",
                [$entryId, $customerAccountId, $due]
            );
            Database::query("UPDATE accounts SET current_balance=current_balance+? WHERE id=?", [$due, $customerAccountId]);
        }
        // Credit: Revenue
        if ($revenueAccountId) {
            Database::query(
                "INSERT INTO journal_details (entry_id, account_id, debit, credit) VALUES (?,?,0,?)",
                [$entryId, $revenueAccountId, $total]
            );
            Database::query("UPDATE accounts SET current_balance=current_balance+? WHERE id=?", [$total, $revenueAccountId]);
        }
    }
}
