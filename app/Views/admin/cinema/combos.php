<?php
/**
 * app/Views/admin/cinema/combos.php - Quản lý Combo Bắp Nước MovieGo Admin
 */
$pageTitle = 'Quản Lý Combo Bắp Nước - MovieGo Admin';
$activeMenu = 'combos';
include __DIR__ . '/layouts/sidebar.php';

$combos = $combos ?? [];
$msg    = $msg ?? '';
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
      <h1 class="text-xl sm:text-2xl font-black text-gray-900">Quản lý Combo Bắp Nước (<?= count($combos) ?>)</h1>
      <p class="text-xs text-gray-500 mt-0.5">Thêm, chỉnh giá hoặc bật/tắt các combo bắp nước hiển thị khi khách chọn ghế.</p>
    </div>
    <button type="button" onclick="openComboModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md transition-colors">
      <i data-lucide="plus" class="w-4 h-4"></i> Thêm combo mới
    </button>
  </div>

  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-gray-50 text-gray-400 font-bold uppercase text-[10px]">
          <tr>
            <th class="py-3 px-4">Icon</th>
            <th class="py-3 px-4">Tên Combo</th>
            <th class="py-3 px-4">Mô tả thành phần</th>
            <th class="py-3 px-4">Đơn giá</th>
            <th class="py-3 px-4">Trạng thái</th>
            <th class="py-3 px-4 text-right">Thao tác</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php if (empty($combos)): ?>
            <tr><td colspan="6" class="py-8 text-center text-gray-400">Chưa có combo bắp nước nào trong hệ thống.</td></tr>
          <?php else: ?>
            <?php foreach ($combos as $cb): ?>
              <tr class="hover:bg-gray-50/80 transition-colors">
                <td class="py-3.5 px-4 text-xl"><?= htmlspecialchars($cb['icon'] ?: '🍿') ?></td>
                <td class="py-3.5 px-4 font-bold text-gray-900"><?= htmlspecialchars($cb['name']) ?></td>
                <td class="py-3.5 px-4 text-gray-600"><?= htmlspecialchars($cb['description'] ?: 'Bắp nước rạp MovieGo') ?></td>
                <td class="py-3.5 px-4 font-bold text-blue-600"><?= number_format((int)$cb['price'], 0, ',', '.') ?>₫</td>
                <td class="py-3.5 px-4">
                  <?php if ($cb['is_active']): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Đang bán</span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500">Tạm ẩn</span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            onclick='openEditComboModal(<?= json_encode($cb, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition-colors" title="Chỉnh sửa combo">
                      <i data-lucide="edit-2" class="w-4 h-4"></i>
                    </button>

                    <form method="post" action="/admin/cinema/combos" class="inline">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="id" value="<?= (int)$cb['id'] ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition-colors" title="<?= $cb['is_active'] ? 'Tạm ẩn' : 'Mở bán' ?>">
                        <i data-lucide="power" class="w-4 h-4"></i>
                      </button>
                    </form>

                    <form method="post" action="/admin/cinema/combos" class="inline" onsubmit="return confirm('Xóa combo <?= htmlspecialchars(addslashes($cb['name'])) ?>?')">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$cb['id'] ?>">
                      <button type="submit" class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition-colors" title="Xóa combo">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Thêm / Sửa Combo -->
<div id="combo-modal" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
      <h3 class="text-base font-bold text-gray-900" id="combo-modal-title">Thêm combo mới</h3>
      <button type="button" onclick="closeComboModal()" class="p-1 rounded-lg text-gray-400 hover:text-gray-600">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <form method="post" action="/admin/cinema/combos" class="space-y-3.5 text-xs">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" id="combo-form-action" value="add">
      <input type="hidden" name="id" id="combo-form-id" value="">

      <div class="grid grid-cols-4 gap-3">
        <div class="col-span-3">
          <label class="block font-semibold text-gray-700 mb-1">Tên combo <span class="text-red-500">*</span></label>
          <input type="text" name="name" id="combo-name" required placeholder="VD: Combo Couple" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs focus:outline-none focus:border-blue-600">
        </div>
        <div>
          <label class="block font-semibold text-gray-700 mb-1">Icon</label>
          <input type="text" name="icon" id="combo-icon" value="🍿" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs text-center focus:outline-none focus:border-blue-600">
        </div>
      </div>

      <div>
        <label class="block font-semibold text-gray-700 mb-1">Giá bán (VNĐ) <span class="text-red-500">*</span></label>
        <input type="number" name="price" id="combo-price" required min="1000" step="1000" value="79000" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs focus:outline-none focus:border-blue-600">
      </div>

      <div>
        <label class="block font-semibold text-gray-700 mb-1">Mô tả chi tiết</label>
        <input type="text" name="description" id="combo-desc" placeholder="1 Bắp lớn + 2 Nước ngọt..." class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs focus:outline-none focus:border-blue-600">
      </div>

      <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
        <button type="button" onclick="closeComboModal()" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs">Hủy</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md">Lưu Combo</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openComboModal() {
    document.getElementById('combo-modal-title').innerText = 'Thêm combo bắp nước mới';
    document.getElementById('combo-form-action').value = 'add';
    document.getElementById('combo-form-id').value = '';
    document.getElementById('combo-name').value = '';
    document.getElementById('combo-icon').value = '🍿';
    document.getElementById('combo-price').value = '79000';
    document.getElementById('combo-desc').value = '';
    document.getElementById('combo-modal').classList.remove('hidden');
  }

  function openEditComboModal(cb) {
    document.getElementById('combo-modal-title').innerText = 'Sửa combo: ' + (cb.name || '');
    document.getElementById('combo-form-action').value = 'edit';
    document.getElementById('combo-form-id').value = cb.id;
    document.getElementById('combo-name').value = cb.name || '';
    document.getElementById('combo-icon').value = cb.icon || '🍿';
    document.getElementById('combo-price').value = cb.price || 79000;
    document.getElementById('combo-desc').value = cb.description || '';
    document.getElementById('combo-modal').classList.remove('hidden');
  }

  function closeComboModal() {
    document.getElementById('combo-modal').classList.add('hidden');
  }
</script>

<?php include __DIR__ . '/layouts/footer.php'; ?>
