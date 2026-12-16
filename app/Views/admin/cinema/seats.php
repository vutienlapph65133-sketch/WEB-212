<?php
/**
 * app/Views/admin/cinema/seats.php - Quản lý Ghế theo từng Phòng chiếu (Tắt ghế hỏng/bảo trì & đổi loại ghế)
 */
$pageTitle = 'Quản Lý Ghế Phòng Chiếu - MovieGo Admin';
$activeMenu = 'seats';
include __DIR__ . '/layouts/sidebar.php';

$screensList    = $screensList ?? [];
$screenId       = (int)($screenId ?? 0);
$selectedScreen = $selectedScreen ?? null;
$seats          = $seats ?? [];
$msg            = $msg ?? '';

$seatsByRow = [];
$brokenSeats = [];
$activeCount = 0;
$vipCount    = 0;
$coupleCount = 0;

foreach ($seats as $s) {
    $seatsByRow[$s['row_label']][(int)$s['seat_number']] = $s;
    if (($s['status'] ?? 'active') === 'broken') {
        $brokenSeats[] = $s;
    } else {
        $activeCount++;
    }
    if ($s['seat_type'] === 'vip') {
        $vipCount++;
    } elseif ($s['seat_type'] === 'couple') {
        $coupleCount++;
    }
}
ksort($seatsByRow);
?>

