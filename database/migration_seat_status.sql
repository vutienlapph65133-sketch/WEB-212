-- migration_seat_status.sql - Thêm cột trạng thái ghế (hoạt động / hỏng - bảo trì) vào bảng seats
ALTER TABLE seats
  ADD COLUMN IF NOT EXISTS status ENUM('active','broken') NOT NULL DEFAULT 'active' AFTER seat_type;
