<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * app/Core/CatalogSync.php
 * Tự động đồng bộ danh mục Phim, Thể loại, Rạp & Suất chiếu qua file database/catalog_sync.json
 * để khi làm việc nhóm qua Git (mỗi máy chạy Laragon riêng), máy khác git pull là tự cập nhật vào MySQL.
 */
class CatalogSync
{
    private static bool $checked = false;

    public static function syncFilePath(): string
    {
        return dirname(__DIR__, 2) . '/database/catalog_sync.json';
    }

    /**
     * Kiểm tra file database/catalog_sync.json có thay đổi so với lần đồng bộ trước không;
     * nếu có thì tự động cập nhật vào MySQL cục bộ (chạy tối đa 1 lần / request).
     */
    public static function syncIfNeeded(PDO $pdo): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        $path = self::syncFilePath();
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $fileHash = sha1_file($path);
        if ($fileHash === false) {
            return;
        }

        $storedHash = self::getStoredHash($pdo);
        if ($storedHash === $fileHash) {
            return;
        }

        self::ensureSeatStatusColumn($pdo);
        self::importFromFile($pdo, $path);
        self::setStoredHash($pdo, $fileHash);
    }

    /**
     * Xuất toàn bộ Phim, Thể loại, Rạp/Phòng, Suất chiếu từ MySQL hiện tại ra database/catalog_sync.json.
     *
     * @param string[] $deletedMovieTitles Tên phim vừa bị xóa ở Admin (nếu có)
     * @param array[]  $deletedShowtimes   Suất chiếu vừa bị xóa ở Admin (nếu có)
     */
    public static function exportFromDb(PDO $pdo, array $deletedMovieTitles = [], array $deletedShowtimes = []): void
    {
        $path = self::syncFilePath();
        $prev = [];
        if (is_file($path) && is_readable($path)) {
            $decoded = json_decode((string)file_get_contents($path), true);
            if (is_array($decoded)) {
                $prev = $decoded;
            }
        }

        $genres = $pdo->query("SELECT id, name FROM genres ORDER BY id ASC")->fetchAll();
        $cinemas = $pdo->query("SELECT id, name, address, city, phone FROM cinemas ORDER BY id ASC")->fetchAll();
        $screens = $pdo->query(
            "SELECT sc.id, sc.name, c.name AS cinema_name
             FROM screens sc
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY c.id ASC, sc.id ASC"
        )->fetchAll();

        $movies = $pdo->query(
            "SELECT m.id, m.title, m.poster, m.backdrop, m.trailer_url, m.description,
                    m.duration, m.rating, m.age_rating, m.release_date, m.director,
                    m.cast_list, m.language, m.status
             FROM movies m
             ORDER BY m.id ASC"
        )->fetchAll();

        $mgRows = $pdo->query(
            "SELECT mg.movie_id, g.name AS genre_name
             FROM movie_genres mg
             JOIN genres g ON g.id = mg.genre_id
             ORDER BY mg.movie_id ASC, g.id ASC"
        )->fetchAll();

        $genresByMovie = [];
        foreach ($mgRows as $row) {
            $genresByMovie[(int)$row['movie_id']][] = $row['genre_name'];
        }

        $activeTitles = [];
        foreach ($movies as &$mv) {
            $mv['id']       = (int)$mv['id'];
            $mv['duration'] = (int)$mv['duration'];
            $mv['rating']   = (float)$mv['rating'];
            $mv['genres']   = $genresByMovie[$mv['id']] ?? [];
            $activeTitles[$mv['title']] = true;
        }
        unset($mv);

        $showtimes = $pdo->query(
            "SELECT s.id, m.title AS movie_title, c.name AS cinema_name, sc.name AS screen_name,
                    s.starts_at, s.format, s.base_price
             FROM showtimes s
             JOIN movies m ON m.id = s.movie_id
             JOIN screens sc ON sc.id = s.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY s.id ASC"
        )->fetchAll();

        $activeShowKeys = [];
        foreach ($showtimes as &$st) {
            $st['id']         = (int)$st['id'];
            $st['base_price'] = (int)$st['base_price'];
            $activeShowKeys[self::showtimeKey($st)] = true;
        }
        unset($st);

        // Giữ danh sách xóa gần đây (loại bỏ mục đã được thêm lại)
        $mergedDeletedMovies = array_values(array_filter(
            array_unique(array_merge($prev['deleted_movies'] ?? [], $deletedMovieTitles)),
            fn($t) => is_string($t) && $t !== '' && !isset($activeTitles[$t])
        ));

        $showMap = [];
        foreach (array_merge($prev['deleted_showtimes'] ?? [], $deletedShowtimes) as $ds) {
            if (!is_array($ds) || empty($ds['movie_title']) || empty($ds['starts_at'])) {
                continue;
            }
            $k = self::showtimeKey($ds);
            if (!isset($activeShowKeys[$k])) {
                $showMap[$k] = [
                    'movie_title' => $ds['movie_title'],
                    'cinema_name' => $ds['cinema_name'] ?? '',
                    'screen_name' => $ds['screen_name'] ?? '',
                    'starts_at'   => $ds['starts_at'],
                ];
            }
        }

        self::ensureSeatStatusColumn($pdo);

        $brokenSeats = $pdo->query(
            "SELECT c.name AS cinema_name, sc.name AS screen_name, se.row_label, se.seat_number
             FROM seats se
             JOIN screens sc ON sc.id = se.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             WHERE se.status = 'broken'
             ORDER BY c.id, sc.id, se.row_label, se.seat_number"
        )->fetchAll();

        $customSeatTypes = $pdo->query(
            "SELECT c.name AS cinema_name, sc.name AS screen_name, se.row_label, se.seat_number, se.seat_type
             FROM seats se
             JOIN screens sc ON sc.id = se.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             WHERE se.seat_type != (CASE
                 WHEN se.row_label IN ('D','E','F') THEN 'vip'
                 WHEN se.row_label = 'H' THEN 'couple'
                 ELSE 'standard'
             END)
             ORDER BY c.id, sc.id, se.row_label, se.seat_number"
        )->fetchAll();

        $payload = [
            'version'           => 1,
            'updated_at'        => date('c'),
            'genres'            => array_map(fn($g) => ['id' => (int)$g['id'], 'name' => $g['name']], $genres),
            'cinemas'           => array_map(fn($c) => [
                'id'      => (int)$c['id'],
                'name'    => $c['name'],
                'address' => $c['address'],
                'city'    => $c['city'],
                'phone'   => $c['phone'],
            ], $cinemas),
            'screens'           => array_map(fn($sc) => [
                'cinema_name' => $sc['cinema_name'],
                'name'        => $sc['name'],
            ], $screens),
            'movies'            => $movies,
            'showtimes'         => $showtimes,
            'broken_seats'      => array_map(fn($b) => [
                'cinema_name' => $b['cinema_name'],
                'screen_name' => $b['screen_name'],
                'row_label'   => $b['row_label'],
                'seat_number' => (int)$b['seat_number'],
            ], $brokenSeats),
            'custom_seat_types' => array_map(fn($cs) => [
                'cinema_name' => $cs['cinema_name'],
                'screen_name' => $cs['screen_name'],
                'row_label'   => $cs['row_label'],
                'seat_number' => (int)$cs['seat_number'],
                'seat_type'   => $cs['seat_type'],
            ], $customSeatTypes),
            'deleted_movies'    => array_slice($mergedDeletedMovies, -50),
            'deleted_showtimes' => array_slice(array_values($showMap), -100),
        ];

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        if (file_put_contents($path, $json, LOCK_EX) !== false) {
            $hash = sha1_file($path);
            if ($hash !== false) {
                self::ensureMetaTable($pdo);
                self::setStoredHash($pdo, $hash);
                self::$checked = true;
            }
        }
    }

    private static function importFromFile(PDO $pdo, string $path): void
    {
        $data = json_decode((string)file_get_contents($path), true);
        if (!is_array($data) || empty($data['movies'])) {
            return;
        }

        self::ensureMetaTable($pdo);
        $pdo->beginTransaction();

        try {
            // 1. Đồng bộ thể loại (theo name)
            $insGenre = $pdo->prepare("INSERT IGNORE INTO genres (name) VALUES (?)");
            foreach ($data['genres'] ?? [] as $g) {
                if (!empty($g['name'])) {
                    $insGenre->execute([$g['name']]);
                }
            }
            $genreIdByName = [];
            foreach ($pdo->query("SELECT id, name FROM genres")->fetchAll() as $g) {
                $genreIdByName[$g['name']] = (int)$g['id'];
            }

            // 2. Đồng bộ cụm rạp & phòng chiếu
            $cinemaIdByName = [];
            foreach ($pdo->query("SELECT id, name FROM cinemas")->fetchAll() as $c) {
                $cinemaIdByName[$c['name']] = (int)$c['id'];
            }
            $insCinema = $pdo->prepare("INSERT INTO cinemas (name, address, city, phone) VALUES (?, ?, ?, ?)");
            foreach ($data['cinemas'] ?? [] as $c) {
                if (!empty($c['name']) && !isset($cinemaIdByName[$c['name']])) {
                    $insCinema->execute([$c['name'], $c['address'] ?? '', $c['city'] ?? '', $c['phone'] ?? null]);
                    $cinemaIdByName[$c['name']] = (int)$pdo->lastInsertId();
                }
            }

            $screenIdByKey = [];
            foreach ($pdo->query(
                "SELECT sc.id, sc.name, c.name AS cinema_name
                 FROM screens sc JOIN cinemas c ON c.id = sc.cinema_id"
            )->fetchAll() as $sc) {
                $screenIdByKey[$sc['cinema_name'] . '|' . $sc['name']] = (int)$sc['id'];
            }
            $insScreen = $pdo->prepare("INSERT INTO screens (cinema_id, name) VALUES (?, ?)");
            $insSeat   = $pdo->prepare("INSERT IGNORE INTO seats (screen_id, row_label, seat_number, seat_type) VALUES (?, ?, ?, ?)");
            foreach ($data['screens'] ?? [] as $sc) {
                $cName = $sc['cinema_name'] ?? '';
                $sName = $sc['name'] ?? '';
                $key   = $cName . '|' . $sName;
                if ($cName !== '' && $sName !== '' && isset($cinemaIdByName[$cName]) && !isset($screenIdByKey[$key])) {
                    $insScreen->execute([$cinemaIdByName[$cName], $sName]);
                    $newScreenId = (int)$pdo->lastInsertId();
                    $screenIdByKey[$key] = $newScreenId;
                    foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $r) {
                        $stype = in_array($r, ['D', 'E', 'F'], true) ? 'vip' : ($r === 'H' ? 'couple' : 'standard');
                        for ($n = 1; $n <= 12; $n++) {
                            $insSeat->execute([$newScreenId, $r, $n, $stype]);
                        }
                    }
                }
            }

            // 3. Xóa các phim đã bị Admin xóa (chỉ xóa khi không vướng ràng buộc đơn vé)
            $delMovie = $pdo->prepare("DELETE FROM movies WHERE title = ?");
            foreach ($data['deleted_movies'] ?? [] as $delTitle) {
                if (is_string($delTitle) && $delTitle !== '') {
                    try {
                        $delMovie->execute([$delTitle]);
                    } catch (PDOException $e) {
                        // Bỏ qua nếu máy hiện tại đã có vé gắn với phim này
                    }
                }
            }

            // 4. Đồng bộ phim & thể loại phim
            $movieIdByTitle = [];
            $existingIds    = [];
            foreach ($pdo->query("SELECT id, title FROM movies")->fetchAll() as $m) {
                $movieIdByTitle[$m['title']] = (int)$m['id'];
                $existingIds[(int)$m['id']]  = $m['title'];
            }

            $updMovie = $pdo->prepare(
                "UPDATE movies
                 SET poster = ?, backdrop = ?, trailer_url = ?, description = ?, duration = ?,
                     rating = ?, age_rating = ?, release_date = ?, director = ?, cast_list = ?,
                     language = ?, status = ?
                 WHERE id = ?"
            );
            $insMovieWithId = $pdo->prepare(
                "INSERT INTO movies (id, title, poster, backdrop, trailer_url, description, duration, rating, age_rating, release_date, director, cast_list, language, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $insMovieAuto = $pdo->prepare(
                "INSERT INTO movies (title, poster, backdrop, trailer_url, description, duration, rating, age_rating, release_date, director, cast_list, language, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $delMG = $pdo->prepare("DELETE FROM movie_genres WHERE movie_id = ?");
            $insMG = $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");

            foreach ($data['movies'] as $m) {
                $title = trim((string)($m['title'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $common = [
                    $m['poster'] ?? null,
                    $m['backdrop'] ?? null,
                    $m['trailer_url'] ?? null,
                    $m['description'] ?? null,
                    (int)($m['duration'] ?? 120),
                    (float)($m['rating'] ?? 0.0),
                    $m['age_rating'] ?? 'P',
                    $m['release_date'] ?? null,
                    $m['director'] ?? null,
                    $m['cast_list'] ?? null,
                    $m['language'] ?? 'Tiếng Việt',
                    $m['status'] ?? 'now_showing',
                ];

                $srcId = (int)($m['id'] ?? 0);
                if (isset($movieIdByTitle[$title])) {
                    $localId = $movieIdByTitle[$title];
                    $updMovie->execute(array_merge($common, [$localId]));
                } elseif ($srcId > 0 && !isset($existingIds[$srcId])) {
                    $insMovieWithId->execute(array_merge([$srcId, $title], $common));
                    $localId = $srcId;
                    $existingIds[$localId]  = $title;
                    $movieIdByTitle[$title] = $localId;
                } else {
                    $insMovieAuto->execute(array_merge([$title], $common));
                    $localId = (int)$pdo->lastInsertId();
                    $existingIds[$localId]  = $title;
                    $movieIdByTitle[$title] = $localId;
                }

                if (!empty($m['genres']) && is_array($m['genres'])) {
                    $delMG->execute([$localId]);
                    foreach ($m['genres'] as $gName) {
                        if (!isset($genreIdByName[$gName])) {
                            $insGenre->execute([$gName]);
                            $genreIdByName[$gName] = (int)$pdo->lastInsertId();
                        }
                        $insMG->execute([$localId, $genreIdByName[$gName]]);
                    }
                }
            }

            // 5. Xóa các suất chiếu đã bị Admin xóa (nếu chưa có đơn đặt vé)
            $delShowtime = $pdo->prepare("DELETE FROM showtimes WHERE movie_id = ? AND screen_id = ? AND starts_at = ?");
            foreach ($data['deleted_showtimes'] ?? [] as $ds) {
                $mId  = $movieIdByTitle[$ds['movie_title'] ?? ''] ?? null;
                $scId = $screenIdByKey[($ds['cinema_name'] ?? '') . '|' . ($ds['screen_name'] ?? '')] ?? null;
                if ($mId && $scId && !empty($ds['starts_at'])) {
                    try {
                        $delShowtime->execute([$mId, $scId, $ds['starts_at']]);
                    } catch (PDOException $e) {
                        // Bỏ qua nếu đã có vé đặt cho suất này
                    }
                }
            }

            // 6. Đồng bộ suất chiếu
            $existingShowKey = [];
            $existingShowIds = [];
            foreach ($pdo->query(
                "SELECT s.id, m.title AS movie_title, c.name AS cinema_name, sc.name AS screen_name, s.starts_at
                 FROM showtimes s
                 JOIN movies m ON m.id = s.movie_id
                 JOIN screens sc ON sc.id = s.screen_id
                 JOIN cinemas c ON c.id = sc.cinema_id"
            )->fetchAll() as $s) {
                $existingShowKey[self::showtimeKey($s)] = (int)$s['id'];
                $existingShowIds[(int)$s['id']]        = true;
            }

            $updShow = $pdo->prepare("UPDATE showtimes SET format = ?, base_price = ? WHERE id = ?");
            $insShowWithId = $pdo->prepare(
                "INSERT INTO showtimes (id, movie_id, screen_id, starts_at, format, base_price) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $insShowAuto = $pdo->prepare(
                "INSERT INTO showtimes (movie_id, screen_id, starts_at, format, base_price) VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($data['showtimes'] ?? [] as $st) {
                $mId  = $movieIdByTitle[$st['movie_title'] ?? ''] ?? null;
                $scId = $screenIdByKey[($st['cinema_name'] ?? '') . '|' . ($st['screen_name'] ?? '')] ?? null;
                if (!$mId || !$scId || empty($st['starts_at'])) {
                    continue;
                }

                $key    = self::showtimeKey($st);
                $format = $st['format'] ?? '2D';
                $price  = (int)($st['base_price'] ?? 75000);
                $srcId  = (int)($st['id'] ?? 0);

                if (isset($existingShowKey[$key])) {
                    $updShow->execute([$format, $price, $existingShowKey[$key]]);
                } elseif ($srcId > 0 && !isset($existingShowIds[$srcId])) {
                    $insShowWithId->execute([$srcId, $mId, $scId, $st['starts_at'], $format, $price]);
                    $existingShowIds[$srcId] = true;
                    $existingShowKey[$key]   = $srcId;
                } else {
                    $insShowAuto->execute([$mId, $scId, $st['starts_at'], $format, $price]);
                    $newId = (int)$pdo->lastInsertId();
                    $existingShowIds[$newId] = true;
                    $existingShowKey[$key]   = $newId;
                }
            }

            // 7. Đồng bộ trạng thái ghế hỏng & loại ghế tùy chỉnh (nếu có trong file)
            if (array_key_exists('broken_seats', $data)) {
                $pdo->exec("UPDATE seats SET status = 'active' WHERE status != 'active'");
                $markBroken = $pdo->prepare("UPDATE seats SET status = 'broken' WHERE screen_id = ? AND row_label = ? AND seat_number = ?");
                foreach ($data['broken_seats'] as $bs) {
                    $scId = $screenIdByKey[($bs['cinema_name'] ?? '') . '|' . ($bs['screen_name'] ?? '')] ?? null;
                    if ($scId && !empty($bs['row_label']) && !empty($bs['seat_number'])) {
                        $markBroken->execute([$scId, $bs['row_label'], (int)$bs['seat_number']]);
                    }
                }
            }

            if (array_key_exists('custom_seat_types', $data)) {
                $updType = $pdo->prepare("UPDATE seats SET seat_type = ? WHERE screen_id = ? AND row_label = ? AND seat_number = ?");
                foreach ($data['custom_seat_types'] as $cs) {
                    $scId = $screenIdByKey[($cs['cinema_name'] ?? '') . '|' . ($cs['screen_name'] ?? '')] ?? null;
                    $type = $cs['seat_type'] ?? 'standard';
                    if ($scId && !empty($cs['row_label']) && !empty($cs['seat_number']) && in_array($type, ['standard', 'vip', 'couple'], true)) {
                        $updType->execute([$type, $scId, $cs['row_label'], (int)$cs['seat_number']]);
                    }
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function showtimeKey(array $st): string
    {
        return ($st['movie_title'] ?? '') . '|' . ($st['cinema_name'] ?? '') . '|' . ($st['screen_name'] ?? '') . '|' . ($st['starts_at'] ?? '');
    }

    public static function ensureSeatStatusColumn(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $has = (int)$pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'seats' AND COLUMN_NAME = 'status'"
        )->fetchColumn();

        if ($has === 0) {
            $pdo->exec("ALTER TABLE seats ADD COLUMN status ENUM('active','broken') NOT NULL DEFAULT 'active' AFTER seat_type");
        }
    }

    private static function ensureMetaTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS sync_meta (
                k VARCHAR(64) PRIMARY KEY,
                v VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private static function getStoredHash(PDO $pdo): ?string
    {
        try {
            $stmt = $pdo->prepare("SELECT v FROM sync_meta WHERE k = 'catalog_hash' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            return $val === false ? null : (string)$val;
        } catch (PDOException $e) {
            self::ensureMetaTable($pdo);
            return null;
        }
    }

    private static function setStoredHash(PDO $pdo, string $hash): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO sync_meta (k, v) VALUES ('catalog_hash', ?)
             ON DUPLICATE KEY UPDATE v = VALUES(v)"
        );
        $stmt->execute([$hash]);
    }
}
