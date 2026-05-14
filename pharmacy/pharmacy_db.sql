-- Pharmacy Management System Database
CREATE DATABASE IF NOT EXISTS pharmacy_db;
USE pharmacy_db;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('manager','area_executive') NOT NULL,
    region VARCHAR(100),
    avatar_color VARCHAR(10) DEFAULT '#6C63FF',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    quantity INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS calls (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    doctor_name VARCHAR(200) NOT NULL,
    clinic_name VARCHAR(200) NOT NULL,
    call_type ENUM('visit','phone','online') NOT NULL,
    notes TEXT,
    call_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS targets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    month INT NOT NULL,
    year INT NOT NULL,
    target_amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Users (passwords are MD5 hashed)
INSERT INTO users (name, email, password, role, region, avatar_color) VALUES
('Rajesh Kumar', 'manager@pharma.com', MD5('manager123'), 'manager', NULL, '#6C63FF'),
('Alex Sharma', 'alex@pharma.com', MD5('exec123'), 'area_executive', 'North Zone', '#00D4AA'),
('Sarah Patel', 'sarah@pharma.com', MD5('exec123'), 'area_executive', 'South Zone', '#FF6B6B'),
('John Mehta', 'john@pharma.com', MD5('exec123'), 'area_executive', 'East Zone', '#FFB347');

-- Targets
INSERT INTO targets (user_id, month, year, target_amount) VALUES
(2, 1,2026,150000),(2,2,2026,150000),(2,3,2026,160000),(2,4,2026,160000),(2,5,2026,170000),
(3, 1,2026,140000),(3,2,2026,140000),(3,3,2026,150000),(3,4,2026,155000),(3,5,2026,160000),
(4, 1,2026,130000),(4,2,2026,135000),(4,3,2026,140000),(4,4,2026,145000),(4,5,2026,150000);

-- Sales Jan-May 2026
INSERT INTO sales (user_id, product_name, quantity, amount, sale_date) VALUES
-- Alex (user_id=2)
(2,'Amoxicillin 500mg',50,12500,'2026-01-05'),(2,'Paracetamol 650mg',100,8000,'2026-01-10'),
(2,'Azithromycin 250mg',40,14000,'2026-01-15'),(2,'Metformin 500mg',80,9600,'2026-01-20'),
(2,'Atorvastatin 10mg',60,18000,'2026-01-25'),(2,'Cetirizine 10mg',120,7200,'2026-01-28'),
(2,'Omeprazole 20mg',70,14000,'2026-02-03'),(2,'Pantoprazole 40mg',55,13750,'2026-02-08'),
(2,'Metronidazole 400mg',90,9000,'2026-02-12'),(2,'Ibuprofen 400mg',110,8800,'2026-02-18'),
(2,'Amoxicillin 500mg',65,16250,'2026-02-22'),(2,'Azithromycin 500mg',45,18000,'2026-02-26'),
(2,'Paracetamol 500mg',200,12000,'2026-03-02'),(2,'Atorvastatin 20mg',75,22500,'2026-03-07'),
(2,'Metformin 1000mg',60,14400,'2026-03-12'),(2,'Cetirizine 5mg',150,7500,'2026-03-16'),
(2,'Omeprazole 40mg',80,20000,'2026-03-20'),(2,'Amoxicillin 250mg',100,15000,'2026-03-25'),
(2,'Ibuprofen 600mg',85,12750,'2026-04-02'),(2,'Azithromycin 250mg',55,19250,'2026-04-07'),
(2,'Pantoprazole 20mg',70,10500,'2026-04-12'),(2,'Metronidazole 200mg',120,8400,'2026-04-18'),
(2,'Atorvastatin 40mg',50,25000,'2026-04-22'),(2,'Paracetamol 650mg',180,14400,'2026-04-28'),
(2,'Amoxicillin 500mg',75,18750,'2026-05-02'),(2,'Metformin 500mg',90,10800,'2026-05-07'),
(2,'Cetirizine 10mg',140,8400,'2026-05-10'),(2,'Omeprazole 20mg',95,19000,'2026-05-12'),

-- Sarah (user_id=3)
(3,'Paracetamol 650mg',90,7200,'2026-01-04'),(3,'Amoxicillin 500mg',45,11250,'2026-01-09'),
(3,'Cetirizine 10mg',100,6000,'2026-01-14'),(3,'Ibuprofen 400mg',80,6400,'2026-01-19'),
(3,'Metformin 500mg',70,8400,'2026-01-24'),(3,'Omeprazole 20mg',60,12000,'2026-01-30'),
(3,'Atorvastatin 10mg',55,16500,'2026-02-05'),(3,'Azithromycin 250mg',35,12250,'2026-02-10'),
(3,'Pantoprazole 40mg',50,12500,'2026-02-14'),(3,'Amoxicillin 250mg',80,12000,'2026-02-19'),
(3,'Metronidazole 400mg',75,7500,'2026-02-24'),(3,'Paracetamol 500mg',160,9600,'2026-02-27'),
(3,'Ibuprofen 600mg',70,10500,'2026-03-03'),(3,'Cetirizine 5mg',130,6500,'2026-03-08'),
(3,'Omeprazole 40mg',65,16250,'2026-03-13'),(3,'Atorvastatin 20mg',60,18000,'2026-03-18'),
(3,'Metformin 1000mg',50,12000,'2026-03-23'),(3,'Azithromycin 500mg',40,16000,'2026-03-28'),
(3,'Paracetamol 650mg',150,12000,'2026-04-03'),(3,'Amoxicillin 500mg',60,15000,'2026-04-09'),
(3,'Pantoprazole 20mg',80,12000,'2026-04-15'),(3,'Ibuprofen 400mg',95,7600,'2026-04-20'),
(3,'Cetirizine 10mg',120,7200,'2026-04-25'),(3,'Omeprazole 20mg',85,17000,'2026-04-29'),
(3,'Atorvastatin 10mg',65,19500,'2026-05-03'),(3,'Metformin 500mg',100,12000,'2026-05-08'),
(3,'Azithromycin 250mg',50,17500,'2026-05-11'),(3,'Paracetamol 500mg',170,10200,'2026-05-13'),

-- John (user_id=4)
(4,'Atorvastatin 10mg',40,12000,'2026-01-06'),(4,'Amoxicillin 500mg',35,8750,'2026-01-11'),
(4,'Paracetamol 650mg',80,6400,'2026-01-16'),(4,'Metformin 500mg',60,7200,'2026-01-21'),
(4,'Cetirizine 10mg',90,5400,'2026-01-26'),(4,'Omeprazole 20mg',50,10000,'2026-01-29'),
(4,'Azithromycin 250mg',30,10500,'2026-02-04'),(4,'Ibuprofen 400mg',70,5600,'2026-02-09'),
(4,'Pantoprazole 40mg',45,11250,'2026-02-13'),(4,'Metronidazole 400mg',65,6500,'2026-02-17'),
(4,'Amoxicillin 250mg',75,11250,'2026-02-21'),(4,'Paracetamol 500mg',140,8400,'2026-02-25'),
(4,'Atorvastatin 20mg',55,16500,'2026-03-04'),(4,'Cetirizine 5mg',110,5500,'2026-03-09'),
(4,'Omeprazole 40mg',60,15000,'2026-03-14'),(4,'Metformin 1000mg',45,10800,'2026-03-19'),
(4,'Ibuprofen 600mg',75,11250,'2026-03-24'),(4,'Azithromycin 500mg',35,14000,'2026-03-29'),
(4,'Paracetamol 650mg',130,10400,'2026-04-04'),(4,'Amoxicillin 500mg',55,13750,'2026-04-10'),
(4,'Atorvastatin 40mg',40,20000,'2026-04-16'),(4,'Pantoprazole 20mg',70,10500,'2026-04-21'),
(4,'Metronidazole 200mg',100,7000,'2026-04-26'),(4,'Cetirizine 10mg',115,6900,'2026-04-30'),
(4,'Omeprazole 20mg',80,16000,'2026-05-04'),(4,'Azithromycin 250mg',45,15750,'2026-05-09'),
(4,'Metformin 500mg',85,10200,'2026-05-12'),(4,'Atorvastatin 10mg',55,16500,'2026-05-13');

-- Calls
INSERT INTO calls (user_id, doctor_name, clinic_name, call_type, notes, call_date) VALUES
(2,'Dr. Ankit Verma','City Health Clinic','visit','Discussed Amoxicillin benefits','2026-01-06'),
(2,'Dr. Priya Singh','Apollo Clinic','phone','Follow-up on Metformin samples','2026-01-12'),
(2,'Dr. Ravi Gupta','Sunrise Hospital','visit','Presented new cardiac range','2026-01-18'),
(2,'Dr. Meena Joshi','Medicare Center','online','Product demo for gastro range','2026-01-24'),
(2,'Dr. Suresh Nair','LifeCare Hospital','visit','Discussed antibiotic lineup','2026-02-05'),
(2,'Dr. Ankit Verma','City Health Clinic','visit','Refill order discussion','2026-02-11'),
(2,'Dr. Kavita Rao','Green Valley Clinic','phone','New product inquiry','2026-02-17'),
(2,'Dr. Priya Singh','Apollo Clinic','visit','Sample distribution','2026-02-23'),
(2,'Dr. Ravi Gupta','Sunrise Hospital','online','Quarterly review meeting','2026-03-02'),
(2,'Dr. Nisha Iyer','Wellness Clinic','visit','Discussed pain management range','2026-03-08'),
(2,'Dr. Meena Joshi','Medicare Center','visit','Follow-up order','2026-03-14'),
(2,'Dr. Suresh Nair','LifeCare Hospital','phone','Inventory check','2026-03-20'),
(2,'Dr. Ankit Verma','City Health Clinic','visit','New product launch briefing','2026-04-03'),
(2,'Dr. Kavita Rao','Green Valley Clinic','visit','Statin range discussion','2026-04-09'),
(2,'Dr. Priya Singh','Apollo Clinic','online','Virtual product presentation','2026-04-16'),
(2,'Dr. Ravi Gupta','Sunrise Hospital','visit','Hospital supply agreement','2026-04-22'),
(2,'Dr. Nisha Iyer','Wellness Clinic','phone','Sample request','2026-04-28'),
(2,'Dr. Meena Joshi','Medicare Center','visit','Monthly review','2026-05-05'),
(2,'Dr. Ankit Verma','City Health Clinic','visit','New antibiotic launch','2026-05-12'),

(3,'Dr. Ramesh Kumar','South City Hospital','visit','Introduced cardiac range','2026-01-05'),
(3,'Dr. Lakshmi Devi','Sunshine Clinic','phone','Paracetamol bulk order','2026-01-11'),
(3,'Dr. Mohan Reddy','Star Hospital','visit','Discussed antidiabetics','2026-01-17'),
(3,'Dr. Ananya Roy','Care First Clinic','online','Allergy range demo','2026-01-23'),
(3,'Dr. Ramesh Kumar','South City Hospital','visit','Follow-up on samples','2026-02-06'),
(3,'Dr. Deepak Nair','Prime Health Center','phone','Gastro product inquiry','2026-02-12'),
(3,'Dr. Lakshmi Devi','Sunshine Clinic','visit','Monthly review','2026-02-18'),
(3,'Dr. Mohan Reddy','Star Hospital','online','New product briefing','2026-02-24'),
(3,'Dr. Ananya Roy','Care First Clinic','visit','Order placement discussion','2026-03-04'),
(3,'Dr. Ramesh Kumar','South City Hospital','phone','Supply chain update','2026-03-10'),
(3,'Dr. Deepak Nair','Prime Health Center','visit','Atorvastatin promotion','2026-03-16'),
(3,'Dr. Lakshmi Devi','Sunshine Clinic','visit','Quarterly business review','2026-03-22'),
(3,'Dr. Mohan Reddy','Star Hospital','visit','New cardiac drugs','2026-04-04'),
(3,'Dr. Ananya Roy','Care First Clinic','phone','Sample request follow-up','2026-04-10'),
(3,'Dr. Ramesh Kumar','South City Hospital','visit','Large order discussion','2026-04-17'),
(3,'Dr. Deepak Nair','Prime Health Center','online','Virtual presentation','2026-04-24'),
(3,'Dr. Lakshmi Devi','Sunshine Clinic','visit','New product samples','2026-05-06'),
(3,'Dr. Mohan Reddy','Star Hospital','visit','Monthly check-in','2026-05-13'),

(4,'Dr. Sanjay Bose','East Medical Center','visit','Antibiotic range intro','2026-01-07'),
(4,'Dr. Pooja Chakraborty','Healing Touch Clinic','phone','Paracetamol discussion','2026-01-13'),
(4,'Dr. Arun Das','City Care Hospital','visit','Diabetic product range','2026-01-19'),
(4,'Dr. Sunita Ghosh','Metro Clinic','online','Online product demo','2026-01-25'),
(4,'Dr. Sanjay Bose','East Medical Center','phone','Order follow-up','2026-02-07'),
(4,'Dr. Rajiv Sen','Health Plus','visit','New product launch','2026-02-13'),
(4,'Dr. Pooja Chakraborty','Healing Touch Clinic','visit','Sample distribution','2026-02-19'),
(4,'Dr. Arun Das','City Care Hospital','online','Quarterly review','2026-02-25'),
(4,'Dr. Sunita Ghosh','Metro Clinic','visit','Statin range discussion','2026-03-05'),
(4,'Dr. Sanjay Bose','East Medical Center','visit','Large hospital order','2026-03-11'),
(4,'Dr. Rajiv Sen','Health Plus','phone','Supply inquiry','2026-03-17'),
(4,'Dr. Pooja Chakraborty','Healing Touch Clinic','visit','Business review','2026-03-23'),
(4,'Dr. Arun Das','City Care Hospital','visit','New gastro drugs','2026-04-05'),
(4,'Dr. Sunita Ghosh','Metro Clinic','phone','Sample request','2026-04-11'),
(4,'Dr. Sanjay Bose','East Medical Center','visit','Monthly review','2026-04-18'),
(4,'Dr. Rajiv Sen','Health Plus','online','Virtual meeting','2026-04-25'),
(4,'Dr. Pooja Chakraborty','Healing Touch Clinic','visit','New product briefing','2026-05-07'),
(4,'Dr. Arun Das','City Care Hospital','visit','Check-in and order','2026-05-13');