<div class="space-y-6">
  <?php if (!empty($msg)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
      <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
      <span><?= htmlspecialchars($msg) ?></span>
    </div>
  <?php endif; ?>

  <!-- Top Bar & Bộ chọn phòng -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div>
      <h1 class="text-xl sm:text-2xl font-black text-gray-900">Quản lý Ghế Phòng Chiếu</h1>
      <p class="text-xs text-gray-500 mt-0.5">Bấm trực tiếp vào ghế để <strong>Tắt ghế hỏng (Bảo trì)</strong> hoặc đổi loại ghế (Thường / VIP / Đôi).</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
      <form method="get" action="/admin/cinema/seats" class="inline-flex items-center gap-2">
        <label for="screen-select" class="text-xs font-semibold text-gray-600">Chọn phòng:</label>
        <select id="screen-select" name="screen_id" onchange="this.form.submit()"
                class="bg-white border border-gray-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-gray-800 shadow-sm focus:outline-none focus:border-blue-600">
          <?php
          $currentCinema = null;
          foreach ($screensList as $sc):
            if ($currentCinema !== $sc['cinema_name']):
              if ($currentCinema !== null) echo '</optgroup>';
              $currentCinema = $sc['cinema_name'];
              echo '<optgroup label="' . htmlspecialchars($currentCinema . ' (' . $sc['city'] . ')') . '">';
            endif;
          ?>
            <option value="<?= (int)$sc['id'] ?>" <?= (int)$sc['id'] === $screenId ? 'selected' : '' ?>>
              <?= htmlspecialchars($sc['cinema_name'] . ' — ' . $sc['screen_name']) ?>
            </option>
          <?php endforeach; if ($currentCinema !== null) echo '</optgroup>'; ?>
        </select>
      </form>

      <?php if (!empty($brokenSeats)): ?>
        <form method="post" action="/admin/cinema/seats?screen_id=<?= $screenId ?>" class="inline" onsubmit="return confirm('Mở lại toàn bộ <?= count($brokenSeats) ?> ghế đang bảo trì ở phòng này?')">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="restore_all">
          <input type="hidden" name="screen_id" value="<?= $screenId ?>">
          <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-colors">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Mở lại tất cả ghế (<?= count($brokenSeats) ?>)
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- 4 KPI cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
      <p class="text-[11px] font-semibold text-gray-500">Tổng số ghế</p>
      <p class="text-2xl font-black text-gray-900 mt-1"><?= count($seats) ?></p>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
      <p class="text-[11px] font-semibold text-gray-500">Đang hoạt động</p>
      <p class="text-2xl font-black text-emerald-600 mt-1"><?= $activeCount ?></p>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
      <p class="text-[11px] font-semibold text-gray-500">Đang hỏng / Bảo trì</p>
      <p class="text-2xl font-black text-rose-600 mt-1"><?= count($brokenSeats) ?></p>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
      <p class="text-[11px] font-semibold text-gray-500">Ghế VIP / Đôi</p>
      <p class="text-2xl font-black text-amber-600 mt-1"><?= $vipCount ?> / <?= $coupleCount ?></p>
    </div>
  </div>

  <!-- Thanh chọn chế độ click -->
  <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
      <span class="text-xs font-bold text-gray-700 mr-1">Chế độ bấm vào ghế:</span>
      <button type="button" onclick="setSeatMode('toggle_broken')" id="mode-btn-broken"
              class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition-colors">
        🔧 Bật / Tắt ghế hỏng
      </button>
      <button type="button" onclick="setSeatMode('set_type')" id="mode-btn-type"
              class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors">
        💺 Đổi loại ghế
      </button>
    </div>

    <div id="type-target-wrap" class="hidden flex flex-wrap items-center gap-2 text-xs">
      <span class="font-semibold text-gray-600">Đổi sang loại:</span>
      <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-50 border border-gray-200 cursor-pointer">
        <input type="radio" name="target_seat_type" value="standard" checked class="accent-blue-600">
        <span>Ghế thường</span>
      </label>
      <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 cursor-pointer">
        <input type="radio" name="target_seat_type" value="vip" class="accent-amber-600">
        <span>Ghế VIP</span>
      </label>
      <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 cursor-pointer">
        <input type="radio" name="target_seat_type" value="couple" class="accent-purple-600">
        <span>Ghế đôi</span>
      </label>
    </div>
  </div>

  <!-- Form ẩn submit thao tác từng ghế -->
  <form method="post" action="/admin/cinema/seats?screen_id=<?= $screenId ?>" id="seat-action-form" class="hidden">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="screen_id" value="<?= $screenId ?>">
    <input type="hidden" name="action" id="seat-form-action" value="toggle_seat">
    <input type="hidden" name="seat_id" id="seat-form-id" value="">
    <input type="hidden" name="seat_type" id="seat-form-type" value="standard">
  </form>

  <!-- Sơ đồ ghế -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-6 border-b border-gray-100">
      <div>
        <h2 class="text-sm font-bold text-gray-900">
          Sơ đồ: <?= htmlspecialchars(($selectedScreen['cinema_name'] ?? '') . ' — ' . ($selectedScreen['screen_name'] ?? '')) ?>
        </h2>
        <p class="text-[11px] text-gray-400">Các ghế đánh dấu <strong>Hỏng / Bảo trì</strong> sẽ bị khóa không cho khách hàng đặt ở mọi suất chiếu thuộc phòng này.</p>
      </div>
    </div>

    <!-- Màn hình -->
    <div class="max-w-md mx-auto mb-8 text-center">
      <div class="h-2 bg-gradient-to-r from-transparent via-blue-500 to-transparent rounded-full"></div>
      <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1.5">MÀN HÌNH CHIẾU</p>
    </div>

    <?php if (empty($seatsByRow)): ?>
      <p class="text-center py-8 text-xs text-gray-400">Phòng chiếu này chưa có sơ đồ ghế.</p>
    <?php else: ?>
      <div class="overflow-x-auto pb-2">
        <div class="min-w-[620px] flex flex-col gap-2.5 items-center">
          <?php foreach ($seatsByRow as $rowLabel => $cols):
            ksort($cols);
            $rowHasActive = false;
            foreach ($cols as $cItem) {
              if (($cItem['status'] ?? 'active') !== 'broken') {
                $rowHasActive = true;
                break;
              }
            }
          ?>
            <div class="flex items-center gap-2">
              <span class="w-6 text-xs font-extrabold text-gray-500 text-center"><?= htmlspecialchars($rowLabel) ?></span>

              <div class="flex gap-1.5">
                <?php foreach ($cols as $colNum => $s):
                  $isBroken = ($s['status'] ?? 'active') === 'broken';
                  $stype = $s['seat_type'] ?? 'standard';
                  if ($isBroken) {
                    $btnCls = 'bg-rose-100 text-rose-700 border-2 border-dashed border-rose-400 hover:bg-rose-200';
                  } elseif ($stype === 'vip') {
                    $btnCls = 'bg-amber-50 text-amber-800 border border-amber-400 hover:bg-amber-200';
                  } elseif ($stype === 'couple') {
                    $btnCls = 'bg-purple-50 text-purple-800 border border-purple-400 hover:bg-purple-200';
                  } else {
                    $btnCls = 'bg-gray-50 text-gray-700 border border-gray-300 hover:bg-gray-200';
                  }
                ?>
                  <button type="button"
                          onclick="handleSeatClick(<?= (int)$s['id'] ?>)"
                          title="Ghế <?= htmlspecialchars($rowLabel . $colNum) ?> (<?= htmlspecialchars($s['type_name']) ?>) — <?= $isBroken ? 'ĐANG HỎNG / BẢO TRÌ (bấm để mở lại)' : 'Hoạt động (bấm để tắt nếu hỏng)' ?>"
                          class="w-8 h-8 rounded-lg text-[11px] font-bold flex items-center justify-center transition-all <?= $btnCls ?>">
                    <?= $isBroken ? '✕' : (int)$colNum ?>
                  </button>
                <?php endforeach; ?>
              </div>

              <!-- Khóa / Mở cả hàng -->
              <form method="post" action="/admin/cinema/seats?screen_id=<?= $screenId ?>" class="inline ml-2">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="screen_id" value="<?= $screenId ?>">
                <input type="hidden" name="action" value="toggle_row">
                <input type="hidden" name="row_label" value="<?= htmlspecialchars($rowLabel) ?>">
                <input type="hidden" name="row_status" value="<?= $rowHasActive ? 'broken' : 'active' ?>">
                <button type="submit"
                        class="px-2 py-1 rounded-lg text-[10px] font-semibold border transition-colors <?= $rowHasActive ? 'bg-gray-50 hover:bg-rose-50 text-gray-600 hover:text-rose-700 border-gray-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' ?>"
                        title="<?= $rowHasActive ? 'Khóa bảo trì cả hàng ' . $rowLabel : 'Mở lại cả hàng ' . $rowLabel ?>">
                  <?= $rowHasActive ? 'Khóa hàng' : 'Mở hàng' ?>
                </button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Chú thích -->
      <div class="flex flex-wrap items-center justify-center gap-5 mt-7 pt-5 border-t border-gray-100 text-xs text-gray-600">
        <div class="flex items-center gap-1.5">
          <span class="w-4 h-4 rounded bg-gray-50 border border-gray-300"></span>
          <span>Ghế thường</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-4 h-4 rounded bg-amber-50 border border-amber-400"></span>
          <span>Ghế VIP</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-4 h-4 rounded bg-purple-50 border border-purple-400"></span>
          <span>Ghế đôi</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-4 h-4 rounded bg-rose-100 border-2 border-dashed border-rose-400 text-[9px] text-rose-700 font-black flex items-center justify-center">✕</span>
          <span>Đang hỏng / Bảo trì (khách không đặt được)</span>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Danh sách các ghế đang hỏng của phòng này -->
  <?php if (!empty($brokenSeats)): ?>
    <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-5">
      <h3 class="text-xs font-bold text-rose-700 uppercase tracking-wider mb-3">
        Danh sách ghế đang bảo trì tại <?= htmlspecialchars($selectedScreen['screen_name'] ?? '') ?> (<?= count($brokenSeats) ?>)
      </h3>
      <div class="flex flex-wrap gap-2">
        <?php foreach ($brokenSeats as $bs): ?>
          <form method="post" action="/admin/cinema/seats?screen_id=<?= $screenId ?>" class="inline">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="screen_id" value="<?= $screenId ?>">
            <input type="hidden" name="action" value="toggle_seat">
            <input type="hidden" name="seat_id" value="<?= (int)$bs['id'] ?>">
            <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-emerald-50 text-rose-700 hover:text-emerald-700 border border-rose-200 hover:border-emerald-300 text-xs font-bold transition-colors"
                    title="Bấm để mở lại ghế này">
              <span><?= htmlspecialchars($bs['row_label'] . $bs['seat_number']) ?></span>
              <span class="text-[10px] font-medium">(Mở lại)</span>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
  let adminSeatMode = 'toggle_broken';

  function setSeatMode(mode) {
    adminSeatMode = mode;
    const btnBroken = document.getElementById('mode-btn-broken');
    const btnType   = document.getElementById('mode-btn-type');
    const typeWrap  = document.getElementById('type-target-wrap');

    if (mode === 'toggle_broken') {
      btnBroken.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition-colors';
      btnType.className   = 'px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors';
      typeWrap.classList.add('hidden');
    } else {
      btnType.className   = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition-colors';
      btnBroken.className = 'px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors';
      typeWrap.classList.remove('hidden');
    }
  }

  function handleSeatClick(seatId) {
    const form = document.getElementById('seat-action-form');
    document.getElementById('seat-form-id').value = seatId;

    if (adminSeatMode === 'toggle_broken') {
      document.getElementById('seat-form-action').value = 'toggle_seat';
    } else {
      const checked = document.querySelector('input[name="target_seat_type"]:checked');
      document.getElementById('seat-form-action').value = 'set_seat_type';
      document.getElementById('seat-form-type').value = checked ? checked.value : 'standard';
    }
    form.submit();
  }
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>
