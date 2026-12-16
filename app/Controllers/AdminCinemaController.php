<?php
namespace App\Controllers;

use App\Core\CatalogSync;
use App\Core\Database;
use App\Core\Loyalty;
use PDO;

/**
 * app/Controllers/AdminCinemaController.php
 * Controller xử lý Quản trị Hệ thống MovieGo Admin kết nối CSDL MySQL thật.
 */
class AdminCinemaController
{
    /**
     * Dashboard Thống kê thời gian thực từ CSDL
     */
    public function index()
    {
        $pdo = Database::pdo();

        $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
        $totalOrders  = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        $totalTickets = (int)$pdo->query(
            "SELECT COUNT(*) FROM order_seats os 
             JOIN orders o ON o.id = os.order_id 
             WHERE o.status = 'completed'"
        )->fetchColumn();
        $totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
        $totalMovies  = (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE status = 'now_showing'")->fetchColumn();
        $totalCinemas = (int)$pdo->query("SELECT COUNT(*) FROM cinemas")->fetchColumn();
        $totalScreens = (int)$pdo->query("SELECT COUNT(*) FROM screens")->fetchColumn();
        $momoCount    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method = 'momo'")->fetchColumn();
        $momoPercent  = $totalOrders > 0 ? (int)round(($momoCount / $totalOrders) * 100) : 0;

        $recentOrders = $pdo->query(
            "SELECT o.*, m.title AS movie_title, s.starts_at, c.name AS cinema_name
             FROM orders o
             JOIN showtimes s ON s.id = o.showtime_id
             JOIN movies m ON m.id = s.movie_id
             JOIN screens sc ON sc.id = s.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY o.created_at DESC LIMIT 6"
        )->fetchAll();

        $revenue7Days = $pdo->query(
            "SELECT DATE(created_at) AS order_date, COALESCE(SUM(total), 0) AS daily_total
             FROM orders
             WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY order_date ASC"
        )->fetchAll();

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $chartLabels[] = date('d/m', strtotime($d));
            $found = false;
            foreach ($revenue7Days as $r) {
                if ($r['order_date'] === $d) {
                    $chartData[] = (int)$r['daily_total'];
                    $found = true;
                    break;
                }
            }
            if (!$found) $chartData[] = 0;
        }

        return view('admin/cinema/dashboard', compact(
            'totalRevenue',
            'totalOrders',
            'totalTickets',
            'totalUsers',
            'totalMovies',
            'totalCinemas',
            'totalScreens',
            'momoPercent',
            'recentOrders',
            'chartLabels',
            'chartData'
        ));
    }

    /**
     * Quản lý Phim: Xem danh sách, Thêm mới, Chỉnh sửa, Xóa phim vào CSDL
     */
    public function movies()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';

