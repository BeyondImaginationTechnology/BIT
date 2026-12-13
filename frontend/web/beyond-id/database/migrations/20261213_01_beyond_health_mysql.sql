CREATE TABLE IF NOT EXISTS health_profiles (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    name VARCHAR(120) NOT NULL,
    relationship VARCHAR(64) NOT NULL,
    age_summary VARCHAR(64) NOT NULL,
    accent VARCHAR(32) NOT NULL DEFAULT 'teal',
    activity_source VARCHAR(64) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_logs (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    member_id VARCHAR(64) NOT NULL,
    category VARCHAR(64) NOT NULL,
    title VARCHAR(255) NOT NULL,
    detail TEXT NOT NULL,
    attachment_label VARCHAR(120) NULL,
    metrics_json TEXT NULL,
    logged_at VARCHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_checkins (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    member_id VARCHAR(64) NOT NULL,
    mood VARCHAR(64) NOT NULL,
    energy INT NOT NULL,
    stress INT NOT NULL,
    sleep_rating INT NOT NULL,
    note TEXT NULL,
    logged_date VARCHAR(32) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_routines (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    member_id VARCHAR(64) NOT NULL,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(64) NOT NULL,
    due_time VARCHAR(32) NOT NULL,
    is_complete TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_water_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL DEFAULT 0,
    member_id VARCHAR(64) NOT NULL DEFAULT 'self',
    glasses INT NOT NULL DEFAULT 1,
    is_overnight TINYINT(1) NOT NULL DEFAULT 0,
    logged_date VARCHAR(32) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_vision_prescriptions (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    clinic VARCHAR(255) NOT NULL,
    od_sphere DOUBLE NOT NULL DEFAULT 0.0,
    od_cylinder DOUBLE NOT NULL DEFAULT 0.0,
    od_axis INT NOT NULL DEFAULT 0,
    os_sphere DOUBLE NOT NULL DEFAULT 0.0,
    os_cylinder DOUBLE NOT NULL DEFAULT 0.0,
    os_axis INT NOT NULL DEFAULT 0,
    pupillary_distance DOUBLE NOT NULL DEFAULT 63.0,
    glasses_type VARCHAR(120) NOT NULL DEFAULT 'Coding Screen Anti-Reflective',
    notes TEXT NULL,
    prescription_date VARCHAR(32) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_practitioner_questions (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    practitioner_type VARCHAR(64) NOT NULL DEFAULT 'Family Doctor',
    question TEXT NOT NULL,
    is_discussed TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_step_logs (
    user_id INT NOT NULL DEFAULT 0,
    logged_date VARCHAR(32) NOT NULL,
    steps INT NOT NULL DEFAULT 0,
    distance_miles DOUBLE NOT NULL DEFAULT 0.0,
    calories INT NOT NULL DEFAULT 0,
    floors INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, logged_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_dental_records (
    user_id INT NOT NULL DEFAULT 0,
    id VARCHAR(64) NOT NULL,
    session_type VARCHAR(64) NOT NULL DEFAULT 'Morning Brush',
    angle VARCHAR(64) NOT NULL DEFAULT 'Front Smile',
    gum_score INT NOT NULL DEFAULT 4,
    whiteness_score INT NOT NULL DEFAULT 4,
    flossed TINYINT(1) NOT NULL DEFAULT 1,
    mouthwash_used TINYINT(1) NOT NULL DEFAULT 1,
    notes TEXT NULL,
    logged_at VARCHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS health_medical_profile (
    user_id INT NOT NULL PRIMARY KEY,
    age INT NULL,
    date_of_birth VARCHAR(32) NULL,
    blood_type VARCHAR(16) DEFAULT 'Unknown',
    height_cm DOUBLE NULL,
    weight_kg DOUBLE NULL,
    allergies TEXT NULL,
    medications TEXT NULL,
    conditions TEXT NULL,
    emergency_contact VARCHAR(255) NULL,
    primary_clinic VARCHAR(255) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
