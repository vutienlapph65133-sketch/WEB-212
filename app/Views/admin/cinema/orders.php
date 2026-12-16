<?php
/**
 * app/Views/admin/cinema/orders.php - Quản lý Đơn hàng MovieGo Admin kết nối CSDL thật
 */
$pageTitle = 'Quản Lý Đơn Hàng - MovieGo Admin';
$activeMenu = 'orders';
include __DIR__ . '/layouts/sidebar.php';

$orders = $orders ?? [];
$msg    = $msg ?? '';
?>

<?php
$pendingCount   = count(array_filter($orders, fn($o) => $o['status'] === 'pending'));
$completedCount = count(array_filter($orders, fn($o) => $o['status'] === 'completed'));
$cancelledCount = count(array_filter($orders, fn($o) => $o['status'] === 'cancelled'));
?>
<div class="space-y-6">
  <?php if (!empty($msg)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
      <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
      <span><?= htmlspecialchars($msg) ?></span>
    </div>
  <?php endif; ?>

  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-xl sm:text-2xl font-black text-gray-900">Quản lý Đơn Hàng &amp; Vé Đã Bán (<?= count($orders) ?>)</h1>
      <p class="text-xs text-gray-500 mt-0.5">Đơn mới đặt sẽ ở trạng thái <strong>Chờ xử lý</strong> — Admin duyệt sang <strong>Hoàn thành</strong> để cộng điểm &amp; ghi doanh thu.</p>
    </div>
  </div>

  <!-- Bộ lọc trạng thái & Tìm kiếm nhanh -->
  <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2" id="order-status-tabs">
      <button type="button" onclick="setOrderStatusFilter('all')" data-st="all"
              class="order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition-colors">
        Tất cả (<?= count($orders) ?>)
      </button>
      <button type="button" onclick="setOrderStatusFilter('pending')" data-st="pending"
              class="order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition-colors">
        Chờ xử lý (<?= $pendingCount ?>)
      </button>
      <button type="button" onclick="setOrderStatusFilter('completed')" data-st="completed"
              class="order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors">
        Hoàn thành (<?= $completedCount ?>)
      </button>
      <button type="button" onclick="setOrderStatusFilter('cancelled')" data-st="cancelled"
              class="order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition-colors">
        Đã hủy (<?= $cancelledCount ?>)
      </button>
    </div>

    <div class="relative w-full md:w-72">
      <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
      <input type="text" id="order-search" oninput="filterOrders()" placeholder="Tìm mã đơn, tên, SĐT..."
             class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-9 pr-3 py-2 text-xs text-gray-800 focus:outline-none focus:border-blue-600">
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-gray-50 text-gray-400 font-bold uppercase text-[10px]">
          <tr>
            <th class="py-3 px-4">Mã đơn</th>
            <th class="py-3 px-4">Khách hàng</th>
            <th class="py-3 px-4">Phim &amp; Rạp</th>
            <th class="py-3 px-4">Ghế ngồi</th>
            <th class="py-3 px-4">Tổng tiền</th>
            <th class="py-3 px-4">Thanh toán</th>
            <th class="py-3 px-4">Trạng thái</th>
            <th class="py-3 px-4 text-right">Thao tác</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php if (empty($orders)): ?>
            <tr><td colspan="8" class="py-8 text-center text-gray-400">Chưa có đơn hàng nào trong hệ thống.</td></tr>
          <?php else: ?>
            <?php foreach ($orders as $od): ?>
              <tr class="order-row hover:bg-gray-50/80 transition-colors"
                  data-status="<?= htmlspecialchars($od['status']) ?>"
                  data-search="<?= htmlspecialchars(strtolower($od['code'] . ' ' . $od['customer_name'] . ' ' . $od['customer_phone'] . ' ' . $od['movie_title'])) ?>">
                <td class="py-3.5 px-4 font-mono font-bold text-blue-600 whitespace-nowrap">
                  <a href="/cinema/ticket?code=<?= urlencode($od['code']) ?>" target="_blank" class="hover:underline flex items-center gap-1">
                    <span><?= htmlspecialchars($od['code']) ?></span>
                    <i data-lucide="external-link" class="w-3 h-3 text-gray-400"></i>
                  </a>
                </td>
                <td class="py-3.5 px-4">
                  <strong class="text-gray-900 block"><?= htmlspecialchars($od['customer_name']) ?></strong>
                  <span class="text-gray-400 text-[11px]"><?= htmlspecialchars($od['customer_phone']) ?></span>
                </td>
                <td class="py-3.5 px-4">
                  <span class="font-semibold text-gray-800 block"><?= htmlspecialchars($od['movie_title']) ?></span>
                  <span class="text-gray-400 text-[11px]"><?= htmlspecialchars($od['cinema_name']) ?></span>
                </td>
                <td class="py-3.5 px-4 font-bold text-amber-600">
                  <?= htmlspecialchars($od['seats_list'] ?: ($od['status'] === 'cancelled' ? 'Đã nhả ghế' : 'Chưa gán ghế')) ?>
                </td>
                <td class="py-3.5 px-4 font-bold text-gray-900 whitespace-nowrap"><?= number_format($od['total'], 0, ',', '.') ?>₫</td>
                <td class="py-3.5 px-4">
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $od['payment_method'] === 'momo' ? 'bg-pink-50 text-pink-700' : ($od['payment_method'] === 'vnpay' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700') ?>">
                    <?= htmlspecialchars($od['payment_method']) ?>
                  </span>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <?php if ($od['status'] === 'completed'): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Hoàn thành</span>
                  <?php elseif ($od['status'] === 'pending'): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-100">Chờ xử lý</span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100">Đã hủy</span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                  <?php if ($od['status'] === 'pending'): ?>
                    <div class="inline-flex items-center gap-1.5">
                      <form method="post" action="/admin/cinema/orders" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= (int)$od['id'] ?>">
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition-colors">
                          Duyệt
                        </button>
                      </form>
                      <form method="post" action="/admin/cinema/orders" class="inline" onsubmit="return confirm('Hủy đơn <?= htmlspecialchars(addslashes($od['code'])) ?>? Ghế sẽ được mở lại và điểm tạm giữ sẽ hoàn trả.')">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= (int)$od['id'] ?>">
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-semibold text-[11px] transition-colors">
                          Hủy đơn
                        </button>
                      </form>
                    </div>
                  <?php elseif ($od['status'] === 'completed'): ?>
                    <form method="post" action="/admin/cinema/orders" class="inline" onsubmit="return confirm('Hủy đơn đã hoàn thành <?= htmlspecialchars(addslashes($od['code'])) ?>? Ghế sẽ được mở lại và điểm thưởng sẽ được hoàn/thu hồi.')">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="id" value="<?= (int)$od['id'] ?>">
                      <input type="hidden" name="status" value="cancelled">
                      <button type="submit" class="px-2.5 py-1 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-semibold text-[11px] transition-colors">
                        Hủy &amp; hoàn điểm
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-[11px] text-gray-400 italic">Đã đóng</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  let orderStatusFilter = 'all';

  function setOrderStatusFilter(st) {
    orderStatusFilter = st;
    document.querySelectorAll('.order-tab-btn').forEach(btn => {
      const active = btn.dataset.st === st;
      btn.className = active
        ? 'order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition-colors'
        : 'order-tab-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors';
    });
    filterOrders();
  }

  function filterOrders() {
    const q = (document.getElementById('order-search')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.order-row').forEach(row => {
      const matchSt = orderStatusFilter === 'all' || row.dataset.status === orderStatusFilter;
      const matchQ  = !q || (row.dataset.search || '').includes(q);
      row.style.display = (matchSt && matchQ) ? '' : 'none';
    });
  }
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>
