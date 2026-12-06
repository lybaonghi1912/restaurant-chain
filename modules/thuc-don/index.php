<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

/**
 * Trang thực đơn công khai: khách xem món ăn, đồ uống và tráng miệng đang bán
 * tại các chi nhánh hoạt động. Không cần đăng nhập (khai báo 'public' trong config/pages.php).
 * Dữ liệu lấy từ MonAn + NhomMon + ThucDonChiNhanh; nhóm Đồ uống/Tráng miệng do
 * migration 007 bổ sung nên trang tự hiển thị khi migration đã chạy.
 */

require_once APP_ROOT . '/layouts/customer-shell.php';

$pdo = db();
$maChuoi = 'FBN';

// Thứ tự nhóm trên trang thực đơn; nhóm khác nếu có sẽ xếp sau theo tên.
$groupRank = ['KHAI_VI' => 1, 'MON_CHINH' => 2, 'TRANG_MIEN' => 3, 'DO_UONG' => 4];

$selectedGroup = is_string($_GET['nhom'] ?? null) ? trim($_GET['nhom']) : '';
$keyword = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$keyword = mb_substr(preg_replace('/\s+/u', ' ', $keyword) ?? '', 0, 60);

// Nhóm món có ít nhất một món đang bán tại chi nhánh.
$groupStmt = $pdo->prepare(
    "SELECT n.maNhom, n.tenNhom, COUNT(DISTINCT m.maMon) AS soMon
     FROM NhomMon n
     JOIN MonAn m ON m.maNhom = n.maNhom
     JOIN ThucDonChiNhanh td ON td.maMon = m.maMon AND td.trangThai = 'DANG_BAN'
     JOIN ChiNhanh c ON c.maChiNhanh = td.maChiNhanh AND c.trangThai = 'HOAT_DONG'
     WHERE n.maChuoi = ? AND n.trangThai = 'HOAT_DONG' AND m.trangThai = 'HOAT_DONG'
     GROUP BY n.maNhom, n.tenNhom"
);
$groupStmt->execute([$maChuoi]);
$groups = $groupStmt->fetchAll();

usort($groups, static function (array $a, array $b) use ($groupRank): int {
    return [$groupRank[$a['maNhom']] ?? 99, $a['tenNhom']] <=> [$groupRank[$b['maNhom']] ?? 99, $b['tenNhom']];
});

$groupNames = array_column($groups, 'tenNhom', 'maNhom');
$groupCounts = array_map('intval', array_column($groups, 'soMon', 'maNhom'));

if ($selectedGroup !== '' && !isset($groupNames[$selectedGroup])) {
    $selectedGroup = '';
}

$branchStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM ChiNhanh WHERE maChuoi = ? AND trangThai = 'HOAT_DONG'"
);
$branchStmt->execute([$maChuoi]);
$branchCount = (int)$branchStmt->fetchColumn();

$sql = "SELECT m.maMon, m.tenMon, m.moTa, m.hinhAnh,
               n.maNhom, n.tenNhom,
               MIN(COALESCE(td.giaBan, m.donGia)) AS giaThapNhat,
               COUNT(DISTINCT td.maChiNhanh) AS soChiNhanh
        FROM MonAn m
        JOIN NhomMon n ON n.maNhom = m.maNhom
        JOIN ThucDonChiNhanh td ON td.maMon = m.maMon AND td.trangThai = 'DANG_BAN'
        JOIN ChiNhanh c ON c.maChiNhanh = td.maChiNhanh AND c.trangThai = 'HOAT_DONG'
        WHERE n.maChuoi = ? AND n.trangThai = 'HOAT_DONG' AND m.trangThai = 'HOAT_DONG'";

$params = [$maChuoi];

if ($selectedGroup !== '') {
    $sql .= ' AND n.maNhom = ?';
    $params[] = $selectedGroup;
}

