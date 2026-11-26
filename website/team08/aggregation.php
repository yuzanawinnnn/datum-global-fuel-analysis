<?php
/*
 * Author: Jihyun Shin (2467019)
 * Role: Seasonal Fuel Price Comparison (Complex Grouping Aggregation)
 */
require_once 'config.php';

$_SESSION['last_page'] = 'Seasonal Analysis';

// Escape values for safe HTML output
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Load dropdown selection lists
$countries = $pdo->query(
    "SELECT country_id, country_name, region 
     FROM countries 
     ORDER BY country_name ASC"
)->fetchAll();

$fuelTypes = $pdo->query(
    "SELECT fuel_type_id, fuel_type_name 
     FROM fuel_types 
     ORDER BY fuel_type_id ASC"
)->fetchAll();

$years = $pdo->query(
    "SELECT DISTINCT year 
     FROM time_periods 
     ORDER BY year DESC"
)->fetchAll(PDO::FETCH_COLUMN);

// Filter inputs
$selectedCountry = (int)($_GET['country'] ?? 0);
$selectedYear = (int)($_GET['year'] ?? 0);
$selectedSeason = trim($_GET['season'] ?? '');
$selectedFuel = (int)($_GET['fuel'] ?? 1); // Default: Petrol (1)

// Dynamic WHERE construction
$conditions = ["fp.fuel_type_id = :fuel_type_id"];
$params = ['fuel_type_id' => $selectedFuel];

if ($selectedCountry > 0) {
    $conditions[] = "c.country_id = :country_id";
    $params['country_id'] = $selectedCountry;
}

if ($selectedYear > 0) {
    $conditions[] = "tp.year = :year";
    $params['year'] = $selectedYear;
}

if (!empty($selectedSeason)) {
    $conditions[] = "tp.season = :season";
    $params['season'] = $selectedSeason;
}

$whereClause = "WHERE " . implode(" AND ", $conditions);

// 1. Overall KPI Metric Summary
$summarySql = "
    SELECT 
        COUNT(fp.price_id) AS total_records,
        COUNT(DISTINCT c.country_id) AS country_count,
        ROUND(AVG(fp.price_usd_liter), 3) AS overall_avg,
        ROUND(MIN(fp.price_usd_liter), 3) AS overall_min,
        ROUND(MAX(fp.price_usd_liter), 3) AS overall_max,
        ROUND(MAX(fp.price_usd_liter) - MIN(fp.price_usd_liter), 3) AS price_spread
    FROM fuel_prices fp
    JOIN countries c ON fp.country_id = c.country_id
    JOIN time_periods tp ON fp.period_id = tp.period_id
    $whereClause
";
$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

// 2. Count distinct aggregate groups for pagination
$countSql = "
    SELECT COUNT(*) FROM (
        SELECT 1
        FROM fuel_prices fp
        JOIN countries c ON fp.country_id = c.country_id
        JOIN time_periods tp ON fp.period_id = tp.period_id
        $whereClause
        GROUP BY c.country_id, tp.year, tp.season
    ) AS grouped_records
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();

// 3. Pagination calculation (20 records per page)
$perPage = 20;
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
$page = max(1, (int)($_GET['page'] ?? 1));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// 4. Core Aggregation Query with LIMIT and OFFSET
$aggSql = "
    SELECT 
        c.country_name,
        c.region,
        tp.year,
        tp.season,
        COUNT(fp.price_id) AS sample_count,
        ROUND(AVG(fp.price_usd_liter), 3) AS avg_price,
        ROUND(MIN(fp.price_usd_liter), 3) AS min_price,
        ROUND(MAX(fp.price_usd_liter), 3) AS max_price,
        ROUND(MAX(fp.price_usd_liter) - MIN(fp.price_usd_liter), 3) AS seasonal_spread,
        ROUND(STDDEV(fp.price_usd_liter), 3) AS volatility
    FROM fuel_prices fp
    JOIN countries c ON fp.country_id = c.country_id
    JOIN time_periods tp ON fp.period_id = tp.period_id
    $whereClause
    GROUP BY c.country_id, c.country_name, c.region, tp.year, tp.season
    ORDER BY c.country_name ASC, tp.year DESC, FIELD(tp.season, 'Spring', 'Summer', 'Autumn', 'Winter')
    LIMIT $perPage OFFSET $offset
";
$aggStmt = $pdo->prepare($aggSql);
$aggStmt->execute($params);
$comparisonData = $aggStmt->fetchAll();

