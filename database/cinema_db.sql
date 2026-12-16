-- =====================================================================
-- cinema_db.sql - CSDL cho dự án MovieGo (đặt vé xem phim + Khuyến mãi + Tích điểm)
-- MySQL 8 / MariaDB 10.4+ (XAMPP, Laragon đều chạy được)
-- Cách dùng: phpMyAdmin -> Import -> chọn file này (file tự tạo DB cinema_db)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cinema_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinema_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS point_transactions, order_combos, order_seats, orders, promotions, combos,
                     showtimes, seats, seat_types, screens, cinemas,
                     movie_genres, genres, movies, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. NGƯỜI DÙNG (khách hàng + admin + điểm thưởng)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  phone          VARCHAR(20)  NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  points_balance INT UNSIGNED NOT NULL DEFAULT 0,
  total_spent    BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. PHIM + THỂ LOẠI
-- ---------------------------------------------------------------------
CREATE TABLE movies (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(200) NOT NULL,
  poster       VARCHAR(500) NULL,
  backdrop     VARCHAR(500) NULL,
  trailer_url  VARCHAR(500) NULL,
  description  TEXT NULL,
  duration     SMALLINT UNSIGNED NOT NULL COMMENT 'phút',
  rating       DECIMAL(3,1) NOT NULL DEFAULT 0.0 COMMENT 'thang 10',
  age_rating   VARCHAR(10) NOT NULL DEFAULT 'P' COMMENT 'P, T13, T16, T18',
  release_date DATE NULL,
  director     VARCHAR(150) NULL,
  cast_list    VARCHAR(500) NULL COMMENT 'diễn viên, cách nhau bằng dấu phẩy',
  language     VARCHAR(100) NULL,
  status       ENUM('now_showing','coming_soon','stopped') NOT NULL DEFAULT 'coming_soon',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_movies_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE genres (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movie_genres (
  movie_id INT UNSIGNED NOT NULL,
  genre_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (movie_id, genre_id),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CỤM RẠP -> PHÒNG CHIẾU -> GHẾ
-- ---------------------------------------------------------------------
CREATE TABLE cinemas (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name    VARCHAR(120) NOT NULL,
  address VARCHAR(255) NOT NULL,
  city    VARCHAR(60)  NOT NULL,
  phone   VARCHAR(20)  NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE screens (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cinema_id INT UNSIGNED NOT NULL,
  name      VARCHAR(50) NOT NULL COMMENT 'Phòng 1, Phòng 2...',
  UNIQUE KEY uq_screen (cinema_id, name),
  FOREIGN KEY (cinema_id) REFERENCES cinemas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seat_types (
  code      VARCHAR(20) PRIMARY KEY,
  name      VARCHAR(50) NOT NULL,
  surcharge INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seats (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  screen_id   INT UNSIGNED NOT NULL,
  row_label   CHAR(1) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  seat_type   VARCHAR(20) NOT NULL DEFAULT 'standard',
  status      ENUM('active','broken') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_seat (screen_id, row_label, seat_number),
  FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE,
  FOREIGN KEY (seat_type) REFERENCES seat_types(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. SUẤT CHIẾU
-- ---------------------------------------------------------------------
CREATE TABLE showtimes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_id   INT UNSIGNED NOT NULL,
  screen_id  INT UNSIGNED NOT NULL,
  starts_at  DATETIME NOT NULL,
  format     ENUM('2D','3D','IMAX') NOT NULL DEFAULT '2D',
  base_price INT UNSIGNED NOT NULL COMMENT 'giá ghế thường (VNĐ)',
  INDEX idx_show_movie (movie_id, starts_at),
  INDEX idx_show_screen (screen_id, starts_at),
  FOREIGN KEY (movie_id)  REFERENCES movies(id)  ON DELETE CASCADE,
  FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. BẮP NƯỚC + KHUYẾN MÃI
-- ---------------------------------------------------------------------
CREATE TABLE combos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  icon        VARCHAR(20)  NULL,
  price       INT UNSIGNED NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promotions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(30) NOT NULL UNIQUE,
  description    VARCHAR(255) NULL,
  discount_type  ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value INT UNSIGNED NOT NULL,
  expires_at     DATETIME NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. ĐƠN ĐẶT VÉ & LỊCH SỬ ĐIỂM THƯỞNG
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(30) NOT NULL UNIQUE COMMENT 'vd ORD-20261101-001',
  user_id         INT UNSIGNED NULL COMMENT 'NULL = khách vãng lai',
  showtime_id     INT UNSIGNED NOT NULL,
  customer_name   VARCHAR(100) NOT NULL,
  customer_phone  VARCHAR(20)  NOT NULL,
  customer_email  VARCHAR(150) NULL,
  promotion_id    INT UNSIGNED NULL,
  tickets_total   INT UNSIGNED NOT NULL DEFAULT 0,
  combos_total    INT UNSIGNED NOT NULL DEFAULT 0,
  discount        INT UNSIGNED NOT NULL DEFAULT 0,
  points_used     INT UNSIGNED NOT NULL DEFAULT 0,
  points_discount INT UNSIGNED NOT NULL DEFAULT 0,
  points_earned   INT UNSIGNED NOT NULL DEFAULT 0,
  total           INT UNSIGNED NOT NULL DEFAULT 0,
  payment_method  ENUM('momo','vnpay','card','zalopay') NOT NULL DEFAULT 'momo',
  status          ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  expires_at      DATETIME NULL COMMENT 'hết hạn giữ ghế (10 phút)',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_orders_status (status, created_at),
  FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE SET NULL,
  FOREIGN KEY (showtime_id)  REFERENCES showtimes(id),
  FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_seats (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  showtime_id INT UNSIGNED NOT NULL,
  seat_id     INT UNSIGNED NOT NULL,
  price       INT UNSIGNED NOT NULL COMMENT 'giá tại thời điểm đặt',
  UNIQUE KEY uq_showtime_seat (showtime_id, seat_id),
  FOREIGN KEY (order_id)    REFERENCES orders(id)    ON DELETE CASCADE,
  FOREIGN KEY (showtime_id) REFERENCES showtimes(id),
  FOREIGN KEY (seat_id)     REFERENCES seats(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_combos (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  combo_id INT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  price    INT UNSIGNED NOT NULL COMMENT 'đơn giá tại thời điểm đặt',
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (combo_id) REFERENCES combos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE point_transactions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  order_id      INT UNSIGNED NULL,
  type          ENUM('earn','redeem','refund','adjust') NOT NULL,
  points        INT NOT NULL COMMENT 'dương = cộng, âm = trừ',
  balance_after INT UNSIGNED NOT NULL,
  note          VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pt_user (user_id, created_at),
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- DỮ LIỆU MẪU
-- =====================================================================

-- Tài khoản mẫu: mật khẩu của cả 3 tài khoản là "password"
INSERT INTO users (full_name, email, phone, password_hash, role, points_balance) VALUES
('Quản trị viên',  'admin@moviego.vn',        '0900000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 0),
('Nguyễn Văn An',  'nguyenvanan@gmail.com',    '0912345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 50),
('Trần Thị Bích',  'tranthibich@gmail.com',    '0987654321', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 50);

INSERT INTO movies (id, title, poster, backdrop, description, duration, rating, age_rating, release_date, director, cast_list, language, status) VALUES
(1, 'Avengers: Doomsday',
 'https://image.tmdb.org/t/p/w500/or06FN3Dka5tukK1e9sl16pB3iy.jpg',
 'https://image.tmdb.org/t/p/original/9BBTo63ANSmhC4e6r62OJFuK2GL.jpg',
 'Các siêu anh hùng Avengers tập hợp lần cuối cùng để đối đầu với mối đe dọa Doctor Doom.',
 165, 8.5, 'T13', '2026-05-01', 'Joe Russo, Anthony Russo',
 'Robert Downey Jr., Chris Evans, Scarlett Johansson, Tom Holland', 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(2, 'Dune: Phần Ba',
 'https://image.tmdb.org/t/p/w500/d5NXSklXo0qyIYkgV94XAgMIckC.jpg',
 'https://image.tmdb.org/t/p/original/xOMo8BRK7PfcJv9JCnx7s5hj0PX.jpg',
 'Paul Atreides tiếp tục cuộc hành trình sử thi trên hành tinh cát Arrakis.',
 178, 9.0, 'T16', NULL, NULL, NULL, 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(3, 'Lật Mặt 9: Bí Mật Gia Tộc',
 'https://image.tmdb.org/t/p/w500/wXqWR7dHncNRbxoEGybEy7QTe9h.jpg',
 'https://image.tmdb.org/t/p/original/nTPFkLUARmo1bYHfkfdNpRKgEOs.jpg',
 'Phần tiếp theo của loạt phim bom tấn Việt Nam với nhiều bí mật gia tộc hấp dẫn.',
 135, 7.8, 'T13', NULL, NULL, NULL, 'Tiếng Việt', 'now_showing'),
(4, 'Spider-Man: Brand New Day',
 'https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg',
 'https://image.tmdb.org/t/p/original/9DeGfFIqjph5CBFVQrD6wv9S10v.jpg',
 'Peter Parker đối mặt với một thực tại mới nơi không ai nhớ anh là Spider-Man.',
 148, 8.2, 'T13', NULL, NULL, NULL, 'Tiếng Anh - Phụ đề Tiếng Việt', 'coming_soon'),
(5, 'Mai - Phần 2',
 'https://image.tmdb.org/t/p/w500/lqoMzCcZYEFK729d6qzt349fB4o.jpg',
 NULL, NULL,
 128, 7.5, 'T16', NULL, NULL, NULL, 'Tiếng Việt', 'now_showing'),
(6, 'The Batman: Part II',
 'https://image.tmdb.org/t/p/w500/74xTEgt7R36Fpooo50r9T25onhq.jpg',
 NULL, NULL,
 170, 8.8, 'T16', NULL, NULL, NULL, 'Tiếng Anh - Phụ đề Tiếng Việt', 'coming_soon'),
(7, 'Interstellar: Hố Đen Tử Thần',
 'https://image.tmdb.org/t/p/w500/gEU2QniE6E77NI6lCU6MxlNBvIx.jpg',
 NULL,
 'Một nhóm nhà thám hiểm du hành qua hố đen vũ trụ nhằm tìm kiếm hành tinh mới cứu lấy nhân loại.',
 169, 8.9, 'T13', '2014-11-07', 'Christopher Nolan',
 'Matthew McConaughey, Anne Hathaway, Jessica Chastain', 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(8, 'Inception: Kẻ Đánh Cắp Giấc Mơ',
 'https://image.tmdb.org/t/p/w500/oYuLEt3zVCKq57qu2F8dT7NIa6f.jpg',
 NULL,
 'Dom Cobb là bậc thầy xâm nhập tiềm thức qua giấc mơ để đánh cắp hoặc gieo rắc những ý tưởng tối mật.',
 148, 8.8, 'T16', '2010-07-16', 'Christopher Nolan',
 'Leonardo DiCaprio, Joseph Gordon-Levitt, Tom Hardy', 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(9, 'Oppenheimer',
 'https://image.tmdb.org/t/p/w500/8Gxv8gSFCU0XGDykEGv7zR1n2ua.jpg',
 NULL,
 'Câu chuyện về nhà vật lý lý thuyết J. Robert Oppenheimer và vai trò của ông trong dự án chế tạo bom nguyên tử.',
 180, 8.6, 'T18', '2023-07-21', 'Christopher Nolan',
 'Cillian Murphy, Emily Blunt, Robert Downey Jr.', 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(10, 'Ký Sinh Trùng (Parasite)',
 'https://image.tmdb.org/t/p/w500/vNVFt6dtcqnI7hqa6LFBUibuFiw.jpg',
 NULL,
 'Gia đình nghèo nhà họ Kim từng bước thâm nhập vào cuộc sống xa hoa của gia đình thượng lưu Park kéo theo chuỗi bi kịch bất ngờ.',
 132, 8.7, 'T18', '2019-06-21', 'Bong Joon-ho',
 'Song Kang-ho, Lee Sun-kyun, Cho Yeo-jeong', 'Tiếng Hàn - Phụ đề Tiếng Việt', 'now_showing'),
(11, 'Vùng Đất Linh Hồn (Spirited Away)',
 'https://image.tmdb.org/t/p/w500/39wmItIWsg5sZMyRUHLkWBcuVCM.jpg',
 NULL,
 'Cô bé Chihiro lạc vào thế giới thần linh kỳ bí và phải tìm cách giải cứu cha mẹ mình khỏi lời nguyền.',
 125, 9.1, 'P', '2001-07-20', 'Hayao Miyazaki',
 'Rumi Hiiragi, Miyu Irino, Mari Natsuki', 'Tiếng Nhật - Phụ đề / Lồng tiếng', 'now_showing'),
(12, 'Kỵ Sĩ Bóng Đêm (The Dark Knight)',
 'https://image.tmdb.org/t/p/w500/qJ2tW6WMUDux911r6m7haRef0WH.jpg',
 NULL,
 'Batman bước vào cuộc đối đầu sinh tử với tên tội phạm thiên tài hỗn loạn Joker tại thành phố Gotham.',
 152, 9.2, 'T16', '2008-07-18', 'Christopher Nolan',
 'Christian Bale, Heath Ledger, Aaron Eckhart', 'Tiếng Anh - Phụ đề Tiếng Việt', 'now_showing'),
(13, 'Avatar: Hành Tinh Pandora',
 'https://image.tmdb.org/t/p/w500/6EiRUJpuoeQPghrs3YNktfnqOVh.jpg',
 NULL,
 'Cựu thủy quân lục chiến Jake Sully khám phá thế giới Pandora kỳ vĩ và đứng lên bảo vệ tộc người Na''vi.',
 162, 8.4, 'T13', '2026-12-18', 'James Cameron',
 'Sam Worthington, Zoe Saldaña, Sigourney Weaver', 'Tiếng Anh - Phụ đề Tiếng Việt', 'coming_soon'),
(14, 'Titanic (Bản Phục Chế 4K)',
 'https://image.tmdb.org/t/p/w500/9xjZS2rlVxm8SFx8kPC3aIGCOYQ.jpg',
 NULL,
 'Chuyện tình bất tử giữa Jack và Rose trên chuyến hải trình định mệnh của con tàu huyền thoại Titanic.',
 194, 8.7, 'T13', '2027-02-14', 'James Cameron',
 'Leonardo DiCaprio, Kate Winslet, Billy Zane', 'Tiếng Anh - Phụ đề Tiếng Việt', 'coming_soon'),
(15, 'Chiến Binh Báo Đen',
 'https://image.tmdb.org/t/p/w500/uxzzxijgPIY7slzFvMotPv8wjKA.jpg',
 NULL,
 'Vua T''Challa trở về vương quốc Wakanda bí ẩn để bảo vệ ngai vàng và công nghệ Vibranium trước các thế lực thù địch.',
 135, 8.1, 'T13', '2027-01-15', 'Ryan Coogler',
 'Chadwick Boseman, Michael B. Jordan, Lupita Nyong''o', 'Tiếng Anh - Phụ đề Tiếng Việt', 'coming_soon');

INSERT INTO genres (id, name) VALUES
(1,'Hành động'),(2,'Khoa học viễn tưởng'),(3,'Hài hước'),(4,'Phiêu lưu'),
(5,'Tâm lý'),(6,'Tình cảm'),(7,'Tội phạm'),(8,'Chính kịch'),(9,'Hoạt hình');

INSERT INTO movie_genres (movie_id, genre_id) VALUES
(1,1),(1,2),(1,4),
(2,2),(2,8),
(3,1),(3,3),
(4,1),(4,4),
(5,5),(5,6),
(6,1),(6,7),
(7,2),(7,4),(7,8),
(8,1),(8,2),(8,4),
(9,5),(9,8),
(10,3),(10,5),(10,8),
(11,4),(11,9),
(12,1),(12,7),(12,8),
(13,1),(13,2),(13,4),
(14,6),(14,8),
(15,1),(15,2),(15,4);

INSERT INTO cinemas (id, name, address, city) VALUES
(1, 'MovieGo Quận 1',   '271 Nguyễn Trãi, Quận 1',       'TP.HCM'),
(2, 'MovieGo Quận 7',   '469 Nguyễn Hữu Thọ, Quận 7',    'TP.HCM'),
(3, 'MovieGo Hà Nội',   'Vincom Center, 191 Bà Triệu',   'Hà Nội'),
(4, 'MovieGo Đà Nẵng',  'Vincom Plaza, 910A Ngô Quyền',  'Đà Nẵng');

INSERT INTO screens (cinema_id, name)
SELECT c.id, CONCAT('Phòng ', n.num)
FROM cinemas c
JOIN (SELECT 1 num UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
      UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
      UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) n
  ON n.num <= CASE c.id WHEN 1 THEN 8 WHEN 2 THEN 10 WHEN 3 THEN 12 ELSE 6 END;

INSERT INTO seat_types (code, name, surcharge) VALUES
('standard', 'Ghế thường', 0),
('vip',      'Ghế VIP',    20000),
('couple',   'Ghế đôi',    85000);

INSERT INTO seats (screen_id, row_label, seat_number, seat_type)
SELECT s.id, r.row_label, n.num,
       CASE WHEN r.row_label IN ('D','E','F') THEN 'vip'
            WHEN r.row_label = 'H'            THEN 'couple'
            ELSE 'standard' END
FROM screens s
CROSS JOIN (SELECT 'A' row_label UNION ALL SELECT 'B' UNION ALL SELECT 'C' UNION ALL SELECT 'D'
            UNION ALL SELECT 'E' UNION ALL SELECT 'F' UNION ALL SELECT 'G' UNION ALL SELECT 'H') r
CROSS JOIN (SELECT 1 num UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
            UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
            UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) n;

INSERT INTO showtimes (id, movie_id, screen_id, starts_at, format, base_price) VALUES
(1, 1, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(CURDATE(),' 10:00:00'), '2D',   75000),
(2, 1, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(CURDATE(),' 13:30:00'), '3D',   95000),
(3, 1, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(CURDATE(),' 16:00:00'), 'IMAX', 120000),
(4, 2, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 3'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(5, 3, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 4'), CONCAT(CURDATE(),' 10:00:00'), '2D',   70000),
(6, 5, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 5'), CONCAT(CURDATE(),' 14:30:00'), '2D',   65000),
(7, 2, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 2'), CONCAT(CURDATE(),' 19:00:00'), '2D',   75000),
(8, 7, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 5'), CONCAT(CURDATE(),' 15:00:00'), 'IMAX', 120000),
(9, 7, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 1'), CONCAT(CURDATE(),' 19:30:00'), '2D',   85000),
(10, 8, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 6'), CONCAT(CURDATE(),' 17:15:00'), '2D',   80000),
(11, 8, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 3'), CONCAT(CURDATE(),' 20:00:00'), '3D',   95000),
(12, 9, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 7'), CONCAT(CURDATE(),' 18:30:00'), 'IMAX', 120000),
(13, 9, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(CURDATE(),' 20:15:00'), '2D',   75000),
(14, 10, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 4'), CONCAT(CURDATE(),' 16:45:00'), '2D',   75000),
(15, 10, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 2'), CONCAT(CURDATE(),' 21:00:00'), '2D',   80000),
(16, 11, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 8'), CONCAT(CURDATE(),' 11:00:00'), '2D',   70000),
(17, 11, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(CURDATE(),' 14:00:00'), '2D',   65000),
(18, 12, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(CURDATE(),' 20:30:00'), 'IMAX', 120000),
(19, 12, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 3'), CONCAT(CURDATE(),' 18:00:00'), '2D',   85000),
(20, 1, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(CURDATE(),' 09:30:00'), '3D', 95000),
(21, 1, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(22, 1, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 1'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(23, 1, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(24, 1, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 1'), CONCAT(CURDATE(),' 21:45:00'), '3D', 95000),
(25, 1, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(26, 1, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(CURDATE(),' 09:30:00'), '2D', 65000),
(27, 1, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), 'IMAX', 120000),
(28, 2, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(29, 2, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(30, 2, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 2'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(31, 2, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(32, 2, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 2'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(33, 2, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '3D', 95000),
(34, 2, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(35, 2, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 70000),
(36, 3, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 3'), CONCAT(CURDATE(),' 12:45:00'), '3D', 95000),
(37, 3, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(38, 3, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 3'), CONCAT(CURDATE(),' 14:30:00'), '2D', 75000),
(39, 3, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), 'IMAX', 120000),
(40, 3, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 3'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(41, 3, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(42, 3, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(CURDATE(),' 09:30:00'), '2D', 65000),
(43, 3, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), 'IMAX', 120000),
(44, 4, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 4'), CONCAT(CURDATE(),' 09:30:00'), '2D', 75000),
(45, 4, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '3D', 95000),
(46, 4, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 4'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(47, 4, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(48, 4, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 4'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(49, 4, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '3D', 95000),
(50, 4, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 4'), CONCAT(CURDATE(),' 09:30:00'), '3D', 95000),
(51, 4, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 70000),
(52, 5, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 5'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(53, 5, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(54, 5, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 5'), CONCAT(CURDATE(),' 17:45:00'), '2D', 75000),
(55, 5, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), 'IMAX', 120000),
(56, 5, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 5'), CONCAT(CURDATE(),' 19:30:00'), '3D', 95000),
(57, 5, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(58, 5, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 5'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(59, 5, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 70000),
(60, 6, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 6'), CONCAT(CURDATE(),' 09:30:00'), '2D', 75000),
(61, 6, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '3D', 95000),
(62, 6, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 6'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(63, 6, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(64, 6, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 6'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(65, 6, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(66, 6, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 6'), CONCAT(CURDATE(),' 09:30:00'), '3D', 95000),
(67, 6, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 70000),
(68, 7, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 7'), CONCAT(CURDATE(),' 09:30:00'), '3D', 95000),
(69, 7, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 7'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(70, 7, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 7'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(71, 7, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 7'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(72, 7, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 7'), CONCAT(CURDATE(),' 19:30:00'), '3D', 95000),
(73, 7, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 7'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(74, 7, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(CURDATE(),' 14:30:00'), '2D', 65000),
(75, 7, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), 'IMAX', 120000),
(76, 8, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 8'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(77, 8, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 8'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(78, 8, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 8'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(79, 8, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 8'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(80, 8, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 8'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(81, 8, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 8'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '3D', 95000),
(82, 8, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(83, 8, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 70000),
(84, 9, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(85, 9, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(86, 9, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 9'), CONCAT(CURDATE(),' 14:30:00'), '2D', 75000),
(87, 9, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 9'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), 'IMAX', 120000),
(88, 9, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 9'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(89, 9, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 9'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(90, 9, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(CURDATE(),' 14:30:00'), '2D', 65000),
(91, 9, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), 'IMAX', 120000),
(92, 10, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(CURDATE(),' 14:30:00'), '2D', 75000),
(93, 10, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '3D', 95000),
(94, 10, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 10'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(95, 10, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 10'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(96, 10, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 10'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(97, 10, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 10'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '3D', 95000),
(98, 10, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 4'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(99, 10, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 70000),
(100, 11, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 3'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(101, 11, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(102, 11, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 1'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(103, 11, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), 'IMAX', 120000),
(104, 11, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 11'), CONCAT(CURDATE(),' 19:30:00'), '3D', 95000),
(105, 11, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 11'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(106, 11, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 5'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(107, 11, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 70000),
(108, 12, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 4'), CONCAT(CURDATE(),' 14:30:00'), '2D', 75000),
(109, 12, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '3D', 95000),
(110, 12, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 2'), CONCAT(CURDATE(),' 19:30:00'), '3D', 95000),
(111, 12, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(112, 12, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 12'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(113, 12, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 12'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(114, 12, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 6'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(115, 12, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 70000),
(116, 13, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 5'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(117, 13, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(118, 13, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 3'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(119, 13, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(120, 13, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 1'), CONCAT(CURDATE(),' 09:30:00'), '3D', 95000),
(121, 13, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(122, 13, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(CURDATE(),' 19:30:00'), '2D', 65000),
(123, 13, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 1'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), 'IMAX', 120000),
(124, 14, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 6'), CONCAT(CURDATE(),' 14:30:00'), 'IMAX', 120000),
(125, 14, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 6'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(126, 14, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 4'), CONCAT(CURDATE(),' 19:30:00'), '3D', 95000),
(127, 14, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 4'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 80000),
(128, 14, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 2'), CONCAT(CURDATE(),' 09:30:00'), '2D', 75000),
(129, 14, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '3D', 95000),
(130, 14, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(CURDATE(),' 19:30:00'), 'IMAX', 120000),
(131, 14, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 2'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), '2D', 70000),
(132, 15, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 7'), CONCAT(CURDATE(),' 14:30:00'), '3D', 95000),
(133, 15, (SELECT id FROM screens WHERE cinema_id=1 AND name='Phòng 7'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 15:30:00'), '2D', 80000),
(134, 15, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 5'), CONCAT(CURDATE(),' 19:30:00'), '2D', 75000),
(135, 15, (SELECT id FROM screens WHERE cinema_id=2 AND name='Phòng 5'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), 'IMAX', 120000),
(136, 15, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 3'), CONCAT(CURDATE(),' 09:30:00'), 'IMAX', 120000),
(137, 15, (SELECT id FROM screens WHERE cinema_id=3 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:30:00'), '2D', 80000),
(138, 15, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(CURDATE(),' 19:30:00'), '2D', 65000),
(139, 15, (SELECT id FROM screens WHERE cinema_id=4 AND name='Phòng 3'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 20:30:00'), 'IMAX', 120000);

INSERT INTO combos (id, name, description, icon, price) VALUES
(1, 'Combo Solo',    '1 Bắp lớn + 1 Nước lớn',    '🍿',   79000),
(2, 'Combo Couple',  '1 Bắp lớn + 2 Nước lớn',    '🍿🥤',  109000),
(3, 'Combo Family',  '2 Bắp lớn + 4 Nước ngọt',   '🍿🍿🥤', 199000),
(4, 'Nước ngọt lớn', 'Coca-Cola / Pepsi / Sprite', '🥤',   35000);

INSERT INTO promotions (code, description, discount_type, discount_value, is_active) VALUES
('CINEMA20',   'Giảm 20% tổng hóa đơn cho mọi đơn đặt vé', 'percent', 20, 1),
('VIP10',      'Ưu đãi thành viên VIP giảm ngay 10%',      'percent', 10, 1),
('CHAOBAN50K', 'Giảm trực tiếp 50.000đ cho đơn đặt vé',    'fixed',   50000, 1),
('MOVIEFREE',  'Giảm trực tiếp 30.000đ vé xem phim cuối tuần', 'fixed', 30000, 1);

INSERT INTO orders (code, user_id, showtime_id, customer_name, customer_phone, customer_email,
                    tickets_total, combos_total, total, payment_method, status, created_at) VALUES
('ORD-20261101-001', 2, 1, 'Nguyễn Văn An', '0912345678', 'nguyenvanan@gmail.com', 190000, 109000, 299000, 'momo',    'completed', '2026-11-01 08:30:00'),
('ORD-20261101-002', 3, 7, 'Trần Thị Bích', '0987654321', 'tranthibich@gmail.com', 285000, 199000, 484000, 'vnpay',   'completed', '2026-11-01 10:15:00'),
('ORD-20261102-001', NULL, 5, 'Lê Minh Tuấn',    '0903112233', NULL,                  140000, 158000, 298000, 'card',    'pending',   '2026-11-02 07:45:00'),
('ORD-20261102-002', NULL, 6, 'Phạm Hoàng Yến',  '0934556677', NULL,                  130000,      0, 130000, 'zalopay', 'cancelled', '2026-11-02 11:00:00');

INSERT INTO order_seats (order_id, showtime_id, seat_id, price)
SELECT o.id, o.showtime_id, se.id, st.base_price + sty.surcharge
FROM orders o
JOIN showtimes  st  ON st.id = o.showtime_id
JOIN seats      se  ON se.screen_id = st.screen_id
JOIN seat_types sty ON sty.code = se.seat_type
WHERE (o.code = 'ORD-20261101-001' AND CONCAT(se.row_label, se.seat_number) IN ('D5','D6'))
   OR (o.code = 'ORD-20261101-002' AND CONCAT(se.row_label, se.seat_number) IN ('E3','E4','E5'))
   OR (o.code = 'ORD-20261102-001' AND CONCAT(se.row_label, se.seat_number) IN ('B7','B8'));

INSERT INTO order_combos (order_id, combo_id, quantity, price)
SELECT o.id, v.combo_id, v.qty, c.price
FROM (SELECT 'ORD-20261101-001' code, 2 combo_id, 1 qty
      UNION ALL SELECT 'ORD-20261101-002', 3, 1
      UNION ALL SELECT 'ORD-20261102-001', 1, 2) v
JOIN orders o ON o.code = v.code
JOIN combos c ON c.id = v.combo_id;

UPDATE users u SET total_spent = (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.user_id = u.id AND o.status = 'completed');
