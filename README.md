# datum-global-fuel-analysis
Seasonal Analysis of Global Fuel Prices — Big Data Application, Group 08 (DATUM)
# DATUM — Seasonal Analysis of Global Fuel Prices

**Group 08 | Big Data Application | Fall 2026**

## Project Overview

DATUM is a web-based fuel price analysis system designed to explore and compare global fuel prices across countries, regions, seasons, and time periods. The system uses historical fuel price data from 2020 to 2026 and provides interactive analysis through SQL-based queries.

## Main Features

- **Overview:** Dashboard displaying general dataset statistics.
- **Seasonal Analysis:** Comparison of average, minimum, and maximum fuel prices using SQL aggregation.
- **Global Breakdown:** Hierarchical data exploration using OLAP roll-up and drill-down operations.
- **Country Rankings:** Comparison of countries using RANK() and DENSE_RANK().
- **Price Trends:** Monthly price changes and moving averages using SQL window functions.
- **Manage Data:** View, add, edit, and delete fuel price records through CRUD operations.

## Technologies Used

- PHP
- HTML, CSS, JavaScript
- MySQL / MariaDB
- Apache
- Docker / XAMPP
- GitHub

## Database Structure

The database consists of five relational tables:

- `countries`
- `fuel_types`
- `time_periods`
- `fuel_prices`
- `market_indicators`

The system also implements PHP sessions, prepared statements, input validation, and database transactions.

## Project Structure

- `website/team08/` — Website source code
- `database/` — Database creation, insertion, deletion, and dump scripts
- `dataset/` — Original dataset
- `docs/` — Project documentation
- `Dockerfile` and `compose.yaml` — Local development environment

## Installation and Execution

### Using XAMPP

1. Copy the `team08` folder from the website directory into XAMPP's `htdocs` directory.
2. Start Apache and MySQL.
3. Execute `dbcreate.sql` and import `dbinsert.sql` using phpMyAdmin.
4. Ensure the database connection settings in `config.php` match the local database configuration.
5. Access the website at http://localhost/team08/.

### Using Docker

1. Clone this repository.
2. Open the project directory in a terminal.
3. Run `docker compose up -d --build`.
4. Initialize the database using `dbcreate.sql` and `dbinsert.sql` for the first setup.
5. Access the website at http://localhost:8080/.

## Data Source

[Global Fuel Prices 2020–2026 — Kaggle](https://www.kaggle.com/datasets/belbino/global-fuel-prices-20202026)

## Team Members

| Member | Main Contribution |
|---|---|
| Batoul Issa | Website foundation, UI design, CRUD operations, integration and report |
| Yuzana Win | Dataset research and database implementation |
| Jihyun Shin | Seasonal aggregation and OLAP analysis |
| Madina | Country ranking and windowing analysis |

---

DATUM · Group 08 · Big Data Application 2026