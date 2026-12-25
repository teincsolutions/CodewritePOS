<?php

namespace App\Controllers;

use App\Libraries\ReportPeriod;
use App\Models\ClosingReportModel;
use App\Models\StoreClosingModel;
use App\Models\StoreModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Response;
use Config\Database;
use Throwable;

class ClosingController extends BaseController
{
    public function index(): string
    {
        $stores = (new UserModel())->getMyStores();

        $data = [
            'title'    => 'Closing List',
            'context'  => 'user:' . user_id(),
            'settings' => service('settings'),
            'stores'   => $stores,
        ];

        return view('pages/closing/list_closing', $data);
    }

    public function show($id = null): string
    {
        $closingModel = new StoreClosingModel();
        $closing = $closingModel->where('id', $id)->first();

        if (! $closing) {
            throw PageNotFoundException::forPageNotFound('Closing Record Not Found!');
        }

        return view('pages/closing/show_closing', [
            'closing' => $closing,
            'title'   => 'Details of Closing',
        ]);
    }

    /**
     * Thermal/pos receipt payload for a single closing.
     */
    public function print($id)
    {
        $model = new StoreClosingModel();
        $res = [
            'status'  => false,
            'data'    => null,
            'message' => 'Invoice not found!',
        ];
        $report = $model->where('id', $id)->first();

        if ($report) {
            $res = array_merge($res, [
                'status'  => true,
                'data'    => $report,
                'receipt' => view('pages/closing/closing_receipt', ['report' => $report]),
                'message' => 'Invoice found!',
            ]);
        }

        return $this->response->setJSON($res);
    }

