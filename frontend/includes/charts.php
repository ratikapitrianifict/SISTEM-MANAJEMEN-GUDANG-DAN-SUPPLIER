<?php
declare(strict_types=1);

function render_segmented_pills(int $value, int $max, bool $highlightYellow = false): string
{
    $ratio = $max > 0 ? min(1.0, max(0.0, $value / $max)) : 0.0;
    $filled = (int) round($ratio * 10);
    if ($value > 0 && $filled === 0) {
        $filled = 1;
    }

    $html = '<span class="seg-track" aria-hidden="true">';
    for ($i = 1; $i <= 10; $i++) {
        $cls = 'seg-pill';
        if ($i <= $filled) {
            $cls .= $highlightYellow ? ' is-yellow' : ' is-filled';
        }
        $html .= '<span class="' . $cls . '"></span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Fill calendar days between $fromDate and $toDate with 0 when a day has no stock movement.
 */
function build_daily_series(array $rows, string $fromDate, string $toDate): array
{
    $byDate = [];
    foreach ($rows as $r) {
        $byDate[$r['tgl']] = [
            'in' => (int) $r['qty_in'],
            'out' => (int) $r['qty_out'],
        ];
    }

    $start = new DateTimeImmutable($fromDate);
    $end = new DateTimeImmutable($toDate);
    $series = [];
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $key = $d->format('Y-m-d');
        $series[] = [
            'label' => $d->format('d/m'),
            'in' => $byDate[$key]['in'] ?? 0,
            'out' => $byDate[$key]['out'] ?? 0,
        ];
    }
    return $series;
}

/**
 * Render an area chart with soft grey gradient fill and a yellow peak marker.
 * Each point in $series: ['label' => string, 'in' => int, 'out' => int].
 */
function render_area_chart(array $series, string $ariaLabel): string
{
    if (!$series) {
        return '<div class="empty-state"><p>Belum ada data pergerakan stok untuk ditampilkan pada grafik.</p></div>';
    }

    $w = 680;
    $h = 220;
    $padL = 38;
    $padR = 20;
    $padT = 24;
    $padB = 34;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;

    $maxVal = 1;
    foreach ($series as $pt) {
        $maxVal = max($maxVal, (int) $pt['in'], (int) $pt['out']);
    }
    $gridSteps = 4;
    $count = count($series);
    $stepX = $count > 1 ? ($plotW / ($count - 1)) : 0;

    $inPoints = [];
    $outPoints = [];
    $peakIdx = 0;
    $peakVal = -1;

    foreach ($series as $i => $pt) {
        $x = $count > 1 ? ($padL + ($i * $stepX)) : ($padL + ($plotW / 2));
        $yIn = $padT + $plotH - (((int) $pt['in'] / $maxVal) * $plotH);
        $yOut = $padT + $plotH - (((int) $pt['out'] / $maxVal) * $plotH);
        $inPoints[] = [$x, $yIn, (int) $pt['in'], $pt['label']];
        $outPoints[] = [$x, $yOut, (int) $pt['out'], $pt['label']];
        $totalDay = (int) $pt['in'] + (int) $pt['out'];
        if ($totalDay >= $peakVal) {
            $peakVal = $totalDay;
            $peakIdx = $i;
        }
    }

    $pathIn = '';
    $pathOut = '';
    foreach ($inPoints as $i => [$x, $y]) {
        $cmd = $i === 0 ? 'M' : 'L';
        $pathIn .= sprintf('%s%.1f %.1f ', $cmd, $x, $y);
    }
    foreach ($outPoints as $i => [$x, $y]) {
        $cmd = $i === 0 ? 'M' : 'L';
        $pathOut .= sprintf('%s%.1f %.1f ', $cmd, $x, $y);
    }

    $firstX = $inPoints[0][0];
    $lastX = $inPoints[$count - 1][0];
    $baseY = $padT + $plotH;
    $areaIn = $pathIn . sprintf('L%.1f %.1f L%.1f %.1f Z', $lastX, $baseY, $firstX, $baseY);

    ob_start();
    ?>
    <div class="chart-box">
      <svg viewBox="0 0 <?= e($w) ?> <?= e($h) ?>" width="<?= e($w) ?>" height="<?= e($h) ?>" role="img" aria-label="<?= e($ariaLabel) ?>">
        <defs>
          <linearGradient id="areaGreyFill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" style="stop-color: var(--color-chart-primary); stop-opacity: 0.18;" />
            <stop offset="100%" style="stop-color: var(--color-chart-primary); stop-opacity: 0;" />
          </linearGradient>
        </defs>

        <?php for ($g = 0; $g <= $gridSteps; $g++): ?>
          <?php
          $gy = $padT + (($plotH / $gridSteps) * $g);
          $gVal = (int) round($maxVal * (1 - ($g / $gridSteps)));
          ?>
          <line x1="<?= e($padL) ?>" y1="<?= e(round($gy, 1)) ?>" x2="<?= e($w - $padR) ?>" y2="<?= e(round($gy, 1)) ?>" style="stroke: var(--color-ink); stroke-opacity: 0.10;" stroke-dasharray="3 3" />
          <text x="<?= e($padL - 8) ?>" y="<?= e(round($gy + 4, 1)) ?>" text-anchor="end" font-size="11" style="fill: var(--color-ink-muted);"><?= e($gVal) ?></text>
        <?php endfor; ?>

        <path d="<?= e(trim($areaIn)) ?>" fill="url(#areaGreyFill)" />
        <path d="<?= e(trim($pathOut)) ?>" fill="none" style="stroke: var(--color-chart-secondary);" stroke-width="2" stroke-dasharray="4 3" stroke-linecap="round" stroke-linejoin="round" />
        <path d="<?= e(trim($pathIn)) ?>" fill="none" style="stroke: var(--color-chart-primary);" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />

        <?php foreach ($inPoints as $i => [$x, $y, $val, $lbl]): ?>
          <?php if ($count <= 8 || $i === 0 || $i === $count - 1 || $i % max(1, (int) floor($count / 5)) === 0): ?>
            <text x="<?= e(round($x, 1)) ?>" y="<?= e($h - 10) ?>" text-anchor="middle" font-size="11" style="fill: var(--color-ink-muted);"><?= e($lbl) ?></text>
          <?php endif; ?>
        <?php endforeach; ?>

        <?php
        [$px, $py, $pInVal, $pLbl] = $inPoints[$peakIdx];
        $pOutVal = $outPoints[$peakIdx][2];
        $tipX = min($w - 134, max($padL + 4, $px - 58));
        $tipY = max(4, $py - 32);
        ?>
        <line x1="<?= e(round($px, 1)) ?>" y1="<?= e($padT) ?>" x2="<?= e(round($px, 1)) ?>" y2="<?= e($baseY) ?>" style="stroke: var(--color-ink); stroke-opacity: 0.22;" stroke-dasharray="2 3" />
        <circle cx="<?= e(round($px, 1)) ?>" cy="<?= e(round($py, 1)) ?>" r="5.5" style="fill: var(--color-chart-yellow); stroke: var(--color-chart-primary);" stroke-width="2" />
        <rect x="<?= e(round($tipX, 1)) ?>" y="<?= e(round($tipY, 1)) ?>" width="128" height="24" rx="7" style="fill: var(--color-surface); stroke: var(--color-ink); stroke-opacity: 0.18;" />
        <text x="<?= e(round($tipX + 64, 1)) ?>" y="<?= e(round($tipY + 15.5, 1)) ?>" text-anchor="middle" font-size="10.5" font-weight="600" style="fill: var(--color-ink);">
          <?= e($pLbl) ?>: +<?= e($pInVal) ?> / -<?= e($pOutVal) ?>
        </text>
      </svg>
    </div>
    <div class="actions-row" style="margin-top: var(--space-2); font-size: 0.84rem;">
      <span class="legend-key"><span class="legend-swatch" style="background: var(--color-chart-primary);"></span><span>Stok Masuk</span></span>
      <span class="legend-key"><span class="legend-swatch" style="background: var(--color-chart-secondary);"></span><span>Stok Keluar</span></span>
      <span class="legend-key"><span class="legend-swatch" style="background: var(--color-chart-yellow); border: 1px solid var(--color-border-strong);"></span><span>Puncak Aktivitas</span></span>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * Render a minimalist donut ring chart in charcoal, silver-grey, and yellow.
 * Each segment: ['label' => string, 'value' => int, 'color' => string].
 */
function render_donut_chart(array $segments, string $centerValue, string $centerLabel, string $ariaLabel): string
{
    $total = 0;
    foreach ($segments as $s) {
        $total += max(0, (int) $s['value']);
    }
    $r = 46;
    $circ = 2 * M_PI * $r;
    $offset = 0.0;

    ob_start();
    ?>
    <div class="donut-wrap">
      <svg viewBox="0 0 130 130" width="136" height="136" role="img" aria-label="<?= e($ariaLabel) ?>">
        <circle cx="65" cy="65" r="<?= e($r) ?>" fill="none" style="stroke: var(--color-chart-track);" stroke-width="14" />
        <?php if ($total > 0): ?>
          <?php foreach ($segments as $seg): ?>
            <?php
            $val = max(0, (int) $seg['value']);
            if ($val === 0) {
                continue;
            }
            $len = ($val / $total) * $circ;
            $gap = $total > $val ? 3.5 : 0;
            $draw = max(2, $len - $gap);
            ?>
            <circle
              cx="65"
              cy="65"
              r="<?= e($r) ?>"
              fill="none"
              style="stroke: <?= e($seg['color']) ?>;"
              stroke-width="14"
              stroke-linecap="round"
              stroke-dasharray="<?= e(round($draw, 2)) ?> <?= e(round($circ, 2)) ?>"
              stroke-dashoffset="<?= e(round(-$offset, 2)) ?>"
              transform="rotate(-90 65 65)"
            />
            <?php $offset += $len; ?>
          <?php endforeach; ?>
        <?php endif; ?>
        <text x="65" y="61" text-anchor="middle" font-size="11" style="fill: var(--color-ink-muted);"><?= e($centerLabel) ?></text>
        <text x="65" y="79" text-anchor="middle" font-size="17" font-weight="700" style="fill: var(--color-ink);"><?= e($centerValue) ?></text>
      </svg>

      <div class="donut-legend">
        <?php foreach ($segments as $seg): ?>
          <?php $pct = $total > 0 ? (int) round(($seg['value'] / $total) * 100) : 0; ?>
          <div class="donut-legend-row">
            <span class="legend-key">
              <span class="legend-swatch" style="background: <?= e($seg['color']) ?>;"></span>
              <span><?= e($seg['label']) ?></span>
            </span>
            <span><strong><?= e($seg['value']) ?></strong> <span class="muted">(<?= e($pct) ?>%)</span></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
