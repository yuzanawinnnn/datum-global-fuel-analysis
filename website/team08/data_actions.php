<?php
require_once 'config.php';
/*
 * Author: Issa Batoul 2271098
 */
// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_data.php');
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        (string)($_POST['csrf_token'] ?? '')
    )
) {
    http_response_code(403);
    exit('Invalid request.');
}

$action = $_POST['action'] ?? '';

try {

    // DELETE RECORD
    if ($action === 'delete') {

        $priceId = (int)($_POST['price_id'] ?? 0);

        if ($priceId <= 0) {
            throw new InvalidArgumentException('Invalid record ID.');
        }

        $stmt = $pdo->prepare(
            "DELETE FROM fuel_prices WHERE price_id = ?"
        );

        $stmt->execute([$priceId]);

        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Record not found.');
        }

        $_SESSION['success'] = 'Record deleted successfully.';
    }

    // ADD OR UPDATE RECORD
    elseif ($action === 'add' || $action === 'edit') {

        $countryId = (int)($_POST['country_id'] ?? 0);
        $fuelTypeId = (int)($_POST['fuel_type_id'] ?? 0);
        $recordedDate = $_POST['recorded_date'] ?? '';
        $price = trim($_POST['price_usd_liter'] ?? '');

        // Validate input
        if (
            $countryId <= 0 ||
            $fuelTypeId <= 0 ||
            !preg_match('/^\d{1,5}(\.\d{1,3})?$/', $price) ||
            (float)$price <= 0 ||
            (float)$price > 99999.999
        ) {
            throw new InvalidArgumentException(
                'Please enter valid country, fuel and price values.'
            );
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $recordedDate
        );

        if (!$date || $date->format('Y-m-d') !== $recordedDate) {
            throw new InvalidArgumentException(
                'Please enter a valid recording date.'
            );
        }

        // Start database transaction
        $pdo->beginTransaction();

        // Check whether the recording date already exists
        $stmt = $pdo->prepare(
            "SELECT period_id
             FROM time_periods
             WHERE recorded_date = ?"
        );

        $stmt->execute([$recordedDate]);
        $periodId = $stmt->fetchColumn();

        // Create a new time period if necessary
        if (!$periodId) {

            $year = (int)$date->format('Y');
            $month = (int)$date->format('n');
            $quarter = (int)ceil($month / 3);

            if (in_array($month, [12, 1, 2])) {
                $season = 'Winter';
            } elseif (in_array($month, [3, 4, 5])) {
                $season = 'Spring';
            } elseif (in_array($month, [6, 7, 8])) {
                $season = 'Summer';
            } else {
                $season = 'Autumn';
            }

            $stmt = $pdo->prepare(
                "INSERT INTO time_periods
                 (recorded_date, year, month, quarter, season)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $recordedDate,
                $year,
                $month,
                $quarter,
                $season
            ]);

            $periodId = $pdo->lastInsertId();
        }

        // INSERT
        if ($action === 'add') {

            $stmt = $pdo->prepare(
                "INSERT INTO fuel_prices
                 (country_id, fuel_type_id, period_id, price_usd_liter)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $countryId,
                $fuelTypeId,
                $periodId,
                $price
            ]);

            $message = 'New fuel price record added successfully.';
        }

        // UPDATE
        else {

            $priceId = (int)($_POST['price_id'] ?? 0);

            if ($priceId <= 0) {
                throw new InvalidArgumentException(
                    'Invalid record ID.'
                );
            }

            $check = $pdo->prepare(
                "SELECT price_id FROM fuel_prices
                 WHERE price_id = ? FOR UPDATE"
            );

            $check->execute([$priceId]);

            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException(
                    'Record not found.'
                );
            }

            $stmt = $pdo->prepare(
                "UPDATE fuel_prices
                 SET country_id = ?,
                     fuel_type_id = ?,
                     period_id = ?,
                     price_usd_liter = ?
                 WHERE price_id = ?"
            );

            $stmt->execute([
                $countryId,
                $fuelTypeId,
                $periodId,
                $price,
                $priceId
            ]);

            $message = 'Fuel price record updated successfully.';
        }

        // Commit transaction
        $pdo->commit();

        $_SESSION['success'] = $message;

    } else {
        throw new InvalidArgumentException('Invalid action.');
    }

} catch (PDOException $e) {

    // Roll back if any database operation fails
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $errorCode = $e->errorInfo[1] ?? 0;

    if ($errorCode == 1062) {
        $_SESSION['error'] =
            'A record with this country, fuel type and date already exists.';
    } elseif ($errorCode == 1452) {
        $_SESSION['error'] =
            'The selected country or fuel type is invalid.';
    } else {
        $_SESSION['error'] =
            'A database error occurred. Please try again.';
    }

    error_log($e->getMessage());

} catch (InvalidArgumentException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['error'] = $e->getMessage();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['error'] = 'An unexpected error occurred.';
    error_log($e->getMessage());
}

// Return to the management page
header('Location: manage_data.php');
exit;
