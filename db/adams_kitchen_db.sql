-- ============================================================
--  ADAMS KITCHEN BAR AND LOUNGE
--  Clean MySQL Database Implementation
--  ICT 231 | Group 8 | USTED-K
-- ============================================================

SET SQL_SAFE_UPDATES = 0;

-- WARNING: re-importing this file DROPS and recreates the database (sample data reset).
-- Do not run it against a database that holds real records.
DROP DATABASE IF EXISTS adams_kitchen_db;
CREATE DATABASE adams_kitchen_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE adams_kitchen_db;

-- ============================================================
--  SECTION 1: CREATE TABLES
-- ============================================================

-- 1. CUSTOMER
CREATE TABLE customer (
    customer_Id    INT             AUTO_INCREMENT PRIMARY KEY,
    customer_Name  VARCHAR(100)    NOT NULL,
    phone          VARCHAR(20),
    address        TEXT,
    customer_Type  ENUM('Regular','VIP','Walk-in') NOT NULL DEFAULT 'Regular'
);

-- 2. EMPLOYEE
CREATE TABLE employee (
    emp_Id      INT             AUTO_INCREMENT PRIMARY KEY,
    emp_Name    VARCHAR(100)    NOT NULL,
    phone       VARCHAR(20),
    salary      DECIMAL(10,2),
    role        ENUM('Manager','Waiter','Chef','Cashier','Bartender') NOT NULL
);

-- 3. RESTAURANT TABLE
CREATE TABLE restauranttable (
    table_Id     INT             AUTO_INCREMENT PRIMARY KEY,
    table_Number INT             NOT NULL UNIQUE,
    capacity     INT             NOT NULL,
    status       ENUM('Available','Reserved','Occupied') DEFAULT 'Available'
);

-- 4. MENU
CREATE TABLE menu (
    menu_Id      INT             AUTO_INCREMENT PRIMARY KEY,
    menu_Name    VARCHAR(100)    NOT NULL,
    description  TEXT
);

