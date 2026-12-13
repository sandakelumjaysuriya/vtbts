-- Seed data for demo / viva.
-- Default passwords: admin123 / driver123 / staff123 (bcrypt hashes below).

INSERT INTO users (user_id, name, email, password_hash, role, phone, active) VALUES
  (1, 'Admin Officer',    'admin@vtbts.lk',   '$2y$10$xq8U0FNnpIODlZQoAbjfWe9zXmbDcu8pDwU/694V.XDGqNPpaSm2.', 'Administrator', '0112345000', 1),
  (2, 'Nimal Perera',     'driver@vtbts.lk',  '$2y$10$9oFkslsN0TBYQAb/yvxEkuquj0w3nI1hf60XMCF3VJLLTijcTDs5e', 'Driver',        '0771111111', 1),
  (3, 'Kamal Silva',      'driver2@vtbts.lk', '$2y$10$9oFkslsN0TBYQAb/yvxEkuquj0w3nI1hf60XMCF3VJLLTijcTDs5e', 'Driver',        '0772222222', 1),
  (4, 'Ishara Fernando',  'staff@vtbts.lk',   '$2y$10$aklg7qvLUMyNGigKRXj6NuMYMpaeYFM37cDgtZBADOl1ceElHg/Y.', 'Requester',     '0773333333', 1),
  (5, 'D. Fonseka',       'fonseka@vtbts.lk', '$2y$10$aklg7qvLUMyNGigKRXj6NuMYMpaeYFM37cDgtZBADOl1ceElHg/Y.', 'Requester',     '0774444444', 1);

INSERT INTO vehicles (vehicle_id, reg_no, make, model, year, type, status, current_odometer) VALUES
  (1, 'VBX-1234', 'Toyota',     'Hiace',   2021, 'Van',   'Available',  48230),
  (2, 'VBX-5508', 'Toyota',     'Dyna',    2019, 'Truck', 'Available',  95100),
  (3, 'VBX-7012', 'Honda',      'Civic',   2022, 'Car',   'Available',  22400),
  (4, 'VBX-2200', 'Mitsubishi', 'Montero', 2020, 'SUV',   'In Service', 61500),
  (5, 'VBX-9981', 'Nissan',     'Caravan', 2023, 'Van',   'Available',  12800);

INSERT INTO drivers (driver_id, user_id, license_no, license_expiry, availability) VALUES
  (1, 2, 'B1234567', '2028-05-20', 'Available'),
  (2, 3, 'B7654321', '2027-09-10', 'Available');

INSERT INTO bookings (booking_id, requester_id, vehicle_id, driver_id, start_dt, end_dt, destination, purpose, status, approved_by) VALUES
  (101, 4, 1, 1, CONCAT(CURDATE(),' 09:00:00'),                        CONCAT(CURDATE(),' 13:00:00'),                        'Head Office - Client Site', 'Client visit',  'Driver Assigned', 1),
  (102, 4, 3, NULL, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 14:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 17:00:00'), 'Airport pickup',            'Guest arrival', 'Pending Approval', NULL),
  (103, 4, 2, 2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY),' 08:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY),' 16:00:00'), 'Warehouse run',             'Delivery',      'Completed',       1),
  (104, 5, 5, NULL, CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 09:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 15:00:00'), 'Training centre',           'Staff workshop','Pending Approval', NULL);

INSERT INTO trip_logs (booking_id, start_odometer, end_odometer, fuel_litres, notes, completed_at) VALUES
  (103, 94950, 95100, 18.50, 'Normal run, no issues.', CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY),' 16:10:00'));

INSERT INTO maintenance_schedules (vehicle_id, type, due_date, due_mileage, status) VALUES
  (1, 'Oil change',   DATE_ADD(CURDATE(), INTERVAL 5 DAY),  50000, 'Upcoming'),
  (2, 'Tyres',        DATE_SUB(CURDATE(), INTERVAL 2 DAY),  96000, 'Due'),
  (3, 'Full service', DATE_ADD(CURDATE(), INTERVAL 22 DAY), 25000, 'Upcoming'),
  (4, 'Brake pads',   DATE_SUB(CURDATE(), INTERVAL 1 DAY),  62000, 'Due');

INSERT INTO maintenance_records (vehicle_id, service_date, odometer, cost, vendor, notes) VALUES
  (1, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 45120, 12500.00, 'ABC Motors',  'Oil + filters'),
  (2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 94000, 32000.00, 'Lanka Tyres', 'Rear tyres replaced');

INSERT INTO notifications (user_id, message, type) VALUES
  (4, 'Your booking #101 has been approved and a driver assigned.', 'approval'),
  (1, 'Vehicle VBX-5508 is DUE for tyre service.',                   'maintenance_due'),
  (2, 'You have been assigned trip #101 - Client visit.',           'assignment');

-- IoT: devices (X2150 trackers)
INSERT INTO devices (device_id, mac_id, vehicle_id, label, api_key, active) VALUES
  (1, '009BFEC1', 1, 'X2150 - VBX-1234', 'devkey-9BFEC1', 1),
  (2, '009C7FB8', 2, 'X2150 - VBX-5508', 'devkey-9C7FB8', 1),
  (3, '00848AE9', 3, 'X2150 - VBX-7012', 'devkey-848AE9', 1);
