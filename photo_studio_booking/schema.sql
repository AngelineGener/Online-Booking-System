CREATE DATABASE IF NOT EXISTS photo_studio_booking_db;
USE photo_studio_booking_db;

CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone_number  VARCHAR(20)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'customer',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE packages (
    package_id              INT AUTO_INCREMENT PRIMARY KEY,
    name                    VARCHAR(100) NOT NULL,
    tier                    VARCHAR(20)  NOT NULL,            
    min_pax                 INT NOT NULL,
    max_pax                 INT NOT NULL,
    price                   DECIMAL(10,2) NOT NULL,
    shoot_duration_mins     INT NOT NULL,
    selection_duration_mins INT NOT NULL,
    max_backdrops           INT NOT NULL,
    is_active               TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE backdrops (
    backdrop_id  INT AUTO_INCREMENT PRIMARY KEY,
    color_name   VARCHAR(50) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE addons (
    addon_id        INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    price           DECIMAL(10,2) NOT NULL,
    extra_minutes   INT NOT NULL DEFAULT 0,  
    extra_backdrops INT NOT NULL DEFAULT 0, 
    is_active       TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE bookings (
    booking_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id    INT NULL,                                  
    walkin_name    VARCHAR(100) NOT NULL DEFAULT '',         
    package_id     INT NOT NULL,
    booking_type   VARCHAR(20) NOT NULL DEFAULT 'online',    
    session_date   DATE NOT NULL,
    start_time     TIME NOT NULL,
    end_time       TIME NOT NULL,
    total_amount   DECIMAL(10,2) NOT NULL,
    booking_status VARCHAR(20) NOT NULL DEFAULT 'Pending',  
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session_date (session_date),
    FOREIGN KEY (customer_id) REFERENCES users(user_id),
    FOREIGN KEY (package_id)  REFERENCES packages(package_id)
);

CREATE TABLE booking_backdrops (
    booking_backdrop_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT NOT NULL,
    backdrop_id INT NOT NULL,
    FOREIGN KEY (booking_id)  REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (backdrop_id) REFERENCES backdrops(backdrop_id)
);

CREATE TABLE booking_addons (
    booking_addon_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    addon_id   INT NOT NULL,
    quantity   INT NOT NULL,
    subtotal   DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (addon_id)   REFERENCES addons(addon_id)
);

CREATE TABLE payments (
    payment_id       INT AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT NOT NULL,
    payment_method   VARCHAR(30) NOT NULL,                    
    reference_number VARCHAR(100),
    proof_image_url  VARCHAR(255),
    amount_paid      DECIMAL(10,2) NOT NULL,
    payment_status   VARCHAR(20) NOT NULL DEFAULT 'Pending',    
    verified_by      INT NULL,
    paid_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id)  REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(user_id)
);

CREATE TABLE notifications (
    notification_id   INT AUTO_INCREMENT PRIMARY KEY,
    booking_id        INT NOT NULL,
    notification_type VARCHAR(40) NOT NULL,
    sent_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status            VARCHAR(20) NOT NULL DEFAULT 'Sent',
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

CREATE TABLE schedule_blocks (
    block_id     INT AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT NOT NULL,
    blocked_date DATE NOT NULL,
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    reason       VARCHAR(255),
    FOREIGN KEY (admin_id) REFERENCES users(user_id)
);