-- 5. MENU ITEM
CREATE TABLE menuitem (
    menu_Item_Id  INT             AUTO_INCREMENT PRIMARY KEY,
    menu_Id       INT             NOT NULL,
    item_Name     VARCHAR(100)    NOT NULL,
    category      ENUM('Main','Starter','Dessert','Drinks','Special') NOT NULL,
    price         DECIMAL(10,2)   NOT NULL,
    availability  ENUM('Available','Unavailable') DEFAULT 'Available',
    CONSTRAINT fk_menuitem_menu FOREIGN KEY (menu_Id)
        REFERENCES menu(menu_Id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 6. RESERVATION
CREATE TABLE reservation (
    reservation_Id    INT         AUTO_INCREMENT PRIMARY KEY,
    customer_Id       INT         NOT NULL,
    emp_Id            INT,
    table_Id          INT         NOT NULL,
    reservation_Date  DATE        NOT NULL,
    reservation_time  TIME        NOT NULL,
    num_Guests        INT         NOT NULL,
    reservation_Type  ENUM('Dine-in','Takeaway','Event') NOT NULL,
    status            ENUM('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_res_customer FOREIGN KEY (customer_Id)
        REFERENCES customer(customer_Id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_res_employee FOREIGN KEY (emp_Id)
        REFERENCES employee(emp_Id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_res_table FOREIGN KEY (table_Id)
        REFERENCES restauranttable(table_Id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 7. ORDERS
CREATE TABLE orders (
    order_Id        INT             AUTO_INCREMENT PRIMARY KEY,
    customer_Id     INT             NOT NULL,
    emp_Id          INT             NOT NULL,
    reservation_Id  INT,
    order_Date      DATE            NOT NULL,
    total_Amount    DECIMAL(10,2)   DEFAULT 0.00,
    status          ENUM('Open','Served','Paid','Cancelled') DEFAULT 'Open',
    CONSTRAINT fk_ord_customer FOREIGN KEY (customer_Id)
        REFERENCES customer(customer_Id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ord_employee FOREIGN KEY (emp_Id)
        REFERENCES employee(emp_Id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ord_reservation FOREIGN KEY (reservation_Id)
        REFERENCES reservation(reservation_Id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- 8. ORDER ITEM
CREATE TABLE orderitem (
    order_Item_Id  INT             AUTO_INCREMENT PRIMARY KEY,
    order_Id       INT             NOT NULL,
    menu_Item_Id   INT             NOT NULL,
    quantity       INT             NOT NULL DEFAULT 1,
    unit_Price     DECIMAL(10,2)   NOT NULL,
    subtotal       DECIMAL(10,2)   AS (quantity * unit_Price) STORED,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_Id)
        REFERENCES orders(order_Id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_oi_menuitem FOREIGN KEY (menu_Item_Id)
        REFERENCES menuitem(menu_Item_Id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 9. INVOICE
CREATE TABLE invoice (
    invoice_Id      INT             AUTO_INCREMENT PRIMARY KEY,
    order_Id        INT             NOT NULL UNIQUE,
    invoice_Date    DATE            NOT NULL,
    amount          DECIMAL(10,2)   NOT NULL,
    payment_Method  ENUM('Cash','Mobile Money','Card','Bank Transfer') NOT NULL,
    CONSTRAINT fk_inv_order FOREIGN KEY (order_Id)
        REFERENCES orders(order_Id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 10. PAYMENT
CREATE TABLE payment (
    payment_Id      INT             AUTO_INCREMENT PRIMARY KEY,
    invoice_Id      INT             NOT NULL,
    payment_Date    DATE            NOT NULL,
    payment_Method  ENUM('Cash','Mobile Money','Card','Bank Transfer') NOT NULL,
    payment_Status  ENUM('Pending','Completed','Failed') DEFAULT 'Pending',
    CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_Id)
        REFERENCES invoice(invoice_Id) ON UPDATE CASCADE ON DELETE RESTRICT
);


-- ============================================================
--  SECTION 2: INSERT SAMPLE DATA
-- ============================================================

-- Customers
INSERT INTO customer (customer_Name, phone, address, customer_Type) VALUES
('Kwasi Mensah',   '0233445566', 'Tanoso, Kumasi',   'Regular'),
('Boateng Ellen',  '0541122334', 'Abuakwa, Kumasi',  'VIP'),
('Osei Opoku',     '0540099887', 'Sofoline, Kumasi', 'Walk-in'),
('Abigail Ofori',  '0554567891', 'Adum, Kumasi',     'VIP'),
('Adjei Maxwell',  '0275566778', 'Kwadaso, Kumasi',  'Regular');

-- Employees
INSERT INTO employee (emp_Name, phone, salary, role) VALUES
('Cindy Owusu',      '0244111001', 2200.00, 'Cashier'),
('Oheneba Asante',   '0244111002', 1800.00, 'Waiter'),
('Kwame Frimpong',   '0244111003', 2500.00, 'Chef'),
('Ama Boateng',      '0244111004', 3000.00, 'Manager'),
('Yaw Darko',        '0244111005', 1600.00, 'Bartender');

-- Restaurant Tables
INSERT INTO restauranttable (table_Number, capacity, status) VALUES
(1, 4,  'Available'),
(2, 2,  'Available'),
(3, 6,  'Reserved'),
(4, 4,  'Available'),
(5, 8,  'Available'),
(6, 10, 'Occupied'),
(7, 2,  'Available');

-- Menus
INSERT INTO menu (menu_Name, description) VALUES
('Main Menu',      'Full meals and main dishes'),
('Breakfast Menu', 'Morning meals and light bites'),
('Drinks Menu',    'Beverages, cocktails and juices'),
('Special Menu',   'Chef\'s special and seasonal dishes');

-- Menu Items
INSERT INTO menuitem (menu_Id, item_Name, category, price, availability) VALUES
(1, 'Jollof Rice',          'Main',    50.00, 'Available'),
(1, 'Fried Rice',           'Main',    50.00, 'Available'),
(1, 'Assorted Jollof Rice', 'Main',    80.00, 'Available'),
(1, 'Banku and Tilapia',    'Main',    70.00, 'Available'),
(1, 'Fufu and Light Soup',  'Main',    60.00, 'Available'),
(2, 'French Fries',         'Special', 30.00, 'Available'),
(2, 'Egg Sandwich',         'Starter', 20.00, 'Available'),
(2, 'Oatmeal',              'Main',    25.00, 'Available'),
(3, 'Malta',                'Drinks',  10.00, 'Available'),
(3, 'Cocktail Mix',         'Drinks',  40.00, 'Available'),
(3, 'Fresh Juice',          'Drinks',  15.00, 'Available'),
(4, 'Grilled Chicken',      'Special', 90.00, 'Available'),
(4, 'Lobster',              'Special', 150.00,'Available');

-- Reservations
INSERT INTO reservation (customer_Id, emp_Id, table_Id, reservation_Date, reservation_time, num_Guests, reservation_Type, status) VALUES
(1, 1, 3, '2026-07-08', '19:00:00', 4, 'Dine-in',  'Confirmed'),
(2, 2, 1, '2026-07-08', '18:00:00', 2, 'Dine-in',  'Pending'),
(3, 1, 2, '2026-07-09', '12:00:00', 1, 'Dine-in',  'Completed'),
(4, 2, 4, '2026-07-09', '20:00:00', 3, 'Dine-in',  'Cancelled'),
(5, 1, 5, '2026-07-10', '14:00:00', 7, 'Dine-in',  'Confirmed');

-- Orders
INSERT INTO orders (customer_Id, emp_Id, reservation_Id, order_Date, total_Amount, status) VALUES
(1, 1, 1, '2026-07-08', 90.00,  'Paid'),
(2, 2, 2, '2026-07-08', 45.00,  'Served'),
(3, 1, NULL,'2026-07-08', 60.00, 'Paid'),
(4, 2, NULL,'2026-07-09', 35.00, 'Open'),
(5, 1, 5, '2026-07-10', 100.00, 'Served');

-- Order Items (subtotal is calculated by the database: quantity x unit_Price)
INSERT INTO orderitem (order_Id, menu_Item_Id, quantity, unit_Price) VALUES
(1, 1, 2, 45.00),
(2, 2, 1, 45.00),
(3, 3, 2, 30.00),
(4, 6, 1, 35.00),
(5, 1, 1, 50.00),
(5, 6, 2, 25.00);

-- Invoices
INSERT INTO invoice (order_Id, invoice_Date, amount, payment_Method) VALUES
(1, '2026-07-08', 90.00,  'Cash'),
(2, '2026-07-08', 45.00,  'Mobile Money'),
(3, '2026-07-08', 60.00,  'Card'),
(5, '2026-07-10', 100.00, 'Bank Transfer');

-- Payments
INSERT INTO payment (invoice_Id, payment_Date, payment_Method, payment_Status) VALUES
(1, '2026-07-08', 'Cash',          'Completed'),
(2, '2026-07-08', 'Mobile Money',  'Completed'),
(3, '2026-07-08', 'Card',          'Completed'),
(4, '2026-07-10', 'Bank Transfer', 'Completed');


-- ============================================================
--  SECTION 4: VIEWS
-- ============================================================

CREATE OR REPLACE VIEW vw_OrderSummary AS
SELECT o.order_Id, o.order_Date, c.customer_Name, c.customer_Type,
       e.emp_Name AS Employee, e.role,
       o.total_Amount, o.status
FROM orders o
JOIN customer c ON o.customer_Id = c.customer_Id
JOIN employee e ON o.emp_Id = e.emp_Id;

CREATE OR REPLACE VIEW vw_ReservationSummary AS
SELECT r.reservation_Id, c.customer_Name, c.phone,
       rt.table_Number, rt.capacity,
       r.reservation_Date, r.reservation_time,
       r.num_Guests, r.reservation_Type, r.status
FROM reservation r
JOIN customer c         ON r.customer_Id = c.customer_Id
JOIN restauranttable rt ON r.table_Id    = rt.table_Id;

CREATE OR REPLACE VIEW vw_MenuAvailability AS
SELECT m.menu_Name, mi.item_Name, mi.category,
       mi.price, mi.availability
FROM menuitem mi
JOIN menu m ON mi.menu_Id = m.menu_Id
ORDER BY m.menu_Name, mi.category;


-- ============================================================
--  SECTION 5: LOGIN ACCOUNTS AND SMS LOG (added)
-- ============================================================

-- Staff logins. No accounts are seeded: open login.php the first time and
-- it asks you to create the first Manager account (password is hashed in PHP).
CREATE TABLE users (
    user_Id        INT          AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    password_Hash  VARCHAR(255) NOT NULL,
    full_Name      VARCHAR(100) NOT NULL,
    role           ENUM('Manager','Cashier','Waiter','Chef') NOT NULL DEFAULT 'Waiter',
    created_At     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Every SMS the system sends (or would send in log mode) is recorded here.
CREATE TABLE sms_log (
    sms_Id       INT          AUTO_INCREMENT PRIMARY KEY,
    customer_Id  INT          NULL,
    phone        VARCHAR(20)  NOT NULL,
    message      VARCHAR(480) NOT NULL,
    event        VARCHAR(40)  NOT NULL,
    provider     VARCHAR(20)  NOT NULL,
    status       ENUM('Logged','Sent','Failed') NOT NULL,
    response     TEXT         NULL,
    created_At   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sms_customer FOREIGN KEY (customer_Id)
        REFERENCES customer(customer_Id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- ============================================================
--  END OF SCRIPT
--  Adams Kitchen Bar and Lounge | ICT 231 | Group 8 | AAMUSTED
-- ============================================================
