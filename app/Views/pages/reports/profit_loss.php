<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$changeHtml = static function (?float $current, ?float $previous, bool $inverse = false): string {
    $change = \App\Libraries\ReportPeriod::change($current, $previous);

    if ($change === null) {
        return '<span class="trend-badge trend-up"><i class="fa fa-arrow-up"></i> New</span>';
    }

    if (abs($change) < 0.05) {
        return '<span class="trend-badge trend-flat"><i class="fa fa-minus"></i> 0%</span>';
    }

    $up   = $change > 0;
    $good = $inverse ? ! $up : $up;

    return '<span class="trend-badge ' . ($good ? 'trend-up' : 'trend-down') . '">'
        . '<i class="fa ' . ($up ? 'fa-arrow-up' : 'fa-arrow-down') . '"></i> '
        . number_format(abs($change), 1) . '%</span>';
};
$numClass = static fn (float $value): string => $value < 0 ? 'text-negative' : '';
$expenseTotal = (float) $summary->expenses;
?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Profit &amp; Loss</h4>
            <h6>Income statement for the selected period compared with the previous period.</h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <a href="<?= site_url('reports/revenue') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>" class="btn btn-outline-secondary">
                <i class="fa fa-chart-line me-1"></i> Revenue Report
            </a>
            <button type="button" class="btn btn-added" onclick="window.print()">
                <i class="fa fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports/profit-loss',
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
                    <div class="kpi-sub"><?= report_trend_badge($summary->gross_profit, $prevSummary->gross_profit) ?> <span>gross margin <?= $summary->net_revenue != 0 ? number_format((float) (($summary->gross_profit / $summary->net_revenue) * 100), 1) : '0.0' ?>%</span></div>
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
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Income Statement</h5>
                <p class="report-section-sub">
                    <?= esc($range['from_display']) ?> to <?= esc($range['to_display']) ?>
                    &middot; compared with <?= esc(date('d-m-Y', strtotime($range['prev_from']))) ?> to <?= esc(date('d-m-Y', strtotime($range['prev_to']))) ?>
                </p>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="statement-table">
                    <thead>
                        <tr>
                            <th style="text-align:left">Line item</th>
                            <th class="num">Current period</th>
                            <th class="num">Previous period</th>
                            <th class="num">Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="section-head">
                            <td colspan="4">Revenue</td>
                        </tr>
                        <tr>
                            <td>Gross sales (incl. tax)</td>
                            <td class="num"><?= report_money($summary->gross_sales) ?></td>
                            <td class="num"><?= report_money($prevSummary->gross_sales) ?></td>
                            <td class="num"><?= $changeHtml($summary->gross_sales, $prevSummary->gross_sales) ?></td>
                        </tr>
                        <tr class="indent">
                            <td>Less: sales returns</td>
                            <td class="num">(<?= report_money($summary->sales_returns) ?>)</td>
                            <td class="num">(<?= report_money($prevSummary->sales_returns) ?>)</td>
                            <td class="num"><?= $changeHtml($summary->sales_returns, $prevSummary->sales_returns, true) ?></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Net sales</td>
                            <td class="num"><?= report_money($summary->net_sales) ?></td>
                            <td class="num"><?= report_money($prevSummary->net_sales) ?></td>
                            <td class="num"><?= $changeHtml($summary->net_sales, $prevSummary->net_sales) ?></td>
                        </tr>
                        <tr class="indent">
                            <td>Less: tax collected</td>
                            <td class="num">(<?= report_money($summary->tax) ?>)</td>
                            <td class="num">(<?= report_money($prevSummary->tax) ?>)</td>
                            <td class="num"></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Net revenue</td>
                            <td class="num"><?= report_money($summary->net_revenue) ?></td>
                            <td class="num"><?= report_money($prevSummary->net_revenue) ?></td>
                            <td class="num"><?= $changeHtml($summary->net_revenue, $prevSummary->net_revenue) ?></td>
                        </tr>

                        <tr class="section-head">
                            <td colspan="4">Cost of goods sold</td>
                        </tr>
                        <tr>
                            <td>Cost of goods sold (net of returns)</td>
                            <td class="num">(<?= report_money($summary->cogs) ?>)</td>
                            <td class="num">(<?= report_money($prevSummary->cogs) ?>)</td>
                            <td class="num"><?= $changeHtml($summary->cogs, $prevSummary->cogs, true) ?></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Gross profit</td>
                            <td class="num <?= $numClass((float) $summary->gross_profit) ?>"><?= report_money($summary->gross_profit) ?></td>
                            <td class="num"><?= report_money($prevSummary->gross_profit) ?></td>
                            <td class="num"><?= $changeHtml($summary->gross_profit, $prevSummary->gross_profit) ?></td>
                        </tr>

                        <tr class="section-head">
                            <td colspan="4">Operating expenses</td>
                        </tr>
                        <tr>
                            <td>Total operating expenses</td>
                            <td class="num">(<?= report_money($summary->expenses) ?>)</td>
                            <td class="num">(<?= report_money($prevSummary->expenses) ?>)</td>
                            <td class="num"><?= $changeHtml($summary->expenses, $prevSummary->expenses, true) ?></td>
                        </tr>
                        <tr class="net-row">
                            <td>Net profit</td>
                            <td class="num <?= $numClass((float) $summary->net_profit) ?>"><?= report_money($summary->net_profit) ?></td>
                            <td class="num"><?= report_money($prevSummary->net_profit) ?></td>
                            <td class="num"><?= $changeHtml($summary->net_profit, $prevSummary->net_profit) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td>Net profit margin</td>
                            <td class="num"><?= number_format((float) $summary->margin, 1) ?>%</td>
                            <td class="num"><?= number_format((float) $prevSummary->margin, 1) ?>%</td>
                            <td class="num"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="report-filter-meta mb-0">
                <i class="fa fa-info-circle me-1"></i>
                Net revenue excludes tax collected. Tax is calculated from the item-level tax rate stored on each sale line.
                Returns and expenses are matched by their own dates, not the original invoice date.
            </p>
        </div>
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Expense Breakdown</h5>
                <p class="report-section-sub">Operating expenses that reduced gross profit in this period.</p>
            </div>
            <?php if (auth()->user()->can('expenses.report')) : ?>
                <a href="<?= site_url('reports/expenses') . '?' . http_build_query(array_filter(['period' => $period, 'date_from' => $range['from_display'], 'date_to' => $range['to_display'], 'store_id' => $selectedStoreId])) ?>" class="btn btn-sm btn-outline-primary">Expenses Report</a>
            <?php endif ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Sub-category</th>
                            <th class="text-end">Transactions</th>
                            <th class="text-end">Amount (GHS)</th>
                            <th style="width:140px">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($expenseBreakdown === []) : ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No expenses recorded for this period.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($expenseBreakdown as $item) : ?>
                                <?php $share = $expenseTotal > 0 ? ((float) $item->total / $expenseTotal) * 100 : 0; ?>
                                <tr>
                                    <td><?= esc($item->category) ?></td>
                                    <td><?= esc($item->subcategory ?: '—') ?></td>
                                    <td class="text-end"><?= (int) $item->transactions ?></td>
                                    <td class="text-end"><?= report_money($item->total) ?></td>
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
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=1') ?>"></script>
<?= $this->endSection() ?>
