<?php
/**
 * app/Views/client/cinema/ticket.php - Vé Xem Phim Điện Tử & Tra Cứu Vé
 */
$pageTitle = 'Vé Điện Tử & Tra Cứu Vé - MovieGo';
include __DIR__ . '/layouts/header.php';

$order         = $order ?? null;
$seats         = $seats ?? [];
$combos        = $combos ?? [];
$code          = $code ?? '';
$phone         = $phone ?? '';
$searchResults = $searchResults ?? [];
$myOrders      = $myOrders ?? [];
$searched      = $searched ?? false;
$cancelNotice  = $cancelNotice ?? '';
$cancelError   = $cancelError ?? '';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
  <?php if (!empty($cancelNotice)): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 text-xs flex items-center gap-2">
      <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400 shrink-0"></i>
      <span><?= htmlspecialchars($cancelNotice) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($cancelError)): ?>
    <div class="mb-6 p-4 rounded-2xl bg-red-950/60 border border-red-500/40 text-red-300 text-xs flex items-center gap-2">
      <i data-lucide="alert-circle" class="w-4 h-4 text-red-400 shrink-0"></i>
      <span><?= htmlspecialchars($cancelError) ?></span>
    </div>
  <?php endif; ?>
  <!-- ─── Hộp Tra cứu vé ─── -->
  <div class="bg-gray-900/90 border border-gray-800 rounded-3xl p-6 mb-8 shadow-xl">
    <h2 class="text-base font-bold text-white mb-2 flex items-center gap-2">
      <i data-lucide="search" class="w-5 h-5 text-amber-400"></i>
      Tra cứu thông tin vé xem phim
    </h2>
    <p class="text-xs text-gray-400 mb-4">Nhập mã đặt vé (ví dụ: ORD-20261101-001) hoặc số điện thoại để tra cứu vé của bạn.</p>

    <form method="post" action="/cinema/ticket" class="flex flex-col sm:flex-row gap-3">
      <div class="relative flex-1">
        <i data-lucide="ticket" class="w-4 h-4 text-gray-500 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
        <input type="text" id="search-code-input" name="search_code" value="<?= htmlspecialchars($code) ?>" placeholder="Nhập mã vé (ORD-...)"
               class="w-full bg-gray-950 border border-gray-800 rounded-xl pl-10 pr-8 py-2.5 text-xs text-white uppercase focus:outline-none focus:border-amber-500">
        <?php if ($code !== ''): ?>
          <button type="button" onclick="document.getElementById('search-code-input').value=''; this.remove();" title="Xóa mã"
                  class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-white text-xs font-bold">&times;</button>
        <?php endif; ?>
      </div>
      <div class="relative flex-1">
        <i data-lucide="phone" class="w-4 h-4 text-gray-500 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
        <input type="tel" id="search-phone-input" name="search_phone" value="<?= htmlspecialchars($phone) ?>" placeholder="Hoặc nhập số điện thoại"
               class="w-full bg-gray-950 border border-gray-800 rounded-xl pl-10 pr-4 py-2.5 text-xs text-white focus:outline-none focus:border-amber-500">
      </div>
      <button type="submit" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition-colors whitespace-nowrap">
        <span>Tra cứu</span>
      </button>
    </form>

    <?php
      $listToDisplay = !empty($searchResults) ? $searchResults : $myOrders;
      $listTitle = !empty($phone)
        ? 'Tìm thấy ' . count($listToDisplay) . ' vé của số điện thoại này:'
        : (function_exists('isAdmin') && isAdmin() ? 'Danh sách vé gần đây (' . count($listToDisplay) . '):' : 'Vé đã đặt của bạn (' . count($listToDisplay) . '):');
    ?>
    <?php if (!empty($listToDisplay)): ?>
      <div class="mt-4 pt-4 border-t border-gray-800">
        <p class="text-xs text-amber-400 font-semibold mb-2"><?= htmlspecialchars($listTitle) ?></p>
        <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
          <?php foreach ($listToDisplay as $sr): ?>
            <a href="/cinema/ticket?code=<?= urlencode($sr['code']) ?>"
               class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-xl bg-gray-950 hover:bg-gray-800 text-xs text-gray-300 transition-colors <?= strcasecmp((string)$sr['code'], (string)$code) === 0 ? 'border border-amber-500/60 text-white' : 'border border-gray-800/70' ?>">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="font-mono font-bold text-amber-400 shrink-0"><?= htmlspecialchars($sr['code']) ?></span>
                <span class="truncate font-medium text-white"><?= htmlspecialchars($sr['movie_title']) ?></span>
              </div>
              <div class="flex items-center gap-2 text-[11px] shrink-0">
                <span class="text-gray-400"><?= date('d/m/Y H:i', strtotime($sr['starts_at'])) ?></span>
                <?php if (($sr['status'] ?? '') === 'cancelled'): ?>
                  <span class="px-2 py-0.5 rounded-full bg-red-500/15 text-red-400 font-semibold">Đã hủy</span>
                <?php elseif (($sr['status'] ?? '') === 'completed'): ?>
                  <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 font-semibold">Hợp lệ</span>
                <?php else: ?>
                  <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-300 font-semibold">Chờ xử lý</span>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($order): ?>
    <!-- ─── Banner chúc mừng nếu là vừa đặt xong hoặc đã tìm thấy ─── -->
    <div class="text-center mb-8">
      <?php if ($order['status'] === 'cancelled'): ?>
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-red-500/10 border border-red-500/30 text-red-400 mb-3">
          <i data-lucide="x-circle" class="w-8 h-8"></i>
        </div>
      <?php else: ?>
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 mb-3 animate-bounce">
          <i data-lucide="check-circle" class="w-8 h-8"></i>
        </div>
      <?php endif; ?>
      <span class="inline-block px-3 py-1 rounded-full border text-xs font-bold mb-2 <?= $order['status'] === 'cancelled' ? 'bg-red-500/10 border-red-500/30 text-red-400' : 'bg-amber-500/10 border-amber-500/20 text-amber-400' ?>">
        <?= $order['status'] === 'completed' ? 'Vé hợp lệ • Sẵn sàng check-in' : ($order['status'] === 'cancelled' ? 'Vé đã bị hủy' : 'Đang chờ xác nhận • Ghế đã được giữ') ?>
      </span>
      <h1 class="text-2xl sm:text-3xl font-black text-white">Vé Xem Phim Điện Tử</h1>
      <p class="text-xs text-gray-400 mt-1">Xuất trình mã QR dưới đây tại quầy vé hoặc cửa soát vé tự động.</p>
    </div>

    <!-- ─── Thẻ Vé Phim Cao Cấp ─── -->
    <div class="bg-gray-900 border border-gray-800 rounded-3xl overflow-hidden shadow-2xl relative" id="ticket-print-area">
      <!-- Ribbon top -->
      <div class="bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-500 px-6 py-3 flex items-center justify-between text-gray-950">
        <div class="flex items-center gap-2 font-black text-xs uppercase tracking-wider">
          <i data-lucide="ticket" class="w-4 h-4"></i>
          <span>MovieGo E-Ticket</span>
        </div>
        <span class="font-mono font-bold text-xs bg-gray-950/20 px-2 py-0.5 rounded">MÃ: <?= htmlspecialchars($order['code']) ?></span>
      </div>

      <!-- Thân vé -->
      <div class="p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row gap-6 items-start">
          <img src="<?= htmlspecialchars($order['poster'] ?: 'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?w=500') ?>" class="w-24 sm:w-28 rounded-xl object-cover shadow-lg border border-gray-800 shrink-0 bg-gray-950">
          
          <div class="space-y-3 flex-1">
            <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-indigo-600/30 text-indigo-400 border border-indigo-500/40">
              <?= htmlspecialchars($order['format']) ?>
            </span>
            <h2 class="text-xl font-black text-white leading-tight"><?= htmlspecialchars($order['movie_title']) ?></h2>

            <div class="grid grid-cols-2 gap-3 text-xs text-gray-400 pt-2 border-y border-gray-800/80">
              <div><span class="block text-gray-500">Rạp chiếu</span><strong class="text-white"><?= htmlspecialchars($order['cinema_name']) ?></strong></div>
              <div><span class="block text-gray-500">Phòng chiếu</span><strong class="text-amber-400"><?= htmlspecialchars($order['screen_name']) ?></strong></div>
              <div><span class="block text-gray-500">Suất chiếu</span><strong class="text-white"><?= date('H:i - d/m/Y', strtotime($order['starts_at'])) ?></strong></div>
              <div>
                <span class="block text-gray-500">Bắp nước</span>
                <strong class="text-white">
                  <?php if (!empty($combos)): ?>
                    <?= implode(', ', array_map(fn($c) => $c['name'] . ' (x' . $c['quantity'] . ')', $combos)) ?>
                  <?php else: ?>
                    Không chọn
                  <?php endif; ?>
                </strong>
              </div>
            </div>

            <div>
              <span class="text-xs text-gray-500 block mb-1">Ghế ngồi:</span>
              <div class="flex flex-wrap gap-2">
                <?php if (!empty($seats)): ?>
                  <?php foreach ($seats as $s): ?>
                    <span class="px-3 py-1 rounded-lg bg-amber-500 text-gray-950 font-black text-xs shadow">
                      <?= htmlspecialchars($s['row_label'] . $s['seat_number']) ?>
                    </span>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span class="text-xs text-gray-400">Đang cập nhật ghế</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Đường đứt xé vé -->
      <div class="relative my-2">
        <div class="absolute -left-4 -top-3.5 w-7 h-7 rounded-full bg-gray-950 border-r border-gray-800"></div>
        <div class="border-b-2 border-dashed border-gray-800 w-full"></div>
        <div class="absolute -right-4 -top-3.5 w-7 h-7 rounded-full bg-gray-950 border-l border-gray-800"></div>
      </div>

      <!-- QR Section -->
      <div class="p-6 sm:p-8 bg-gray-950/60 flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="space-y-1 text-center sm:text-left text-xs">
          <p class="text-gray-400">Người đặt: <strong class="text-white"><?= htmlspecialchars($order['customer_name']) ?> (<?= htmlspecialchars($order['customer_phone']) ?>)</strong></p>
          <div class="py-1 text-[11px] text-gray-400 space-y-0.5">
            <?php if (!empty($order['discount']) && $order['discount'] > 0): ?>
              <p class="text-emerald-400">Voucher giảm giá <?= !empty($order['promo_code']) ? '(' . htmlspecialchars($order['promo_code']) . ')' : '' ?>: -<?= number_format($order['discount'], 0, ',', '.') ?>₫</p>
            <?php endif; ?>
            <?php if ((int)($order['points_used'] ?? 0) > 0): ?>
              <p class="text-amber-400">Đã dùng <?= (int)$order['points_used'] ?> điểm (-<?= number_format((int)$order['points_discount'], 0, ',', '.') ?>₫)</p>
            <?php endif; ?>
            <?php if ((int)($order['points_earned'] ?? 0) > 0): ?>
              <p class="text-emerald-400 font-semibold">
                <?= $order['status'] === 'completed'
                  ? '⭐ Điểm tích lũy từ đơn này: +' . (int)$order['points_earned'] . ' điểm'
                  : '⭐ Điểm tích dự kiến sau khi duyệt: +' . (int)$order['points_earned'] . ' điểm' ?>
              </p>
            <?php endif; ?>
          </div>
          <p class="text-amber-400 font-bold pt-1">Tổng tiền: <?= number_format($order['total'], 0, ',', '.') ?>₫ (Thanh toán qua <?= strtoupper(htmlspecialchars($order['payment_method'])) ?>)</p>
          <p class="text-gray-500 text-[10px]">Vui lòng có mặt tại rạp trước giờ chiếu 15 phút.</p>
        </div>

        <!-- Real QR Code generated from Order Code (with offline SVG fallback) -->
        <div class="flex flex-col items-center bg-white p-3 rounded-2xl shadow-xl">
          <div id="ticket-qr-box" data-code="<?= htmlspecialchars($order['code']) ?>" class="w-24 h-24 flex items-center justify-center">
            <?php
              $qrHash = sha1((string)$order['code']);
              echo '<svg class="w-24 h-24" viewBox="0 0 21 21" fill="black" shape-rendering="crispEdges">';
              // Finder patterns (3 corners)
              foreach ([[0,0],[14,0],[0,14]] as [$fx,$fy]) {
                echo "<rect x='{$fx}' y='{$fy}' width='7' height='7' fill='black'/>";
                echo "<rect x='".($fx+1)."' y='".($fy+1)."' width='5' height='5' fill='white'/>";
                echo "<rect x='".($fx+2)."' y='".($fy+2)."' width='3' height='3' fill='black'/>";
              }
              $idx = 0;
              for ($y = 0; $y < 21; $y++) {
                for ($x = 0; $x < 21; $x++) {
                  $inFinder = ($x < 8 && $y < 8) || ($x >= 13 && $y < 8) || ($x < 8 && $y >= 13);
                  if ($inFinder) continue;
                  $bit = (hexdec($qrHash[$idx % 40]) + $x * 3 + $y * 5) % 2;
                  $idx++;
                  if ($bit === 1) {
                    echo "<rect x='{$x}' y='{$y}' width='1' height='1'/>";
                  }
                }
              }
              echo '</svg>';
            ?>
          </div>
          <span class="text-[10px] font-mono text-gray-800 font-bold mt-1"><?= htmlspecialchars($order['code']) ?></span>
        </div>
      </div>
    </div>

    <!-- Nút Thao tác -->
    <div class="flex flex-wrap items-center justify-center gap-3 mt-8">
      <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-gray-800 hover:bg-gray-700 text-white font-medium text-xs border border-gray-700 flex items-center gap-2">
        <i data-lucide="printer" class="w-4 h-4 text-amber-400"></i> In / Lưu vé PDF
      </button>
      <?php if ($order['status'] !== 'cancelled' && strtotime($order['starts_at']) > time() + 7200): ?>
        <form method="post" action="/cinema/ticket" class="inline" onsubmit="return confirm('Bạn chắc chắn muốn hủy vé <?= htmlspecialchars(addslashes($order['code'])) ?>? Ghế sẽ được mở lại và điểm thưởng đã dùng (nếu có) sẽ hoàn về tài khoản.')">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="cancel_order">
          <input type="hidden" name="order_code" value="<?= htmlspecialchars($order['code']) ?>">
          <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-950/60 hover:bg-red-600 text-red-300 hover:text-white font-semibold text-xs border border-red-500/40 flex items-center gap-2 transition-colors">
            <i data-lucide="x-circle" class="w-4 h-4"></i> Hủy vé &amp; hoàn điểm
          </button>
        </form>
      <?php endif; ?>
      <a href="/cinema" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold text-xs flex items-center gap-2 shadow-lg shadow-amber-500/20">
        <i data-lucide="home" class="w-4 h-4"></i> Về trang chủ
      </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
      (function renderTicketQR() {
        const box = document.getElementById('ticket-qr-box');
        if (!box || typeof qrcode !== 'function') return;
        const code = box.dataset.code || '';
        if (!code) return;
        const qr = qrcode(0, 'M');
        qr.addData('MOVIEGO|' + code);
        qr.make();
        box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0 });
        const svg = box.querySelector('svg');
        if (svg) {
          svg.setAttribute('class', 'w-24 h-24');
          svg.removeAttribute('width');
          svg.removeAttribute('height');
        }
      })();
    </script>

  <?php elseif ($searched): ?>
    <div class="text-center py-16 bg-gray-900/40 rounded-3xl border border-gray-800">
      <div class="w-12 h-12 rounded-full <?= !empty($privacyNotice) ? 'bg-amber-500/10 text-amber-400' : 'bg-red-500/10 text-red-400' ?> flex items-center justify-center mx-auto mb-3">
        <i data-lucide="<?= !empty($privacyNotice) ? 'shield-alert' : 'alert-circle' ?>" class="w-6 h-6"></i>
      </div>
      <h3 class="text-white text-base font-bold mb-1"><?= !empty($privacyNotice) ? 'Xác minh bảo mật' : 'Không tìm thấy vé' ?></h3>
      <p class="text-xs text-gray-400 max-w-sm mx-auto"><?= htmlspecialchars(!empty($privacyNotice) ? $privacyNotice : 'Vui lòng kiểm tra lại mã đơn hàng hoặc số điện thoại đã sử dụng khi đặt vé.') ?></p>
      <?php if (!empty($privacyNotice) && !currentUser()): ?>
        <div class="mt-4">
          <a href="/login" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold text-xs transition-colors">
            Đăng nhập ngay
          </a>
        </div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <!-- Hướng dẫn mặc định khi chưa tìm -->
    <div class="text-center py-16 bg-gray-900/30 rounded-3xl border border-gray-800/80">
      <i data-lucide="qr-code" class="w-12 h-12 text-gray-600 mx-auto mb-3"></i>
      <h3 class="text-white text-base font-bold mb-1">Tra cứu vé đã đặt</h3>
      <p class="text-xs text-gray-400 max-w-sm mx-auto">Bạn có thể nhập mã vé nhận được sau khi thanh toán hoặc số điện thoại của bạn ở ô phía trên để xem lại vé điện tử.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/layouts/footer.php'; ?>
