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
$branchStmt = $pdo->prepare("SELECT maChiNhanh, tenChiNhanh FROM ChiNhanh
    WHERE maChuoi = ? AND trangThai = 'HOAT_DONG' ORDER BY maChiNhanh");
$branchStmt->execute([$maChuoi]);
$branchNames = array_column($branchStmt->fetchAll(), 'tenChiNhanh', 'maChiNhanh');
$selectedBranch = is_string($_GET['chi_nhanh'] ?? null) ? trim($_GET['chi_nhanh']) : '';
if (!isset($branchNames[$selectedBranch])) {
    $selectedBranch = '';
}
$branchCondition = $selectedBranch !== '' ? ' AND td.maChiNhanh = ?' : '';
$branchParams = $selectedBranch !== '' ? [$maChuoi, $selectedBranch] : [$maChuoi];
$bookingUrl = $selectedBranch === '' ? page_url('booking') :
    url('index.php?' . http_build_query(['page' => 'booking', 'chi_nhanh' => $selectedBranch]));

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
     $branchCondition GROUP BY n.maNhom, n.tenNhom"
);
$groupStmt->execute($branchParams);
$groups = $groupStmt->fetchAll();

usort($groups, static function (array $a, array $b) use ($groupRank): int {
    return [$groupRank[$a['maNhom']] ?? 99, $a['tenNhom']] <=> [$groupRank[$b['maNhom']] ?? 99, $b['tenNhom']];
});

$groupNames = array_column($groups, 'tenNhom', 'maNhom');

if ($selectedGroup !== '' && !isset($groupNames[$selectedGroup])) {
    $selectedGroup = '';
}

$sql = "SELECT m.maMon, m.tenMon, m.moTa, m.hinhAnh,
               n.maNhom, n.tenNhom,
               MIN(COALESCE(td.giaBan, m.donGia)) AS giaThapNhat,
               MAX(COALESCE(td.giaBan, m.donGia)) AS giaCaoNhat,
               COUNT(DISTINCT td.maChiNhanh) AS soChiNhanh
        FROM MonAn m
        JOIN NhomMon n ON n.maNhom = m.maNhom
        JOIN ThucDonChiNhanh td ON td.maMon = m.maMon AND td.trangThai = 'DANG_BAN'
        JOIN ChiNhanh c ON c.maChiNhanh = td.maChiNhanh AND c.trangThai = 'HOAT_DONG'
        WHERE n.maChuoi = ? AND n.trangThai = 'HOAT_DONG' AND m.trangThai = 'HOAT_DONG'";

$sql .= $branchCondition;
$params = $branchParams;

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

$groupUrl = static function (string $maNhom, string $tuKhoa) use ($selectedBranch): string {
    $query = ['page' => 'thuc-don'];
    if ($selectedBranch !== '') { $query['chi_nhanh'] = $selectedBranch; }
    if ($maNhom !== '') { $query['nhom'] = $maNhom; }
    if ($tuKhoa !== '') { $query['q'] = $tuKhoa; }

    return url('index.php?' . http_build_query($query));
};

