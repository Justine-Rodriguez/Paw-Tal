CREATE DATABASE IF NOT EXISTS pawtal_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE pawtal_db;

CREATE TABLE IF NOT EXISTS appointments (
    id INT NOT NULL AUTO_INCREMENT,
    owner_name VARCHAR(100) NOT NULL,
    contact VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    pet_name VARCHAR(100) NOT NULL,
    pet_species_breed VARCHAR(100) NOT NULL,
    service_needed VARCHAR(100) NOT NULL,
    appointment_date DATE NOT NULL,
    date_registered DATE NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
