<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Revenue Report</h4>
            <h6>Gross sales, returns, net revenue, cost of goods sold, expenses and profit.</h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <a href="<?= site_url('reports/profit-loss') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>" class="btn btn-outline-secondary">
                <i class="fa fa-file-invoice-dollar me-1"></i> Profit &amp; Loss
            </a>
            <button type="button" class="btn btn-added" onclick="window.print()">
                <i class="fa fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports/revenue',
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
                <div class="kpi-icon orange"><i class="fa fa-money-bill"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Net Revenue</div>
                    <div class="kpi-value <?= $summary->net_revenue < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= report_money($summary->net_revenue) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->net_revenue, $prevSummary->net_revenue) ?> <span>excl. tax collected</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-chart-line"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Gross Profit</div>
                    <div class="kpi-value <?= $summary->gross_profit < 0 ? 'negative' : '' ?>"><small>GHS</small> <?= report_money($summary->gross_profit) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->gross_profit, $prevSummary->gross_profit) ?> <span>net revenue less COGS</span></div>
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
                    <div class="kpi-sub"><?= report_trend_badge($summary->net_profit, $prevSummary->net_profit) ?> <span>margin <?= number_format((float) $summary->margin, 1) ?>%</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon green"><i class="fa fa-shopping-cart"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Gross Sales</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->gross_sales) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->gross_sales, $prevSummary->gross_sales) ?> <span><?= (int) $summary->sales_count ?> invoice(s)</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="fa fa-cart-arrow-down"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Sales Returns</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->sales_returns) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->sales_returns, $prevSummary->sales_returns, true) ?> <span><?= (int) $summary->returns_count ?> return(s)</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon dark"><i class="fa fa-boxes"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Cost of Goods Sold</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->cogs) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->cogs, $prevSummary->cogs, true) ?> <span>net of returned items</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fa fa-percent"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Tax Collected</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($summary->tax) ?></div>
                    <div class="kpi-sub"><span>Collected on behalf of tax authorities</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Daily Revenue Breakdown</h5>
                <p class="report-section-sub">
                    Net Revenue = gross sales &minus; returns &minus; tax. Net Profit = gross profit &minus; expenses.
                </p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($rows === []) : ?>
                <div class="report-list-empty text-center py-5">
                    <i class="fa fa-chart-line fa-2x d-block mb-2"></i>
                    No revenue activity for this period.
                </div>
            <?php else : ?>
                <div class="table-top">
                    <div class="search-set">
                        <div class="search-input"></div>
                    </div>
                    <div class="wordset"></div>
                </div>
                <div class="table-responsive">
                    <table id="dt-revenue" class="table report-datatable" data-title="Revenue Report <?= esc($range['from_display'] . ' to ' . $range['to_display']) ?>">
                        <thead>
                            <tr>
                                <th class="no-export">#</th>
                                <th>Date</th>
                                <th class="text-end">Gross Sales</th>
                                <th class="text-end">Returns</th>
                                <th class="text-end">Net Sales</th>
                                <th class="text-end">Tax</th>
                                <th class="text-end">Net Revenue</th>
                                <th class="text-end">COGS</th>
                                <th class="text-end">Gross Profit</th>
                                <th class="text-end">Expenses</th>
                                <th class="text-end">Net Profit</th>
                                <th class="text-end">Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $index => $row) : ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= esc(date('d-m-Y', strtotime($row->day))) ?></td>
                                    <td class="text-end"><?= report_money($row->gross_sales) ?></td>
                                    <td class="text-end"><?= report_money($row->sales_returns) ?></td>
                                    <td class="text-end"><?= report_money($row->net_sales) ?></td>
                                    <td class="text-end"><?= report_money($row->tax) ?></td>
                                    <td class="text-end fw-bold <?= $row->net_revenue < 0 ? 'text-negative' : '' ?>"><?= report_money($row->net_revenue) ?></td>
                                    <td class="text-end"><?= report_money($row->cogs) ?></td>
                                    <td class="text-end fw-bold <?= $row->gross_profit < 0 ? 'text-negative' : '' ?>"><?= report_money($row->gross_profit) ?></td>
                                    <td class="text-end"><?= report_money($row->expenses) ?></td>
                                    <td class="text-end fw-bold <?= $row->net_profit < 0 ? 'text-negative' : 'text-positive' ?>"><?= report_money($row->net_profit) ?></td>
                                    <td class="text-end"><?= number_format((float) $row->margin, 1) ?>%</td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
            <p class="report-filter-meta mb-0">
                <i class="fa fa-info-circle me-1"></i>
                Revenue is calculated from completed sales and completed sales returns in the selected period.
                COGS uses the unit cost recorded on each sale item, net of returned items. Expenses exclude deleted records.
            </p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=1') ?>"></script>
<?= $this->endSection() ?>