    /**
     * Closing & cash reconciliation report for a period and store.
     */
    public function report(): string
    {
        $stores  = (new UserModel())->getMyStores();
        $allowed = array_map(static fn ($store) => (int) $store->id, $stores);

        $storeVar = $this->request->getVar('store_id');
        $storeId  = is_scalar($storeVar) ? (int) $storeVar : 0;
        if ($storeId > 0 && ! in_array($storeId, $allowed, true)) {
            $storeId = 0;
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

        $reportModel = new ClosingReportModel();

        $closings = $reportModel->getClosings($range['from'], $range['to'], $storeId > 0 ? $storeId : null);
        $closingIds = array_map(static fn ($closing) => (int) $closing->id, $closings);

        $summary     = $reportModel->getPeriodSnapshotSummary($closingIds);
        $sales       = $reportModel->getSalesBreakdown($closingIds);
        $expenses    = $reportModel->getExpenseBreakdown($closingIds);
        $payments    = $reportModel->getPaymentBreakdown($closingIds);
        $purchases   = $reportModel->getPurchaseBreakdown($closingIds);
        $stock       = $reportModel->getStockMovement($closingIds, $storeId > 0 ? $storeId : null);

        $expensesTotal = 0.0;
        foreach ($expenses as $expense) {
            $expensesTotal += (float) $expense->total;
        }
        $netProfit = (float) $sales->gross_profit - $expensesTotal;

        // Select the closing shown in the Z-report section.
        $closingVar = $this->request->getVar('closing_id');
        $selectedClosingId = is_scalar($closingVar) ? (int) $closingVar : 0;
        $selectedClosing = null;

        if ($selectedClosingId > 0) {
            foreach ($closings as $closing) {
                if ((int) $closing->id === $selectedClosingId) {
                    $selectedClosing = $closing;
                    break;
                }
            }

            if (! $selectedClosing) {
                $candidate = $reportModel->getClosing($selectedClosingId);
                if ($candidate && ($storeId === 0 || (int) $candidate->store_id === $storeId)) {
                    $selectedClosing = $candidate;
                }
            }
        }

        if (! $selectedClosing && $closings !== []) {
            $selectedClosing = $closings[0];
        }

        $detail = null;
        if ($selectedClosing) {
            $detailIds = [(int) $selectedClosing->id];
            $detailSales = $reportModel->getSalesBreakdown($detailIds);
            $detailExpenses = $reportModel->getExpenseBreakdown($detailIds);
            $detailExpensesTotal = 0.0;
            foreach ($detailExpenses as $expense) {
                $detailExpensesTotal += (float) $expense->total;
            }

            $detail = [
                'closing'        => $selectedClosing,
                'sales'          => $detailSales,
                'payments'       => $reportModel->getPaymentBreakdown($detailIds),
                'expenses'       => $detailExpenses,
                'expenses_total' => $detailExpensesTotal,
                'purchases'      => $reportModel->getPurchaseBreakdown($detailIds),
                'stock'          => $reportModel->getStockMovement($detailIds, (int) $selectedClosing->store_id),
                'net_profit'     => (float) $detailSales->gross_profit - $detailExpensesTotal,
            ];
        }

        $open = $storeId > 0 ? $reportModel->getUnclosedActivity($storeId) : null;

        return view('pages/reports/closing_report', [
            'title'            => 'Closing Report',
            'context'          => 'user:' . user_id(),
            'settings'         => service('settings'),
            'stores'           => $stores,
            'selectedStoreId'  => $storeId > 0 ? $storeId : null,
            'range'            => $range,
            'period'           => $range['period'],
            'closings'         => $closings,
            'summary'          => $summary,
            'sales'            => $sales,
            'expenses'         => $expenses,
            'expensesTotal'    => $expensesTotal,
            'netProfit'        => $netProfit,
            'payments'         => $payments,
            'purchases'        => $purchases,
            'stock'            => $stock,
            'detail'           => $detail,
            'open'             => $open,
            'selectedClosingId' => $selectedClosing ? (int) $selectedClosing->id : null,
        ]);
    }

    /**
     * Closing form. All figures are calculated from unclosed transactions.
     */
    public function store(): string
    {
        $storeModel = new StoreModel();
        $storeVar   = $this->request->getVar('store_id');
        $storeId    = is_scalar($storeVar) ? (int) $storeVar : 0;

        $stores  = (new UserModel())->getMyStores();
        $allowed = array_map(static fn ($store) => (int) $store->id, $stores);

        $store = null;
        if ($storeId > 0 && in_array($storeId, $allowed, true)) {
            $store = $storeModel->where('id', $storeId)->first();
        }

        $data = [
            'stores' => $stores,
            'title'  => 'Store Closing',
        ];

        if ($store) {
            $activity = (new ClosingReportModel())->getUnclosedActivity((int) $store->id);

            $data = array_merge($data, [
                'store'                     => $store,
                'opening_balance'           => $activity['opening_balance'],
                'cashup'                    => $activity['cashup'],
                'expense_total'             => $activity['expense_total'],
                'customer_payment'          => $activity['customer_payment'],
                'supplier_payment'          => $activity['supplier_payment'],
                'sale_total'                => $activity['sale_total'],
                'product_transfer_balance'  => $activity['product_transfer_total'],
                'product_transfer_total'    => $activity['product_transfer_total'],
                'sale_return_total'         => $activity['sale_return_total'],
                'purchase_return_total'     => $activity['purchase_return_total'],
                'stock_adjust_total'        => $activity['stock_adjust_total'],
                'expected_cash'             => $activity['expected_cash'],
            ]);
        }

        return view('pages/closing/store', $data);
    }

    /**
     * Create a closing. Totals are recalculated server-side from the database
     * and every unclosed transaction for the store is attached to the closing.
     */
    public function save()
    {
        if (! auth()->user()->can('closing.create')) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => "Don't have permission to create this record!",
            ]);
        }

        $inputs = $this->request->getVar();

        $storeVar = $inputs['store_id'] ?? null;
        $storeId  = is_scalar($storeVar) ? (int) $storeVar : 0;

        $cashVar = $inputs['cash_in_hand'] ?? null;
        if (! is_scalar($cashVar) || ! is_numeric($cashVar) || (float) $cashVar < 0) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Enter a valid cash counted amount.',
            ]);
        }
        $cashInHand = round((float) $cashVar, 2);

        $stores  = (new UserModel())->getMyStores();
        $allowed = array_map(static fn ($store) => (int) $store->id, $stores);
        if ($storeId <= 0 || ! in_array($storeId, $allowed, true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Select a valid store.',
            ]);
        }

        $res = [
            'status'  => false,
            'data'    => null,
            'message' => null,
            'input'   => $inputs,
        ];

        $db = Database::connect();
        $this->db = $db;

        try {
            $db->transException(true)->transStart();

            $activity = (new ClosingReportModel())->getUnclosedActivity($storeId);

            $openingBalance = round((float) $activity['opening_balance'], 2);
            $cashup         = round((float) $activity['cashup'], 2);
            $customerPay    = round((float) $activity['customer_payment'], 2);
            $saleTotal      = round((float) $activity['sale_total'], 2);
            $purchaseReturn = round((float) $activity['purchase_return_total'], 2);
            $transferPay    = round((float) $activity['product_transfer_total'], 2);
            $supplierPay    = round((float) $activity['supplier_payment'], 2);
            $salesReturn    = round((float) $activity['sale_return_total'], 2);
            $expenseTotal   = round((float) $activity['expense_total'], 2);
            $stockAdjust    = round((float) $activity['stock_adjust_total'], 2);

            $totalInflows  = $openingBalance + $cashup + $customerPay + $saleTotal + $purchaseReturn + $transferPay;
            $totalOutflows = $supplierPay + $salesReturn + $expenseTotal + $cashInHand;
            $closingBalance = round($totalInflows - $totalOutflows, 2);

            $closingData = [
                'store_id'                 => $storeId,
                'opening_balance'          => $openingBalance,
                'stock_adjust_balance'     => $stockAdjust,
                'product_transfer_balance' => $transferPay,
                'customer_payment'         => $customerPay,
                'supplier_payment'         => $supplierPay,
                'sale_total'               => $saleTotal,
                'sale_return_total'        => $salesReturn,
                'purchase_return_total'    => $purchaseReturn,
                'expense_total'            => $expenseTotal,
                'cash_in_hand'             => $cashInHand,
                'cashup'                   => $cashup,
                'closing_balance'          => $closingBalance,
                'status'                   => 'pending',
                'user_id'                  => auth()->user()->id,
            ];

            $model = new StoreClosingModel();
            $id = $model->insert($closingData, true);

            if (! $id) {
                throw new DatabaseException('Closing could not be saved.');
            }

            $link = ['store_closing_id' => $id];

            $db->table('sales')
                ->where('store_closing_id', null)
                ->where('store_id', $storeId)
                ->where('order_status', 'completed')
                ->update($link);

            $db->table('sales_returns')
                ->where('store_closing_id', null)
                ->where('store_id', $storeId)
                ->where('order_status', 'completed')
                ->update($link);

            $db->table('purchases')
                ->where('store_closing_id', null)
                ->where('store_id', $storeId)
                ->where('order_status', 'completed')
                ->update($link);

            $db->table('purchase_returns')
                ->where('store_closing_id', null)
                ->where('store_id', $storeId)
                ->where('order_status', 'completed')
                ->update($link);

            $db->table('expenses')
                ->where('store_closing_id', null)
                ->where('store_id', $storeId)
                ->where('deleted_at', null)
                ->update($link);

            $db->table('product_transfers')
                ->where('store_closing_id', null)
                ->where('from_store_id', $storeId)
                ->where('order_status', 'completed')
                ->update($link);

            foreach (['customer_ledgers', 'supplier_ledgers', 'store_ledgers', 'stock_adjustments'] as $table) {
                $db->table($table)
                    ->where('store_closing_id', null)
                    ->where('store_id', $storeId)
                    ->update($link);
            }

            $db->transComplete();

            if ($db->transStatus()) {
                $res = array_merge($res, [
                    'status'  => true,
                    'message' => 'Closing created successfully!',
                    'data'    => $model->find($id),
                ]);
            } else {
                $res['message'] = "Couldn't be created!";
            }
        } catch (Throwable $e) {
            $db->transRollback();
            $res['message'] = $e->getMessage();
        }

        return $this->response->setJSON($res);
    }

    public function update()
    {
        $model = new StoreClosingModel();
        $inputs = $this->request->getVar();
        if (auth()->user()) {
            $inputs['approval_user_id'] = auth()->user()->id;
        }
        $inputs['approved_at'] = ($inputs['status'] ?? null) === 'approved' ? date('Y-m-d H:i:s') : null;

        $id = $this->request->getPost('id');
        $res = [
            'status'  => false,
            'data'    => null,
            'message' => null,
            'input'   => $inputs,
        ];
        $closing = $model->where('id', $id)->first();

        if ($closing) {
            if (! auth()->user()->can('closing.approve')) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => "Don't have permission to approve this record!",
                ]);
            }

            if ($model->save($inputs)) {
                $res = array_merge($res, [
                    'status'  => true,
                    'message' => 'Status updated successfully!',
                    'data'    => $model->find($id),
                ]);
            } else {
                $res = array_merge($res, [
                    'status'  => false,
                    'message' => "Couldn't be updated!",
                ]);
            }
        }

        return $this->response->setJSON($res);
    }

    public function datatable(): Response
    {
        $inputs = $this->request->getVar();
        $model = new StoreClosingModel();

        return $this->response->setJSON(toDatatableResult($model, $inputs));
    }

    public function delete($id = null)
    {
        if (! auth()->user()->can('closing.delete')) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => "Don't have permission to delete this record!",
            ]);
        }

        $model = new StoreClosingModel();
        if ($model->delete($id)) {
            $res = [
                'status'  => true,
                'message' => 'Closing deleted successfully!',
            ];
        } else {
            $res = [
                'status'  => false,
                'message' => "Couldn't be deleted!",
            ];
        }

        return $this->response->setJSON($res);
    }
}
