<?php
class App {
    private array $routes = [];

    public function __construct() {
        $this->registerRoutes();
    }

    private function registerRoutes(): void {
        // Auth
        $this->add('GET',  '/',                  'AuthController',      'loginPage');
        $this->add('GET',  '/auth/login',         'AuthController',      'loginPage');
        $this->add('POST', '/auth/login',         'AuthController',      'login');
        $this->add('GET',  '/auth/logout',        'AuthController',      'logout');

        // Dashboard
        $this->add('GET',  '/dashboard',          'DashboardController', 'index');
        $this->add('GET',  '/api/dashboard/stats','DashboardController', 'stats');

        // Trips
        $this->add('GET',  '/trips',              'TripController',      'index');
        $this->add('POST', '/trips/store',        'TripController',      'store');
        $this->add('GET',  '/trips/open',         'TripController',      'openTrips');
        $this->add('POST', '/trips/settle',       'TripController',      'settle');
        $this->add('POST', '/trips/close',        'TripController',      'close');

        // Customers
        $this->add('GET',  '/customers',          'CustomerController',  'index');
        $this->add('POST', '/customers/store',    'CustomerController',  'store');
        $this->add('GET',  '/customers/show',     'CustomerController',  'show');
        $this->add('POST', '/customers/update',   'CustomerController',  'update');
        $this->add('GET',  '/api/customers/search','CustomerController', 'search');

        // Debt Settlement
        $this->add('POST', '/settlements/debt',   'SettlementController','debtSettle');
        $this->add('GET',  '/settlements',        'SettlementController','index');

        // Drivers
        $this->add('GET',  '/drivers',            'DriverController',    'index');
        $this->add('POST', '/drivers/store',      'DriverController',    'store');
        $this->add('POST', '/drivers/update',     'DriverController',    'update');

        // Trucks
        $this->add('GET',  '/trucks',             'TruckController',     'index');
        $this->add('POST', '/trucks/store',       'TruckController',     'store');

        // Expenses
        $this->add('GET',  '/expenses',           'ExpenseController',   'index');
        $this->add('POST', '/expenses/store',     'ExpenseController',   'store');

        // Inventory
        $this->add('GET',  '/inventory',          'InventoryController', 'index');
        $this->add('POST', '/inventory/purchase', 'InventoryController', 'purchase');
        $this->add('POST', '/inventory/issue',    'InventoryController', 'issue');

        // Accounting
        $this->add('GET',  '/accounting/chart',   'AccountingController','chart');
        $this->add('GET',  '/accounting/journal', 'AccountingController','journal');

        // Reports
        $this->add('GET',  '/reports/sales',      'ReportController',    'sales');
        $this->add('GET',  '/reports/customers',  'ReportController',    'customers');
        $this->add('GET',  '/reports/drivers',    'ReportController',    'drivers');
        $this->add('GET',  '/reports/crm',        'ReportController',    'crm');

        // Settings
        $this->add('GET',  '/settings',                   'SettingsController', 'index');
        $this->add('POST', '/settings/update',            'SettingsController', 'update');
        $this->add('POST', '/settings/user/store',        'SettingsController', 'userStore');
        $this->add('POST', '/settings/user/password',     'SettingsController', 'userPassword');
        $this->add('POST', '/settings/user/toggle',       'SettingsController', 'userToggle');

        // Reports - Profitability
        $this->add('GET',  '/reports/profit',             'ReportController',   'profit');

        // Cash Closing
        $this->add('GET',  '/accounting/closing',       'CashClosingController',  'index');
        $this->add('POST', '/accounting/closing/store', 'CashClosingController',  'store');

        // Suppliers
        $this->add('GET',  '/suppliers',                'SupplierController',     'index');
        $this->add('POST', '/suppliers/store',          'SupplierController',     'store');
        $this->add('POST', '/suppliers/invoice/store',  'SupplierController',     'storeInvoice');
        $this->add('POST', '/suppliers/pay',            'SupplierController',     'pay');
    }

    private function add(string $method, string $uri, string $controller, string $action): void {
        $this->routes[] = compact('method', 'uri', 'controller', 'action');
    }

    public function run(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = strtok($_SERVER['REQUEST_URI'], '?');
        $uri    = '/' . trim($uri, '/');
        if ($uri === '//') $uri = '/';

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $route['uri'] === $uri) {
                // Try individual file first, then OtherControllers.php, then Phase2Controllers.php
                $controllerFile = APP_PATH . '/Controllers/' . $route['controller'] . '.php';
                $otherFile      = APP_PATH . '/Controllers/OtherControllers.php';
                $phase2File     = APP_PATH . '/Controllers/Phase2Controllers.php';
                if (file_exists($controllerFile)) {
                    require_once $controllerFile;
                } else {
                    if (file_exists($otherFile))  require_once $otherFile;
                    if (file_exists($phase2File)) require_once $phase2File;
                    if (!class_exists($route['controller'])) {
                        http_response_code(500);
                        exit("Controller not found: " . $route['controller']);
                    }
                }
                $ctrl = new $route['controller']();
                $ctrl->{$route['action']}();
                return;
            }
        }

        http_response_code(404);
        require APP_PATH . '/Views/errors/404.php';
    }
}
