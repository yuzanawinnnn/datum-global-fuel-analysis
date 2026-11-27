-- Author: Yuzana Win
CREATE DATABASE IF NOT EXISTS team08
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE team08;

CREATE TABLE countries (
    country_id INT AUTO_INCREMENT PRIMARY KEY,
    country_name VARCHAR(100) NOT NULL UNIQUE,
    region VARCHAR(60) NOT NULL,
    income_level VARCHAR(30) NOT NULL,
    subsidy_level VARCHAR(30) NOT NULL,
    INDEX idx_region (region),
    INDEX idx_income_subsidy (income_level, subsidy_level)
) ENGINE=InnoDB;

CREATE TABLE fuel_types (
    fuel_type_id INT PRIMARY KEY,
    fuel_type_name VARCHAR(30) NOT NULL UNIQUE,
    unit VARCHAR(20) NOT NULL DEFAULT 'USD/Liter'
) ENGINE=InnoDB;

CREATE TABLE time_periods (
    period_id INT AUTO_INCREMENT PRIMARY KEY,
    recorded_date DATE NOT NULL UNIQUE,
    year SMALLINT NOT NULL,
    month TINYINT NOT NULL,
    quarter TINYINT NOT NULL,
    season VARCHAR(15) NOT NULL,
    INDEX idx_season (season),
    INDEX idx_year_month (year, month)
) ENGINE=InnoDB;

CREATE TABLE fuel_prices (
    price_id INT AUTO_INCREMENT PRIMARY KEY,
    country_id INT NOT NULL,
    fuel_type_id INT NOT NULL,
    period_id INT NOT NULL,
    price_usd_liter DECIMAL(8, 3) NOT NULL,
    CONSTRAINT fk_fp_country FOREIGN KEY (country_id) REFERENCES countries(country_id) ON DELETE CASCADE,
    CONSTRAINT fk_fp_fuel FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(fuel_type_id) ON DELETE RESTRICT,
    CONSTRAINT fk_fp_period FOREIGN KEY (period_id) REFERENCES time_periods(period_id) ON DELETE CASCADE,
    UNIQUE KEY uq_country_fuel_period (country_id, fuel_type_id, period_id),
    INDEX idx_fuel_period (fuel_type_id, period_id)
) ENGINE=InnoDB;

CREATE TABLE market_indicators (
    indicator_id INT AUTO_INCREMENT PRIMARY KEY,
    country_id INT NOT NULL,
    period_id INT NOT NULL,
    brent_crude_usd DECIMAL(8, 2) NOT NULL,
    tax_percentage DECIMAL(5, 2) NOT NULL,
    CONSTRAINT fk_mi_country FOREIGN KEY (country_id) REFERENCES countries(country_id) ON DELETE CASCADE,
    CONSTRAINT fk_mi_period FOREIGN KEY (period_id) REFERENCES time_periods(period_id) ON DELETE CASCADE,
    UNIQUE KEY uq_country_period (country_id, period_id)
) ENGINE=InnoDB;
