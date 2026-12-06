ALTER TABLE user_preferences ADD COLUMN call_notifications INTEGER NOT NULL DEFAULT 0;
ALTER TABLE user_preferences ADD COLUMN sms_notifications INTEGER NOT NULL DEFAULT 0;