                if ($action === 'add') {
                    $title       = trim($_POST['title'] ?? '');
                    $poster      = trim($_POST['poster'] ?? '');
                    $backdrop    = trim($_POST['backdrop'] ?? '');
                    $trailerUrl  = trim($_POST['trailer_url'] ?? '');
                    $duration    = (int)($_POST['duration'] ?? 120);
                    $rating      = (float)($_POST['rating'] ?? 8.0);
                    $ageRating   = trim($_POST['age_rating'] ?? 'P');
                    $director    = trim($_POST['director'] ?? '');
                    $castList    = trim($_POST['cast_list'] ?? '');
                    $language    = trim($_POST['language'] ?? 'Tiếng Việt');
                    $status      = trim($_POST['status'] ?? 'now_showing');
                    $description = trim($_POST['description'] ?? '');
                    $genres      = (array)($_POST['genres'] ?? []);

                    if ($title !== '') {
                        $stmt = $pdo->prepare(
                            "INSERT INTO movies (title, poster, backdrop, trailer_url, duration, rating, age_rating, director, cast_list, language, status, description)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([
                            $title, $poster ?: null, $backdrop ?: null, $trailerUrl ?: null, $duration, $rating, $ageRating,
                            $director ?: null, $castList ?: null, $language, $status, $description
                        ]);
                        $newMovieId = $pdo->lastInsertId();

                        if (!empty($genres) && $newMovieId) {
                            $gStmt = $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                            foreach ($genres as $gId) {
                                if ((int)$gId > 0) $gStmt->execute([$newMovieId, (int)$gId]);
                            }
                        }
                        CatalogSync::exportFromDb($pdo);
                        $msg = 'Đã thêm phim mới thành công và cập nhật file đồng bộ (database/catalog_sync.json)!';
                    }
                } elseif ($action === 'edit') {
                    $id          = (int)($_POST['id'] ?? 0);
                    $title       = trim($_POST['title'] ?? '');
                    $duration    = (int)($_POST['duration'] ?? 120);
                    $rating      = (float)($_POST['rating'] ?? 8.0);
                    $ageRating   = trim($_POST['age_rating'] ?? 'P');
                    $status      = trim($_POST['status'] ?? 'now_showing');
                    $poster      = trim($_POST['poster'] ?? '');
                    $backdrop    = trim($_POST['backdrop'] ?? '');
                    $trailerUrl  = trim($_POST['trailer_url'] ?? '');
                    $director    = trim($_POST['director'] ?? '');
                    $castList    = trim($_POST['cast_list'] ?? '');
                    $language    = trim($_POST['language'] ?? 'Tiếng Việt');
                    $description = trim($_POST['description'] ?? '');
                    $genres      = (array)($_POST['genres'] ?? []);

                    if ($id && $title !== '') {
                        $stmt = $pdo->prepare(
                            "UPDATE movies
                             SET title = ?, duration = ?, rating = ?, age_rating = ?, status = ?,
                                 poster = ?, backdrop = ?, trailer_url = ?, director = ?, cast_list = ?,
                                 language = ?, description = ?
                             WHERE id = ?"
                        );
                        $stmt->execute([
                            $title, $duration, $rating, $ageRating, $status,
                            $poster ?: null, $backdrop ?: null, $trailerUrl ?: null,
                            $director ?: null, $castList ?: null, $language ?: 'Tiếng Việt',
                            $description, $id
                        ]);

                        $pdo->prepare("DELETE FROM movie_genres WHERE movie_id = ?")->execute([$id]);
                        if (!empty($genres)) {
                            $gStmt = $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                            foreach ($genres as $gId) {
                                if ((int)$gId > 0) $gStmt->execute([$id, (int)$gId]);
                            }
                        }

                        CatalogSync::exportFromDb($pdo);
                        $msg = 'Đã cập nhật thông tin phim và file đồng bộ!';
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        try {
                            $tStmt = $pdo->prepare("SELECT title FROM movies WHERE id = ? LIMIT 1");
                            $tStmt->execute([$id]);
                            $delTitle = $tStmt->fetchColumn();

                            $stmt = $pdo->prepare("DELETE FROM movies WHERE id = ?");
                            $stmt->execute([$id]);
                            CatalogSync::exportFromDb($pdo, $delTitle ? [(string)$delTitle] : []);
                            $msg = 'Đã xóa phim thành công và cập nhật file đồng bộ!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa phim: phim này đang có suất chiếu hoặc dữ liệu vé liên kết.';
                        }
                    }
                } elseif ($action === 'sync_export') {
                    CatalogSync::exportFromDb($pdo);
                    $msg = 'Đã xuất toàn bộ phim & suất chiếu hiện tại ra database/catalog_sync.json! Hãy git push để các máy khác tự động đồng bộ.';
                }
            }
        }

        $movies = $pdo->query(
            "SELECT m.*, GROUP_CONCAT(DISTINCT g.name SEPARATOR ', ') AS genre_names,
                    GROUP_CONCAT(DISTINCT g.id SEPARATOR ',') AS genre_ids,
                    COUNT(DISTINCT s.id) AS showtimes_count
             FROM movies m
             LEFT JOIN movie_genres mg ON mg.movie_id = m.id
             LEFT JOIN genres g ON g.id = mg.genre_id
             LEFT JOIN showtimes s ON s.movie_id = m.id
             GROUP BY m.id
             ORDER BY m.id DESC"
        )->fetchAll();

        $genresList = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC")->fetchAll();

        return view('admin/cinema/movies', compact('movies', 'genresList', 'msg'));
    }

    /**
     * Quản lý Cụm Rạp: Thêm, xóa, xem danh sách
     */
    public function cinemas()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'add') {
                    $name    = trim($_POST['name'] ?? '');
                    $address = trim($_POST['address'] ?? '');
                    $city    = trim($_POST['city'] ?? '');
                    $phone   = trim($_POST['phone'] ?? '');

                    if ($name !== '' && $address !== '') {
                        $stmt = $pdo->prepare("INSERT INTO cinemas (name, address, city, phone) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $address, $city, $phone]);
                        $cinemaId = (int)$pdo->lastInsertId();

                        $screenStmt = $pdo->prepare("INSERT INTO screens (cinema_id, name) VALUES (?, ?)");
                        $screenStmt->execute([$cinemaId, 'Phòng 1']);
                        $sc1 = (int)$pdo->lastInsertId();
                        $screenStmt->execute([$cinemaId, 'Phòng 2']);
                        $sc2 = (int)$pdo->lastInsertId();

                        // Tự động tạo 96 ghế chuẩn (A-H, 1-12) cho các phòng chiếu mới
                        $seatInsert = $pdo->prepare("INSERT INTO seats (screen_id, row_label, seat_number, seat_type) VALUES (?, ?, ?, ?)");
                        foreach ([$sc1, $sc2] as $scId) {
                            if ($scId > 0) {
                                foreach (['A','B','C','D','E','F','G','H'] as $r) {
                                    $stype = in_array($r, ['D','E','F']) ? 'vip' : ($r === 'H' ? 'couple' : 'standard');
                                    for ($n = 1; $n <= 12; $n++) {
                                        $seatInsert->execute([$scId, $r, $n, $stype]);
                                    }
                                }
                            }
                        }

                        CatalogSync::exportFromDb($pdo);
                        $msg = 'Đã thêm cụm rạp mới và tạo sơ đồ ghế tự động!';
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        try {
                            $stmt = $pdo->prepare("DELETE FROM cinemas WHERE id = ?");
                            $stmt->execute([$id]);
                            CatalogSync::exportFromDb($pdo);
                            $msg = 'Đã xóa cụm rạp!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa cụm rạp: đang có suất chiếu hoặc dữ liệu vé liên kết.';
                        }
                    }
                }
            }
        }

        $cinemas = $pdo->query(
            "SELECT c.*, COUNT(DISTINCT sc.id) AS screens_count, COUNT(DISTINCT se.id) AS seats_count
             FROM cinemas c
             LEFT JOIN screens sc ON sc.cinema_id = c.id
             LEFT JOIN seats se ON se.screen_id = sc.id
             GROUP BY c.id
             ORDER BY c.id ASC"
        )->fetchAll();

        return view('admin/cinema/cinemas', compact('cinemas', 'msg'));
    }

    /**
     * Quản lý Lịch & Suất Chiếu
     */
    public function showtimes()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'add') {
                    $movieId   = (int)($_POST['movie_id'] ?? 0);
                    $screenId  = (int)($_POST['screen_id'] ?? 0);
                    $startsAt  = str_replace('T', ' ', trim($_POST['starts_at'] ?? ''));
                    $format    = trim($_POST['format'] ?? '2D');
                    $basePrice = (int)($_POST['base_price'] ?? 75000);

                    if ($movieId && $screenId && !empty($startsAt)) {
                        $stmt = $pdo->prepare(
                            "INSERT INTO showtimes (movie_id, screen_id, starts_at, format, base_price)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([$movieId, $screenId, $startsAt, $format, $basePrice]);
                        CatalogSync::exportFromDb($pdo);
                        $msg = 'Đã tạo suất chiếu mới thành công và cập nhật file đồng bộ!';
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        try {
                            $sInfo = $pdo->prepare(
                                "SELECT m.title AS movie_title, c.name AS cinema_name, sc.name AS screen_name, s.starts_at
                                 FROM showtimes s
                                 JOIN movies m ON m.id = s.movie_id
                                 JOIN screens sc ON sc.id = s.screen_id
                                 JOIN cinemas c ON c.id = sc.cinema_id
                                 WHERE s.id = ? LIMIT 1"
                            );
                            $sInfo->execute([$id]);
                            $delShow = $sInfo->fetch();

                            $stmt = $pdo->prepare("DELETE FROM showtimes WHERE id = ?");
                            $stmt->execute([$id]);
                            CatalogSync::exportFromDb($pdo, [], $delShow ? [$delShow] : []);
                            $msg = 'Đã xóa suất chiếu!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa suất chiếu: suất này đã có đơn đặt vé liên kết.';
                        }
                    }
                }
            }
        }

        $showtimes = $pdo->query(
            "SELECT s.*, m.title AS movie_title, c.name AS cinema_name, sc.name AS screen_name
             FROM showtimes s
             JOIN movies m ON m.id = s.movie_id
             JOIN screens sc ON sc.id = s.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY s.starts_at DESC"
        )->fetchAll();

        $moviesList = $pdo->query("SELECT id, title FROM movies ORDER BY title ASC")->fetchAll();
        $screensList = $pdo->query(
            "SELECT sc.id, sc.name AS screen_name, c.name AS cinema_name
             FROM screens sc
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY c.id, sc.name ASC"
        )->fetchAll();

        return view('admin/cinema/showtimes', compact('showtimes', 'moviesList', 'screensList', 'msg'));
    }

    /**
     * Quản lý Đơn hàng: Cập nhật trạng thái, Nhả ghế & Hoàn điểm khi hủy
     */
    public function orders()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'update_status') {
                    $id = (int)($_POST['id'] ?? 0);
                    $status = trim($_POST['status'] ?? '');
                    if ($id && in_array($status, ['completed', 'cancelled'], true)) {
                        $pdo->beginTransaction();
                        try {
                            $old = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
                            $old->execute([$id]);
                            $oldStatus = $old->fetchColumn();

                            if (!$oldStatus) {
                                $pdo->rollBack();
                                $msg = 'Không tìm thấy đơn hàng.';
                            } elseif ($oldStatus === $status) {
                                $pdo->rollBack();
                            } elseif ($oldStatus === 'cancelled') {
                                $pdo->rollBack();
                                $msg = 'Đơn hàng đã hủy (ghế đã được mở lại) nên không thể đổi trạng thái.';
                            } else {
                                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                                $stmt->execute([$status, $id]);

                                if ($oldStatus === 'pending' && $status === 'completed') {
                                    Loyalty::completeOrder($pdo, $id);
                                    $msg = 'Đã duyệt đơn hàng sang Hoàn thành và cộng điểm thưởng cho khách!';
                                } elseif ($status === 'cancelled') {
                                    $pdo->prepare("DELETE FROM order_seats WHERE order_id = ?")->execute([$id]);
                                    Loyalty::refundOrder($pdo, $id, $oldStatus === 'completed');
                                    $msg = 'Đã hủy đơn hàng, mở lại ghế và hoàn trả điểm thưởng (nếu có)!';
                                }
                                $pdo->commit();
                            }
                        } catch (\Exception $e) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            $msg = 'Không cập nhật được đơn: ' . $e->getMessage();
                        }
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        $pdo->beginTransaction();
                        try {
                            $stDel = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
                            $stDel->execute([$id]);
                            $oldStatus = $stDel->fetchColumn();
                            if ($oldStatus && $oldStatus !== 'cancelled') {
                                Loyalty::refundOrder($pdo, $id, $oldStatus === 'completed');
                            }
                            $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                            $stmt->execute([$id]);
                            $pdo->commit();
                            $msg = 'Đã xóa đơn hàng & hoàn trả điểm!';
                        } catch (\Throwable $e) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            $msg = 'Lỗi khi xóa đơn: ' . $e->getMessage();
                        }
                    }
                }
            }
        }

        $orders = $pdo->query(
            "SELECT o.*, m.title AS movie_title, c.name AS cinema_name, s.starts_at,
                    GROUP_CONCAT(CONCAT(se.row_label, se.seat_number) SEPARATOR ', ') AS seats_list
             FROM orders o
             JOIN showtimes s ON s.id = o.showtime_id
             JOIN movies m ON m.id = s.movie_id
             JOIN screens sc ON sc.id = s.screen_id
             JOIN cinemas c ON c.id = sc.cinema_id
             LEFT JOIN order_seats os ON os.order_id = o.id
             LEFT JOIN seats se ON se.id = os.seat_id
             GROUP BY o.id
             ORDER BY o.created_at DESC"
        )->fetchAll();

        return view('admin/cinema/orders', compact('orders', 'msg'));
    }

    /**
     * Quản lý Người dùng, Phân quyền & Điều chỉnh điểm thưởng
     */
    public function users()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                $id = (int)($_POST['id'] ?? 0);

                if ($action === 'change_role' && $id) {
                    $role = trim($_POST['role'] ?? 'customer');
                    if (in_array($role, ['customer', 'admin'])) {
                        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                        $stmt->execute([$role, $id]);
                        $msg = 'Đã cập nhật vai trò người dùng!';
                    }
                } elseif ($action === 'update_points' && $id) {
                    $points = max(0, (int)($_POST['points_balance'] ?? 0));
                    Loyalty::adjustPoints($pdo, $id, $points);
                    $msg = 'Đã cập nhật điểm thưởng & ghi lịch sử giao dịch!';
                } elseif ($action === 'delete' && $id) {
                    $currentId = (int)(currentUser()['id'] ?? 0);
                    if ($id === $currentId) {
                        $msg = 'Không thể tự xóa tài khoản quản trị đang đăng nhập của bạn!';
                    } else {
                        try {
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                            $stmt->execute([$id]);
                            $msg = 'Đã xóa người dùng!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa người dùng: tài khoản này đã có lịch sử đơn hàng.';
                        }
                    }
                }
            }
        }

        $users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();

        return view('admin/cinema/users', compact('users', 'msg'));
    }

    /**
     * Quản lý Mã Giảm Giá & Khuyến Mãi
     */
    public function promotions()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'add') {
                    $code          = strtoupper(trim($_POST['code'] ?? ''));
                    $description   = trim($_POST['description'] ?? '');
                    $discountType  = trim($_POST['discount_type'] ?? 'percent');
                    $discountValue = (int)($_POST['discount_value'] ?? 0);
                    $expiresAt     = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

                    if ($discountType === 'percent') {
                        $discountValue = min(100, max(1, $discountValue));
                    }

                    if ($code !== '' && $discountValue > 0 && in_array($discountType, ['percent', 'fixed'])) {
                        try {
                            $stmt = $pdo->prepare(
                                "INSERT INTO promotions (code, description, discount_type, discount_value, expires_at, is_active)
                                 VALUES (?, ?, ?, ?, ?, 1)"
                            );
                            $stmt->execute([$code, $description, $discountType, $discountValue, $expiresAt]);
                            $msg = 'Đã tạo mã khuyến mãi mới thành công!';
                        } catch (\PDOException $e) {
                            $msg = 'Lỗi: Mã khuyến mãi này đã tồn tại trong CSDL.';
                        }
                    }
                } elseif ($action === 'edit') {
                    $id            = (int)($_POST['id'] ?? 0);
                    $code          = strtoupper(trim($_POST['code'] ?? ''));
                    $description   = trim($_POST['description'] ?? '');
                    $discountType  = trim($_POST['discount_type'] ?? 'percent');
                    $discountValue = (int)($_POST['discount_value'] ?? 0);
                    $expiresAt     = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

                    if ($discountType === 'percent') {
                        $discountValue = min(100, max(1, $discountValue));
                    }

                    if ($id && $code !== '' && $discountValue > 0 && in_array($discountType, ['percent', 'fixed'])) {
                        try {
                            $stmt = $pdo->prepare(
                                "UPDATE promotions SET code = ?, description = ?, discount_type = ?, discount_value = ?, expires_at = ? WHERE id = ?"
                            );
                            $stmt->execute([$code, $description, $discountType, $discountValue, $expiresAt, $id]);
                            $msg = 'Đã cập nhật mã khuyến mãi!';
                        } catch (\PDOException $e) {
                            $msg = 'Lỗi: Mã khuyến mãi bị trùng với mã khác.';
                        }
                    }
                } elseif ($action === 'toggle') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE promotions SET is_active = 1 - is_active WHERE id = ?");
                        $stmt->execute([$id]);
                        $msg = 'Đã thay đổi trạng thái kích hoạt của mã khuyến mãi!';
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        try {
                            $stmt = $pdo->prepare("DELETE FROM promotions WHERE id = ?");
                            $stmt->execute([$id]);
                            $msg = 'Đã xóa mã khuyến mãi!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa voucher: mã này đã được áp dụng trong đơn hàng.';
                        }
                    }
                }
            }
        }

        $promotions = $pdo->query("SELECT * FROM promotions ORDER BY id DESC")->fetchAll();

        return view('admin/cinema/promotions', compact('promotions', 'msg'));
    }

    /**
     * Quản lý Combo Bắp Nước
     */
    public function combos()
    {
        $pdo = Database::pdo();
        $msg = '';

        if (isPost()) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'add') {
                    $name  = trim($_POST['name'] ?? '');
                    $desc  = trim($_POST['description'] ?? '');
                    $icon  = trim($_POST['icon'] ?? '🍿');
                    $price = max(0, (int)($_POST['price'] ?? 0));

                    if ($name !== '' && $price > 0) {
                        $stmt = $pdo->prepare("INSERT INTO combos (name, description, icon, price, is_active) VALUES (?, ?, ?, ?, 1)");
                        $stmt->execute([$name, $desc ?: null, $icon ?: '🍿', $price]);
                        $msg = 'Đã thêm combo bắp nước mới thành công!';
                    }
                } elseif ($action === 'edit') {
                    $id    = (int)($_POST['id'] ?? 0);
                    $name  = trim($_POST['name'] ?? '');
                    $desc  = trim($_POST['description'] ?? '');
                    $icon  = trim($_POST['icon'] ?? '🍿');
                    $price = max(0, (int)($_POST['price'] ?? 0));

                    if ($id && $name !== '' && $price > 0) {
                        $stmt = $pdo->prepare("UPDATE combos SET name = ?, description = ?, icon = ?, price = ? WHERE id = ?");
                        $stmt->execute([$name, $desc ?: null, $icon ?: '🍿', $price, $id]);
                        $msg = 'Đã cập nhật combo thành công!';
                    }
                } elseif ($action === 'toggle') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        $pdo->prepare("UPDATE combos SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
                        $msg = 'Đã đổi trạng thái bán combo!';
                    }
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id) {
                        try {
                            $pdo->prepare("DELETE FROM combos WHERE id = ?")->execute([$id]);
                            $msg = 'Đã xóa combo!';
                        } catch (\PDOException $e) {
                            $msg = 'Không thể xóa combo: combo này đã có trong lịch sử đơn hàng (hãy Tắt thay vì xóa).';
                        }
                    }
                }
            }
        }

        $combos = $pdo->query("SELECT * FROM combos ORDER BY id DESC")->fetchAll();

        return view('admin/cinema/combos', compact('combos', 'msg'));
    }

    /**
     * Quản lý Ghế theo từng Phòng chiếu: Tắt/bật ghế hỏng (bảo trì) & đổi loại ghế
     */
    public function seats()
    {
        $pdo = Database::pdo();
        CatalogSync::ensureSeatStatusColumn($pdo);
        $msg = '';

        $screensList = $pdo->query(
            "SELECT sc.id, sc.name AS screen_name, c.id AS cinema_id, c.name AS cinema_name, c.city
             FROM screens sc
             JOIN cinemas c ON c.id = sc.cinema_id
             ORDER BY c.id ASC, sc.id ASC"
        )->fetchAll();

        $screenId = (int)($_GET['screen_id'] ?? $_POST['screen_id'] ?? ($screensList[0]['id'] ?? 0));
        $validScreenIds = array_map(fn($s) => (int)$s['id'], $screensList);
        if (!in_array($screenId, $validScreenIds, true)) {
            $screenId = $validScreenIds[0] ?? 0;
        }

        if (isPost() && $screenId > 0) {
            if (!csrf_check()) {
                $msg = 'Phiên làm việc đã hết hạn hoặc không hợp lệ, vui lòng thử lại.';
            } else {
                $action = $_POST['action'] ?? '';
                if ($action === 'toggle_seat') {
                    $seatId = (int)($_POST['seat_id'] ?? 0);
                    if ($seatId > 0) {
                        $st = $pdo->prepare("SELECT row_label, seat_number, status FROM seats WHERE id = ? AND screen_id = ? LIMIT 1");
                        $st->execute([$seatId, $screenId]);
                        $seat = $st->fetch();
                        if ($seat) {
                            $newStatus = $seat['status'] === 'broken' ? 'active' : 'broken';
                            $pdo->prepare("UPDATE seats SET status = ? WHERE id = ? AND screen_id = ?")->execute([$newStatus, $seatId, $screenId]);
                            CatalogSync::exportFromDb($pdo);
                            $code = $seat['row_label'] . $seat['seat_number'];
                            $msg  = $newStatus === 'broken'
                                ? "Đã tắt ghế {$code} (chuyển sang Bảo trì / Hỏng). Khách hàng sẽ không thể đặt ghế này."
                                : "Đã mở lại ghế {$code} về trạng thái Hoạt động.";
                        }
                    }
                } elseif ($action === 'set_seat_type') {
                    $seatId   = (int)($_POST['seat_id'] ?? 0);
                    $seatType = trim($_POST['seat_type'] ?? 'standard');
                    if ($seatId > 0 && in_array($seatType, ['standard', 'vip', 'couple'], true)) {
                        $st = $pdo->prepare("SELECT row_label, seat_number FROM seats WHERE id = ? AND screen_id = ? LIMIT 1");
                        $st->execute([$seatId, $screenId]);
                        $seat = $st->fetch();
                        if ($seat) {
                            $pdo->prepare("UPDATE seats SET seat_type = ? WHERE id = ? AND screen_id = ?")->execute([$seatType, $seatId, $screenId]);
                            CatalogSync::exportFromDb($pdo);
                            $code = $seat['row_label'] . $seat['seat_number'];
                            $msg  = "Đã đổi loại ghế {$code} sang '{$seatType}'.";
                        }
                    }
                } elseif ($action === 'toggle_row') {
                    $rowLabel  = strtoupper(trim($_POST['row_label'] ?? ''));
                    $rowStatus = trim($_POST['row_status'] ?? 'broken');
                    if (preg_match('/^[A-H]$/', $rowLabel) && in_array($rowStatus, ['active', 'broken'], true)) {
                        $pdo->prepare("UPDATE seats SET status = ? WHERE screen_id = ? AND row_label = ?")
                            ->execute([$rowStatus, $screenId, $rowLabel]);
                        CatalogSync::exportFromDb($pdo);
                        $msg = $rowStatus === 'broken'
                            ? "Đã tắt toàn bộ hàng ghế {$rowLabel} để bảo trì."
                            : "Đã mở lại toàn bộ hàng ghế {$rowLabel}.";
                    }
                } elseif ($action === 'restore_all') {
                    $pdo->prepare("UPDATE seats SET status = 'active' WHERE screen_id = ?")->execute([$screenId]);
                    CatalogSync::exportFromDb($pdo);
                    $msg = 'Đã mở lại toàn bộ ghế của phòng chiếu này về trạng thái Hoạt động!';
                }
            }
        }

        $selectedScreen = null;
        foreach ($screensList as $sc) {
            if ((int)$sc['id'] === $screenId) {
                $selectedScreen = $sc;
                break;
            }
        }

        $seats = [];
        if ($screenId > 0) {
            $stSeats = $pdo->prepare(
                "SELECT se.*, st.name AS type_name, st.surcharge
                 FROM seats se
                 JOIN seat_types st ON st.code = se.seat_type
                 WHERE se.screen_id = ?
                 ORDER BY se.row_label ASC, se.seat_number ASC"
            );
            $stSeats->execute([$screenId]);
            $seats = $stSeats->fetchAll();
        }

        return view('admin/cinema/seats', compact('screensList', 'screenId', 'selectedScreen', 'seats', 'msg'));
    }
}
