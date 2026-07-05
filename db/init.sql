CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('administrator', 'nutrition_officer') NOT NULL DEFAULT 'nutrition_officer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_name VARCHAR(150) NOT NULL,
    serving_grams DECIMAL(8,2) NOT NULL DEFAULT 100,
    calories DECIMAL(8,2) NOT NULL,
    protein DECIMAL(8,2) NOT NULL,
    fat DECIMAL(8,2) NOT NULL,
    carbohydrate DECIMAL(8,2) NOT NULL,
    category ENUM('Healthy', 'Fairly Healthy', 'Unhealthy') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS classifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_name VARCHAR(150) NOT NULL,
    calories DECIMAL(8,2) NOT NULL,
    protein DECIMAL(8,2) NOT NULL,
    fat DECIMAL(8,2) NOT NULL,
    carbohydrate DECIMAL(8,2) NOT NULL,
    predicted_category ENUM('Healthy', 'Fairly Healthy', 'Unhealthy') NOT NULL,
    k_value INT NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_classifications_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    k_value INT NOT NULL DEFAULT 3,
    normalization VARCHAR(50) NOT NULL DEFAULT 'minmax',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (k_value, normalization) VALUES (3, 'minmax');

-- Default administrator login: admin@nutriclass.local / admin123
-- Password hash generated below with PHP's password_hash() (bcrypt).
INSERT INTO users (name, email, password, role) VALUES
    ('Administrator', 'admin@nutriclass.local', '$2y$10$tTIS.hI7rq3PgHPj4To3/.DaPUt209U.75inlaRyWf0yvFV2DsH.q', 'administrator');
