<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$methodLabels = [
    'cash'  => 'Cash',
    'momo'  => 'MoMo',
    'debit' => 'Card / Debit',
];
$paymentTotal = 0.0;
foreach ($paymentBreakdown as $payment) {
    $paymentTotal += (float) $payment->total;
}
$cashierTotal = 0.0;
foreach ($salesByUser as $cashier) {
    $cashierTotal += (float) $cashier->total;
}
?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Sales Performance</h4>
            <h6>Product profitability, top customers, payment methods and cashier performance.</h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-added" onclick="window.print()">
                <i class="fa fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports/performance',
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
                <div class="kpi-icon blue"><i class="fa fa-box-open"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Products Sold</div>
                    <div class="kpi-value"><?= number_format((float) $summary->qty_sold, 2) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->qty_sold, $prevSummary->qty_sold) ?> <span>net of returns</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-chart-line"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Gross Profit</div>
                    <div class="kpi-value <?= $summary->gross_profit < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= report_money($summary->gross_profit) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->gross_profit, $prevSummary->gross_profit) ?> <span>vs previous period</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fa fa-file-invoice"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Invoices</div>
                    <div class="kpi-value"><?= (int) $summary->sales_count ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->sales_count, $prevSummary->sales_count) ?> <span>completed sales</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fa fa-receipt"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Average Invoice Value</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->avg_sale) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->avg_sale, $prevSummary->avg_sale) ?> <span>per completed sale</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Top Products by Profitability</h5>
                <p class="report-section-sub">Revenue and profit are net of sales returns in the selected period.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($topProducts === []) : ?>
                <div class="report-list-empty text-center py-5">
                    <i class="fa fa-box-open fa-2x d-block mb-2"></i>
                    No product sales recorded for this period.
                </div>
            <?php else : ?>
                <div class="table-top">
                    <div class="search-set">
                        <div class="search-input"></div>
                    </div>
                    <div class="wordset"></div>
                </div>
                <div class="table-responsive">
                    <table id="dt-top-products" class="table report-datatable" data-title="Sales Performance - Top Products">
                        <thead>
                            <tr>
                                <th class="no-export">#</th>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th class="text-end">Qty Sold</th>
                                <th class="text-end">Gross Revenue</th>
                                <th class="text-end">Returns</th>
                                <th class="text-end">Net Revenue</th>
                                <th class="text-end">COGS</th>
                                <th class="text-end">Gross Profit</th>
                                <th class="text-end">Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProducts as $index => $product) : ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td class="fw-semibold"><?= esc($product->name) ?></td>
                                    <td><?= esc($product->sku ?: '—') ?></td>
                                    <td><?= esc($product->category ?: '—') ?></td>
                                    <td class="text-end"><?= number_format((float) $product->qty_sold, 2) ?></td>
                                    <td class="text-end"><?= report_money($product->gross_revenue) ?></td>
                                    <td class="text-end"><?= report_money($product->sales_returns) ?></td>
                                    <td class="text-end"><?= report_money($product->net_revenue) ?></td>
                                    <td class="text-end"><?= report_money($product->cogs) ?></td>
                                    <td class="text-end fw-bold <?= $product->gross_profit < 0 ? 'text-negative' : 'text-positive' ?>"><?= report_money($product->gross_profit) ?></td>
                                    <td class="text-end"><?= number_format((float) $product->margin, 1) ?>%</td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
            <p class="report-filter-meta mb-0">
                <i class="fa fa-info-circle me-1"></i>
                Product profit is item revenue (unit price less line discount, excluding tax) minus the item unit cost.
                Totals may exclude order-level adjustments.
            </p>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7 col-12">
            <div class="card report-table-card h-100">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">Top Customers</h5>
                        <p class="report-section-sub">Customers ranked by completed sales value.</p>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($topCustomers === []) : ?>
                        <div class="report-list-empty text-center py-5">
                            <i class="fa fa-users fa-2x d-block mb-2"></i>
                            No customer sales recorded for this period.
                        </div>
                    <?php else : ?>
                        <div class="table-top">
                            <div class="search-set">
                                <div class="search-input"></div>
                            </div>
                            <div class="wordset"></div>
                        </div>
                        <div class="table-responsive">
                            <table id="dt-top-customers" class="table report-datatable" data-title="Sales Performance - Top Customers">
                                <thead>
                                    <tr>
                                        <th class="no-export">#</th>
                                        <th>Customer</th>
                                        <th class="text-end">Invoices</th>
                                        <th class="text-end">Total Sales</th>
                                        <th class="text-end">Paid</th>
                                        <th class="text-end">Due</th>
                                        <th class="text-end">Avg Sale</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topCustomers as $index => $customer) : ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td>
                                                <span class="fw-semibold"><?= esc($customer->name) ?></span>
                                                <?php if ($customer->phone) : ?><br><small class="text-muted"><?= esc($customer->phone) ?></small><?php endif ?>
                                            </td>
                                            <td class="text-end"><?= (int) $customer->invoices ?></td>
                                            <td class="text-end"><?= report_money($customer->total_sales) ?></td>
                                            <td class="text-end"><?= report_money($customer->total_paid) ?></td>
                                            <td class="text-end <?= $customer->total_due > 0 ? 'text-negative' : '' ?>"><?= report_money($customer->total_due) ?></td>
                                            <td class="text-end"><?= report_money($customer->avg_sale) ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-xl-5 col-12">
            <div class="card report-table-card h-100">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">Payment Methods</h5>
                        <p class="report-section-sub">How customers paid for completed sales.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th class="text-end">Invoices</th>
                                    <th class="text-end">Total (GHS)</th>
                                    <th style="width:120px">Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($paymentBreakdown === []) : ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No sales recorded for this period.</td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($paymentBreakdown as $payment) : ?>
                                        <?php $share = $paymentTotal > 0 ? ((float) $payment->total / $paymentTotal) * 100 : 0; ?>
                                        <tr>
                                            <td><?= esc($methodLabels[$payment->payment_type] ?? ucfirst((string) $payment->payment_type)) ?></td>
                                            <td class="text-end"><?= (int) $payment->invoices ?></td>
                                            <td class="text-end"><?= report_money($payment->total) ?></td>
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
    </div>

    <div class="row">
        <div class="col-xl-6 col-12">
            <div class="card report-table-card">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">Sales by Cashier</h5>
                        <p class="report-section-sub">Completed sales grouped by the user who recorded them.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Cashier</th>
                                    <th class="text-end">Invoices</th>
                                    <th class="text-end">Total Sales (GHS)</th>
                                    <th style="width:120px">Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($salesByUser === []) : ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No sales recorded for this period.</td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($salesByUser as $cashier) : ?>
                                        <?php $share = $cashierTotal > 0 ? ((float) $cashier->total / $cashierTotal) * 100 : 0; ?>
                                        <tr>
                                            <td><?= esc($cashier->name) ?></td>
                                            <td class="text-end"><?= (int) $cashier->invoices ?></td>
                                            <td class="text-end"><?= report_money($cashier->total) ?></td>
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
            <div class="card">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">How These Numbers Are Calculated</h5>
                        <p class="report-section-sub">Definitions used on this page and in the revenue report.</p>
                    </div>
                </div>
                <div class="card-body">
                    <ul class="mb-0" style="padding-left:18px; color:#637381; font-size:13px; line-height:1.8;">
                        <li><strong style="color:#212b36">Net revenue</strong> = completed sales total &minus; completed sales returns &minus; tax collected.</li>
                        <li><strong style="color:#212b36">COGS</strong> = the unit cost recorded on sold items minus the cost of returned items.</li>
                        <li><strong style="color:#212b36">Gross profit</strong> = net revenue &minus; COGS.</li>
                        <li><strong style="color:#212b36">Net profit</strong> = gross profit &minus; operating expenses.</li>
                        <li><strong style="color:#212b36">Product profit</strong> = (unit price &minus; line discount &times; quantity) &minus; (unit cost &times; quantity), net of returned items.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=1') ?>"></script>
<?= $this->endSection() ?>
