<?php
require_once 'config.php';
/*
 * Author: Issa Batoul 2271098
 */

$totalPrices = $pdo->query(
    "SELECT COUNT(*) FROM fuel_prices"
)->fetchColumn();

$totalCountries = $pdo->query(
    "SELECT COUNT(*) FROM countries"
)->fetchColumn();

$totalFuels = $pdo->query(
    "SELECT COUNT(*) FROM fuel_types"
)->fetchColumn();

$totalPeriods = $pdo->query(
    "SELECT COUNT(*) FROM time_periods"
)->fetchColumn();

$dateRange = $pdo->query(
    "SELECT MIN(year) AS start_year,
            MAX(year) AS end_year
     FROM time_periods"
)->fetch();

$_SESSION['last_page'] = 'Overview';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>DATUM | Overview</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="main-content">

    <div class="topbar">
        <span>Analytics / Overview</span>
        <span class="status">
            ● Database Connected
        </span>
    </div>

    <section class="page-heading">
        <div class="eyebrow">GLOBAL ENERGY DATA</div>
        <h1>Global Fuel Price Overview</h1>
        <p>
            Explore seasonal patterns, regional differences
            and historical trends in global fuel prices.
        </p>
    </section>

    <div class="stats-grid">

        <div class="stat-card">
            <span>Fuel Price Records</span>
            <h2><?= number_format($totalPrices) ?></h2>
            <p>Historical price observations</p>
        </div>

        <div class="stat-card">
            <span>Countries</span>
            <h2><?= number_format($totalCountries) ?></h2>
            <p>Global geographic coverage</p>
        </div>

        <div class="stat-card">
            <span>Fuel Types</span>
            <h2><?= number_format($totalFuels) ?></h2>
            <p>Petrol, Diesel and LPG</p>
        </div>

        <div class="stat-card">
            <span>Weekly Periods</span>
            <h2><?= number_format($totalPeriods) ?></h2>
            <p>
                <?= $dateRange['start_year'] ?> –
                <?= $dateRange['end_year'] ?>
            </p>
        </div>

    </div>

    <section class="section-heading">
        <h2>Explore the Dataset</h2>
        <p>Select an analysis module to get started.</p>
    </section>

    <div class="module-grid">

        <a class="module-card" href="aggregation.php">
            <div class="module-icon">▥</div>
            <div class="module-tag">AGGREGATION</div>
            <h3>Seasonal Fuel Price Comparison</h3>
            <p>
                Compare average, minimum and maximum
                fuel prices across countries and seasons.
            </p>
            <span class="module-link">Explore analysis →</span>
        </a>

        <a class="module-card" href="olap.php">
            <div class="module-icon">◎</div>
            <div class="module-tag">OLAP</div>
            <h3>Global Fuel Price Breakdown</h3>
            <p>
                Explore fuel prices at different geographic
                and temporal levels using rollup and drill-down.
            </p>
            <span class="module-link">Explore analysis →</span>
        </a>

        <a class="module-card" href="ranking.php">
            <div class="module-icon">★</div>
            <div class="module-tag">RANKING</div>
            <h3>Country Fuel Price Rankings</h3>
            <p>
                Identify countries with the highest and
                lowest fuel prices across selected periods.
            </p>
            <span class="module-link">Explore analysis →</span>
        </a>

        <a class="module-card" href="windowing.php">
            <div class="module-icon">↗</div>
            <div class="module-tag">WINDOWING</div>
            <h3>Fuel Price Trends & Changes</h3>
            <p>
                Analyze historical price movements,
                moving averages and changes over time.
            </p>
            <span class="module-link">Explore analysis →</span>
        </a>

    </div>

    <section class="data-banner">
        <div>
            <h3>Fuel Price Data Management</h3>
            <p>View, search, add, edit and delete fuel price records.</p>
        </div>
        <a href="manage_data.php" class="btn">
            Manage Data →
        </a>
    </section>

    <footer class="main-footer">
        DATUM · Group 08 · Big Data Application 2026
    </footer>

</main>

</body>
</html>
