<?php

namespace App\Controllers;

use App\Libraries\ReportPeriod;
use App\Models\PurchaseModel;
use App\Models\ReportModel;
use App\Models\SalesModel;
use App\Models\UserModel;

class ReportsController extends BaseController
{
    /**
     * Resolve the report filters (period + store) from the request.
     */
    private function filters(): array
    {
        $stores  = (new UserModel())->getMyStores();
        $allowed = array_map(static fn ($store) => (int) $store->id, $stores);

        $storeVar       = $this->request->getVar('store_id');
        $requestedStore = is_scalar($storeVar) ? (int) $storeVar : 0;
        if ($requestedStore > 0 && ! in_array($requestedStore, $allowed, true)) {
            $requestedStore = 0;
        }

        $period   = $this->request->getVar('period');
        $dateFrom = $this->request->getVar('date_from');
        $dateTo   = $this->request->getVar('date_to');

        $range = ReportPeriod::resolve(
            is_string($period) ? $period : null,
            is_string($dateFrom) ? $dateFrom : null,
            is_string($dateTo) ? $dateTo : null,
            'this_month'
        );

        return [
            'stores'  => $stores,
            'storeId' => $requestedStore > 0 ? $requestedStore : null,
            'range'   => $range,
            'context' => 'user:' . user_id(),
            'settings' => service('settings'),
        ];
    }

    private function commonViewData(array $context, array $extra = []): array
    {
        return array_merge([
            'stores'          => $context['stores'],
            'selectedStoreId' => $context['storeId'],
            'range'           => $context['range'],
            'period'          => $context['range']['period'],
            'context'         => $context['context'],
            'settings'        => $context['settings'],
        ], $extra);
    }

    /**
     * Reports hub: KPIs plus links to every report the user can access.
     */
    public function index(): string
    {
        $context = $this->filters();
        $range   = $context['range'];
        $storeId = $context['storeId'];

        $reportModel = new ReportModel();

        $summary = $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId);
        $prev    = $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId);

        $purchases     = $reportModel->getPurchaseSummary($range['from'], $range['to'], $storeId);
        $prevPurchases = $reportModel->getPurchaseSummary($range['prev_from'], $range['prev_to'], $storeId);

        $receivables    = (new SalesModel())->getDueAmount($storeId);
        $payables       = (new PurchaseModel())->getDueAmount($storeId);
        $inventoryValue = $reportModel->getInventoryValue($storeId);

        return view('pages/reports/index', $this->commonViewData($context, [
            'title'          => 'Reports Overview',
            'summary'        => $summary,
            'prevSummary'    => $prev,
            'purchases'      => $purchases,
            'prevPurchases'  => $prevPurchases,
            'receivables'    => $receivables,
            'payables'       => $payables,
            'inventoryValue' => $inventoryValue,
        ]));
    }

    /**
     * Revenue report: KPIs plus daily revenue, returns, COGS, expenses and profit.
     */
    public function revenue(): string
    {
        $context = $this->filters();
        $range   = $context['range'];
        $storeId = $context['storeId'];

        $reportModel = new ReportModel();
        $summary     = $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId);
        $prev        = $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId);
        $rows        = $reportModel->getRevenueByDay($range['from'], $range['to'], $storeId);

        return view('pages/reports/revenue', $this->commonViewData($context, [
            'title'       => 'Revenue Report',
            'summary'     => $summary,
            'prevSummary' => $prev,
            'rows'        => $rows,
        ]));
    }

    /**
     * Profit & Loss (income statement) with previous period comparison.
     */
    public function profit_loss(): string
    {
        $context = $this->filters();
        $range   = $context['range'];
        $storeId = $context['storeId'];

        $reportModel = new ReportModel();

        return view('pages/reports/profit_loss', $this->commonViewData($context, [
            'title'            => 'Profit & Loss',
            'summary'          => $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId),
            'prevSummary'      => $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId),
            'expenseBreakdown' => $reportModel->getExpenseBreakdown($range['from'], $range['to'], $storeId),
        ]));
    }

    /**
     * Expenses report: totals, category breakdown and daily trend.
     */
    public function expenses(): string
    {
        $context = $this->filters();
        $range   = $context['range'];
        $storeId = $context['storeId'];

        $reportModel = new ReportModel();

        return view('pages/reports/expenses', $this->commonViewData($context, [
            'title'       => 'Expenses Report',
            'summary'     => $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId),
            'prevSummary' => $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId),
            'breakdown'   => $reportModel->getExpenseBreakdown($range['from'], $range['to'], $storeId),
            'byDay'       => $reportModel->getExpensesByDay($range['from'], $range['to'], $storeId),
        ]));
    }

    /**
     * Sales performance: product profitability, top customers, payment methods
     * and cashier performance.
     */
    public function performance(): string
    {
        $context = $this->filters();
        $range   = $context['range'];
        $storeId = $context['storeId'];

        $reportModel = new ReportModel();

        return view('pages/reports/performance', $this->commonViewData($context, [
            'title'            => 'Sales Performance',
            'summary'          => $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId),
            'prevSummary'      => $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId),
            'topProducts'      => $reportModel->getTopProducts($range['from'], $range['to'], $storeId, 15),
            'topCustomers'     => $reportModel->getTopCustomers($range['from'], $range['to'], $storeId, 10),
            'paymentBreakdown' => $reportModel->getPaymentBreakdown($range['from'], $range['to'], $storeId),
            'salesByUser'      => $reportModel->getSalesByUser($range['from'], $range['to'], $storeId),
        ]));
    }
}
