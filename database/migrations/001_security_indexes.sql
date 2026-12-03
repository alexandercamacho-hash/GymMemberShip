-- 001_security_indexes.sql
-- Adds the indexes used by lockout, OTP and monitoring queries.
-- Safe to apply once to an existing gym_membership database.

ALTER TABLE users
  ADD INDEX idx_users_locked_until (locked_until),
  ADD INDEX idx_users_status (status);

ALTER TABLE security_flags
  ADD INDEX idx_security_flags_date (flag_date);

ALTER TABLE otps
  ADD INDEX idx_otps_user_purpose (id_number, purpose, created_at);

ALTER TABLE otp_resends
  ADD INDEX idx_resends_user_purpose (id_number, purpose, created_at);

ALTER TABLE password_history
  ADD INDEX idx_password_history_user (id_number, created_at);

ALTER TABLE activity_log
  ADD INDEX idx_activity_created (created_at);
