<?= $this->extend('template/default') ?>
<?= $this->section('link') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css?v=1') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$totalExpenses = (float) $summary->expenses;
$expenseCount  = (int) $summary->expense_count;
$average       = $expenseCount > 0 ? $totalExpenses / $expenseCount : 0.0;
$topCategory   = $breakdown[0]->category ?? '—';
$revenue       = (float) $summary->net_revenue;
$expenseRatio  = $revenue > 0 ? ($totalExpenses / $revenue) * 100 : 0.0;
$prevRatio     = (float) $prevSummary->net_revenue > 0 ? ((float) $prevSummary->expenses / (float) $prevSummary->net_revenue) * 100 : 0.0;
?>
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Expenses Report</h4>
            <h6>Where the business is spending money, by category and by day.</h6>
        </div>
        <div class="page-btn d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-added" onclick="window.print()">
                <i class="fa fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <?= view('pages/reports/partials/filter', [
        'action'          => 'reports/expenses',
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
                <div class="kpi-icon red"><i class="fa fa-receipt"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Total Expenses</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($totalExpenses) ?></div>
                    <div class="kpi-sub"><?= report_trend_badge($summary->expenses, $prevSummary->expenses, true) ?> <span>vs previous period</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon orange"><i class="fa fa-list-alt"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Expense Transactions</div>
                    <div class="kpi-value"><?= $expenseCount ?></div>
                    <div class="kpi-sub"><span><?= count($breakdown) ?> category line(s)</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="fa fa-calculator"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Average Expense</div>
                    <div class="kpi-value"><small>GHS</small> <?= report_money($average) ?></div>
                    <div class="kpi-sub"><span>Per expense record</span></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-12">
            <div class="kpi-card">
                <div class="kpi-icon purple"><i class="fa fa-percent"></i></div>
                <div class="kpi-body">
                    <div class="kpi-label">Expenses vs Net Revenue</div>
                    <div class="kpi-value"><?= number_format($expenseRatio, 1) ?>%</div>
                    <div class="kpi-sub"><span>previous period: <?= number_format($prevRatio, 1) ?>%</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4 col-12">
            <div class="card">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">Top Category</h5>
                        <p class="report-section-sub">Largest area of spending this period.</p>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($breakdown === []) : ?>
                        <div class="report-list-empty">No expenses recorded for this period.</div>
                    <?php else : ?>
                        <div class="d-flex align-items-center gap-3">
                            <div class="kpi-icon red"><i class="fa fa-folder-open"></i></div>
                            <div>
                                <div class="kpi-label mb-1"><?= esc($topCategory) ?></div>
                                <div class="kpi-value"><small>GHS</small> <?= report_money($breakdown[0]->total) ?></div>
                                <div class="kpi-sub">
                                    <span><?= $totalExpenses > 0 ? number_format(((float) $breakdown[0]->total / $totalExpenses) * 100, 1) : '0.0' ?>% of all expenses</span>
                                </div>
                            </div>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
        <div class="col-xl-8 col-12">
            <div class="card">
                <div class="card-header card-header-flex">
                    <div>
                        <h5 class="card-title report-section-title">Spending Highlights</h5>
                        <p class="report-section-sub">Comparison with the previous period (<?= esc(date('d-m-Y', strtotime($range['prev_from']))) ?> to <?= esc(date('d-m-Y', strtotime($range['prev_to']))) ?>).</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 col-12">
                            <div class="kpi-label">Previous Period Expenses</div>
                            <div class="kpi-value"><small>GHS</small> <?= report_money($prevSummary->expenses) ?></div>
                            <div class="kpi-sub">
                                <?= report_trend_badge($summary->expenses, $prevSummary->expenses, true) ?>
                                <span>current period change</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-12">
                            <div class="kpi-label">Net Profit After Expenses</div>
                            <div class="kpi-value <?= $summary->net_profit < 0 ? 'negative' : 'positive' ?>"><small>GHS</small> <?= report_money($summary->net_profit) ?></div>
                            <div class="kpi-sub"><span>net margin <?= number_format((float) $summary->margin, 1) ?>%</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Expenses by Category</h5>
                <p class="report-section-sub">Category and sub-category totals for the selected period.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($breakdown === []) : ?>
                <div class="report-list-empty text-center py-5">
                    <i class="fa fa-receipt fa-2x d-block mb-2"></i>
                    No expenses recorded for this period.
                </div>
            <?php else : ?>
                <div class="table-top">
                    <div class="search-set">
                        <div class="search-input"></div>
                    </div>
                    <div class="wordset"></div>
                </div>
                <div class="table-responsive">
                    <table id="dt-expense-categories" class="table report-datatable" data-title="Expenses by Category <?= esc($range['from_display'] . ' to ' . $range['to_display']) ?>">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Sub-category</th>
                                <th class="text-end">Transactions</th>
                                <th class="text-end">Total (GHS)</th>
                                <th style="width:150px">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdown as $item) : ?>
                                <?php $share = $totalExpenses > 0 ? ((float) $item->total / $totalExpenses) * 100 : 0; ?>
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
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="card report-table-card">
        <div class="card-header card-header-flex">
            <div>
                <h5 class="card-title report-section-title">Daily Expenses</h5>
                <p class="report-section-sub">Total spent on each day with activity.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($byDay === []) : ?>
                <div class="report-list-empty text-center py-5">
                    <i class="fa fa-calendar-day fa-2x d-block mb-2"></i>
                    No expenses recorded for this period.
                </div>
            <?php else : ?>
                <div class="table-top">
                    <div class="search-set">
                        <div class="search-input"></div>
                    </div>
                    <div class="wordset"></div>
                </div>
                <div class="table-responsive">
                    <table id="dt-expense-daily" class="table report-datatable" data-title="Daily Expenses <?= esc($range['from_display'] . ' to ' . $range['to_display']) ?>">
                        <thead>
                            <tr>
                                <th class="no-export">#</th>
                                <th>Date</th>
                                <th class="text-end">Transactions</th>
                                <th class="text-end">Total (GHS)</th>
                                <th class="text-end">Average per Transaction</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byDay as $index => $day) : ?>
                                <?php $avg = ((int) $day->transactions) > 0 ? (float) $day->total / (int) $day->transactions : 0; ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= esc(date('d-m-Y', strtotime($day->day))) ?></td>
                                    <td class="text-end"><?= (int) $day->transactions ?></td>
                                    <td class="text-end"><?= report_money($day->total) ?></td>
                                    <td class="text-end"><?= report_money($avg) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="<?= base_url('assets/js/reports.js?v=1') ?>"></script>
<?= $this->endSection() ?>
