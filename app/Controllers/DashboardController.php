<?php
class DashboardController extends Controller {

    public function index(): void {
        Auth::require();
        $data = $this->getDashboardData();
        $this->layout('dashboard.index', $data);
    }

    public function stats(): void {
        Auth::require();
        $this->json($this->getDashboardData());
    }

    private function getDashboardData(): array {
        // 1. رصيد الصندوق
        $cashBalance = (float) Database::fetchValue(
            "SELECT current_balance FROM accounts WHERE account_code = '111'"
        );

        // 2. مبيعات اليوم
        $todaySales = Database::fetchOne(
            "SELECT
                COALESCE(SUM(net_amount),0) AS total,
                COUNT(*)                    AS count
             FROM invoices
             WHERE DATE(invoice_date) = CURRENT_DATE"
        );

        // 3. المال المتطاير (مبالغ السائقين في الشارع)
        $floatingCash = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(i.paid_amount),0)
             FROM invoices i
             JOIN trips t ON i.trip_id = t.id
             WHERE t.status = 'Open'"
        );

        // 4. إجمالي المديونية
        $totalReceivables = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(due_amount),0) FROM invoices WHERE status IN ('Unpaid','Partial')"
        );

        // 5. الرحلات المفتوحة
        $openTrips = Database::fetchAll(
            "SELECT t.id, t.trip_date, t.commission_amount,
                    d.name AS driver_name, tk.plate_number,
                    COALESCE(SUM(i.net_amount),0) AS trip_sales
             FROM trips t
             JOIN drivers d  ON t.driver_id = d.id
             JOIN trucks  tk ON t.truck_id  = tk.id
             LEFT JOIN invoices i ON i.trip_id = t.id
             WHERE t.status = 'Open'
             GROUP BY t.id, t.trip_date, t.commission_amount, d.name, tk.plate_number
             ORDER BY t.trip_date ASC"
        );

        // 6. الزبائن الخاملون
        $inactiveDays = (int) Database::setting('inactive_days_alert', 7);
        $inactiveCustomers = Database::fetchAll(
            "SELECT c.name, c.phone, c.neighborhood,
                    MAX(i.invoice_date) AS last_order,
                    DATEDIFF(NOW(), MAX(i.invoice_date)) AS days_inactive
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id = c.id
             GROUP BY c.id, c.name, c.phone, c.neighborhood
             HAVING days_inactive >= ? OR last_order IS NULL
             ORDER BY days_inactive DESC
             LIMIT 10",
            [$inactiveDays]
        );

        // 7. بيانات الرسم البياني (7 أيام)
        $chartData = Database::fetchAll(
            "SELECT
                DATE(invoice_date)        AS day,
                SUM(net_amount)           AS sales,
                0                         AS expenses
             FROM invoices
             WHERE invoice_date >= DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY)
             GROUP BY DATE(invoice_date)
             ORDER BY day"
        );

        // 8. آخر 5 قيود
        $lastJournals = Database::fetchAll(
            "SELECT je.id, je.entry_date, je.description,
                    SUM(jd.debit) AS total_debit
             FROM journal_entries je
             LEFT JOIN journal_details jd ON jd.entry_id = je.id
             GROUP BY je.id, je.entry_date, je.description
             ORDER BY je.entry_date DESC
             LIMIT 5"
        );

        // 9. تنبيهات المخزون
        $lowStock = Database::fetchAll(
            "SELECT name, unit, current_stock, min_limit
             FROM items
             WHERE current_stock <= min_limit"
        );

        // 10. مبيعات + مصاريف هذا الشهر
        $monthSales = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(net_amount),0) FROM invoices
             WHERE MONTH(invoice_date)=MONTH(CURRENT_DATE) AND YEAR(invoice_date)=YEAR(CURRENT_DATE)"
        );
        $monthExpenses = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(amount),0) FROM expenses
             WHERE MONTH(expense_date)=MONTH(CURRENT_DATE) AND YEAR(expense_date)=YEAR(CURRENT_DATE)"
        );

        return compact(
            'cashBalance', 'todaySales', 'floatingCash', 'totalReceivables',
            'openTrips', 'inactiveCustomers', 'chartData', 'lastJournals',
            'lowStock', 'monthSales', 'monthExpenses'
        );
    }
}
