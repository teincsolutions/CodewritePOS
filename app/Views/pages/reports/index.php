<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Reports Overview</h4>
            <h6>Key business numbers and every report in one place.</h6>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports',
        'range'           => $range,
        'stores'          => $stores,
        'selectedStoreId' => $selectedStoreId,
        'storeFieldName'  => 'store_id',
        'presets'         => ['today', '7d', '30d', 'this_month', 'last_month', 'this_year'],
        'showStore'       => true,
    ]) ?>

    <?php $canSales = auth()->user()->can('sales.report'); ?>

    <div class="row">
        <?php if ($canSales) : ?>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon orange"><i class="fa fa-money-bill"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Net Revenue</div>
                        <div class="kpi-value <?= $summary->net_revenue < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= report_money($summary->net_revenue) ?></div>
                        <div class="kpi-sub"><?= report_trend_badge($summary->net_revenue, $prevSummary->net_revenue) ?> <span>vs previous period</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon green"><i class="fa fa-chart-line"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Gross Profit</div>
                        <div class="kpi-value <?= $summary->gross_profit < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= report_money($summary->gross_profit) ?></div>
                        <div class="kpi-sub"><?= report_trend_badge($summary->gross_profit, $prevSummary->gross_profit) ?> <span>margin <?= number_format((float) $summary->margin, 1) ?>%</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon red"><i class="fa fa-receipt"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Operating Expenses</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($summary->expenses) ?></div>
                        <div class="kpi-sub"><?= report_trend_badge($summary->expenses, $prevSummary->expenses, true) ?> <span><?= (int) $summary->expense_count ?> expense(s)</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon purple"><i class="fa fa-coins"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Net Profit</div>
                        <div class="kpi-value <?= $summary->net_profit < 0 ? 'negative' : 'positive' ?>"><small>GHS</small> <?= report_money($summary->net_profit) ?></div>
                        <div class="kpi-sub"><?= report_trend_badge($summary->net_profit, $prevSummary->net_profit) ?> <span>net margin <?= number_format((float) $summary->margin, 1) ?>%</span></div>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <?php if ($canSales) : ?>
        <div class="row">
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon green"><i class="fa fa-shopping-cart"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Gross Sales</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($summary->gross_sales) ?></div>
                        <div class="kpi-sub"><span><?= (int) $summary->sales_count ?> invoice(s)</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon red"><i class="fa fa-cart-arrow-down"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Sales Returns</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($summary->sales_returns) ?></div>
                        <div class="kpi-sub"><span><?= (int) $summary->returns_count ?> return(s)</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon orange"><i class="fa fa-hand-holding-usd"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Sales Due (Receivables)</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($receivables) ?></div>
                        <div class="kpi-sub"><span>Outstanding customer balances</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon red"><i class="fa fa-file-invoice"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Purchase Due (Payables)</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($payables) ?></div>
                        <div class="kpi-sub"><span>Outstanding supplier balances</span></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title">Available Reports</h5>
                        <div class="report-section-sub"><?= esc($range['label']) ?> &middot; <?= esc($range['from_display']) ?> to <?= esc($range['to_display']) ?></div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php if ($canSales) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/revenue') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>">
                                    <div class="report-link-icon"><i class="fa fa-chart-line"></i></div>
                                    <h5>Revenue Report</h5>
                                    <p>Daily gross sales, returns, net revenue, COGS, expenses and profit for the period.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/profit-loss') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>">
                                    <div class="report-link-icon"><i class="fa fa-file-invoice-dollar"></i></div>
                                    <h5>Profit &amp; Loss</h5>
                                    <p>Income statement with revenue, cost of goods sold, expenses and net profit vs the previous period.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/performance') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>">
                                    <div class="report-link-icon"><i class="fa fa-trophy"></i></div>
                                    <h5>Sales Performance</h5>
                                    <p>Top products with profit, top customers, payment methods and cashier performance.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('expenses.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/expenses') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>">
                                    <div class="report-link-icon"><i class="fa fa-receipt"></i></div>
                                    <h5>Expenses Report</h5>
                                    <p>Expenses by category and sub-category, plus a daily spending trend.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('sales.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/sales') ?>">
                                    <div class="report-link-icon"><i class="fa fa-calendar-day"></i></div>
                                    <h5>Daily Sales Report</h5>
                                    <p>Day-by-day sales with cash, MoMo, total paid and due amounts.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/product-sales') ?>">
                                    <div class="report-link-icon"><i class="fa fa-box-open"></i></div>
                                    <h5>Products Sold Report</h5>
                                    <p>Quantities sold and revenue by product, with filters for category, brand and store.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('purchases.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/purchases') ?>">
                                    <div class="report-link-icon"><i class="fa fa-truck"></i></div>
                                    <h5>Purchase Report</h5>
                                    <p>Daily purchases with payment method split, paid amounts and balances due.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('stocks.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/stocks') ?>">
                                    <div class="report-link-icon"><i class="fa fa-boxes"></i></div>
                                    <h5>Inventory Report</h5>
                                    <p>Stock levels and stock value by store and product.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('customer-ledgers.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/ledgers/customers') ?>">
                                    <div class="report-link-icon"><i class="fa fa-users"></i></div>
                                    <h5>Customer Ledgers</h5>
                                    <p>Customer account statements with debits, credits and running balances.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/debts/customers') ?>">
                                    <div class="report-link-icon"><i class="fa fa-hand-holding-usd"></i></div>
                                    <h5>Customer Debt Payments</h5>
                                    <p>Debt payments received from customers during a period.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('supplier-ledgers.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/ledgers/suppliers') ?>">
                                    <div class="report-link-icon"><i class="fa fa-user-tie"></i></div>
                                    <h5>Supplier Ledgers</h5>
                                    <p>Supplier account statements with purchases, payments and balances.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/debts/suppliers') ?>">
                                    <div class="report-link-icon"><i class="fa fa-file-invoice"></i></div>
                                    <h5>Supplier Debt Payments</h5>
                                    <p>Payments made to suppliers during a period.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                        <?php if (auth()->user()->can('closing.report')) : ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <a class="report-link-card" href="<?= site_url('reports/closing') ?>">
                                    <div class="report-link-icon"><i class="fa fa-store-alt"></i></div>
                                    <h5>Closing Report</h5>
                                    <p>Detailed store closing report for a period.</p>
                                    <span class="arrow">Open report <i class="fa fa-arrow-right ms-1"></i></span>
                                </a>
                            </div>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=1') ?>"></script>
<?= $this->endSection() ?>
