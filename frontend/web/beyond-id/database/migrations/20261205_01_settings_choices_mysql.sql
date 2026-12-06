ALTER TABLE user_preferences MODIFY COLUMN theme ENUM('system','light','dark','forest','winter','ocean','sunset','fall','sentinel') NOT NULL DEFAULT 'system';
ALTER TABLE user_preferences ADD COLUMN call_notifications TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_preferences ADD COLUMN sms_notifications TINYINT(1) NOT NULL DEFAULT 0;
