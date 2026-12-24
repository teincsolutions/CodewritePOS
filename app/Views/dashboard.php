<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Dashboard</h4>
            <h6>
                Performance snapshot for <?= esc($activeStore->name ?? 'all stores') ?>
                &middot; <?= esc($range['label']) ?>
            </h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <?php if (auth()->user()->can('sales.report')) : ?>
                <a href="<?= site_url('reports/revenue') ?>" class="btn btn-added">
                    <i class="fa fa-chart-line me-1"></i> Revenue Report
                </a>
            <?php endif ?>
            <?php if (auth()->user()->can('sales.report', 'purchases.report', 'stocks.report', 'expenses.report', 'customer-ledgers.report', 'supplier-ledgers.report', 'closing.report')) : ?>
                <a href="<?= site_url('reports') ?>" class="btn btn-outline-secondary">
                    <i class="fa fa-chart-pie me-1"></i> All Reports
                </a>
            <?php endif ?>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => '',
        'range'           => $range,
        'stores'          => $stores,
        'selectedStoreId' => $storeId,
        'storeFieldName'  => 'store',
        'presets'         => ['today', 'yesterday', '7d', '30d', 'this_month', 'last_month', 'this_year'],
        'showStore'       => false,
        'extraParams'     => ['chart_year' => $chartYear],
    ]) ?>

    <?php if (auth()->user()->can('sales.report')) : ?>
        <div class="row">
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon orange"><i class="fa fa-money-bill"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Net Revenue</div>
                        <div class="kpi-value <?= $summary->net_revenue < 0 ? 'negative' : '' ?>">
                            <small>GHS</small> <?= report_money($summary->net_revenue) ?>
                        </div>
                        <div class="kpi-sub">
                            <?= report_trend_badge($summary->net_revenue, $prevSummary->net_revenue) ?>
                            <span>vs previous period</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon green"><i class="fa fa-chart-line"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Gross Profit</div>
                        <div class="kpi-value <?= $summary->gross_profit < 0 ? 'negative' : '' ?>">
                            <small>GHS</small> <?= report_money($summary->gross_profit) ?>
                        </div>
                        <div class="kpi-sub">
                            <?= report_trend_badge($summary->gross_profit, $prevSummary->gross_profit) ?>
                            <span>margin on sales: <?= number_format((float) $summary->margin, 1) ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon red"><i class="fa fa-receipt"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Operating Expenses</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($summary->expenses) ?></div>
                        <div class="kpi-sub">
                            <?= report_trend_badge($summary->expenses, $prevSummary->expenses, true) ?>
                            <span><?= (int) $summary->expense_count ?> expense(s)</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 col-12">
                <div class="kpi-card">
                    <div class="kpi-icon purple"><i class="fa fa-coins"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Net Profit</div>
                        <div class="kpi-value <?= $summary->net_profit < 0 ? 'negative' : 'positive' ?>">
                            <small>GHS</small> <?= report_money($summary->net_profit) ?>
                        </div>
                        <div class="kpi-sub">
                            <?= report_trend_badge($summary->net_profit, $prevSummary->net_profit) ?>
                            <span>net margin: <?= number_format((float) $summary->margin, 1) ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>

    <div class="row">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-shopping-cart"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Gross Sales</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->gross_sales) ?></div>
                    <div class="kpi-sub">
                        <?= report_trend_badge($summary->gross_sales, $prevSummary->gross_sales) ?>
                        <span><?= (int) $summary->sales_count ?> invoice(s)</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fa fa-cart-arrow-down"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Sales Returns</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->sales_returns) ?></div>
                    <div class="kpi-sub">
                        <?= report_trend_badge($summary->sales_returns, $prevSummary->sales_returns, true) ?>
                        <span><?= (int) $summary->returns_count ?> return(s)</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fa fa-truck"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Purchases</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($purchases->net_purchases) ?></div>
                    <div class="kpi-sub">
                        <?= report_trend_badge($purchases->net_purchases, $prevPurchases->net_purchases) ?>
                        <span><?= (int) $purchases->purchase_count ?> invoice(s)</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon dark"><i class="fa fa-undo"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Purchase Returns</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($purchases->purchase_returns) ?></div>
                    <div class="kpi-sub">
                        <?= report_trend_badge($purchases->purchase_returns, $prevPurchases->purchase_returns, true) ?>
                        <span><?= (int) $purchases->returns_count ?> return(s)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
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
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-hand-holding-heart"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Debt Collected</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($debtCollected) ?></div>
                    <div class="kpi-sub">
                        <?= report_trend_badge($debtCollected, $prevDebtCollected) ?>
                        <span>customer payments</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <?php if (auth()->user()->can('stocks.report')) : ?>
                <div class="kpi-card">
                    <div class="kpi-icon blue"><i class="fa fa-boxes"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Inventory Value</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($inventoryValue) ?></div>
                        <div class="kpi-sub"><span>Stock at cost</span></div>
                    </div>
                </div>
            <?php else : ?>
                <div class="kpi-card">
                    <div class="kpi-icon blue"><i class="fa fa-receipt"></i></div>
                    <div class="kpi-body">
                        <div class="kpi-label">Average Sale Value</div>
                        <div class="kpi-value"><small>GHS</small> <?= report_money($summary->avg_sale) ?></div>
                        <div class="kpi-sub"><span>Across <?= (int) $summary->sales_count ?> invoice(s)</span></div>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-sm-6 col-12 d-flex">
            <div class="dash-count">
                <div class="dash-counts">
                    <h4><?= model('CustomerModel')->countAllResults() ?></h4>
                    <h5>Customers</h5>
                </div>
                <div class="dash-imgs">
                    <i data-feather="user"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-12 d-flex">
            <div class="dash-count das1">
                <div class="dash-counts">
                    <h4><?= model('SupplierModel')->countAllResults() ?></h4>
                    <h5>Suppliers</h5>
                </div>
                <div class="dash-imgs">
                    <i data-feather="user-check"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-12 d-flex">
            <div class="dash-count das2">
                <div class="dash-counts">
                    <h4><?= (int) $summary->sales_count ?></h4>
                    <h5>Sales Invoices</h5>
                </div>
                <div class="dash-imgs">
                    <i data-feather="file"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-12 d-flex">
            <div class="dash-count das3">
                <div class="dash-counts">
                    <h4><?= (int) $purchases->purchase_count ?></h4>
                    <h5>Purchase Invoices</h5>
                </div>
                <div class="dash-imgs">
                    <i data-feather="file-text"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 col-sm-12 col-12 d-flex">
            <div class="card flex-fill">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title">Sales vs Purchases</h5>
                        <div class="report-section-sub">Monthly completed totals for <?= (int) $chartYear ?></div>
                    </div>
                    <form method="get" action="<?= site_url() ?>" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="period" value="<?= esc($period) ?>">
                        <?php if ($period === 'custom') : ?>
                            <input type="hidden" name="date_from" value="<?= esc($range['from']) ?>">
                            <input type="hidden" name="date_to" value="<?= esc($range['to']) ?>">
                        <?php endif ?>
                        <?php if ($storeId) : ?>
                            <input type="hidden" name="store" value="<?= (int) $storeId ?>">
                        <?php endif ?>
                        <select name="chart_year" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
                            <?php foreach ($chartYears as $year) : ?>
                                <option value="<?= (int) $year ?>" <?= ((int) $year === (int) $chartYear) ? 'selected' : '' ?>><?= (int) $year ?></option>
                            <?php endforeach ?>
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="chart-legend mb-3">
                        <span><i class="legend-sales"></i>Sales</span>
                        <span><i class="legend-purchases"></i>Purchases</span>
                    </div>
                    <?php if ($maxMonthly <= 0) : ?>
                        <div class="chart-empty">
                            <i class="fa fa-chart-bar fa-2x mb-2 d-block"></i>
                            No sales or purchases recorded in <?= (int) $chartYear ?>.
                        </div>
                    <?php else : ?>
                        <div class="bar-chart-wrap">
                            <div class="bar-chart">
                                <?php foreach ($monthly as $month) :
                                    $salesHeight = $month['sales'] > 0 ? max(2, ($month['sales'] / $maxMonthly) * 100) : 0;
                                    $purchasesHeight = $month['purchases'] > 0 ? max(2, ($month['purchases'] / $maxMonthly) * 100) : 0;
                                ?>
                                    <div class="bar-group">
                                        <div class="bar-pair">
                                            <div class="bar bar-sales"
                                                 style="height: <?= number_format($salesHeight, 2, '.', '') ?>%"
                                                 title="<?= esc($month['label'] . ' sales: GHS ' . report_money($month['sales'])) ?>"></div>
                                            <div class="bar bar-purchases"
                                                 style="height: <?= number_format($purchasesHeight, 2, '.', '') ?>%"
                                                 title="<?= esc($month['label'] . ' purchases: GHS ' . report_money($month['purchases'])) ?>"></div>
                                        </div>
                                        <div class="bar-label"><?= esc($month['label']) ?></div>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5 col-sm-12 col-12 d-flex">
            <div class="card flex-fill">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title">Top Selling Products</h5>
                        <div class="report-section-sub"><?= esc($range['label']) ?> &middot; net of returns</div>
                    </div>
                    <?php if (auth()->user()->can('sales.report')) : ?>
                        <a href="<?= site_url('reports/performance') ?>" class="btn btn-sm btn-outline-primary">View all</a>
                    <?php endif ?>
                </div>
                <div class="card-body">
                    <?php if ($topProducts === []) : ?>
                        <div class="report-list-empty">No products have been sold in this period.</div>
                    <?php else : ?>
                        <ul class="report-list">
                            <?php foreach ($topProducts as $product) : ?>
                                <li>
                                    <div class="report-list-main">
                                        <span class="report-list-title" title="<?= esc($product->name) ?>"><?= esc($product->name) ?></span>
                                        <span class="report-list-sub">
                                            <?= esc($product->sku ?: 'No SKU') ?>
                                            <?php if ($product->category) : ?> &middot; <?= esc($product->category) ?><?php endif ?>
                                        </span>
                                    </div>
                                    <div class="report-list-value">
                                        GHS <?= report_money($product->net_revenue) ?>
                                        <small><?= number_format((float) $product->qty_sold, 2) ?> sold</small>
                                    </div>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5 col-sm-12 col-12 d-flex">
            <div class="card flex-fill">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title">Top Customers</h5>
                        <div class="report-section-sub"><?= esc($range['label']) ?> &middot; completed sales</div>
                    </div>
                    <?php if (auth()->user()->can('sales.report')) : ?>
                        <a href="<?= site_url('customers') ?>" class="btn btn-sm btn-outline-primary">Customers</a>
                    <?php endif ?>
                </div>
                <div class="card-body">
                    <?php if ($topCustomers === []) : ?>
                        <div class="report-list-empty">No customer sales recorded in this period.</div>
                    <?php else : ?>
                        <ul class="report-list">
                            <?php foreach ($topCustomers as $customer) : ?>
                                <li>
                                    <div class="report-list-main">
                                        <span class="report-list-title" title="<?= esc($customer->name) ?>"><?= esc($customer->name) ?></span>
                                        <span class="report-list-sub"><?= (int) $customer->invoices ?> invoice(s)</span>
                                    </div>
                                    <div class="report-list-value">
                                        GHS <?= report_money($customer->total_sales) ?>
                                        <?php if ($customer->total_due > 0) : ?>
                                            <small class="text-negative">Due GHS <?= report_money($customer->total_due) ?></small>
                                        <?php endif ?>
                                    </div>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7 col-sm-12 col-12 d-flex">
            <div class="card flex-fill">
                <div class="card-header card-header-flex">
                    <h5 class="card-title">Recently Added Products</h5>
                    <div class="dropdown">
                        <a href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" class="dropset">
                            <i class="fa fa-ellipsis-v"></i>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <li>
                                <a href="<?= site_url('products') ?>" class="dropdown-item">Product List</a>
                            </li>
                            <li>
                                <a href="<?= site_url('products/create') ?>" class="dropdown-item">Product Add</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive dataview">
                        <table class="table datatable">
                            <thead>
                                <tr>
                                    <th>Sn</th>
                                    <th>Products</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (model('ProductModel')->orderBy('id', 'desc')->findAll(10) as $key => $row) : ?>
                                    <tr>
                                        <td><?= $key + 1 ?></td>
                                        <td class="productimgname">
                                            <a href="<?= site_url('products/' . $row->id) ?>" class="product-img">
                                                <img src="<?= $row->image_uri ? base_url($row->image_uri) : base_url('assets/images/noimage.png') ?>" alt="product">
                                            </a>
                                            <a href="<?= site_url('products/' . $row->id) ?>"><?= esc($row->name) ?> <?= $row->brand ? '(' . esc($row->brand->name) . ')' : '' ?></a>
                                        </td>
                                        <td>GHS <?= report_money($row->unit_price) ?></td>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (setting('App.UseExpiration') === 'yes') : ?>
        <div class="card mb-0">
            <div class="card-body">
                <h4 class="card-title">Expired Products</h4>
                <div class="table-responsive dataview">
                    <table id="dt-expired-products" class="table w-100">
                        <thead>
                            <tr>
                                <th>SNo</th>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Brand Name</th>
                                <th>Category Name</th>
                                <th>Expiry Date</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/datatables/expired-products.js') ?>"></script>
<script src="<?= base_url('assets/js/dashboard.js?v=2') ?>"></script>
<?= $this->endSection() ?>
