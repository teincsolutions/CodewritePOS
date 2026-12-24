<?php

namespace App\Controllers;

use App\Libraries\ReportPeriod;
use App\Models\PurchaseModel;
use App\Models\ReportModel;
use App\Models\SalesModel;
use App\Models\StoreModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $stores      = (new UserModel())->getMyStores();
        $storeModel  = new StoreModel();
        $settings    = service('settings');
        $context     = 'user:' . user_id();
        $activeStore = null;

        $requestedStore = $this->request->getVar('store') ?? $this->request->getVar('store_id');
        $requestedStore = is_scalar($requestedStore) ? (int) $requestedStore : 0;

        if ($requestedStore > 0) {
            $activeStore = $storeModel->where('id', $requestedStore)->where('status', 'opened')->first();
        }

        if (! $activeStore && $settings->get('App.DefaultStore', $context)) {
            $activeStore = $storeModel->where('id', $settings->get('App.DefaultStore', $context))
                ->where('status', 'opened')
                ->first();
        }

        if (! $activeStore) {
            $activeStore = $stores[0] ?? null;
        }

        $storeId     = $activeStore->id ?? null;
        $reportModel = new ReportModel();

        $period   = $this->request->getVar('period');
        $dateFrom = $this->request->getVar('date_from');
        $dateTo   = $this->request->getVar('date_to');

        $range = ReportPeriod::resolve(
            is_string($period) ? $period : null,
            is_string($dateFrom) ? $dateFrom : null,
            is_string($dateTo) ? $dateTo : null,
            'today'
        );

        $summary           = $reportModel->getRevenueSummary($range['from'], $range['to'], $storeId);
        $prevSummary       = $reportModel->getRevenueSummary($range['prev_from'], $range['prev_to'], $storeId);
        $purchases         = $reportModel->getPurchaseSummary($range['from'], $range['to'], $storeId);
        $prevPurchases     = $reportModel->getPurchaseSummary($range['prev_from'], $range['prev_to'], $storeId);
        $receivables       = (new SalesModel())->getDueAmount($storeId);
        $payables          = (new PurchaseModel())->getDueAmount($storeId);
        $debtCollected     = $reportModel->getDebtCollected($range['from'], $range['to'], $storeId);
        $prevDebtCollected = $reportModel->getDebtCollected($range['prev_from'], $range['prev_to'], $storeId);
        $inventoryValue    = $reportModel->getInventoryValue($storeId);

        $chartYearVar = $this->request->getVar('chart_year');
        $chartYear    = is_scalar($chartYearVar) && $chartYearVar ? (int) $chartYearVar : (int) date('Y');
        if ($chartYear < 2000 || $chartYear > (int) date('Y') + 1) {
            $chartYear = (int) date('Y');
        }

        $monthly    = $reportModel->getMonthlySalesPurchases($chartYear, $storeId);
        $maxMonthly = 0.0;
        foreach ($monthly as $month) {
            $maxMonthly = max($maxMonthly, (float) $month['sales'], (float) $month['purchases']);
        }

        $topProducts  = $reportModel->getTopProducts($range['from'], $range['to'], $storeId, 5);
        $topCustomers = $reportModel->getTopCustomers($range['from'], $range['to'], $storeId, 5);

        $data = [
            'title'              => 'Dashboard',
            'stores'             => $stores,
            'activeStore'        => $activeStore,
            'storeId'            => $storeId,
            'context'            => $context,
            'settings'           => $settings,
            'range'              => $range,
            'period'             => $range['period'],
            'summary'            => $summary,
            'prevSummary'        => $prevSummary,
            'purchases'          => $purchases,
            'prevPurchases'      => $prevPurchases,
            'receivables'        => $receivables,
            'payables'           => $payables,
            'debtCollected'      => $debtCollected,
            'prevDebtCollected'  => $prevDebtCollected,
            'inventoryValue'     => $inventoryValue,
            'chartYear'          => $chartYear,
            'chartYears'         => range((int) date('Y'), (int) date('Y') - 3),
            'monthly'            => $monthly,
            'maxMonthly'         => $maxMonthly,
            'topProducts'        => $topProducts,
            'topCustomers'       => $topCustomers,
        ];

        return view('dashboard', $data);
    }
}
