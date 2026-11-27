<?php
require_once 'config.php';

/*
 * Author: Issa Batoul 2271098
 */

$_SESSION['last_page'] = 'Manage Data';

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve session messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

// Escape values for safe HTML output
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Load dropdown options
$countries = $pdo->query(
    "SELECT country_id, country_name
     FROM countries
     ORDER BY country_name"
)->fetchAll();

$fuelTypes = $pdo->query(
    "SELECT fuel_type_id, fuel_type_name
     FROM fuel_types
     ORDER BY fuel_type_name"
)->fetchAll();

$years = $pdo->query(
    "SELECT DISTINCT year
     FROM time_periods
     ORDER BY year DESC"
)->fetchAll(PDO::FETCH_COLUMN);

// Read selected filters
$country = (int)($_GET['country'] ?? 0);
$fuel = (int)($_GET['fuel'] ?? 0);
$year = (int)($_GET['year'] ?? 0);

// Build dynamic SQL conditions
$conditions = [];
$params = [];

if ($country > 0) {
    $conditions[] = "fp.country_id = ?";
    $params[] = $country;
}

if ($fuel > 0) {
    $conditions[] = "fp.fuel_type_id = ?";
    $params[] = $fuel;
}

if ($year > 0) {
    $conditions[] = "tp.year = ?";
    $params[] = $year;
}

$where = $conditions
    ? " WHERE " . implode(" AND ", $conditions)
    : "";

// Shared JOIN query
$from = "
    FROM fuel_prices fp
    JOIN countries c
        ON fp.country_id = c.country_id
    JOIN fuel_types ft
        ON fp.fuel_type_id = ft.fuel_type_id
    JOIN time_periods tp
        ON fp.period_id = tp.period_id
";

// Count matching records
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) " . $from . $where
);

$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();

// Pagination
$perPage = 20;
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
$page = max(1, (int)($_GET['page'] ?? 1));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Retrieve records
$sql = "
    SELECT
        fp.price_id,
        c.country_name,
        c.region,
        ft.fuel_type_name,
        tp.recorded_date,
        tp.season,
        fp.price_usd_liter
    " . $from . $where . "
    ORDER BY tp.recorded_date DESC,
             c.country_name ASC,
             ft.fuel_type_name ASC,
             fp.price_id ASC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Preserve filters when changing pages
function pageUrl($page) {
    $query = $_GET;
    $query['page'] = $page;
    return 'manage_data.php?' . http_build_query($query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>DATUM | Manage Data</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="main-content">

    <div class="topbar">
        <span>Analytics / Manage Data</span>
        <span class="status">● Database Connected</span>
    </div>

    <section class="page-heading">
        <div class="eyebrow">DATA MANAGEMENT</div>
        <h1>Fuel Price Data Management</h1>
        <p>
            Browse, filter and manage historical
            fuel price records.
        </p>
    </section>

    <!-- Success and error messages -->

    <?php if ($success): ?>
        <div class="alert alert-success">
            ✓ <?= h($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <!-- Filter section -->

    <section class="panel">

        <h3 class="panel-title">Filter Records</h3>

        <form method="GET" action="manage_data.php">

            <div class="filter-grid">

                <div class="form-group">
                    <label for="country">Country</label>

                    <select name="country" id="country">
                        <option value="0">All Countries</option>

                        <?php foreach ($countries as $c): ?>
                            <option
                                value="<?= $c['country_id'] ?>"
                                <?= $country == $c['country_id']
                                    ? 'selected' : '' ?>>
                                <?= h($c['country_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="fuel">Fuel Type</label>

                    <select name="fuel" id="fuel">
                        <option value="0">All Fuel Types</option>

                        <?php foreach ($fuelTypes as $f): ?>
                            <option
                                value="<?= $f['fuel_type_id'] ?>"
                                <?= $fuel == $f['fuel_type_id']
                                    ? 'selected' : '' ?>>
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
                            <option
                                value="<?= $y ?>"
                                <?= $year == $y
                                    ? 'selected' : '' ?>>
                                <?= h($y) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="filter-actions">

                <button type="submit" class="btn">
                    Apply Filters
                </button>

                <a href="manage_data.php"
                   class="btn-secondary">
                    Reset Filters
                </a>

            </div>

        </form>

    </section>

    <!-- Fuel price records table -->

    <section class="panel">

        <div class="table-heading">

            <div>
                <h3>Fuel Price Records</h3>
                <p>
                    <?= number_format($totalRecords) ?>
                    matching records
                </p>
            </div>

            <a href="record_form.php" class="btn">
                + Add Record
            </a>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Country</th>
                        <th>Region</th>
                        <th>Fuel Type</th>
                        <th>Date</th>
                        <th>Season</th>
                        <th>Price (USD/L)</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($records)): ?>

                        <tr>
                            <td colspan="8" class="empty-state">
                                No matching records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($records as $record): ?>

                        <tr>

                            <td>
                                <?= h($record['price_id']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= h($record['country_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= h($record['region']) ?>
                            </td>

                            <td>
                                <span class="fuel-badge">
                                    <?= h($record['fuel_type_name']) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($record['recorded_date']) ?>
                            </td>

                            <td>
                                <?= h($record['season']) ?>
                            </td>

                            <td class="price-value">
                                $<?= number_format(
                                    (float)$record['price_usd_liter'], 3
                                ) ?>
                            </td>

                            <td>

                                <div class="row-actions">

                                    <!-- Edit record -->

                                    <a href="record_form.php?id=<?= h($record['price_id']) ?>"
                                       class="action-edit">
                                        Edit
                                    </a>

                                    <!-- Delete record -->

                                    <form method="POST"
                                          action="data_actions.php"
                                          onsubmit="return confirm('Are you sure you want to delete this record?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= h($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete">

                                        <input type="hidden"
                                               name="price_id"
                                               value="<?= h($record['price_id']) ?>">

                                        <button type="submit"
                                                class="action-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- Pagination -->

        <div class="pagination">

            <span class="pagination-info">
                Showing
                <?= $totalRecords > 0 ? $offset + 1 : 0 ?>
                –
                <?= min($offset + $perPage, $totalRecords) ?>
                of <?= number_format($totalRecords) ?>
            </span>

            <div class="pagination-links">

                <?php if ($page > 1): ?>

                    <a href="<?= h(pageUrl(1)) ?>">
                        First
                    </a>

                    <a href="<?= h(pageUrl($page - 1)) ?>">
                        ← Previous
                    </a>

                <?php endif; ?>

                <span class="current-page">
                    <?= $page ?> / <?= $totalPages ?>
                </span>

                <?php if ($page < $totalPages): ?>

                    <a href="<?= h(pageUrl($page + 1)) ?>">
                        Next →
                    </a>

                    <a href="<?= h(pageUrl($totalPages)) ?>">
                        Last
                    </a>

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
