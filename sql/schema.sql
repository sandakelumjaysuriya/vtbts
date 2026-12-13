-- VTBTS — Vehicle / Transport Booking and Tracking System
-- MySQL 8.x schema (3NF, mirrors ERD in Portfolio Chapter 1 §3.4)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS gps_logs;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS maintenance_records;
DROP TABLE IF EXISTS maintenance_schedules;
DROP TABLE IF EXISTS trip_logs;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS drivers;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id         INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(120) NOT NULL UNIQUE,
    password_hash   CHAR(60)     NOT NULL,
    role            ENUM('Requester','Driver','Administrator') NOT NULL,
    phone           VARCHAR(20)  NULL,
    active          TINYINT(1)   NOT NULL DEFAULT 1,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vehicles (
    vehicle_id      INT AUTO_INCREMENT PRIMARY KEY,
    reg_no          VARCHAR(20)  NOT NULL UNIQUE,
    make            VARCHAR(40)  NOT NULL,
    model           VARCHAR(40)  NOT NULL,
    year            INT          NOT NULL,
    type            ENUM('Car','Van','SUV','Truck','Bus','Bike') NOT NULL,
    status          ENUM('Available','In Use','In Service','Out of Service') NOT NULL DEFAULT 'Available',
    current_odometer INT         NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE drivers (
    driver_id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT          NOT NULL,
    license_no      VARCHAR(40)  NOT NULL UNIQUE,
    license_expiry  DATE         NOT NULL,
    availability    ENUM('Available','Assigned','On Leave','Inactive') NOT NULL DEFAULT 'Available',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
    booking_id      INT AUTO_INCREMENT PRIMARY KEY,
    requester_id    INT          NOT NULL,
    vehicle_id      INT          NOT NULL,
    driver_id       INT          NULL,
    start_dt        DATETIME     NOT NULL,
    end_dt          DATETIME     NOT NULL,
    destination     VARCHAR(200) NOT NULL,
    purpose         VARCHAR(200) NOT NULL,
    status          ENUM('Pending Approval','Approved','Driver Assigned','In Progress','Completed','Rejected','Cancelled') NOT NULL DEFAULT 'Pending Approval',
    approved_by     INT          NULL,
    rejection_reason VARCHAR(255) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES users(user_id),
    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(vehicle_id),
    FOREIGN KEY (driver_id)    REFERENCES drivers(driver_id),
    FOREIGN KEY (approved_by)  REFERENCES users(user_id),
    INDEX idx_vehicle_window (vehicle_id, start_dt, end_dt),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trip_logs (
    trip_id         INT AUTO_INCREMENT PRIMARY KEY,
    booking_id      INT          NOT NULL,
    start_odometer  INT          NOT NULL,
    end_odometer    INT          NOT NULL,
    fuel_litres     DECIMAL(6,2) NOT NULL DEFAULT 0,
    notes           TEXT         NULL,
    completed_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE maintenance_schedules (
    maint_id        INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT          NOT NULL,
    type            VARCHAR(80)  NOT NULL,
    due_date        DATE         NULL,
    due_mileage     INT          NULL,
    status          ENUM('Upcoming','Due','Completed','Cancelled') NOT NULL DEFAULT 'Upcoming',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE maintenance_records (
    record_id       INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT          NOT NULL,
    service_date    DATE         NOT NULL,
    odometer        INT          NOT NULL,
    cost            DECIMAL(10,2) NOT NULL DEFAULT 0,
    vendor          VARCHAR(100) NULL,
    notes           TEXT         NULL,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT          NOT NULL,
    message         VARCHAR(255) NOT NULL,
    type            ENUM('approval','rejection','assignment','maintenance_due','trip_logged','system') NOT NULL DEFAULT 'system',
    read_flag       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- IoT: GPS tracker devices (X2150) linked to vehicles
CREATE TABLE devices (
    device_id       INT AUTO_INCREMENT PRIMARY KEY,
    mac_id          VARCHAR(32)  NOT NULL UNIQUE,  -- X2150 "id" field
    vehicle_id      INT          NULL,
    label           VARCHAR(80)  NULL,
    api_key         VARCHAR(64)  NOT NULL,
    active          TINYINT(1)   NOT NULL DEFAULT 1,
    last_seen_at    DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- GPS data points from X2150 trackers
CREATE TABLE gps_logs (
    gps_id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    device_id       INT          NOT NULL,
    vehicle_id      INT          NULL,
    gps_ts          DATETIME     NOT NULL,       -- from "ts" in each data item
    gsm_ts          DATETIME     NULL,           -- top-level "ts"
    lat             DECIMAL(10,6) NOT NULL,
    lon             DECIMAL(10,6) NOT NULL,
    speed_kmh       DECIMAL(6,2) NOT NULL DEFAULT 0,
    direction_deg   SMALLINT     NOT NULL DEFAULT 0,
    received_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id)  REFERENCES devices(device_id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE SET NULL,
    INDEX idx_device_time (device_id, gps_ts),
    INDEX idx_vehicle_time (vehicle_id, gps_ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
