<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=2') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$fmt = static fn ($value): string => report_money($value);

$signed = static function (float $value): string {
    if (abs($value) < 0.005) {
        return '0.00';
    }
    return ($value > 0 ? '+' : '-') . number_format(abs($value), 2);
};

$varianceClass = static function (float $value): string {
    if (abs($value) < 0.005) {
        return '';
    }
    return $value > 0 ? 'text-positive' : 'text-negative';
};

$statusClass = [
    'pending'  => 'status-pending',
    'approved' => 'status-approved',
    'dispute'  => 'status-dispute',
];

$paymentTotalPeriod = 0.0;
foreach ($payments as $payment) {
    $paymentTotalPeriod += (float) $payment->total_collected;
}

$detailUrl = static function (int $closingId) use ($period, $range, $selectedStoreId): string {
    $query = array_filter([
        'period'     => $period,
        'date_from'  => $range['from_display'],
        'date_to'    => $range['to_display'],
        'store_id'   => $selectedStoreId,
        'closing_id' => $closingId,
    ], static fn ($value) => $value !== null && $value !== '');

    return site_url('reports/closing') . '?' . http_build_query($query) . '#closing-detail';
};
?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Closing Report</h4>
            <h6>Daily closing, cash reconciliation and Z-report for stores and supermarkets.</h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <?php if (auth()->user()->can('closing.create')) : ?>
                <a href="<?= site_url('closing/store') ?>" class="btn btn-outline-secondary">
                    <i class="fa fa-plus me-1"></i> New Closing
                </a>
            <?php endif ?>
            <button type="button" class="btn btn-added" onclick="window.print()">
                <i class="fa fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports/closing',
        'range'           => $range,
        'stores'          => $stores,
        'selectedStoreId' => $selectedStoreId,
        'storeFieldName'  => 'store_id',
        'presets'         => ['today', '7d', '30d', 'this_month', 'last_month', 'this_year'],
        'showStore'       => true,
    ]) ?>

    <div class="row">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fa fa-shopping-cart"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Net Sales</div>
                    <div class="kpi-value <?= $sales->net_sales < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= $fmt($sales->net_sales) ?></div>
                    <div class="kpi-sub"><span>Gross <?= $fmt($sales->gross_sales) ?> &middot; <?= (int) $sales->sales_count ?> invoice(s)</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-chart-line"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Gross Profit</div>
                    <div class="kpi-value <?= $sales->gross_profit < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= $fmt($sales->gross_profit) ?></div>
                    <div class="kpi-sub"><span>margin <?= number_format((float) $sales->margin, 1) ?>% &middot; COGS <?= $fmt($sales->cogs) ?></span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fa fa-receipt"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Operating Expenses</div>
                    <div class="kpi-value"><small>GHS</small> <?= $fmt($expensesTotal) ?></div>
                    <div class="kpi-sub"><span><?= count($expenses) ?> category line(s) &middot; net profit <?= $fmt($netProfit) ?></span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon <?= $summary->variance < -0.005 ? 'red' : ($summary->variance > 0.005 ? 'green' : 'blue') ?>"><i class="fa fa-balance-scale"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Cash Over / (Short)</div>
                    <div class="kpi-value <?= $varianceClass((float) $summary->variance) ?>"><small>GHS</small> <?= $signed((float) $summary->variance) ?></div>
                    <div class="kpi-sub"><span><?= (int) $summary->with_variance_count ?> of <?= (int) $summary->closings_count ?> closing(s) have a variance</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-money-bill"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Sales Collected</div>
                    <div class="kpi-value"><small>GHS</small> <?= $fmt($summary->sale_total) ?></div>
                    <div class="kpi-sub"><span>Cash &amp; customer payments at sale</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fa fa-hand-holding-usd"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Customer Debt Payments</div>
                    <div class="kpi-value"><small>GHS</small> <?= $fmt($summary->customer_payment) ?></div>
                    <div class="kpi-sub"><span>Payments on earlier invoices</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fa fa-truck"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Supplier Payments</div>
                    <div class="kpi-value"><small>GHS</small> <?= $fmt($summary->supplier_payment) ?></div>
                    <div class="kpi-sub"><span>Paid out to suppliers</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon dark"><i class="fa fa-store"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Closings</div>
                    <div class="kpi-value"><?= (int) $summary->closings_count ?></div>
                    <div class="kpi-sub"><span>pending <?= (int) $summary->pending_count ?> &middot; approved <?= (int) $summary->approved_count ?> &middot; dispute <?= (int) $summary->dispute_count ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($open !== null) : ?>
        <div class="card report-table-card" style="margin-bottom:20px;">
            <div class="card-header card-header-flex">
                <div>
                    <h5 class="card-title report-section-title">Open Activity &mdash; Not Yet Closed</h5>
                    <p class="report-section-sub">Transactions recorded since the last closing for this store. They will be included in the next closing.</p>
                </div>
                <?php if (auth()->user()->can('closing.create')) : ?>
                    <a href="<?= site_url('closing/store?store_id=' . (int) $selectedStoreId) ?>" class="btn btn-sm btn-added">Go to closing form</a>
                <?php endif ?>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Open Sales (gross)</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_sales_total']) ?></div>
                            <div class="mini-kpi-sub"><?= (int) $open['open_sales_count'] ?> completed invoice(s)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Customer Payments Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_customer_payments']) ?></div>
                            <div class="mini-kpi-sub">Including payments on older invoices</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Sales Returns Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_sales_returns_total']) ?></div>
                            <div class="mini-kpi-sub"><?= (int) $open['open_sales_returns_count'] ?> return(s)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Purchases Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_purchases_total']) ?></div>
                            <div class="mini-kpi-sub"><?= (int) $open['open_purchases_count'] ?> purchase invoice(s)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Expenses Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_expenses_total']) ?></div>
                            <div class="mini-kpi-sub"><?= (int) $open['open_expenses_count'] ?> expense record(s)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Supplier Payments Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['supplier_payment']) ?></div>
                            <div class="mini-kpi-sub">Unclosed supplier ledger debits</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi">
                            <div class="mini-kpi-label">Stock Adjustments Pending</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['open_stock_adjust_total']) ?></div>
                            <div class="mini-kpi-sub"><?= (int) $open['open_stock_adjust_count'] ?> adjustment(s)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="mini-kpi mini-kpi-highlight">
                            <div class="mini-kpi-label">Expected Cash Before Count</div>
                            <div class="mini-kpi-value"><small>GHS</small> <?= $fmt($open['expected_cash']) ?></div>
                            <div class="mini-kpi-sub">Opening balance + unclosed inflows &minus; outflows</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>

    <?php if ($detail !== null) : ?>
        <?php
        $closing = $detail['closing'];
        $ds = $detail['sales'];
        $dPayments = $detail['payments'];
        $dPurchases = $detail['purchases'];
        $dStock = $detail['stock'];
        $detailPaymentTotal = 0.0;
        foreach ($dPayments as $payment) {
            $detailPaymentTotal += (float) $payment->total_collected;
        }
        ?>
        <div class="card closing-detail-head" id="closing-detail">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h4 class="mb-0">Z-Report &middot; Closing #<?= (int) $closing->id ?></h4>
                            <span class="badge-status <?= esc($statusClass[$closing->status] ?? '') ?>"><?= esc(ucfirst($closing->status)) ?></span>
                        </div>
                        <div class="closing-meta">
                            <span><i class="fa fa-store me-1"></i><?= esc($closing->store_name ?? 'Unknown store') ?><?= $closing->store_location ? ' (' . esc($closing->store_location) . ')' : '' ?></span>
                            <span><i class="fa fa-clock me-1"></i><?= esc(date('D, d M Y H:i', strtotime($closing->created_at))) ?></span>
                            <span><i class="fa fa-user me-1"></i>Closed by <?= esc($closing->user_name) ?></span>
                            <span><i class="fa fa-user-check me-1"></i><?= $closing->approver_name ? 'Approved by ' . esc($closing->approver_name) : 'Not approved yet' ?></span>
                        </div>
                    </div>
                    <div class="d-flex gap-2 no-print">
                        <a target="_blank" href="<?= site_url('closing/' . (int) $closing->id) ?>" class="btn btn-sm btn-outline-secondary">Closing record</a>
                        <a href="javascript:void(0)" onclick="viewReport('<?= site_url('print/closing/' . (int) $closing->id) ?>')" class="btn btn-sm btn-added"><i class="fa fa-print me-1"></i> Receipt</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Sales &amp; Profit Summary</h5>
                            <p class="report-section-sub">Net revenue excludes tax collected. COGS is net of returned items.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr><td>Gross sales</td><td class="num"><?= $fmt($ds->gross_sales) ?></td></tr>
                                <tr class="indent"><td>Less: discounts</td><td class="num">(<?= $fmt($ds->discounts) ?>)</td></tr>
                                <tr class="indent"><td>Less: sales returns (<?= (int) $ds->returns_count ?>)</td><td class="num">(<?= $fmt($ds->sales_returns) ?>)</td></tr>
                                <tr class="subtotal"><td>Net sales</td><td class="num"><?= $fmt($ds->net_sales) ?></td></tr>
                                <tr class="indent"><td>Less: tax collected</td><td class="num">(<?= $fmt($ds->tax) ?>)</td></tr>
                                <tr class="subtotal"><td>Net revenue</td><td class="num"><?= $fmt($ds->net_revenue) ?></td></tr>
                                <tr class="indent"><td>Cost of goods sold</td><td class="num">(<?= $fmt($ds->cogs) ?>)</td></tr>
                                <tr class="subtotal"><td>Gross profit</td><td class="num <?= $ds->gross_profit < 0 ? 'text-negative' : '' ?>"><?= $fmt($ds->gross_profit) ?></td></tr>
                                <tr class="indent"><td>Operating expenses</td><td class="num">(<?= $fmt($detail['expenses_total']) ?>)</td></tr>
                                <tr class="net-row"><td>Net profit</td><td class="num <?= $detail['net_profit'] < 0 ? 'text-negative' : 'text-positive' ?>"><?= $fmt($detail['net_profit']) ?></td></tr>
                                <tr class="total-row"><td>Net profit margin</td><td class="num"><?= number_format((float) $ds->margin, 1) ?>%</td></tr>
                            </tbody>
                        </table>
                        <div class="closing-stat-strip">
                            <div><span>Invoices</span><strong><?= (int) $ds->sales_count ?></strong></div>
                            <div><span>Items sold</span><strong><?= number_format((float) $ds->qty_sold, 2) ?></strong></div>
                            <div><span>Average sale</span><strong>GHS <?= $fmt($ds->avg_sale) ?></strong></div>
                            <div><span>Returns</span><strong><?= (int) $ds->returns_count ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Cash Reconciliation</h5>
                            <p class="report-section-sub">Expected cash is opening balance plus inflows less outflows before counting the drawer.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr class="section-head"><td colspan="2">Cash inflows</td></tr>
                                <tr><td>Opening balance</td><td class="num"><?= $fmt($closing->opening_balance) ?></td></tr>
                                <tr><td>Sales collected</td><td class="num"><?= $fmt($closing->sale_total) ?></td></tr>
                                <tr><td>Customer debt payments</td><td class="num"><?= $fmt($closing->customer_payment) ?></td></tr>
                                <tr><td>Cashup / store credit</td><td class="num"><?= $fmt($closing->cashup) ?></td></tr>
                                <tr><td>Purchase return refunds</td><td class="num"><?= $fmt($closing->purchase_return_total) ?></td></tr>
                                <tr><td>Transfer receipts</td><td class="num"><?= $fmt($closing->product_transfer_balance) ?></td></tr>
                                <tr class="subtotal"><td>Total inflows</td><td class="num"><?= $fmt($closing->total_inflows) ?></td></tr>

                                <tr class="section-head"><td colspan="2">Cash outflows</td></tr>
                                <tr><td>Supplier payments</td><td class="num">(<?= $fmt($closing->supplier_payment) ?>)</td></tr>
                                <tr><td>Sales refunds paid</td><td class="num">(<?= $fmt($closing->sale_return_total) ?>)</td></tr>
                                <tr><td>Operating expenses</td><td class="num">(<?= $fmt($closing->expense_total) ?>)</td></tr>
                                <tr class="subtotal"><td>Total outflows</td><td class="num">(<?= $fmt($closing->total_outflows) ?>)</td></tr>

                                <tr class="total-row"><td>Expected cash (available)</td><td class="num"><?= $fmt($closing->expected_cash) ?></td></tr>
                                <tr><td>Cash counted in drawer</td><td class="num"><?= $fmt($closing->counted_cash) ?></td></tr>
                                <tr class="net-row"><td>Cash over / (short)</td><td class="num <?= $varianceClass((float) $closing->variance) ?>"><?= $signed((float) $closing->variance) ?></td></tr>
                                <tr><td>Next opening balance</td><td class="num"><?= $fmt($closing->expected_cash) ?></td></tr>
                            </tbody>
                        </table>
                        <p class="report-filter-meta mb-0">
                            <i class="fa fa-info-circle me-1"></i>
                            Positive over/(short) means the drawer held more cash than expected; a negative value is a shortage.
                            Stock adjustments of GHS <?= $fmt($closing->stock_adjust_balance) ?> are non-cash and do not affect this reconciliation.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Payment Collections</h5>
                            <p class="report-section-sub">Collected from sales and customer debt payments during this closing.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th class="text-end">Sales Collected</th>
                                        <th class="text-end">Debt Payments</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Refunds</th>
                                        <th style="width:110px">Share</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($dPayments === []) : ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">No payment activity for this closing.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($dPayments as $payment) : ?>
                                            <?php $share = $detailPaymentTotal > 0 ? ((float) $payment->total_collected / $detailPaymentTotal) * 100 : 0; ?>
                                            <tr>
                                                <td><?= esc($payment->label) ?></td>
                                                <td class="text-end"><?= $fmt($payment->sales_collected) ?></td>
                                                <td class="text-end"><?= $fmt($payment->debt_collections) ?></td>
                                                <td class="text-end fw-bold"><?= $fmt($payment->total_collected) ?></td>
                                                <td class="text-end"><?= $fmt($payment->refunds) ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="share-bar flex-grow-1"><span style="width: <?= number_format(min(100, $share), 1, '.', '') ?>%"></span></div>
                                                        <small class="text-muted"><?= number_format($share, 1) ?>%</small>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach ?>
                                    <?php endif ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Expenses Breakdown</h5>
                            <p class="report-section-sub">Operating expenses attached to this closing.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Sub-category</th>
                                        <th class="text-end">Txn</th>
                                        <th class="text-end">Amount (GHS)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($detail['expenses'] === []) : ?>
                                        <tr><td colspan="4" class="text-center text-muted py-4">No expenses recorded for this closing.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($detail['expenses'] as $expense) : ?>
                                            <tr>
                                                <td><?= esc($expense->category) ?></td>
                                                <td><?= esc($expense->subcategory ?: '—') ?></td>
                                                <td class="text-end"><?= (int) $expense->transactions ?></td>
                                                <td class="text-end"><?= $fmt($expense->total) ?></td>
                                            </tr>
                                        <?php endforeach ?>
                                    <?php endif ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end">Total expenses</th>
                                        <th class="text-end"><?= $fmt($detail['expenses_total']) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Purchases &amp; Supplier Payments</h5>
                            <p class="report-section-sub">Stock bought and paid for during this closing.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr><td>Purchase invoices</td><td class="num"><?= (int) $dPurchases->purchase_count ?></td></tr>
                                <tr><td>Gross purchases</td><td class="num"><?= $fmt($dPurchases->gross_purchases) ?></td></tr>
                                <tr class="indent"><td>Less: purchase returns (<?= (int) $dPurchases->returns_count ?>)</td><td class="num">(<?= $fmt($dPurchases->purchase_returns) ?>)</td></tr>
                                <tr class="subtotal"><td>Net purchases</td><td class="num"><?= $fmt($dPurchases->net_purchases) ?></td></tr>
                                <tr><td>Supplier payments</td><td class="num"><?= $fmt($dPurchases->supplier_payments) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Stock Movement &amp; Transfers</h5>
                            <p class="report-section-sub">Inventory adjustments, outgoing transfers and current stock value.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr><td>Stock adjustments (<?= (int) $dStock->adjustment_count ?>)</td><td class="num"><?= $fmt($dStock->adjustment_value) ?></td></tr>
                                <tr><td>Transfers out (<?= (int) $dStock->transfer_count ?>)</td><td class="num"><?= $fmt($dStock->transfer_value) ?></td></tr>
                                <tr class="indent"><td>Transfer payments received</td><td class="num"><?= $fmt($dStock->transfer_paid) ?></td></tr>
                                <tr class="subtotal"><td>Current inventory value</td><td class="num"><?= $fmt($dStock->inventory_value) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Closings in Period</h5>
                <p class="report-section-sub"><?= esc($range['from_display']) ?> to <?= esc($range['to_display']) ?> &middot; click "Z-report" on a row to view its full reconciliation.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($closings === []) : ?>
                <div class="report-list-empty text-center py-5">
                    <i class="fa fa-store fa-2x d-block mb-2"></i>
                    No closings were recorded in this period<?= $selectedStoreId ? ' for the selected store' : '' ?>.
                </div>
            <?php else : ?>
                <div class="table-top">
                    <div class="search-set"><div class="search-input"></div></div>
                    <div class="wordset"></div>
                </div>
                <div class="table-responsive">
                    <table id="dt-closings-report" class="table report-datatable" data-title="Closing Report <?= esc($range['from_display'] . ' to ' . $range['to_display']) ?>">
                        <thead>
                            <tr>
                                <th class="no-export">#</th>
                                <th>Closing</th>
                                <th>Store</th>
                                <th>Status</th>
                                <th>Closed By</th>
                                <th class="text-end">Opening</th>
                                <th class="text-end">Sales Collected</th>
                                <th class="text-end">Debt Collected</th>
                                <th class="text-end">Other Inflows</th>
                                <th class="text-end">Outflows</th>
                                <th class="text-end">Expected Cash</th>
                                <th class="text-end">Cash Counted</th>
                                <th class="text-end">Over / (Short)</th>
                                <th class="no-export">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($closings as $index => $item) : ?>
                                <tr class="<?= $selectedClosingId === (int) $item->id ? 'closing-row-active' : '' ?>">
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong>#<?= (int) $item->id ?></strong><br>
                                        <small class="text-muted"><?= esc(date('d-m-Y H:i', strtotime($item->created_at))) ?></small>
                                    </td>
                                    <td><?= esc($item->store_name ?? '—') ?><?= $item->store_location ? '<br><small class="text-muted">' . esc($item->store_location) . '</small>' : '' ?></td>
                                    <td><span class="badge-status <?= esc($statusClass[$item->status] ?? '') ?>"><?= esc(ucfirst($item->status)) ?></span></td>
                                    <td><?= esc($item->user_name) ?></td>
                                    <td class="text-end"><?= $fmt($item->opening_balance) ?></td>
                                    <td class="text-end"><?= $fmt($item->sale_total) ?></td>
                                    <td class="text-end"><?= $fmt($item->customer_payment) ?></td>
                                    <td class="text-end"><?= $fmt($item->other_inflows) ?></td>
                                    <td class="text-end"><?= $fmt($item->total_outflows) ?></td>
                                    <td class="text-end"><?= $fmt($item->expected_cash) ?></td>
                                    <td class="text-end"><?= $fmt($item->counted_cash) ?></td>
                                    <td class="text-end fw-bold <?= $varianceClass((float) $item->variance) ?>"><?= $signed((float) $item->variance) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="<?= esc($detailUrl((int) $item->id)) ?>" class="btn btn-sm btn-outline-primary">Z-report</a>
                                            <a href="javascript:void(0)" onclick="viewReport('<?= site_url('print/closing/' . (int) $item->id) ?>')" title="Print receipt"><i class="fa fa-print"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>

    <?php if (count($closings) > 1) : ?>
        <div class="row">
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Period Sales &amp; Profit</h5>
                            <p class="report-section-sub">All <?= count($closings) ?> closings in the selected period combined.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr><td>Gross sales</td><td class="num"><?= $fmt($sales->gross_sales) ?></td></tr>
                                <tr class="indent"><td>Less: discounts</td><td class="num">(<?= $fmt($sales->discounts) ?>)</td></tr>
                                <tr class="indent"><td>Less: sales returns (<?= (int) $sales->returns_count ?>)</td><td class="num">(<?= $fmt($sales->sales_returns) ?>)</td></tr>
                                <tr class="subtotal"><td>Net sales</td><td class="num"><?= $fmt($sales->net_sales) ?></td></tr>
                                <tr class="indent"><td>Less: tax collected</td><td class="num">(<?= $fmt($sales->tax) ?>)</td></tr>
                                <tr class="subtotal"><td>Net revenue</td><td class="num"><?= $fmt($sales->net_revenue) ?></td></tr>
                                <tr class="indent"><td>Cost of goods sold</td><td class="num">(<?= $fmt($sales->cogs) ?>)</td></tr>
                                <tr class="subtotal"><td>Gross profit</td><td class="num"><?= $fmt($sales->gross_profit) ?></td></tr>
                                <tr class="indent"><td>Operating expenses</td><td class="num">(<?= $fmt($expensesTotal) ?>)</td></tr>
                                <tr class="net-row"><td>Net profit</td><td class="num <?= $netProfit < 0 ? 'text-negative' : 'text-positive' ?>"><?= $fmt($netProfit) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Period Payment Collections</h5>
                            <p class="report-section-sub">Collections by payment method across all closings in the period.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th class="text-end">Sales Collected</th>
                                        <th class="text-end">Debt Payments</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Refunds</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment) : ?>
                                        <tr>
                                            <td><?= esc($payment->label) ?></td>
                                            <td class="text-end"><?= $fmt($payment->sales_collected) ?></td>
                                            <td class="text-end"><?= $fmt($payment->debt_collections) ?></td>
                                            <td class="text-end fw-bold"><?= $fmt($payment->total_collected) ?></td>
                                            <td class="text-end"><?= $fmt($payment->refunds) ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Period Expenses Breakdown</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Category</th><th>Sub-category</th><th class="text-end">Txn</th><th class="text-end">Amount (GHS)</th></tr>
                                </thead>
                                <tbody>
                                    <?php if ($expenses === []) : ?>
                                        <tr><td colspan="4" class="text-center text-muted py-4">No expenses recorded in this period.</td></tr>
                                    <?php else : ?>
                                        <?php foreach ($expenses as $expense) : ?>
                                            <tr>
                                                <td><?= esc($expense->category) ?></td>
                                                <td><?= esc($expense->subcategory ?: '—') ?></td>
                                                <td class="text-end"><?= (int) $expense->transactions ?></td>
                                                <td class="text-end"><?= $fmt($expense->total) ?></td>
                                            </tr>
                                        <?php endforeach ?>
                                    <?php endif ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-12">
                <div class="card report-table-card h-100">
                    <div class="card-header card-header-flex">
                        <div>
                            <h5 class="card-title report-section-title">Period Purchases &amp; Stock</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="statement-table">
                            <tbody>
                                <tr><td>Purchase invoices</td><td class="num"><?= (int) $purchases->purchase_count ?></td></tr>
                                <tr><td>Gross purchases</td><td class="num"><?= $fmt($purchases->gross_purchases) ?></td></tr>
                                <tr class="indent"><td>Less: purchase returns</td><td class="num">(<?= $fmt($purchases->purchase_returns) ?>)</td></tr>
                                <tr class="subtotal"><td>Net purchases</td><td class="num"><?= $fmt($purchases->net_purchases) ?></td></tr>
                                <tr><td>Supplier payments</td><td class="num"><?= $fmt($purchases->supplier_payments) ?></td></tr>
                                <tr><td>Stock adjustments</td><td class="num"><?= $fmt($stock->adjustment_value) ?> (<?= (int) $stock->adjustment_count ?>)</td></tr>
                                <tr><td>Transfers out</td><td class="num"><?= $fmt($stock->transfer_value) ?> (<?= (int) $stock->transfer_count ?>)</td></tr>
                                <tr class="subtotal"><td>Current inventory value</td><td class="num"><?= $fmt($stock->inventory_value) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=2') ?>"></script>
<script src="<?= base_url('assets/js/record-actions.js?v=1') ?>"></script>
<?= $this->endSection() ?>