$dishesByGroup = [];
foreach ($dishes as $dish) {
    $dishesByGroup[$dish['maNhom']][] = $dish;
}
?>
<div class="customer-experience" data-menu-page>
<?php customer_header('thuc-don'); ?>
<div class="guest-container dining-menu-shell">
  <nav class="guest-breadcrumb" aria-label="Đường dẫn">
    <a href="<?= e(url('login.php')) ?>">Trang chủ</a><?= customer_icon('chevron') ?><span aria-current="page">Thực đơn</span>
  </nav>
  <header class="dining-menu-banner">
    <div><p class="dining-menu-brand">F&amp;B Nodes</p>
    <h1>Thực đơn</h1><p>Chọn món cho bữa ăn, thêm một ly nước mát hoặc chút ngọt để kết bữa.</p></div>
  </header>

  <div class="dining-menu-toolbar">
    <nav class="dining-menu-nav" aria-label="Nhóm món">
      <a <?= $selectedGroup === '' ? 'aria-current="page"' : '' ?> href="<?= e($groupUrl('', $keyword)) ?>">Tất cả</a>
      <?php foreach ($groups as $group): ?>
        <a <?= $selectedGroup === $group['maNhom'] ? 'aria-current="page"' : '' ?> href="<?= e($groupUrl($group['maNhom'], $keyword)) ?>"><?= e($group['tenNhom']) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="dining-menu-search" method="get" action="<?= e(url('index.php')) ?>" role="search">
      <input type="hidden" name="page" value="thuc-don">
      <?php if ($selectedGroup !== ''): ?><input type="hidden" name="nhom" value="<?= e($selectedGroup) ?>"><?php endif; ?>
      <label class="guest-field dining-menu-branch"><span class="guest-field-label">Chi nhánh</span>
        <select name="chi_nhanh">
          <option value="">Tất cả chi nhánh</option>
          <?php foreach ($branchNames as $branchId => $branchName): ?>
            <option value="<?= e($branchId) ?>" <?= $selectedBranch === $branchId ? 'selected' : '' ?>><?= e($branchName) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="guest-field"><span class="guest-field-label">Tìm món</span><input type="search" name="q" maxlength="60" value="<?= e($keyword) ?>" placeholder="Ví dụ: trà đào, bánh flan"></label>
      <button class="guest-button guest-button-dark" type="submit">Xem món</button>
    </form>
    <p class="dining-menu-note"><?php if ($selectedBranch === ''): ?>Chọn chi nhánh để xem đúng món và giá tại đó. Mức “Từ” là giá thấp nhất trong các chi nhánh đang bán món.<?php else: ?>Đang xem các món bán tại <strong><?= e($branchNames[$selectedBranch]) ?></strong>.<?php endif; ?></p>
  </div>
  <?php if (!$dishes): ?>
    <section class="guest-empty" aria-label="Kết quả tìm món"><h2>Chưa tìm thấy món phù hợp</h2><p>Thử tên món khác hoặc xem tất cả các nhóm.</p><a class="guest-text-link" href="<?= e($groupUrl('', '')) ?>">Xem toàn bộ thực đơn</a></section>
  <?php else: ?>
    <?php if ($keyword !== ''): ?><p>Kết quả cho “<?= e($keyword) ?>” (<?= count($dishes) ?> món)</p><?php endif; ?>
    <?php foreach ($dishesByGroup as $groupId => $entries): ?>
    <section class="dining-menu-section" aria-labelledby="menu-group-<?= e($groupId) ?>">
      <h2 id="menu-group-<?= e($groupId) ?>"><?= e($groupNames[$groupId]) ?></h2>
      <div class="dining-menu-list">
        <?php foreach ($entries as $dish): $image = dish_image_src($dish['hinhAnh'] ?? null); ?>
        <article class="dining-menu-item">
          <div class="dining-menu-item-photo">
            <span aria-hidden="true"><?= e(dish_initials($dish['tenMon'])) ?></span>
            <?php if ($image !== null): ?><img src="<?= e($image) ?>" alt="" width="64" height="64" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()"><?php endif; ?>
          </div>
          <div>
            <div class="dining-menu-item-heading"><h3><?= e($dish['tenMon']) ?></h3><span class="dining-menu-price"><?= (float)$dish['giaThapNhat'] < (float)$dish['giaCaoNhat'] ? 'Từ ' : '' ?><?= number_format((float)$dish['giaThapNhat'], 0, ',', '.') ?> ₫</span></div>
            <?php if (trim((string)($dish['moTa'] ?? '')) !== ''): ?><p><?= e($dish['moTa']) ?></p><?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>
  <?php endif; ?>
  <section class="dining-menu-tail">
    <div><h2>Hẹn bạn tại bàn.</h2><p>Chọn chi nhánh và giờ đến phù hợp với bạn.</p></div>
    <a class="guest-button guest-button-primary" href="<?= e($bookingUrl) ?>">Đặt bàn <?= customer_icon('arrow') ?></a>
  </section>
  <p class="dining-menu-credit"><a class="guest-text-link" href="<?= e(url('assets/images/menu/photos/credits.html')) ?>">Nguồn ảnh minh họa</a></p>
</div>
<?php customer_footer(); ?>
</div>