if ($keyword !== '') {
    $sql .= ' AND (m.tenMon LIKE ? OR m.moTa LIKE ?)';
    $like = '%' . addcslashes($keyword, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql .= " GROUP BY m.maMon, m.tenMon, m.moTa, m.hinhAnh, n.maNhom, n.tenNhom
          ORDER BY CASE n.maNhom WHEN 'KHAI_VI' THEN 1 WHEN 'MON_CHINH' THEN 2
                   WHEN 'TRANG_MIEN' THEN 3 WHEN 'DO_UONG' THEN 4 ELSE 99 END, m.tenMon";

$dishStmt = $pdo->prepare($sql);
$dishStmt->execute($params);
$dishes = $dishStmt->fetchAll();

$groupUrl = static function (string $maNhom, string $tuKhoa) : string {
    $query = ['page' => 'thuc-don'];
    if ($maNhom !== '') { $query['nhom'] = $maNhom; }
    if ($tuKhoa !== '') { $query['q'] = $tuKhoa; }

    return url('index.php?' . http_build_query($query));
};

$drinksCount = $groupCounts['DO_UONG'] ?? 0;
$dessertCount = $groupCounts['TRANG_MIEN'] ?? 0;
$totalDishes = array_sum($groupCounts);
?>
<div class="customer-experience" data-menu-page>
<?php customer_header('thuc-don'); ?>
<div class="guest-container">
  <nav class="guest-breadcrumb" aria-label="Đường dẫn">
    <a href="<?= e(url('login.php')) ?>">Trang chủ</a><?= customer_icon('chevron') ?><span aria-current="page">Thực đơn</span>
  </nav>

  <header class="guest-page-heading">
    <h1>Thực đơn</h1>
    <p>Món ăn, đồ uống và tráng miệng đang phục vụ tại F&amp;B Nodes. Giá hiển thị là giá thấp nhất trong các chi nhánh đang hoạt động; giá tại bàn có thể thay đổi theo chi nhánh.</p>
  </header>

  <section class="menu-spotlight" aria-label="Nhóm đồ uống và tráng miệng">
    <a class="menu-spotlight-card is-drink" href="<?= e($groupUrl('DO_UONG', '')) ?>">
      <span class="menu-spotlight-eyebrow">Bộ sưu tập</span>
      <strong>Đồ uống</strong>
      <span><?= $drinksCount > 0 ? $drinksCount . ' món · Cà phê, trà, nước ép, sinh tố' : 'Đang cập nhật thực đơn' ?></span>
      <span class="menu-spotlight-link">Xem đồ uống <?= customer_icon('arrow') ?></span>
    </a>
    <a class="menu-spotlight-card is-dessert" href="<?= e($groupUrl('TRANG_MIEN', '')) ?>">
      <span class="menu-spotlight-eyebrow">Bộ sưu tập</span>
      <strong>Tráng miệng</strong>
      <span><?= $dessertCount > 0 ? $dessertCount . ' món · Bánh, chè, kem và món ngọt' : 'Đang cập nhật thực đơn' ?></span>
      <span class="menu-spotlight-link">Xem tráng miệng <?= customer_icon('arrow') ?></span>
    </a>
  </section>

  <div class="menu-toolbar">
    <form class="menu-search" method="get" action="<?= e(url('index.php')) ?>" role="search">
      <input type="hidden" name="page" value="thuc-don">
      <?php if ($selectedGroup !== ''): ?>
        <input type="hidden" name="nhom" value="<?= e($selectedGroup) ?>">
      <?php endif; ?>
      <label class="guest-field">
        <span class="guest-field-label">Tìm món theo tên hoặc mô tả</span>
        <input type="search" name="q" maxlength="60" value="<?= e($keyword) ?>" placeholder="Ví dụ: trà đào, bánh flan…">
      </label>
      <button class="guest-button guest-button-dark" type="submit">Tìm món</button>
    </form>

    <nav class="menu-tabs" aria-label="Lọc theo nhóm món">
      <a class="menu-tab<?= $selectedGroup === '' ? ' is-active' : '' ?>" href="<?= e($groupUrl('', $keyword)) ?>">
        Tất cả <span><?= $totalDishes ?></span>
      </a>
      <?php foreach ($groups as $group): ?>
        <a class="menu-tab<?= $selectedGroup === $group['maNhom'] ? ' is-active' : '' ?>" href="<?= e($groupUrl($group['maNhom'], $keyword)) ?>">
          <?= e($group['tenNhom']) ?> <span><?= (int)$group['soMon'] ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <?php if (!$dishes): ?>
    <section class="guest-empty menu-empty">
      <div class="guest-empty-icon"><?= customer_icon('search') ?></div>
      <h2>Chưa có món phù hợp</h2>
      <p>Thử từ khóa khác hoặc chọn nhóm món khác. Thực đơn được cập nhật khi quản lý chi nhánh mở bán món.</p>
      <a class="guest-text-link" href="<?= e($groupUrl('', '')) ?>">Xem toàn bộ thực đơn</a>
    </section>
  <?php else: ?>
    <section class="menu-results" aria-label="Danh sách món">
      <p class="menu-results-count"><?= count($dishes) ?> món<?= $selectedGroup !== '' ? ' trong nhóm ' . e($groupNames[$selectedGroup]) : '' ?><?= $keyword !== '' ? ' khớp “' . e($keyword) . '”' : '' ?></p>
      <div class="menu-guest-grid">
        <?php foreach ($dishes as $dish): ?>
          <?php $image = dish_image_src($dish['hinhAnh'] ?? null); ?>
          <article class="menu-guest-card">
            <div class="menu-guest-thumb">
              <span aria-hidden="true"><?= e(dish_initials($dish['tenMon'])) ?></span>
              <?php if ($image !== null): ?>
                <img src="<?= e($image) ?>" alt="<?= e($dish['tenMon']) ?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
              <?php endif; ?>
            </div>
            <div class="menu-guest-body">
              <span class="menu-guest-group"><?= e($dish['tenNhom']) ?></span>
              <h2><?= e($dish['tenMon']) ?></h2>
              <?php if (trim((string)($dish['moTa'] ?? '')) !== ''): ?>
                <p><?= e($dish['moTa']) ?></p>
              <?php endif; ?>
              <div class="menu-guest-foot">
                <b><?= number_format((float)$dish['giaThapNhat'], 0, ',', '.') ?>đ</b>
                <span><?= (int)$dish['soChiNhanh'] ?>/<?= $branchCount ?> chi nhánh</span>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="menu-cta">
    <div>
      <span class="eyebrow">Sẵn sàng dùng bữa?</span>
      <h2>Đặt bàn trước để nhà hàng chuẩn bị món và đồ uống theo yêu cầu.</h2>
    </div>
    <div class="menu-cta-actions">
      <a class="guest-button guest-button-primary" href="<?= e(page_url('booking')) ?>">Đặt bàn trực tuyến <?= customer_icon('arrow') ?></a>
      <a class="guest-text-link" href="<?= e(page_url('tracking')) ?>">Đã đặt bàn? Theo dõi trạng thái</a>
    </div>
  </section>
  <p><a class="guest-text-link" href="<?= e(url('assets/images/menu/photos/credits.html')) ?>">Nguồn ảnh minh họa</a></p>
</div>
<?php customer_footer(); ?>
</div>
