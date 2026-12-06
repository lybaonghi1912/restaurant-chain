<?php
if(!defined('APP_ENTRY')){http_response_code(404);exit;}
?>
<div class="customer-experience" data-reservations-live>
<?php customer_header('tracking'); ?>
<div class="guest-container">
  <nav class="guest-breadcrumb" aria-label="Đường dẫn"><a href="<?= e(url('login.php')) ?>">Trang chủ</a><?= customer_icon('chevron') ?><span aria-current="page">Theo dõi đặt bàn</span></nav>
  <header class="guest-page-heading"><h1>Theo dõi đặt bàn</h1><p>Nhập số điện thoại và mã đặt bàn để xem trạng thái mới nhất.</p></header>
  <div class="guest-layout">
  <div class="guest-main-column">
    <div data-guest-error><?php reservation_notice($reservationError,$reservationFlash ?? null,[]); ?></div>
    <form class="guest-lookup-form" id="guest-lookup" method="post" action="<?= e(page_url('tracking')) ?>" data-guest-form>
      <?= csrf_input() ?><input type="hidden" name="action" value="track">
      <div class="guest-field"><label class="guest-field-label" for="lookup-phone">Số điện thoại<span>*</span></label><div class="guest-lookup-row"><input id="lookup-phone" type="tel" inputmode="tel" name="soDienThoai" required maxlength="30" autocomplete="tel" placeholder="Ví dụ 0912345678" value="<?= reservation_value($oldInput,'soDienThoai') ?>"<?= customer_invalid('soDienThoai',$reservationFields) ?>></div><?php customer_field_error('soDienThoai',$reservationFields); ?></div>
      <div class="guest-field"><label class="guest-field-label" for="lookup-code">Mã đặt bàn<span>*</span></label><div class="guest-lookup-row"><input id="lookup-code" name="maDatBan" required maxlength="30" autocomplete="off" spellcheck="false" placeholder="Nhập mã đã nhận khi đặt bàn" value="<?= reservation_value($oldInput,'maDatBan') ?>"<?= customer_invalid('maDatBan',$reservationFields) ?>><button class="guest-button guest-button-primary" type="submit" data-loading-label="Đang tra cứu…"><?= customer_icon('search') ?>Tra cứu</button></div><?php customer_field_error('maDatBan',$reservationFields); ?></div>
      <p class="guest-lookup-hint">Mã đặt bàn hiển thị ngay sau khi gửi yêu cầu. <strong>Quên mã?</strong> Liên hệ chi nhánh<?= ($supportLink=reservation_support_link())!==''?' qua hotline '.$supportLink:'' ?> để được hỗ trợ.</p><p class="guest-contact-policy"><?= customer_icon('phone') ?><span><strong>Không cần email để tra cứu.</strong> Nếu có nhập email khi đặt, bạn có thể nhận thư khi đơn được xác nhận hoặc hủy.</span></p>
    </form>
    <?php if($trackingRows): ?>
    <div class="guest-results-heading"><div><h2><?= count($trackingRows) ?> yêu cầu đặt bàn</h2><p class="guest-results-meta">Cập nhật lúc <?= date('H:i') ?> · Tra cứu lại để làm mới trạng thái</p></div><button class="guest-refresh" form="guest-lookup" type="submit">Cập nhật</button></div>
    <div class="guest-result-list">
    <?php foreach($trackingRows as $r): [$statusClass,$statusLabel,$statusDescription]=customer_tracking_status($r); ?>
      <article class="guest-result">
        <header class="guest-result-header"><h3><?= e($r['tenChiNhanh']) ?></h3><span class="guest-status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></header>
        <p class="guest-result-code"><span>MÃ ĐẶT BÀN</span><?= e($r['maDatBan']) ?></p>
        <dl><div><dt>Ngày giờ đến</dt><dd><time datetime="<?= e(str_replace(' ','T',$r['thoiGianDen']).'+07:00') ?>"><?= e(reservation_time($r['thoiGianDen'])) ?></time></dd></div><div><dt>Số khách</dt><dd><?= (int)$r['soKhach'] ?> khách</dd></div><div><dt>Bàn</dt><dd><?= e($r['tenBan']?:'Chưa gán bàn') ?></dd></div></dl>
        <p class="guest-result-message"><?= e($statusDescription) ?></p>
        <?php $publicReason=$r['lyDoHuyCongKhai'] ?? $r['publicCancelReason'] ?? ''; ?>
        <?php if($r['trangThai']==='DA_HUY' && is_string($publicReason) && $publicReason!==''): ?><p class="guest-result-message"><?= e($publicReason) ?></p><?php endif; ?>
        <?php if($r['trangThai']==='DA_XAC_NHAN'&&!$r['thoiGianKhachDen']): ?><p class="guest-result-hold"><?= customer_icon('clock') ?><span>Giữ chỗ đến <strong><?= e(reservation_time($r['hanGiuCho'])) ?></strong>.</span></p><?php elseif($r['thoiGianKhachDen']&&in_array($r['trangThai'],['DA_XAC_NHAN','DANG_PHUC_VU'],true)): ?><p class="guest-result-hold"><?= customer_icon('check') ?><span>Đã ghi nhận khách đến lúc <?= e(reservation_time($r['thoiGianKhachDen'])) ?>.</span></p><?php endif; ?>
        <?php if($r['trangThai']==='CHO_XAC_NHAN' && empty($r['maBan']) && empty($r['tenBan'])): ?>
          <form method="post" action="<?= e(page_url('tracking')) ?>" data-guest-form>
            <?= csrf_input() ?><input type="hidden" name="action" value="guest_resize"><input type="hidden" name="maDatBan" value="<?= e($r['maDatBan']) ?>"><input type="hidden" name="soDienThoai" value="<?= reservation_value($oldInput,'soDienThoai') ?>">
            <label class="guest-field"><span class="guest-field-label">Đổi số khách</span><input type="number" name="soKhach" min="1" max="32767" step="1" required value="<?= e((string)($oldInput['soKhach'] ?? $r['soKhach'])) ?>"<?= customer_invalid('soKhach',$reservationFields) ?>><?php customer_field_error('soKhach',$reservationFields); ?></label>
            <p class="field-hint">Cập nhật đơn này, không cần đặt bàn mới.</p><button class="guest-button guest-button-primary" type="submit" data-loading-label="Đang cập nhật…">Lưu số khách</button>
          </form>
          <details class="guest-notes"><summary>Hủy yêu cầu đặt bàn</summary>
            <form method="post" action="<?= e(page_url('tracking')) ?>" data-guest-form>
              <?= csrf_input() ?><input type="hidden" name="action" value="guest_cancel"><input type="hidden" name="maDatBan" value="<?= e($r['maDatBan']) ?>"><input type="hidden" name="soDienThoai" value="<?= reservation_value($oldInput,'soDienThoai') ?>">
              <p class="field-hint">Sau khi hủy, yêu cầu này không còn hiệu lực.</p>
              <label><input type="checkbox" name="confirm_cancel" value="1" required> Tôi muốn hủy yêu cầu này.</label>
              <button class="guest-button guest-button-secondary" type="submit" data-loading-label="Đang hủy…">Xác nhận hủy</button>
            </form>
          </details>
        <?php elseif($r['trangThai']==='DA_XAC_NHAN'): ?>
          <?php $branchPhone=reservation_support_phone() ?: preg_replace('/[^0-9+]/','',(string)($r['soDienThoaiChiNhanh'] ?? $r['hotline'] ?? '')); ?>
          <p class="guest-result-message">Đơn đã được gán bàn. Để đổi số khách hoặc hủy, vui lòng liên hệ chi nhánh <?= e($r['tenChiNhanh']) ?><?= $branchPhone!==''?': ':'.' ?><?php if($branchPhone!==''): ?><a href="tel:<?= e($branchPhone) ?>"><?= e($branchPhone) ?></a>.<?php endif; ?> Không gửi yêu cầu mới cho cùng khung giờ.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
    <?php elseif($trackingSearched): ?>
    <section class="guest-empty"><div class="guest-empty-icon"><?= customer_icon('search') ?></div><h2>Chưa tìm thấy đặt bàn</h2><p>Không tìm thấy đơn đặt bàn với thông tin đã nhập.<br>Kiểm tra số điện thoại và mã đặt bàn rồi thử lại.</p><a class="guest-text-link" href="<?= e(page_url('booking')) ?>">Tạo yêu cầu đặt bàn mới</a></section>
    <?php elseif(!$reservationError): ?>
    <section class="guest-empty"><div class="guest-empty-icon"><?= customer_icon('calendar') ?></div><h2>Thông tin đặt bàn sẽ hiển thị tại đây</h2><p>Bạn có thể xem chi nhánh, ngày giờ đến, bàn được xác nhận và trạng thái của từng yêu cầu.</p></section>
    <?php endif; ?>
  </div>
  <aside class="guest-aside" aria-label="Hướng dẫn trạng thái đặt bàn"><img class="guest-aside-image" src="<?= e(url('assets/images/welcome-dining.jpg')) ?>" alt="Không gian bàn ăn tại nhà hàng" width="2000" height="1368"><div class="guest-aside-content"><h2>Trạng thái đặt bàn</h2><p>Chỉ trạng thái <strong>Đã xác nhận</strong> mới có nghĩa là bàn đã được giữ theo giờ hẹn.</p><ul class="guest-status-guide"><li><strong>Chờ xác nhận</strong><span>Nhà hàng đã nhận yêu cầu, chưa giữ bàn.</span></li><li><strong>Đã xác nhận</strong><span>Bàn đã được giữ theo giờ hẹn.</span></li><li><strong>Đang phục vụ</strong><span>Khách đã được tiếp nhận vào bàn.</span></li><li><strong>Đã hoàn tất / Đã hủy</strong><span>Yêu cầu đã kết thúc hoặc không còn hiệu lực.</span></li></ul><div class="guest-aside-note"><p>Bàn đã xác nhận được giữ tối đa 15 phút sau giờ đặt và không quá 22:00.</p></div></div><a class="guest-aside-link" href="<?= e(page_url('booking')) ?>">Đặt bàn mới <?= customer_icon('arrow') ?></a></aside>
  </div>
</div>
<?php customer_footer(); ?>
</div>
