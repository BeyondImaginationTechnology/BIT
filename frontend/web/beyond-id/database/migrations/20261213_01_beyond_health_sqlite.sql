CREATE TABLE IF NOT EXISTS health_profiles (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    name TEXT NOT NULL,
    relationship TEXT NOT NULL,
    age_summary TEXT NOT NULL,
    accent TEXT NOT NULL DEFAULT 'teal',
    activity_source TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_logs (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    member_id TEXT NOT NULL,
    category TEXT NOT NULL,
    title TEXT NOT NULL,
    detail TEXT NOT NULL,
    attachment_label TEXT,
    metrics_json TEXT,
    logged_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_checkins (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    member_id TEXT NOT NULL,
    mood TEXT NOT NULL,
    energy INTEGER NOT NULL,
    stress INTEGER NOT NULL,
    sleep_rating INTEGER NOT NULL,
    note TEXT,
    logged_date TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_routines (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    member_id TEXT NOT NULL,
    title TEXT NOT NULL,
    category TEXT NOT NULL,
    due_time TEXT NOT NULL,
    is_complete INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_water_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL DEFAULT 0,
    member_id TEXT NOT NULL DEFAULT 'self',
    glasses INTEGER NOT NULL DEFAULT 1,
    is_overnight INTEGER NOT NULL DEFAULT 0,
    logged_date TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS health_vision_prescriptions (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    clinic TEXT NOT NULL,
    od_sphere REAL NOT NULL DEFAULT 0.0,
    od_cylinder REAL NOT NULL DEFAULT 0.0,
    od_axis INTEGER NOT NULL DEFAULT 0,
    os_sphere REAL NOT NULL DEFAULT 0.0,
    os_cylinder REAL NOT NULL DEFAULT 0.0,
    os_axis INTEGER NOT NULL DEFAULT 0,
    pupillary_distance REAL NOT NULL DEFAULT 63.0,
    glasses_type TEXT NOT NULL DEFAULT 'Coding Screen Anti-Reflective',
    notes TEXT,
    prescription_date TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_practitioner_questions (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    practitioner_type TEXT NOT NULL DEFAULT 'Family Doctor',
    question TEXT NOT NULL,
    is_discussed INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_step_logs (
    user_id INTEGER NOT NULL DEFAULT 0,
    logged_date TEXT NOT NULL,
    steps INTEGER NOT NULL DEFAULT 0,
    distance_miles REAL NOT NULL DEFAULT 0.0,
    calories INTEGER NOT NULL DEFAULT 0,
    floors INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, logged_date)
);

CREATE TABLE IF NOT EXISTS health_dental_records (
    user_id INTEGER NOT NULL DEFAULT 0,
    id TEXT NOT NULL,
    session_type TEXT NOT NULL DEFAULT 'Morning Brush',
    angle TEXT NOT NULL DEFAULT 'Front Smile',
    gum_score INTEGER NOT NULL DEFAULT 4,
    whiteness_score INTEGER NOT NULL DEFAULT 4,
    flossed INTEGER NOT NULL DEFAULT 1,
    mouthwash_used INTEGER NOT NULL DEFAULT 1,
    notes TEXT,
    logged_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, id)
);

CREATE TABLE IF NOT EXISTS health_medical_profile (
    user_id INTEGER NOT NULL PRIMARY KEY,
    age INTEGER,
    date_of_birth TEXT,
    blood_type TEXT DEFAULT 'Unknown',
    height_cm REAL,
    weight_kg REAL,
    allergies TEXT,
    medications TEXT,
    conditions TEXT,
    emergency_contact TEXT,
    primary_clinic TEXT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
