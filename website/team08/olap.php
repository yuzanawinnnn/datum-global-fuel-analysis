<?php
/*
 * Author: Jihyun Shin (2467019)
 * Role: Global Fuel Price Breakdown (OLAP Drill-Down & WITH ROLLUP)
 */
require_once 'config.php';

$_SESSION['last_page'] = 'Global Breakdown';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$fuelTypes = $pdo->query("SELECT fuel_type_id, fuel_type_name FROM fuel_types ORDER BY fuel_type_id ASC")->fetchAll();
$years = $pdo->query("SELECT DISTINCT year FROM time_periods ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);

// Selections
$selectedFuel = (int)($_GET['fuel'] ?? 1);
$selectedYear = (int)($_GET['year'] ?? 0); // 0 = All Years
$selRegion    = trim($_GET['region'] ?? '');
$selCountry   = (int)($_GET['country_id'] ?? 0);

$countryName = '';
if ($selCountry > 0) {
    $cStmt = $pdo->prepare("SELECT country_name FROM countries WHERE country_id = ?");
    $cStmt->execute([$selCountry]);
    $countryName = $cStmt->fetchColumn() ?: '';
}

// Build WHERE conditions
$conditions = ["fp.fuel_type_id = :fuel_type_id"];
$params = ['fuel_type_id' => $selectedFuel];

if ($selectedYear > 0) {
    $conditions[] = "tp.year = :year";
    $params['year'] = $selectedYear;
}

// Drill-Down Level Determination
if ($selCountry > 0) {
    // Level 2: Seasonal breakdown for selected country
    $levelName = 'Season';
    $conditions[] = "c.country_id = :country_id";
    $params['country_id'] = $selCountry;

    $sql = "
        SELECT 
            tp.season AS label,
            COUNT(fp.price_id) AS sample_size,
            ROUND(AVG(fp.price_usd_liter), 3) AS avg_price,
            ROUND(MIN(fp.price_usd_liter), 3) AS min_price,
            ROUND(MAX(fp.price_usd_liter), 3) AS max_price,
            NULL AS next_id
        FROM fuel_prices fp
        JOIN countries c ON fp.country_id = c.country_id
        JOIN time_periods tp ON fp.period_id = tp.period_id
        WHERE " . implode(" AND ", $conditions) . "
        GROUP BY tp.season WITH ROLLUP
    ";
} elseif (!empty($selRegion)) {
    // Level 1: Country breakdown for selected region
    $levelName = 'Country';
    $conditions[] = "c.region = :region";
    $params['region'] = $selRegion;

    $sql = "
        SELECT 
            c.country_name AS label,
            COUNT(fp.price_id) AS sample_size,
            ROUND(AVG(fp.price_usd_liter), 3) AS avg_price,
            ROUND(MIN(fp.price_usd_liter), 3) AS min_price,
            ROUND(MAX(fp.price_usd_liter), 3) AS max_price,
            c.country_id AS next_id
        FROM fuel_prices fp
        JOIN countries c ON fp.country_id = c.country_id
        JOIN time_periods tp ON fp.period_id = tp.period_id
        WHERE " . implode(" AND ", $conditions) . "
        GROUP BY c.country_name WITH ROLLUP
    ";
} else {
    // Level 0: Regional breakdown
    $levelName = 'Region';
    $sql = "
        SELECT 
            c.region AS label,
            COUNT(fp.price_id) AS sample_size,
            ROUND(AVG(fp.price_usd_liter), 3) AS avg_price,
            ROUND(MIN(fp.price_usd_liter), 3) AS min_price,
            ROUND(MAX(fp.price_usd_liter), 3) AS max_price,
            c.region AS next_id
        FROM fuel_prices fp
        JOIN countries c ON fp.country_id = c.country_id
        JOIN time_periods tp ON fp.period_id = tp.period_id
        WHERE " . implode(" AND ", $conditions) . "
        GROUP BY c.region WITH ROLLUP
    ";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

function navUrl($fuel, $year, $region = '', $countryId = 0) {
    $p = ['fuel' => $fuel];
    if ($year > 0) $p['year'] = $year;
    if (!empty($region)) $p['region'] = $region;
    if ($countryId > 0) $p['country_id'] = $countryId;
    return 'olap.php?' . http_build_query($p);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATUM | Global Breakdown</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .drill-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            background: white;
            border: 1px solid var(--border);
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
        }
        .drill-nav a { color: var(--accent); font-weight: 600; }
        .drill-nav span.current { color: var(--navy); font-weight: 700; }
        .row-rollup {
            background-color: #f1f5f9 !important;
            font-weight: 700;
            border-top: 2px solid var(--navy);
        }
        .action-link {
            color: var(--accent);
            font-weight: 600;
        }
        .action-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<main class="main-content">
    <div class="topbar">
        <span>Analytics / Global Breakdown</span>
        <span class="status">● Database Connected</span>
    </div>

    <section class="page-heading">
        <div class="eyebrow">HIERARCHICAL BREAKDOWN</div>
        <h1>Global Fuel Price Breakdown</h1>
        <p>Explore summaries by clicking through regions and individual countries.</p>
    </section>

    <section class="panel">
        <form method="GET" action="olap.php">
            <div class="filter-grid" style="grid-template-columns: 1fr 1fr auto;">
                <div class="form-group">
                    <label for="fuel">Fuel Type</label>
                    <select name="fuel" id="fuel">
                        <?php foreach ($fuelTypes as $f): ?>
                            <option value="<?= $f['fuel_type_id'] ?>" <?= $selectedFuel === (int)$f['fuel_type_id'] ? 'selected' : '' ?>>
                                <?= h($f['fuel_type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="year">Year</label>
                    <select name="year" id="year">
                        <option value="0">All Years</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?= $y ?>" <?= $selectedYear === (int)$y ? 'selected' : '' ?>><?= h($y) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions" style="margin-top: 23px;">
                    <button type="submit" class="btn">Update Base</button>
                    <a href="olap.php?fuel=<?= $selectedFuel ?>&year=<?= $selectedYear ?>" class="btn-secondary">Reset View</a>
                </div>
            </div>
        </form>
    </section>

    <!-- Navigation Breadcrumbs -->
    <nav class="drill-nav">
        <span>View:</span>
        <a href="<?= navUrl($selectedFuel, $selectedYear) ?>">All Regions</a>
        <?php if (!empty($selRegion)): ?>
            <span>/</span>
            <a href="<?= navUrl($selectedFuel, $selectedYear, $selRegion) ?>"><?= h($selRegion) ?></a>
        <?php endif; ?>
        <?php if ($selCountry > 0): ?>
            <span>/</span>
            <span class="current"><?= h($countryName) ?></span>
        <?php endif; ?>
    </nav>

    <section class="panel">
        <div class="table-heading">
            <div>
                <h3>
                    <?php if ($levelName === 'Region'): ?>
                        1. Regional Summary
                    <?php elseif ($levelName === 'Country'): ?>
                        2. Countries in <?= h($selRegion) ?>
                    <?php else: ?>
                        3. Seasonal Breakdown for <?= h($countryName) ?>
                    <?php endif; ?>
                </h3>
                <p>Calculated via SQL grouping with <code>WITH ROLLUP</code> summary</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th><?= $levelName ?></th>
                        <th>Observations</th>
                        <th>Min Price (USD/L)</th>
                        <th>Avg Price (USD/L)</th>
                        <th>Max Price (USD/L)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $detailRows = [];
                    $totalRow = null;
                    foreach ($rows as $r) {
                        if (is_null($r['label'])) {
                            $totalRow = $r;
                        } else {
                            $detailRows[] = $r;
                        }
                    }
                    ?>

                    <?php if (empty($detailRows)): ?>
                        <tr><td colspan="6" class="empty-state">No records available for this level.</td></tr>
                    <?php else: ?>
                        <?php foreach ($detailRows as $row): ?>
                            <tr>
                                <td><strong><?= h($row['label']) ?></strong></td>
                                <td><?= number_format($row['sample_size']) ?></td>
                                <td class="price-value">$<?= number_format((float)$row['min_price'], 3) ?></td>
                                <td class="price-value" style="color: var(--accent); font-weight: 700;">$<?= number_format((float)$row['avg_price'], 3) ?></td>
                                <td class="price-value">$<?= number_format((float)$row['max_price'], 3) ?></td>
                                <td>
                                    <?php if ($levelName === 'Region'): ?>
                                        <a href="<?= navUrl($selectedFuel, $selectedYear, $row['next_id']) ?>" class="action-link">View Countries →</a>
                                    <?php elseif ($levelName === 'Country'): ?>
                                        <a href="<?= navUrl($selectedFuel, $selectedYear, $selRegion, $row['next_id']) ?>" class="action-link">View Seasons →</a>
                                    <?php else: ?>
                                        <span style="color: var(--muted); font-size: 12px;"> - </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ($totalRow): ?>
                            <tr class="row-rollup">
                                <td><?= $levelName === 'Region' ? 'TOTAL (ALL REGIONS)' : 'SUBTOTAL' ?></td>
                                <td><?= number_format($totalRow['sample_size']) ?></td>
                                <td class="price-value">$<?= number_format((float)$totalRow['min_price'], 3) ?></td>
                                <td class="price-value" style="color: var(--navy); font-weight: 800;">$<?= number_format((float)$totalRow['avg_price'], 3) ?></td>
                                <td class="price-value">$<?= number_format((float)$totalRow['max_price'], 3) ?></td>
                                <td><span class="fuel-badge">ROLLUP TOTAL</span></td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <footer class="main-footer">
        DATUM · Group 08 · Big Data Application 2026
    </footer>
</main>
</body>
</html>