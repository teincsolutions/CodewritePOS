<?php
/**
 * Shared period / store filter for dashboard and report pages.
 *
 * @var string $action          Route path used for links, e.g. "reports/revenue" or "" for dashboard
 * @var array  $range           Output of App\Libraries\ReportPeriod::resolve()
 * @var array  $stores          Stores available to the current user
 * @var int|null $selectedStoreId
 * @var string $storeFieldName  Query param name used for the store ("store_id" or "store")
 * @var array  $presets         Preset keys to display
 * @var array  $extraParams     Extra query params to preserve
 * @var bool   $showStore       Whether to render the store selector
 */
$storeFieldName = $storeFieldName ?? 'store_id';
$presets        = $presets ?? ['today', '7d', '30d', 'this_month', 'last_month', 'this_year'];
$extraParams    = $extraParams ?? [];
$showStore      = $showStore ?? true;
$presetLabels   = \App\Libraries\ReportPeriod::PRESETS;
?>
<div class="card report-filter-card">
    <div class="card-body">
        <div class="report-presets">
            <?php foreach ($presets as $preset) : ?>
                <?php
                $query = array_merge($extraParams, ['period' => $preset]);
                if (! empty($selectedStoreId)) {
                    $query[$storeFieldName] = $selectedStoreId;
                }
                $url = site_url($action) . '?' . http_build_query($query);
                ?>
                <a class="btn <?= ($range['period'] === $preset) ? 'active' : '' ?>" href="<?= esc($url) ?>">
                    <?= esc($presetLabels[$preset] ?? ucfirst($preset)) ?>
                </a>
            <?php endforeach ?>
        </div>

        <form method="get" action="<?= site_url($action) ?>" class="row g-3 align-items-end">
            <input type="hidden" name="period" value="custom">
            <?php if (! $showStore && ! empty($selectedStoreId)) : ?>
                <input type="hidden" name="<?= esc($storeFieldName) ?>" value="<?= (int) $selectedStoreId ?>">
            <?php endif ?>
            <?php foreach ($extraParams as $key => $value) : ?>
                <input type="hidden" name="<?= esc($key) ?>" value="<?= esc((string) $value) ?>">
            <?php endforeach ?>

            <div class="col-lg-3 col-sm-6 col-12">
                <label for="report-date-from">From date</label>
                <div class="input-groupicon">
                    <input type="text" name="date_from" class="form-control datetimepicker" id="report-date-from"
                           placeholder="From date" value="<?= esc($range['from_display']) ?>" autocomplete="off">
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-12">
                <label for="report-date-to">To date</label>
                <div class="input-groupicon">
                    <input type="text" name="date_to" class="form-control datetimepicker" id="report-date-to"
                           placeholder="To date" value="<?= esc($range['to_display']) ?>" autocomplete="off">
                </div>
            </div>

            <?php if ($showStore) : ?>
                <div class="col-lg-4 col-sm-12 col-12" style="overflow-x: auto;">
                    <label for="report-store">Store</label>
                    <select name="<?= esc($storeFieldName) ?>" id="report-store" class="select" style="width:100%">
                        <option value="">All accessible stores</option>
                        <?php foreach ($stores as $store) : ?>
                            <option value="<?= (int) $store->id ?>" <?= ((int) $selectedStoreId === (int) $store->id) ? 'selected' : '' ?>>
                                <?= esc($store->name) ?> (<?= esc($store->location) ?>)
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>

            <div class="col-lg-2 col-sm-6 col-12">
                <button type="submit" class="btn btn-primary w-100" style="background:#ff9f43;border-color:#ff9f43;">
                    <i class="fa fa-filter me-1"></i> Apply
                </button>
            </div>
        </form>

        <div class="report-filter-meta">
            Showing <strong><?= esc($range['from_display']) ?></strong> to <strong><?= esc($range['to_display']) ?></strong>
            &middot; compared with <?= esc(date('d-m-Y', strtotime($range['prev_from']))) ?> to <?= esc(date('d-m-Y', strtotime($range['prev_to']))) ?>
            <?php if ($range['period'] === 'custom') : ?> (custom range)<?php endif ?>
        </div>
    </div>
</div>
