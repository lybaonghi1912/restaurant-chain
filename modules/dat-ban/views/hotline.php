<?php
if(!defined('APP_ENTRY')){http_response_code(404);exit;}
?>
<div class="screen-content res-counter-page">
<a class="res-counter-back" href="<?= e(page_url('floor')) ?>">← Quay lại Quản lý đặt bàn</a>
<div class="res-page-actions"><div><h2 class="title title-md">Đặt trước qua hotline</h2><p class="muted">Chi nhánh: <?= e($hotlineBranchName) ?>. Dùng khi khách gọi để đặt bàn trước, không phải khi khách đã đến.</p></div></div>
<?php reservation_notice($reservationError,$reservationFlash,$reservationFields); ?>
<form method="post" action="<?= e(page_url('floor').'&view=hotline') ?>" class="res-counter-layout">
<?= csrf_input() ?><input type="hidden" name="request_key" value="<?= e($hotlineRequestKey) ?>">
<section class="card res-panel res-counter-fields">
<h3 class="title title-md">1. Lịch và thông tin khách</h3>
<label class="field"><span class="field-label">Ngày giờ đến *</span><input class="control" type="datetime-local" name="thoiGianDen" min="<?= e($arrivalMin) ?>" required value="<?= reservation_value($oldInput,'thoiGianDen') ?>"></label>
<label class="field"><span class="field-label">Số khách *</span><input class="control" type="number" name="soKhach" min="1" max="32767" required value="<?= reservation_value($oldInput,'soKhach','2') ?>"></label>
<label class="field"><span class="field-label">Tên khách *</span><input class="control" name="tenKhach" required maxlength="100" value="<?= reservation_value($oldInput,'tenKhach') ?>" autocomplete="name"></label>
<label class="field"><span class="field-label">Số điện thoại *</span><input class="control" type="tel" name="soDienThoai" required maxlength="30" value="<?= reservation_value($oldInput,'soDienThoai') ?>" autocomplete="tel"></label>
<label class="field"><span class="field-label">Email nhận xác nhận (không bắt buộc)</span><input class="control" type="email" name="email" maxlength="254" value="<?= reservation_value($oldInput,'email') ?>" autocomplete="email"></label>
<label class="field"><span class="field-label">Ghi chú</span><textarea class="control" name="ghiChu" maxlength="500"><?= reservation_value($oldInput,'ghiChu') ?></textarea></label>
<button class="btn btn-secondary" type="submit" name="action" value="hotline_check" formnovalidate>Kiểm tra bàn phù hợp</button>
</section>
<section class="card res-panel res-counter-fields">
<h3 class="title title-md">2. Chọn bàn và xác nhận</h3>
<?php if($hotlineTables===null): ?><p class="muted">Chọn giờ đến, số khách và bấm kiểm tra bàn.</p>
<?php elseif(!$hotlineTables): ?><p class="res-notice">Không còn bàn phù hợp. Đổi giờ rồi kiểm tra lại.</p>
<?php else: ?>
<label class="field"><span class="field-label">Bàn phù hợp *</span><select class="control" name="maBan" required><option value="">Chọn bàn</option><?php foreach($hotlineTables as $b): ?><option value="<?= e($b['maBan']) ?>" <?= ($oldInput['maBan']??'')===$b['maBan']?'selected':'' ?>><?= e($b['tenBan'].' · '.$b['sucChua'].' ghế · '.$b['khuVuc']) ?></option><?php endforeach; ?></select></label>
<div><label><input type="checkbox" name="confirm_separate_group" value="1" <?= ($oldInput['confirm_separate_group']??null)==='1'?'checked':'' ?>> Khách xác nhận cần thêm một bàn cho nhóm riêng</label><p class="field-hint">Chỉ chọn khi số điện thoại đã có đơn cùng giờ. Nếu khách chỉ đổi số người, sửa đơn cũ.</p></div>
<p class="field-hint">Chỉ giữ bàn sau khi xác nhận. Khách có email sẽ nhận thư xác nhận.</p>
<button class="btn btn-primary" type="submit" name="action" value="hotline_create">Xác nhận đặt bàn</button>
<?php endif; ?>
</section>
</form>
</div>