// Preserve active filter parameters when changing pages
function pageUrl($page) {
    $query = $_GET;
    $query['page'] = $page;
    return 'aggregation.php?' . http_build_query($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATUM | Seasonal Fuel Price Comparison</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="main-content">
    <div class="topbar">
        <span>Analytics / Seasonal Analysis</span>
        <span class="status">● Database Connected</span>
    </div>

    <section class="page-heading">
        <div class="eyebrow">AGGREGATION ANALYSIS</div>
        <h1>Seasonal Fuel Price Comparison</h1>
        <p>Calculate and compare average, minimum, and maximum fuel prices across countries, years, and seasons.</p>
    </section>

    <!-- KPI Metric Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <span>Filtered Average Price</span>
            <h2>$<?= number_format((float)($summary['overall_avg'] ?? 0), 3) ?></h2>
            <p>Average across active selection</p>
        </div>
        <div class="stat-card">
            <span>Minimum Price Observed</span>
            <h2>$<?= number_format((float)($summary['overall_min'] ?? 0), 3) ?></h2>
            <p>Lowest record in filtered scope</p>
        </div>
        <div class="stat-card">
            <span>Maximum Price Observed</span>
            <h2>$<?= number_format((float)($summary['overall_max'] ?? 0), 3) ?></h2>
            <p>Highest record in filtered scope</p>
        </div>
        <div class="stat-card">
            <span>Price Spread Amplitude</span>
            <h2>$<?= number_format((float)($summary['price_spread'] ?? 0), 3) ?></h2>
            <p>Max price - Min price difference</p>
        </div>
    </div>

    <!-- Filter Control Panel -->
    <section class="panel">
        <h3 class="panel-title">Filter Records</h3>
        <form method="GET" action="aggregation.php">
            <div class="filter-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group">
                    <label for="country">Country</label>
                    <select name="country" id="country">
                        <option value="0">All Countries</option>
                        <?php foreach ($countries as $c): ?>
                            <option value="<?= $c['country_id'] ?>" <?= $selectedCountry === (int)$c['country_id'] ? 'selected' : '' ?>>
                                <?= h($c['country_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="year">Year</label>
                    <select name="year" id="year">
                        <option value="0">All Years</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?= $y ?>" <?= $selectedYear === (int)$y ? 'selected' : '' ?>>
                                <?= h($y) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="season">Season</label>
                    <select name="season" id="season">
                        <option value="">All Seasons</option>
                        <option value="Spring" <?= $selectedSeason === 'Spring' ? 'selected' : '' ?>>Spring</option>
                        <option value="Summer" <?= $selectedSeason === 'Summer' ? 'selected' : '' ?>>Summer</option>
                        <option value="Autumn" <?= $selectedSeason === 'Autumn' ? 'selected' : '' ?>>Autumn</option>
                        <option value="Winter" <?= $selectedSeason === 'Winter' ? 'selected' : '' ?>>Winter</option>
                    </select>
                </div>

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
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">Apply Filters</button>
                <a href="aggregation.php" class="btn-secondary">Reset Filters</a>
            </div>
        </form>
    </section>

    <!-- Core Aggregation Table with Pagination -->
    <section class="panel">
        <div class="table-heading">
            <div>
                <h3>Seasonal Aggregate Records</h3>
                <p><?= number_format($totalRecords) ?> total aggregate groups</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>Region</th>
                        <th>Year</th>
                        <th>Season</th>
                        <th>Observations</th>
                        <th>Min Price</th>
                        <th>Avg Price (USD/L)</th>
                        <th>Max Price</th>
                        <th>Spread</th>
                        <th>Volatility</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comparisonData)): ?>
                        <tr>
                            <td colspan="10" class="empty-state">No matching aggregate records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($comparisonData as $row): ?>
                            <tr>
                                <td><strong><?= h($row['country_name']) ?></strong></td>
                                <td><?= h($row['region']) ?></td>
                                <td><?= h($row['year']) ?></td>
                                <td><span class="fuel-badge"><?= h($row['season']) ?></span></td>
                                <td><?= number_format($row['sample_count']) ?></td>
                                <td class="price-value">$<?= number_format((float)$row['min_price'], 3) ?></td>
                                <td class="price-value" style="color: var(--accent); font-weight: 700;">
                                    $<?= number_format((float)$row['avg_price'], 3) ?>
                                </td>
                                <td class="price-value">$<?= number_format((float)$row['max_price'], 3) ?></td>
                                <td class="price-value">$<?= number_format((float)$row['seasonal_spread'], 3) ?></td>
                                <td><?= number_format((float)$row['volatility'], 3) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination (Exact Match with Team Layout) -->
        <div class="pagination">
            <span class="pagination-info">
                Showing <?= $totalRecords > 0 ? $offset + 1 : 0 ?> – <?= min($offset + $perPage, $totalRecords) ?> of <?= number_format($totalRecords) ?>
            </span>

            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a href="<?= h(pageUrl(1)) ?>">First</a>
                    <a href="<?= h(pageUrl($page - 1)) ?>">← Previous</a>
                <?php endif; ?>

                <span class="current-page"><?= $page ?> / <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= h(pageUrl($page + 1)) ?>">Next →</a>
                    <a href="<?= h(pageUrl($totalPages)) ?>">Last</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer class="main-footer">
        DATUM · Group 08 · Big Data Application 2026
    </footer>
</main>

</body>
</html>