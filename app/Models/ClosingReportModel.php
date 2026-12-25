<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Analytics for store closings (Z-report / cash reconciliation).
 *
 * A closing row stores a snapshot of the shift:
 *  - opening_balance: cash carried forward from the previous closing
 *  - cashup: extra cash added to the store ledger
 *  - customer_payment: debt payments collected on previously closed sales
 *  - sale_total: cash collected from sales (walk-in sales + payments on current credit sales)
 *  - purchase_return_total: refunds received from suppliers
 *  - product_transfer_balance: payments received on outgoing product transfers
 *  - supplier_payment: payments made to suppliers
 *  - sale_return_total: refunds paid to customers
 *  - expense_total: operating expenses paid
 *  - cash_in_hand: physical cash counted in the drawer
 *  - closing_balance: expected cash minus counted cash (positive = shortage, negative = overage)
 */
class ClosingReportModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'store_closings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [];
    protected $useTimestamps    = false;

    private function closingQuery()
    {
        return $this->db->table('store_closings sc')
            ->select(
                'sc.*,
                 s.name AS store_name,
                 s.location AS store_location,
                 u.firstname AS user_firstname,
                 u.lastname AS user_lastname,
                 u.username AS user_username,
                 au.firstname AS approver_firstname,
                 au.lastname AS approver_lastname,
                 au.username AS approver_username'
            )
            ->join('stores s', 's.id=sc.store_id', 'left')
            ->join('users u', 'u.id=sc.user_id', 'left')
            ->join('users au', 'au.id=sc.approval_user_id', 'left');
    }

    private function decorateClosing(object $row): object
    {
        $numeric = [
            'opening_balance', 'stock_adjust_balance', 'product_transfer_balance',
            'customer_payment', 'supplier_payment', 'sale_total', 'sale_return_total',
            'purchase_return_total', 'expense_total', 'cash_in_hand', 'cashup', 'closing_balance',
        ];

        foreach ($numeric as $field) {
            $row->{$field} = (float) ($row->{$field} ?? 0);
        }

        $row->user_name = trim(($row->user_firstname ?? '') . ' ' . ($row->user_lastname ?? ''));
        if ($row->user_name === '') {
            $row->user_name = $row->user_username ?? 'Unknown user';
        }

        $row->approver_name = trim(($row->approver_firstname ?? '') . ' ' . ($row->approver_lastname ?? ''));
        if ($row->approver_name === '') {
            $row->approver_name = $row->approver_username ?? null;
        }

        $row->other_inflows  = $row->cashup + $row->purchase_return_total + $row->product_transfer_balance;
        $row->other_outflows = $row->supplier_payment + $row->sale_return_total + $row->expense_total;
        $row->total_inflows  = $row->opening_balance + $row->sale_total + $row->customer_payment + $row->other_inflows;
        $row->total_outflows = $row->other_outflows;

        // Expected cash available is what the next closing carries forward.
        $row->expected_cash = $row->closing_balance + $row->cash_in_hand;
        $row->counted_cash  = $row->cash_in_hand;
        $row->variance      = $row->counted_cash - $row->expected_cash; // positive = over, negative = short
        $row->variance_abs  = abs($row->variance);

        return $row;
    }

    /**
     * Closing records in a period, decorated with reconciliation figures.
     *
     * @return list<object>
     */
    public function getClosings(string $from, string $to, ?int $storeId = null): array
    {
        $builder = $this->closingQuery()
            ->where('sc.created_at >=', $from . ' 00:00:00')
            ->where('sc.created_at <=', $to . ' 23:59:59')
            ->orderBy('sc.created_at', 'DESC')
            ->orderBy('sc.id', 'DESC');

        if ($storeId) {
            $builder->where('sc.store_id', $storeId);
        }

        $rows = $builder->get()->getResult();

        foreach ($rows as $row) {
            $this->decorateClosing($row);
        }

        return $rows;
    }

    public function getClosing(int $id): ?object
    {
        $row = $this->closingQuery()->where('sc.id', $id)->get()->getRowObject();

        return $row ? $this->decorateClosing($row) : null;
    }

    /**
     * Aggregate of the stored closing snapshots.
     */
    public function getPeriodSnapshotSummary(array $closingIds): object
    {
        if ($closingIds === []) {
            return (object) [
                'closings_count' => 0, 'pending_count' => 0, 'approved_count' => 0,
                'dispute_count' => 0, 'with_variance_count' => 0,
                'opening_balance' => 0.0, 'cashup' => 0.0, 'customer_payment' => 0.0,
                'sale_total' => 0.0, 'purchase_return_total' => 0.0,
                'product_transfer_balance' => 0.0, 'supplier_payment' => 0.0,
                'sale_return_total' => 0.0, 'expense_total' => 0.0,
                'stock_adjust_balance' => 0.0, 'cash_in_hand' => 0.0,
                'closing_balance' => 0.0, 'expected_cash' => 0.0, 'variance' => 0.0,
                'other_inflows' => 0.0, 'other_outflows' => 0.0,
            ];
        }

        $row = $this->db->table('store_closings')
            ->select(
                "COUNT(*) AS closings_count,
                 COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
                 COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_count,
                 COALESCE(SUM(CASE WHEN status = 'dispute' THEN 1 ELSE 0 END), 0) AS dispute_count,
                 COALESCE(SUM(CASE WHEN ABS(closing_balance) > 0.005 THEN 1 ELSE 0 END), 0) AS with_variance_count,
                 COALESCE(SUM(opening_balance), 0) AS opening_balance,
                 COALESCE(SUM(cashup), 0) AS cashup,
                 COALESCE(SUM(customer_payment), 0) AS customer_payment,
                 COALESCE(SUM(sale_total), 0) AS sale_total,
                 COALESCE(SUM(purchase_return_total), 0) AS purchase_return_total,
                 COALESCE(SUM(product_transfer_balance), 0) AS product_transfer_balance,
                 COALESCE(SUM(supplier_payment), 0) AS supplier_payment,
                 COALESCE(SUM(sale_return_total), 0) AS sale_return_total,
                 COALESCE(SUM(expense_total), 0) AS expense_total,
                 COALESCE(SUM(stock_adjust_balance), 0) AS stock_adjust_balance,
                 COALESCE(SUM(cash_in_hand), 0) AS cash_in_hand,
                 COALESCE(SUM(closing_balance), 0) AS closing_balance",
                false
            )
            ->whereIn('id', $closingIds)
            ->get()
            ->getRowArray() ?? [];

        $summary = (object) $row;

        foreach ([
            'closings_count', 'pending_count', 'approved_count', 'dispute_count', 'with_variance_count',
        ] as $intField) {
            $summary->{$intField} = (int) ($summary->{$intField} ?? 0);
        }

        foreach ([
            'opening_balance', 'cashup', 'customer_payment', 'sale_total', 'purchase_return_total',
            'product_transfer_balance', 'supplier_payment', 'sale_return_total', 'expense_total',
            'stock_adjust_balance', 'cash_in_hand', 'closing_balance',
        ] as $floatField) {
            $summary->{$floatField} = (float) ($summary->{$floatField} ?? 0);
        }

        $summary->other_inflows  = $summary->cashup + $summary->purchase_return_total + $summary->product_transfer_balance;
        $summary->other_outflows = $summary->supplier_payment + $summary->sale_return_total + $summary->expense_total;
        $summary->expected_cash  = $summary->closing_balance + $summary->cash_in_hand;
        $summary->variance       = $summary->cash_in_hand - $summary->expected_cash;

        return $summary;
    }

    /**
     * Transaction-level sales / profit figures for the given closings.
     */
    public function getSalesBreakdown(array $closingIds): object
    {
        $empty = (object) [
            'gross_sales' => 0.0, 'sales_returns' => 0.0, 'net_sales' => 0.0,
            'discounts' => 0.0, 'tax' => 0.0, 'net_revenue' => 0.0,
            'cogs' => 0.0, 'gross_profit' => 0.0, 'margin' => 0.0,
            'sales_count' => 0, 'returns_count' => 0, 'qty_sold' => 0.0, 'avg_sale' => 0.0,
        ];

        if ($closingIds === []) {
            return $empty;
        }

        $sales = $this->db->table('sales s')
            ->select(
                'COALESCE(SUM(s.total_amount), 0) AS gross_sales,
                 COUNT(*) AS sales_count,
                 COALESCE(SUM(s.discount), 0) AS order_discount',
                false
            )
            ->whereIn('s.store_closing_id', $closingIds)
            ->where('s.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $items = $this->db->table('sales s')
            ->join('sales_items si', 'si.sale_id=s.id')
            ->select(
                'COALESCE(SUM(si.qty), 0) AS qty,
                 COALESCE(SUM(si.discount * si.qty), 0) AS item_discount,
                 COALESCE(SUM((si.tax / 100) * si.unit_price * si.qty), 0) AS tax,
                 COALESCE(SUM(si.unit_cost * si.qty), 0) AS cogs',
                false
            )
            ->whereIn('s.store_closing_id', $closingIds)
            ->where('s.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $returns = $this->db->table('sales_returns sr')
            ->select('COALESCE(SUM(sr.total_amount), 0) AS sales_returns, COUNT(*) AS returns_count', false)
            ->whereIn('sr.store_closing_id', $closingIds)
            ->where('sr.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $returnItems = $this->db->table('sales_returns sr')
            ->join('sales_returns_items sri', 'sri.sales_return_id=sr.id')
            ->select(
                'COALESCE(SUM(sri.qty), 0) AS qty,
                 COALESCE(SUM((sri.tax / 100) * sri.unit_price * sri.qty), 0) AS tax,
                 COALESCE(SUM(sri.unit_cost * sri.qty), 0) AS cogs',
                false
            )
            ->whereIn('sr.store_closing_id', $closingIds)
            ->where('sr.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $grossSales   = (float) ($sales['gross_sales'] ?? 0);
        $salesReturns = (float) ($returns['sales_returns'] ?? 0);
        $netSales     = $grossSales - $salesReturns;

        $tax  = (float) ($items['tax'] ?? 0) - (float) ($returnItems['tax'] ?? 0);
        $cogs = (float) ($items['cogs'] ?? 0) - (float) ($returnItems['cogs'] ?? 0);
        $netRevenue  = $netSales - $tax;
        $grossProfit = $netRevenue - $cogs;
        $qtySold = (float) ($items['qty'] ?? 0) - (float) ($returnItems['qty'] ?? 0);

        $salesCount = (int) ($sales['sales_count'] ?? 0);

        return (object) [
            'gross_sales'   => $grossSales,
            'sales_returns' => $salesReturns,
            'net_sales'     => $netSales,
            'discounts'     => (float) ($sales['order_discount'] ?? 0) + (float) ($items['item_discount'] ?? 0),
            'tax'           => $tax,
            'net_revenue'   => $netRevenue,
            'cogs'          => $cogs,
            'gross_profit'  => $grossProfit,
            'margin'        => $netRevenue > 0.0000001 ? ($grossProfit / $netRevenue) * 100 : 0.0,
            'sales_count'   => $salesCount,
            'returns_count' => (int) ($returns['returns_count'] ?? 0),
            'qty_sold'      => $qtySold,
            'avg_sale'      => $salesCount > 0 ? $grossSales / $salesCount : 0.0,
        ];
    }

    /**
     * Collections grouped by payment method (sales collections, debt payments, refunds).
     *
     * @return list<object>
     */
    public function getPaymentBreakdown(array $closingIds): array
    {
        $labels = ['cash' => 'Cash', 'momo' => 'Mobile Money (MoMo)', 'debit' => 'Card / Debit'];
        $methods = [];

        foreach ($labels as $key => $label) {
            $methods[$key] = [
                'method' => $key, 'label' => $label,
                'walkin_sales' => 0.0, 'customer_sales' => 0.0, 'sales_collected' => 0.0,
                'debt_collections' => 0.0, 'total_collected' => 0.0,
                'refunds' => 0.0, 'net_collected' => 0.0,
                'walkin_invoices' => 0, 'debt_payments_count' => 0,
            ];
        }

        if ($closingIds === []) {
            return [];
        }

        $idList = implode(',', array_map('intval', $closingIds));

        $walkinRows = $this->db->table('sales s')
            ->select('s.payment_type, COUNT(*) AS invoices, COALESCE(SUM(s.total_amount), 0) AS total', false)
            ->whereIn('s.store_closing_id', $closingIds)
            ->where('s.order_status', 'completed')
            ->where('s.type', 'walk-in-customer')
            ->groupBy('s.payment_type')
            ->get()->getResultArray();

        $customerRows = $this->db->query(
            "SELECT cl.payment_type,
                    COALESCE(SUM(CASE WHEN s.store_closing_id IN ($idList) THEN cl.credit ELSE 0 END), 0) AS sale_collections,
                    COALESCE(SUM(CASE WHEN s.store_closing_id IS NULL OR s.store_closing_id NOT IN ($idList) THEN cl.credit ELSE 0 END), 0) AS debt_collections,
                    COUNT(*) AS debt_payments_count
             FROM customer_ledgers cl
             INNER JOIN sales s ON s.id = cl.sale_id
             WHERE cl.store_closing_id IN ($idList) AND cl.ledger_type = 'sales'
             GROUP BY cl.payment_type"
        )->getResultArray();

        $returnRows = $this->db->table('sales_returns sr')
            ->select('sr.payment_type, COALESCE(SUM(sr.paid), 0) AS refunds', false)
            ->whereIn('sr.store_closing_id', $closingIds)
            ->where('sr.order_status', 'completed')
            ->groupBy('sr.payment_type')
            ->get()->getResultArray();

        $ensure = static function (string $method) use (&$methods, $labels): void {
            if (! isset($methods[$method])) {
                $methods[$method] = [
                    'method' => $method,
                    'label' => $labels[$method] ?? ucfirst($method),
                    'walkin_sales' => 0.0, 'customer_sales' => 0.0, 'sales_collected' => 0.0,
                    'debt_collections' => 0.0, 'total_collected' => 0.0,
                    'refunds' => 0.0, 'net_collected' => 0.0,
                    'walkin_invoices' => 0, 'debt_payments_count' => 0,
                ];
            }
        };

        foreach ($walkinRows as $row) {
            $method = (string) ($row['payment_type'] ?? 'cash');
            $ensure($method);
            $methods[$method]['walkin_sales'] += (float) $row['total'];
            $methods[$method]['walkin_invoices'] += (int) $row['invoices'];
        }

        foreach ($customerRows as $row) {
            $method = (string) ($row['payment_type'] ?? 'cash');
            $ensure($method);
            $methods[$method]['customer_sales'] += (float) $row['sale_collections'];
            $methods[$method]['debt_collections'] += (float) $row['debt_collections'];
            $methods[$method]['debt_payments_count'] += (int) $row['debt_payments_count'];
        }

        foreach ($returnRows as $row) {
            $method = (string) ($row['payment_type'] ?? 'cash');
            $ensure($method);
            $methods[$method]['refunds'] += (float) $row['refunds'];
        }

        $result = [];
        foreach ($methods as $method) {
            $method['sales_collected'] = $method['walkin_sales'] + $method['customer_sales'];
            $method['total_collected'] = $method['sales_collected'] + $method['debt_collections'];
            $method['net_collected']   = $method['total_collected'] - $method['refunds'];
            $result[] = (object) $method;
        }

        usort($result, static fn ($a, $b) => $b->total_collected <=> $a->total_collected);

        return $result;
    }

    /**
     * Expenses by category / sub-category for the given closings.
     *
     * @return list<object>
     */
    public function getExpenseBreakdown(array $closingIds): array
    {
        if ($closingIds === []) {
            return [];
        }

        return $this->db->table('expenses e')
            ->join('expense_categories ec', 'ec.id=e.expense_category_id', 'left')
            ->join('expense_subcategories esc', 'esc.id=e.expense_subcategory_id', 'left')
            ->select(
                "COALESCE(MAX(ec.label), 'Uncategorised') AS category,
                 COALESCE(MAX(esc.label), '') AS subcategory,
                 COUNT(*) AS transactions,
                 COALESCE(SUM(e.amount), 0) AS total",
                false
            )
            ->whereIn('e.store_closing_id', $closingIds)
            ->where('e.deleted_at', null)
            ->groupBy(['ec.id', 'esc.id'])
            ->orderBy('total', 'DESC')
            ->get()->getResult();
    }

    /**
     * Purchases, purchase returns and supplier payments for the given closings.
     */
    public function getPurchaseBreakdown(array $closingIds): object
    {
        $empty = (object) [
            'gross_purchases' => 0.0, 'purchase_returns' => 0.0, 'net_purchases' => 0.0,
            'supplier_payments' => 0.0, 'purchase_count' => 0, 'returns_count' => 0,
        ];

        if ($closingIds === []) {
            return $empty;
        }

        $purchases = $this->db->table('purchases p')
            ->select('COALESCE(SUM(p.total_amount), 0) AS gross_purchases, COUNT(*) AS purchase_count', false)
            ->whereIn('p.store_closing_id', $closingIds)
            ->where('p.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $returns = $this->db->table('purchase_returns pr')
            ->select('COALESCE(SUM(pr.total_amount), 0) AS purchase_returns, COUNT(*) AS returns_count', false)
            ->whereIn('pr.store_closing_id', $closingIds)
            ->where('pr.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $ledger = $this->db->table('supplier_ledgers sl')
            ->select('COALESCE(SUM(sl.debit), 0) AS supplier_payments', false)
            ->whereIn('sl.store_closing_id', $closingIds)
            ->where('sl.ledger_type', 'purchases')
            ->get()->getRowArray() ?? [];

        $gross = (float) ($purchases['gross_purchases'] ?? 0);
        $returnsTotal = (float) ($returns['purchase_returns'] ?? 0);

        return (object) [
            'gross_purchases'   => $gross,
            'purchase_returns'  => $returnsTotal,
            'net_purchases'     => $gross - $returnsTotal,
            'supplier_payments' => (float) ($ledger['supplier_payments'] ?? 0),
            'purchase_count'    => (int) ($purchases['purchase_count'] ?? 0),
            'returns_count'     => (int) ($returns['returns_count'] ?? 0),
        ];
    }

    /**
     * Stock adjustments, transfers and current inventory value.
     */
    public function getStockMovement(array $closingIds, ?int $storeId = null): object
    {
        $adjustments = ['adjustment_count' => 0, 'adjustment_value' => 0.0];
        $transfers   = ['transfer_count' => 0, 'transfer_value' => 0.0, 'transfer_paid' => 0.0];

        if ($closingIds !== []) {
            $adjustments = $this->db->table('stock_adjustments sa')
                ->select('COUNT(*) AS adjustment_count, COALESCE(SUM(sa.total_amount), 0) AS adjustment_value', false)
                ->whereIn('sa.store_closing_id', $closingIds)
                ->get()->getRowArray() ?? $adjustments;

            $transfers = $this->db->table('product_transfers pt')
                ->select(
                    'COUNT(*) AS transfer_count,
                     COALESCE(SUM(pt.total_amount), 0) AS transfer_value,
                     COALESCE(SUM(pt.paid), 0) AS transfer_paid',
                    false
                )
                ->whereIn('pt.store_closing_id', $closingIds)
                ->get()->getRowArray() ?? $transfers;
        }

        $inventoryValue = (new ReportModel())->getInventoryValue($storeId);

        return (object) [
            'adjustment_count' => (int) ($adjustments['adjustment_count'] ?? 0),
            'adjustment_value' => (float) ($adjustments['adjustment_value'] ?? 0),
            'transfer_count'   => (int) ($transfers['transfer_count'] ?? 0),
            'transfer_value'   => (float) ($transfers['transfer_value'] ?? 0),
            'transfer_paid'    => (float) ($transfers['transfer_paid'] ?? 0),
            'inventory_value'  => (float) $inventoryValue,
        ];
    }

    /**
     * Totals of transactions not yet assigned to any closing for a store.
     * These are the same figures the closing form uses, so the server can
     * recalculate totals instead of trusting submitted values.
     *
     * @return array<string, float|int>
     */
    public function getUnclosedActivity(int $storeId): array
    {
        $lastClosing = $this->db->table('store_closings')
            ->where('store_id', $storeId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowObject();

        $opening = $lastClosing
            ? (float) $lastClosing->closing_balance + (float) $lastClosing->cash_in_hand
            : 0.0;

        $cashup = (float) ($this->db->table('store_ledgers sl')
            ->select('COALESCE(SUM(sl.credit), 0) AS total', false)
            ->where('sl.store_closing_id', null)
            ->where('sl.store_id', $storeId)
            ->where('sl.deleted_at', null)
            ->get()->getRowArray()['total'] ?? 0);

        $customerPayment = (float) ($this->db->table('customer_ledgers cl')
            ->join('sales s', 's.id=cl.sale_id')
            ->select('COALESCE(SUM(cl.credit), 0) AS total', false)
            ->where('cl.store_closing_id', null)
            ->where('s.store_closing_id IS NOT NULL', null, false)
            ->where('cl.ledger_type', 'sales')
            ->where('cl.store_id', $storeId)
            ->get()->getRowArray()['total'] ?? 0);

        $walkinRow = $this->db->table('sales s')
            ->select('COALESCE(SUM(s.total_amount), 0) AS total, COUNT(*) AS cnt', false)
            ->where('s.store_closing_id', null)
            ->where('s.store_id', $storeId)
            ->where('s.order_status', 'completed')
            ->where('s.type', 'walk-in-customer')
            ->get()->getRowArray() ?? [];
        $walkin = (float) ($walkinRow['total'] ?? 0);

        $custRow = $this->db->table('customer_ledgers cl')
            ->join('sales s', 's.id=cl.sale_id')
            ->select('COALESCE(SUM(cl.credit), 0) AS total', false)
            ->where('cl.store_closing_id', null)
            ->where('s.store_closing_id', null)
            ->where('cl.ledger_type', 'sales')
            ->where('cl.store_id', $storeId)
            ->get()->getRowArray() ?? [];
        $cust = (float) ($custRow['total'] ?? 0);

        $saleTotal = $walkin + $cust;

        $saleReturns = (float) ($this->db->table('sales_returns sr')
            ->select('COALESCE(SUM(sr.paid), 0) AS total', false)
            ->where('sr.store_closing_id', null)
            ->where('sr.store_id', $storeId)
            ->where('sr.order_status', 'completed')
            ->get()->getRowArray()['total'] ?? 0);

        $supplierPayments = (float) ($this->db->table('supplier_ledgers sl')
            ->select('COALESCE(SUM(sl.debit), 0) AS total', false)
            ->where('sl.store_closing_id', null)
            ->where('sl.store_id', $storeId)
            ->where('sl.ledger_type', 'purchases')
            ->get()->getRowArray()['total'] ?? 0);

        $purchaseReturns = (float) ($this->db->table('purchase_returns pr')
            ->select('COALESCE(SUM(pr.paid), 0) AS total', false)
            ->where('pr.store_closing_id', null)
            ->where('pr.store_id', $storeId)
            ->where('pr.order_status', 'completed')
            ->get()->getRowArray()['total'] ?? 0);

        $expensesRow = $this->db->table('expenses e')
            ->select('COALESCE(SUM(e.amount), 0) AS total, COUNT(*) AS cnt', false)
            ->where('e.store_closing_id', null)
            ->where('e.store_id', $storeId)
            ->where('e.deleted_at', null)
            ->get()->getRowArray() ?? [];
        $expenses = (float) ($expensesRow['total'] ?? 0);

        $transfersRow = $this->db->table('product_transfers pt')
            ->select('COALESCE(SUM(pt.paid), 0) AS total, COUNT(*) AS cnt', false)
            ->where('pt.store_closing_id', null)
            ->where('pt.from_store_id', $storeId)
            ->where('pt.order_status', 'completed')
            ->get()->getRowArray() ?? [];
        $productTransferTotal = (float) ($transfersRow['total'] ?? 0);

        $adjustRow = $this->db->table('stock_adjustments sa')
            ->select('COALESCE(SUM(sa.total_amount), 0) AS total, COUNT(*) AS cnt', false)
            ->where('sa.store_closing_id', null)
            ->where('sa.store_id', $storeId)
            ->get()->getRowArray() ?? [];
        $stockAdjustTotal = (float) ($adjustRow['total'] ?? 0);

        $openSalesRow = $this->db->table('sales s')
            ->select('COALESCE(SUM(s.total_amount), 0) AS total, COUNT(*) AS cnt', false)
            ->where('s.store_closing_id', null)
            ->where('s.store_id', $storeId)
            ->where('s.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $openSalesReturnsRow = $this->db->table('sales_returns sr')
            ->select('COALESCE(SUM(sr.paid), 0) AS total, COUNT(*) AS cnt', false)
            ->where('sr.store_closing_id', null)
            ->where('sr.store_id', $storeId)
            ->where('sr.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $openPurchasesRow = $this->db->table('purchases p')
            ->select('COALESCE(SUM(p.total_amount), 0) AS total, COUNT(*) AS cnt', false)
            ->where('p.store_closing_id', null)
            ->where('p.store_id', $storeId)
            ->where('p.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $openPurchaseReturnsRow = $this->db->table('purchase_returns pr')
            ->select('COALESCE(SUM(pr.paid), 0) AS total, COUNT(*) AS cnt', false)
            ->where('pr.store_closing_id', null)
            ->where('pr.store_id', $storeId)
            ->where('pr.order_status', 'completed')
            ->get()->getRowArray() ?? [];

        $totalCustomerPayments = $customerPayment + $cust;

        $expectedCash = $opening + $cashup + $customerPayment + $saleTotal
            + $purchaseReturns + $productTransferTotal
            - $supplierPayments - $saleReturns - $expenses;

        return [
            'opening_balance'       => $opening,
            'cashup'                => $cashup,
            'customer_payment'      => $customerPayment,
            'walkin_sales'          => $walkin,
            'customer_sales_paid'   => $cust,
            'sale_total'            => $saleTotal,
            'sale_return_total'     => $saleReturns,
            'supplier_payment'      => $supplierPayments,
            'purchase_return_total' => $purchaseReturns,
            'expense_total'         => $expenses,
            'product_transfer_total' => $productTransferTotal,
            'stock_adjust_total'    => $stockAdjustTotal,
            'expected_cash'         => $expectedCash,

            // Detail for the "open activity" panel
            'open_sales_total'          => (float) ($openSalesRow['total'] ?? 0),
            'open_sales_count'          => (int) ($openSalesRow['cnt'] ?? 0),
            'open_customer_payments'    => $totalCustomerPayments,
            'open_sales_returns_total'  => (float) ($openSalesReturnsRow['total'] ?? 0),
            'open_sales_returns_count'  => (int) ($openSalesReturnsRow['cnt'] ?? 0),
            'open_purchases_total'      => (float) ($openPurchasesRow['total'] ?? 0),
            'open_purchases_count'      => (int) ($openPurchasesRow['cnt'] ?? 0),
            'open_purchase_returns_total' => (float) ($openPurchaseReturnsRow['total'] ?? 0),
            'open_purchase_returns_count' => (int) ($openPurchaseReturnsRow['cnt'] ?? 0),
            'open_expenses_total'       => $expenses,
            'open_expenses_count'       => (int) ($expensesRow['cnt'] ?? 0),
            'open_stock_adjust_total'   => $stockAdjustTotal,
            'open_stock_adjust_count'   => (int) ($adjustRow['cnt'] ?? 0),
            'open_transfers_total'      => $productTransferTotal,
            'open_transfers_count'      => (int) ($transfersRow['cnt'] ?? 0),
            'open_cashup_total'         => $cashup,
        ];
    }
}
