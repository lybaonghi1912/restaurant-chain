<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
if (current_user()) { redirect_to('index.php'); }
$next=is_string($_GET['next'] ?? null) ? $_GET['next'] : '';
$pages=require APP_ROOT.'/config/pages.php';
if (!isset($pages[$next]) || in_array($next,['booking','tracking'],true)) { $next=''; }
$error=''; $username='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $username=trim(post_text('username'));$password=post_text('password');
    if (preg_match('/^[A-Za-z0-9._-]{3,50}$/D',$username) && strlen($password)<=256 && attempt_login($username,$password)) {
        redirect_to('index.php'.($next!==''?'?page='.rawurlencode($next):''));
    }
    http_response_code(401);
    $error='Không thể đăng nhập. Kiểm tra thông tin, trạng thái tài khoản hoặc thử lại sau nếu đã nhập sai nhiều lần.';
}
require_once __DIR__.'/layouts/customer-shell.php';
$entryBranches = $entryDishes = [];
try {
    $entryBranches = db()->query("SELECT maChiNhanh, tenChiNhanh, diaChi FROM ChiNhanh
        WHERE maChuoi='FBN' AND trangThai='HOAT_DONG' ORDER BY maChiNhanh")->fetchAll();
    $entryDishes = db()->query("SELECT m.maMon, m.tenMon, m.hinhAnh, n.tenNhom, n.maNhom
        FROM MonAn m JOIN NhomMon n ON n.maNhom=m.maNhom
        WHERE n.maChuoi='FBN' AND n.trangThai='HOAT_DONG' AND m.trangThai='HOAT_DONG'
          AND m.hinhAnh IS NOT NULL AND m.hinhAnh <> ''
          AND EXISTS (SELECT 1 FROM ThucDonChiNhanh td JOIN ChiNhanh c ON c.maChiNhanh=td.maChiNhanh
              WHERE td.maMon=m.maMon AND td.trangThai='DANG_BAN' AND c.maChuoi='FBN' AND c.trangThai='HOAT_DONG')
        ORDER BY CASE n.maNhom WHEN 'MON_CHINH' THEN 0 WHEN 'DO_UONG' THEN 1 WHEN 'TRANG_MIEN' THEN 2 ELSE 3 END,
            CASE m.maMon WHEN 'DU001' THEN 0 WHEN 'TM001' THEN 0 ELSE 1 END, m.tenMon")->fetchAll();
    // Use the licensed bundled images only if the current dish still matches the photo.
    $featuredPhotos = [
        'DU001' => ['Cà phê sữa đá','du001.webp'],
        'TM003' => ['Chè khúc bạch','tm003.webp'],
        'TM001' => ['Bánh flan trứng','tm001.webp'],
    ];
    $byId = array_column($entryDishes,null,'maMon');
    $featured = [];
    foreach ($featuredPhotos as $id => [$name,$photo]) {
        if (($byId[$id]['tenMon'] ?? null) === $name) {
            $featured[] = array_replace($byId[$id],['hinhAnh'=>'assets/images/menu/photos/'.$photo]);
        }
    }
    $entryDishes = $featured;
} catch (PDOException $catalogError) {
    error_log('FBN: home catalog is temporarily unavailable.');
}
$staffIntent = $error !== '' || $next !== '' || isset($_GET['logged_out']);
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>F&amp;B Nodes | Nhà hàng &amp; Đặt bàn</title>
<link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css').'?v='.filemtime(__DIR__.'/assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/customer.css').'?v='.filemtime(__DIR__.'/assets/css/customer.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/welcome.css').'?v='.filemtime(__DIR__.'/assets/css/welcome.css')) ?>">
<script src="<?= e(url('assets/js/customer.js').'?v='.filemtime(__DIR__.'/assets/js/customer.js')) ?>" defer></script>
</head>
<body class="entry-page">
<div class="customer-experience">
<?php customer_header('home'); ?>
<main id="guest-main" class="entry-main entry-restaurant<?= $staffIntent ? ' is-staff-intent' : '' ?>">
  <section class="dining-hero" aria-labelledby="entry-heading">
    <div class="dining-hero-copy">
      <p class="dining-kicker">F&amp;B Nodes · Nhà hàng</p>
      <h1 id="entry-heading">Món Việt,<br> một bàn sum vầy.</h1>
      <p>Một bữa trưa cùng bạn bè, một tối quây quần với gia đình. Chọn món bạn thích và tìm chi nhánh tiện ghé.</p>
      <div class="dining-actions">
        <a class="guest-button guest-button-primary" href="<?= e(page_url('booking')) ?>">Đặt bàn <?= customer_icon('arrow') ?></a>
        <a class="guest-button guest-button-secondary" href="<?= e(page_url('thuc-don')) ?>">Xem thực đơn</a>
      </div>
      <p class="dining-hours"><?= customer_icon('clock') ?> Hằng ngày, 08:00 – trước 22:00</p>
    </div>
    <figure class="dining-hero-photo">
      <img src="<?= e(url('assets/images/welcome-dining.jpg')) ?>" alt="Bàn ăn với đèn ấm, ly thủy tinh và hoa tươi" width="2000" height="1368" fetchpriority="high">
      <figcaption>Ảnh minh họa không gian nhà hàng</figcaption>
    </figure>
  </section>

  <?php if ($entryDishes): ?>
  <section class="dining-section" aria-labelledby="dining-menu-title">
    <div class="dining-heading">
      <div><p class="dining-kicker">Thực đơn F&amp;B Nodes</p><h2 id="dining-menu-title">Sau bữa ăn</h2></div>
      <a class="dining-text-link" href="<?= e(page_url('thuc-don')) ?>">Xem thực đơn <?= customer_icon('arrow') ?></a>
    </div>
    <div class="dining-featured">
      <?php foreach ($entryDishes as $dish): $src=dish_image_src($dish['hinhAnh']); ?>
      <article class="dining-dish">
        <?php if ($src !== null): ?><div class="dining-dish-photo"><img src="<?= e($src) ?>" alt="<?= e($dish['tenMon']) ?>" decoding="async" referrerpolicy="no-referrer"></div><?php endif; ?>
        <p><?= e($dish['tenNhom']) ?></p><h3><?= e($dish['tenMon']) ?></h3>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($entryBranches): ?>
  <section class="dining-section dining-branches" id="chi-nhanh" aria-labelledby="dining-branches-title">
    <div class="dining-heading">
      <div><p class="dining-kicker">Ghé nhà hàng</p><h2 id="dining-branches-title">Chọn chi nhánh</h2></div>
      <p>Đón khách hằng ngày từ 08:00 đến trước 22:00.</p>
    </div>
    <ul>
      <?php foreach ($entryBranches as $branch):
        $branchUrl=url('index.php?'.http_build_query(['page'=>'booking','chi_nhanh'=>$branch['maChiNhanh']]));
      ?>
      <li>
        <div><h3><?= e($branch['tenChiNhanh']) ?></h3><?php if (trim((string)$branch['diaChi']) !== ''): ?><p><?= e($branch['diaChi']) ?></p><?php endif; ?></div>
        <a class="dining-text-link" href="<?= e($branchUrl) ?>" aria-label="Đặt bàn tại <?= e($branch['tenChiNhanh']) ?>">Đặt bàn <?= customer_icon('arrow') ?></a>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <div class="dining-staff">
    <details id="staff-login" class="entry-staff" <?= ($error!==''||$next!==''||isset($_GET['logged_out']))?'open':'' ?>>
      <summary><span>Đăng nhập nhân viên</span><span class="entry-disclosure" aria-hidden="true">+</span></summary>
      <div class="entry-staff-body">
        <p class="entry-staff-intro">Dành cho chủ chuỗi, quản lý và nhân sự nhà hàng.</p>
        <?php if(isset($_GET['logged_out'])): ?><p class="guest-notice" role="status">Bạn đã đăng xuất thành công.</p><?php endif; ?>
        <?php if($error): ?><p class="guest-notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="entry-staff-form" data-guest-form action="<?= e(url('login.php').($next!==''?'?next='.rawurlencode($next):'')) ?>">
          <?= csrf_input() ?>
          <label class="guest-field"><span>Tên đăng nhập</span><input name="username" value="<?= e($username) ?>" autocomplete="username" maxlength="50" placeholder="Nhập tên đăng nhập" required></label>
          <label class="guest-field"><span>Mật khẩu</span><input name="password" type="password" autocomplete="current-password" maxlength="256" placeholder="Nhập mật khẩu" required></label>
          <button class="guest-button guest-button-dark" type="submit" data-loading-label="Đang đăng nhập…">Đăng nhập</button>
        </form>
        <p class="entry-staff-help">Cần hỗ trợ tài khoản? Liên hệ quản lý chi nhánh.</p>
      </div>
    </details>
  </div>
</main>
<?php customer_footer(); ?>
</div>
</body>
</html>
