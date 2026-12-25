<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Central analytics queries used by the dashboard and reporting pages.
 *
 * Definitions used across the reports:
 *  - Gross Sales: invoice totals of completed sales (includes tax collected).
 *  - Sales Returns: invoice totals of completed sales returns.
 *  - Net Sales: Gross Sales minus Sales Returns.
 *  - Net Revenue: Net Sales minus tax collected (tax is a percentage stored
 *    on each sales item).
 *  - COGS: unit cost of items sold minus unit cost of items returned.
 *  - Gross Profit: Net Revenue minus COGS.
 *  - Net Profit: Gross Profit minus operating expenses.
 */
class ReportModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'sales';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [];

    protected $useTimestamps = false;

    private function salesQuery(string $from, string $to, ?int $storeId)
    {
        $builder = $this->db->table('sales s')
            ->where('s.order_status', 'completed')
            ->where('s.sales_date >=', $from)
            ->where('s.sales_date <=', $to);

        if ($storeId) {
            $builder->where('s.store_id', $storeId);
        }

        return $builder;
    }

    private function salesReturnsQuery(string $from, string $to, ?int $storeId)
    {
        $builder = $this->db->table('sales_returns sr')
            ->where('sr.order_status', 'completed')
            ->where('sr.return_date >=', $from)
            ->where('sr.return_date <=', $to);

        if ($storeId) {
            $builder->where('sr.store_id', $storeId);
        }

        return $builder;
    }

    private function expensesQuery(string $from, string $to, ?int $storeId)
    {
        $builder = $this->db->table('expenses e')
            ->where('e.deleted_at', null)
            ->where('e.expense_date >=', $from)
            ->where('e.expense_date <=', $to);

        if ($storeId) {
            $builder->where('e.store_id', $storeId);
        }

        return $builder;
    }

    private function purchasesQuery(string $from, string $to, ?int $storeId)
    {
        $builder = $this->db->table('purchases p')
            ->where('p.order_status', 'completed')
            ->where('p.purchase_date >=', $from)
            ->where('p.purchase_date <=', $to);

        if ($storeId) {
            $builder->where('p.store_id', $storeId);
        }

        return $builder;
    }

    private function purchaseReturnsQuery(string $from, string $to, ?int $storeId)
    {
        $builder = $this->db->table('purchase_returns pr')
            ->where('pr.order_status', 'completed')
            ->where('pr.return_date >=', $from)
            ->where('pr.return_date <=', $to);

        if ($storeId) {
            $builder->where('pr.store_id', $storeId);
        }

        return $builder;
    }

    private function salesItemMetricsQuery(string $from, string $to, ?int $storeId)
    {
        return $this->salesQuery($from, $to, $storeId)
            ->join('sales_items si', 'si.sale_id=s.id')
            ->select(
                'COALESCE(SUM((si.tax / 100) * si.unit_price * si.qty), 0) AS tax,
                 COALESCE(SUM(si.unit_cost * si.qty), 0) AS cogs,
                 COALESCE(SUM(si.qty), 0) AS qty',
                false
            );
    }

    private function returnItemMetricsQuery(string $from, string $to, ?int $storeId)
    {
        return $this->salesReturnsQuery($from, $to, $storeId)
            ->join('sales_returns_items sri', 'sri.sales_return_id=sr.id')
            ->select(
                'COALESCE(SUM((sri.tax / 100) * sri.unit_price * sri.qty), 0) AS tax,
                 COALESCE(SUM(sri.unit_cost * sri.qty), 0) AS cogs,
                 COALESCE(SUM(sri.qty), 0) AS qty',
                false
            );
    }

    private function firstRow($builder): array
    {
        return $builder->get()->getRowArray() ?? [];
    }

    /**
     * Core revenue / profitability summary for a period.
     */
    public function getRevenueSummary(string $from, string $to, ?int $storeId = null): object
    {
        $sales = $this->firstRow(
            $this->salesQuery($from, $to, $storeId)
                ->select('COALESCE(SUM(s.total_amount), 0) AS total, COUNT(*) AS cnt', false)
        );

        $returns = $this->firstRow(
            $this->salesReturnsQuery($from, $to, $storeId)
                ->select('COALESCE(SUM(sr.total_amount), 0) AS total, COUNT(*) AS cnt', false)
        );

        $itemMetrics = $this->firstRow($this->salesItemMetricsQuery($from, $to, $storeId));
        $returnMetrics = $this->firstRow($this->returnItemMetricsQuery($from, $to, $storeId));

        $expenses = $this->firstRow(
            $this->expensesQuery($from, $to, $storeId)
                ->select('COALESCE(SUM(e.amount), 0) AS total, COUNT(*) AS cnt', false)
        );

        $grossSales   = (float) ($sales['total'] ?? 0);
        $salesReturns = (float) ($returns['total'] ?? 0);
        $salesCount   = (int) ($sales['cnt'] ?? 0);

        $tax   = (float) ($itemMetrics['tax'] ?? 0) - (float) ($returnMetrics['tax'] ?? 0);
        $cogs  = (float) ($itemMetrics['cogs'] ?? 0) - (float) ($returnMetrics['cogs'] ?? 0);
        $qty   = (float) ($itemMetrics['qty'] ?? 0) - (float) ($returnMetrics['qty'] ?? 0);

        $netSales   = $grossSales - $salesReturns;
        $netRevenue = $netSales - $tax;
        $grossProfit = $netRevenue - $cogs;
        $expensesTotal = (float) ($expenses['total'] ?? 0);
        $netProfit  = $grossProfit - $expensesTotal;
        $margin     = $netRevenue > 0.0000001 ? ($netProfit / $netRevenue) * 100 : 0.0;

        return (object) [
            'gross_sales'    => $grossSales,
            'sales_returns'  => $salesReturns,
            'net_sales'      => $netSales,
            'tax'            => $tax,
            'net_revenue'    => $netRevenue,
            'cogs'           => $cogs,
            'gross_profit'   => $grossProfit,
            'expenses'       => $expensesTotal,
            'net_profit'     => $netProfit,
            'margin'         => $margin,
            'sales_count'    => $salesCount,
            'returns_count'  => (int) ($returns['cnt'] ?? 0),
            'expense_count'  => (int) ($expenses['cnt'] ?? 0),
            'qty_sold'       => $qty,
            'avg_sale'       => $salesCount > 0 ? $grossSales / $salesCount : 0.0,
        ];
    }

    /**
     * Daily revenue rows for every day that has sales, returns or expenses.
     *
     * @return list<object>
     */
    public function getRevenueByDay(string $from, string $to, ?int $storeId = null): array
    {
        $sales = $this->salesQuery($from, $to, $storeId)
            ->select('s.sales_date AS day, COALESCE(SUM(s.total_amount), 0) AS gross, COUNT(*) AS cnt', false)
            ->groupBy('s.sales_date')
            ->get()->getResultArray();

        $returns = $this->salesReturnsQuery($from, $to, $storeId)
            ->select('sr.return_date AS day, COALESCE(SUM(sr.total_amount), 0) AS total, COUNT(*) AS cnt', false)
            ->groupBy('sr.return_date')
            ->get()->getResultArray();

        $itemMetrics = $this->salesItemMetricsQuery($from, $to, $storeId)
            ->select(
                's.sales_date AS day,
                 COALESCE(SUM((si.tax / 100) * si.unit_price * si.qty), 0) AS tax,
                 COALESCE(SUM(si.unit_cost * si.qty), 0) AS cogs',
                false
            )
            ->groupBy('s.sales_date')
            ->get()->getResultArray();

        $returnMetrics = $this->returnItemMetricsQuery($from, $to, $storeId)
            ->select(
                'sr.return_date AS day,
                 COALESCE(SUM((sri.tax / 100) * sri.unit_price * sri.qty), 0) AS tax,
                 COALESCE(SUM(sri.unit_cost * sri.qty), 0) AS cogs',
                false
            )
            ->groupBy('sr.return_date')
            ->get()->getResultArray();

        $expenses = $this->expensesQuery($from, $to, $storeId)
            ->select('e.expense_date AS day, COALESCE(SUM(e.amount), 0) AS total, COUNT(*) AS cnt', false)
            ->groupBy('e.expense_date')
            ->get()->getResultArray();

        $index = function (array $rows, string $key = 'day'): array {
            $map = [];
            foreach ($rows as $row) {
                $map[$row[$key]] = $row;
            }
            return $map;
        };

        $salesMap = $index($sales);
        $returnsMap = $index($returns);
        $itemMap = $index($itemMetrics);
        $returnItemMap = $index($returnMetrics);
        $expenseMap = $index($expenses);

        $days = array_unique(array_merge(
            array_keys($salesMap),
            array_keys($returnsMap),
            array_keys($itemMap),
            array_keys($returnItemMap),
            array_keys($expenseMap)
        ));

        $rows = [];
        foreach ($days as $day) {
            $gross   = (float) ($salesMap[$day]['gross'] ?? 0);
            $returnsTotal = (float) ($returnsMap[$day]['total'] ?? 0);
            $tax     = (float) ($itemMap[$day]['tax'] ?? 0) - (float) ($returnItemMap[$day]['tax'] ?? 0);
            $cogs    = (float) ($itemMap[$day]['cogs'] ?? 0) - (float) ($returnItemMap[$day]['cogs'] ?? 0);
            $netSales = $gross - $returnsTotal;
            $netRevenue = $netSales - $tax;
            $grossProfit = $netRevenue - $cogs;
            $expensesTotal = (float) ($expenseMap[$day]['total'] ?? 0);
            $netProfit = $grossProfit - $expensesTotal;

            $rows[] = (object) [
                'day'           => $day,
                'gross_sales'   => $gross,
                'sales_returns' => $returnsTotal,
                'net_sales'     => $netSales,
                'tax'           => $tax,
                'net_revenue'   => $netRevenue,
                'cogs'          => $cogs,
                'gross_profit'  => $grossProfit,
                'expenses'      => $expensesTotal,
                'net_profit'    => $netProfit,
                'margin'        => $netRevenue > 0.0000001 ? ($netProfit / $netRevenue) * 100 : 0.0,
                'sales_count'   => (int) ($salesMap[$day]['cnt'] ?? 0),
                'returns_count' => (int) ($returnsMap[$day]['cnt'] ?? 0),
                'expense_count' => (int) ($expenseMap[$day]['cnt'] ?? 0),
            ];
        }

        usort($rows, static fn ($a, $b) => strcmp($b->day, $a->day));

        return $rows;
    }

    /**
     * Purchases / purchase returns summary.
     */
    public function getPurchaseSummary(string $from, string $to, ?int $storeId = null): object
    {
        $purchases = $this->firstRow(
            $this->purchasesQuery($from, $to, $storeId)
                ->select('COALESCE(SUM(p.total_amount), 0) AS total, COUNT(*) AS cnt', false)
        );
        $returns = $this->firstRow(
            $this->purchaseReturnsQuery($from, $to, $storeId)
                ->select('COALESCE(SUM(pr.total_amount), 0) AS total, COUNT(*) AS cnt', false)
        );

        $gross = (float) ($purchases['total'] ?? 0);
        $returnsTotal = (float) ($returns['total'] ?? 0);

        return (object) [
            'gross_purchases'   => $gross,
            'purchase_returns'  => $returnsTotal,
            'net_purchases'     => $gross - $returnsTotal,
            'purchase_count'    => (int) ($purchases['cnt'] ?? 0),
            'returns_count'     => (int) ($returns['cnt'] ?? 0),
        ];
    }

    /**
     * Customer payments (debt collections) recorded in the period.
     */
    public function getDebtCollected(string $from, string $to, ?int $storeId = null): float
    {
        $builder = $this->db->table('customer_ledgers cl')
            ->select('COALESCE(SUM(cl.credit), 0) AS total', false)
            ->where('cl.tdate >=', $from)
            ->where('cl.tdate <=', $to);

        if ($storeId) {
            $builder->where('cl.store_id', $storeId);
        }

        return (float) ($this->firstRow($builder)['total'] ?? 0);
    }

    /**
     * Expenses grouped by category and sub-category.
     *
     * @return list<object>
     */
    public function getExpenseBreakdown(string $from, string $to, ?int $storeId = null): array
    {
        $rows = $this->expensesQuery($from, $to, $storeId)
            ->join('expense_categories ec', 'ec.id=e.expense_category_id', 'left')
            ->join('expense_subcategories esc', 'esc.id=e.expense_subcategory_id', 'left')
            ->select(
                "COALESCE(MAX(ec.label), 'Uncategorised') AS category,
                 COALESCE(MAX(esc.label), '') AS subcategory,
                 COUNT(*) AS transactions,
                 COALESCE(SUM(e.amount), 0) AS total",
                false
            )
            ->groupBy(['ec.id', 'esc.id'])
            ->orderBy('total', 'DESC')
            ->get()->getResult();

        return $rows;
    }

    /**
     * Expenses grouped by day.
     *
     * @return list<object>
     */
    public function getExpensesByDay(string $from, string $to, ?int $storeId = null): array
    {
        return $this->expensesQuery($from, $to, $storeId)
            ->select('e.expense_date AS day, COUNT(*) AS transactions, COALESCE(SUM(e.amount), 0) AS total', false)
            ->groupBy('e.expense_date')
            ->orderBy('e.expense_date', 'DESC')
            ->get()->getResult();
    }

    /**
     * Product profitability: net of sales returns.
     *
     * @return list<object>
     */
    public function getTopProducts(string $from, string $to, ?int $storeId = null, int $limit = 10): array
    {
        $salesRows = $this->salesQuery($from, $to, $storeId)
            ->join('sales_items si', 'si.sale_id=s.id')
            ->select(
                'si.product_id,
                 COALESCE(SUM(si.qty), 0) AS qty,
                 COALESCE(SUM(si.subtotal), 0) AS gross_revenue,
                 COALESCE(SUM((si.tax / 100) * si.unit_price * si.qty), 0) AS tax,
                 COALESCE(SUM((si.unit_price - si.discount) * si.qty), 0) AS revenue_ex_tax,
                 COALESCE(SUM(si.unit_cost * si.qty), 0) AS cogs',
                false
            )
            ->groupBy('si.product_id')
            ->get()->getResultArray();

        $returnRows = $this->salesReturnsQuery($from, $to, $storeId)
            ->join('sales_returns_items sri', 'sri.sales_return_id=sr.id')
            ->join('sales_items si', 'si.id=sri.sale_item_id')
            ->select(
                'si.product_id,
                 COALESCE(SUM(sri.qty), 0) AS qty,
                 COALESCE(SUM(sri.subtotal), 0) AS returns_revenue,
                 COALESCE(SUM((sri.tax / 100) * sri.unit_price * sri.qty), 0) AS tax,
                 COALESCE(SUM((sri.unit_price - sri.discount) * sri.qty), 0) AS revenue_ex_tax,
                 COALESCE(SUM(sri.unit_cost * sri.qty), 0) AS cogs',
                false
            )
            ->groupBy('si.product_id')
            ->get()->getResultArray();

        $returnsByProduct = [];
        foreach ($returnRows as $row) {
            $returnsByProduct[(int) $row['product_id']] = $row;
        }

        $metrics = [];
        foreach ($salesRows as $row) {
            $id = (int) $row['product_id'];
            $ret = $returnsByProduct[$id] ?? [];

            $qty             = (float) $row['qty'] - (float) ($ret['qty'] ?? 0);
            $grossRevenue    = (float) $row['gross_revenue'];
            $returnsRevenue  = (float) ($ret['returns_revenue'] ?? 0);
            $revenueExTax    = (float) $row['revenue_ex_tax'] - (float) ($ret['revenue_ex_tax'] ?? 0);
            $tax             = (float) $row['tax'] - (float) ($ret['tax'] ?? 0);
            $cogs            = (float) $row['cogs'] - (float) ($ret['cogs'] ?? 0);
            $grossProfit     = $revenueExTax - $cogs;

            $metrics[$id] = [
                'product_id'      => $id,
                'qty_sold'        => $qty,
                'gross_revenue'   => $grossRevenue,
                'sales_returns'   => $returnsRevenue,
                'net_revenue'     => $grossRevenue - $returnsRevenue,
                'tax'             => $tax,
                'net_revenue_ex_tax' => $revenueExTax,
                'cogs'            => $cogs,
                'gross_profit'    => $grossProfit,
                'margin'          => $revenueExTax > 0.0000001 ? ($grossProfit / $revenueExTax) * 100 : 0.0,
            ];
        }

        // Products returned during the period but sold in an earlier period.
        foreach ($returnsByProduct as $id => $ret) {
            if (isset($metrics[$id])) {
                continue;
            }

            $returnsRevenue = (float) $ret['returns_revenue'];
            $revenueExTax   = -(float) $ret['revenue_ex_tax'];
            $cogs           = -(float) $ret['cogs'];
            $grossProfit    = $revenueExTax - $cogs;

            $metrics[$id] = [
                'product_id'      => $id,
                'qty_sold'        => -(float) $ret['qty'],
                'gross_revenue'   => 0.0,
                'sales_returns'   => $returnsRevenue,
                'net_revenue'     => -$returnsRevenue,
                'tax'             => -(float) $ret['tax'],
                'net_revenue_ex_tax' => $revenueExTax,
                'cogs'            => $cogs,
                'gross_profit'    => $grossProfit,
                'margin'          => $revenueExTax > 0.0000001 ? ($grossProfit / $revenueExTax) * 100 : 0.0,
            ];
        }

        if ($metrics === []) {
            return [];
        }

        $products = $this->db->table('products p')
            ->select('p.id, p.name, p.sku, c.name AS category, u.label AS unit, b.name AS brand')
            ->join('categories c', 'c.id=p.category_id', 'left')
            ->join('units u', 'u.id=p.unit_id', 'left')
            ->join('brands b', 'b.id=p.brand_id', 'left')
            ->whereIn('p.id', array_keys($metrics))
            ->get()->getResultArray();

        $productMap = [];
        foreach ($products as $product) {
            $productMap[(int) $product['id']] = $product;
        }

        $rows = [];
        foreach ($metrics as $id => $metric) {
            $product = $productMap[$id] ?? [];
            $metric['name']     = $product['name'] ?? ('Product #' . $id);
            $metric['sku']      = $product['sku'] ?? '';
            $metric['category'] = $product['category'] ?? '';
            $metric['unit']     = $product['unit'] ?? '';
            $metric['brand']    = $product['brand'] ?? '';
            $rows[] = (object) $metric;
        }

        usort($rows, static fn ($a, $b) => $b->net_revenue <=> $a->net_revenue);

        return array_slice($rows, 0, max(1, $limit));
    }

    /**
     * Top customers by completed sales value.
     *
     * @return list<object>
     */
    public function getTopCustomers(string $from, string $to, ?int $storeId = null, int $limit = 10): array
    {
        $rows = $this->salesQuery($from, $to, $storeId)
            ->select(
                's.customer_id,
                 COUNT(*) AS invoices,
                 COALESCE(SUM(s.total_amount), 0) AS total_sales,
                 COALESCE(SUM(s.paid), 0) AS total_paid,
                 COALESCE(SUM(s.total_amount - s.paid), 0) AS total_due,
                 COALESCE(AVG(s.total_amount), 0) AS avg_sale',
                false
            )
            ->groupBy('s.customer_id')
            ->orderBy('total_sales', 'DESC')
            ->limit(max(1, $limit))
            ->get()->getResultArray();

        $customerIds = array_values(array_filter(array_map(
            static fn ($row) => $row['customer_id'] !== null ? (int) $row['customer_id'] : null,
            $rows
        )));

        $customerMap = [];
        if ($customerIds !== []) {
            $customers = $this->db->table('customers c')
                ->select('c.id, c.name, c.phone, c.email')
                ->whereIn('c.id', $customerIds)
                ->get()->getResultArray();

            foreach ($customers as $customer) {
                $customerMap[(int) $customer['id']] = $customer;
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $id = $row['customer_id'] !== null ? (int) $row['customer_id'] : null;
            $customer = $id !== null ? ($customerMap[$id] ?? []) : [];

            $result[] = (object) [
                'customer_id' => $id,
                'name'        => $customer['name'] ?? 'Walk-in Customer',
                'phone'       => $customer['phone'] ?? '',
                'email'       => $customer['email'] ?? '',
                'invoices'    => (int) $row['invoices'],
                'total_sales' => (float) $row['total_sales'],
                'total_paid'  => (float) $row['total_paid'],
                'total_due'   => (float) $row['total_due'],
                'avg_sale'    => (float) $row['avg_sale'],
            ];
        }

        return $result;
    }

    /**
     * Sales split by payment method.
     *
     * @return list<object>
     */
    public function getPaymentBreakdown(string $from, string $to, ?int $storeId = null): array
    {
        return $this->salesQuery($from, $to, $storeId)
            ->select(
                's.payment_type,
                 COUNT(*) AS invoices,
                 COALESCE(SUM(s.total_amount), 0) AS total',
                false
            )
            ->groupBy('s.payment_type')
            ->orderBy('total', 'DESC')
            ->get()->getResult();
    }

    /**
     * Sales performance grouped by cashier / user.
     *
     * @return list<object>
     */
    public function getSalesByUser(string $from, string $to, ?int $storeId = null): array
    {
        $rows = $this->salesQuery($from, $to, $storeId)
            ->select(
                's.user_id,
                 COUNT(*) AS invoices,
                 COALESCE(SUM(s.total_amount), 0) AS total',
                false
            )
            ->groupBy('s.user_id')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();

        $userIds = array_values(array_filter(array_map(
            static fn ($row) => $row['user_id'] !== null ? (int) $row['user_id'] : null,
            $rows
        )));

        $userMap = [];
        if ($userIds !== []) {
            $users = $this->db->table('users u')
                ->select('u.id, u.username, u.firstname, u.lastname')
                ->whereIn('u.id', $userIds)
                ->get()->getResultArray();

            foreach ($users as $user) {
                $userMap[(int) $user['id']] = $user;
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $id = $row['user_id'] !== null ? (int) $row['user_id'] : null;
            $user = $id !== null ? ($userMap[$id] ?? []) : [];
            $name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
            if ($name === '') {
                $name = $user['username'] ?? 'Unknown User';
            }

            $result[] = (object) [
                'user_id'  => $id,
                'name'     => $name,
                'invoices' => (int) $row['invoices'],
                'total'    => (float) $row['total'],
            ];
        }

        return $result;
    }

    /**
     * Monthly sales vs purchases series for a calendar year.
     *
     * @return list<array{month:int,label:string,sales:float,purchases:float}>
     */
    public function getMonthlySalesPurchases(int $year, ?int $storeId = null): array
    {
        $start = sprintf('%04d-01-01', $year);
        $end   = sprintf('%04d-12-31', $year);

        $salesRows = $this->salesQuery($start, $end, $storeId)
            ->select('MONTH(s.sales_date) AS m, COALESCE(SUM(s.total_amount), 0) AS total', false)
            ->groupBy('m')
            ->get()->getResultArray();

        $purchaseRows = $this->purchasesQuery($start, $end, $storeId)
            ->select('MONTH(p.purchase_date) AS m, COALESCE(SUM(p.total_amount), 0) AS total', false)
            ->groupBy('m')
            ->get()->getResultArray();

        $sales = [];
        foreach ($salesRows as $row) {
            $sales[(int) $row['m']] = (float) $row['total'];
        }

        $purchases = [];
        foreach ($purchaseRows as $row) {
            $purchases[(int) $row['m']] = (float) $row['total'];
        }

        $series = [];
        for ($m = 1; $m <= 12; $m++) {
            $series[] = [
                'month'     => $m,
                'label'     => date('M', mktime(0, 0, 0, $m, 1)),
                'sales'     => $sales[$m] ?? 0.0,
                'purchases' => $purchases[$m] ?? 0.0,
            ];
        }

        return $series;
    }

    /**
     * Current stock valuation, optionally scoped to a store.
     */
    public function getInventoryValue(?int $storeId = null): float
    {
        $builder = $this->db->table('stocks st');

        if (setting('App.ProductDiffForStore') === 'yes') {
            $builder->join('store_products sp', 'sp.product_id=st.product_id AND sp.store_id=st.store_id', 'left')
                ->select('COALESCE(SUM(COALESCE(sp.unit_cost, 0) * st.instock), 0) AS total', false);
        } else {
            $builder->join('products p', 'p.id=st.product_id', 'left')
                ->select('COALESCE(SUM(COALESCE(p.unit_cost, 0) * st.instock), 0) AS total', false);
        }

        if ($storeId) {
            $builder->where('st.store_id', $storeId);
        }

        return (float) ($this->firstRow($builder)['total'] ?? 0);
    }
}
