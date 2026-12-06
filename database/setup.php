<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$args = array_slice($argv, 1);
if ($args !== [] && $args !== ['--catalog=project-food-php']) {
    fwrite(STDERR, "Usage: php database/setup.php [--catalog=project-food-php]\n");
    exit(2);
}
// The original flag remains accepted; the 22-item catalog is now the default.

// Dùng tài khoản quản trị MySQL chỉ khi khởi tạo. Website dùng tài khoản riêng chỉ có quyền dữ liệu.
$host=getenv('RESTAURANT_SETUP_HOST') ?: '127.0.0.1';
$port=(int)(getenv('RESTAURANT_SETUP_PORT') ?: 3306);
$adminUser=getenv('RESTAURANT_SETUP_USER') ?: 'root';
$adminPassword=getenv('RESTAURANT_SETUP_PASSWORD') ?: '';
$configPath=dirname(__DIR__).'/config/database.php';
if (is_file($configPath)) {
    $existing=require $configPath;
    if (($existing['database'] ?? '')!=='restaurant_chain_scope_v2'
        || ($existing['host'] ?? '127.0.0.1')!==$host
        || (int)($existing['port'] ?? 3306)!==$port) {
        throw new RuntimeException('Setup va config/database.php khong cung dia chi MySQL. Kiem tra RESTAURANT_SETUP_HOST va RESTAURANT_SETUP_PORT.');
    }
}

$pdo=new PDO("mysql:host=$host;port=$port;charset=utf8mb4",$adminUser,$adminPassword,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
// Serialize detection and seeding so two setup invocations cannot reseed each other.
$setupLock = 'fbn_setup_restaurant_chain_scope_v2';
$lock = $pdo->prepare('SELECT GET_LOCK(?, 20)');
$lock->execute([$setupLock]);
if ((int)$lock->fetchColumn()!==1) { throw new RuntimeException('Dang co tien trinh setup khac. Thu lai sau.'); }

try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS restaurant_chain_scope_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE restaurant_chain_scope_v2');
    $pdo->exec("SET time_zone = '+07:00'");
    $tableCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn();
    $bootstrapping = $tableCount === 0;
    $pending = 'setup_catalog_pending_v1';
    $catalogPath = __DIR__.'/seed_project_food_php.sql';
    if ($bootstrapping) {
        // Persist the bootstrap intent before migrations run. A failed setup can retry safely.
        $pdo->exec('CREATE TABLE IF NOT EXISTS SchemaMigration (
            phienBan VARCHAR(64) PRIMARY KEY,checksum CHAR(64) NOT NULL,
            apDungLuc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $pdo->prepare('INSERT INTO SchemaMigration(phienBan,checksum) VALUES (?,?)')->execute([$pending,hash_file('sha256',$catalogPath)]);
    } else {
        $hasJournal = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='SchemaMigration'")->fetchColumn() === 1;
        if ($hasJournal) {
            $check = $pdo->prepare('SELECT 1 FROM SchemaMigration WHERE phienBan=?');
            $check->execute([$pending]);
            $bootstrapping = (bool)$check->fetchColumn();
        }
    }

    require_once __DIR__.'/migrate.php';
    run_schema_migrations($pdo);
    if ($bootstrapping) {
        $pdo->beginTransaction();
        try {
            $pdo->exec(file_get_contents($catalogPath));
            $pdo->prepare('DELETE FROM SchemaMigration WHERE phienBan=?')->execute([$pending]);
            $pdo->commit();
            echo "Seed: 22 mon demo da duyet.\n";
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    } else {
        echo "Seed: giu nguyen thuc don da co, khong nap lai du lieu mau.\n";
    }
} finally {
    $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$setupLock]);
}

if (!is_file($configPath)) {
    $appUser='restaurant_chain_scope_v2_app';
    $exists=$pdo->prepare("SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host='localhost'");
    $exists->execute([$appUser]);
    if ((int)$exists->fetchColumn()>0) { $appUser='fbn_'.bin2hex(random_bytes(6)); }
    $appPassword=bin2hex(random_bytes(24));
    $account=$pdo->quote($appUser)."@'localhost'";
    $pdo->exec('CREATE USER '.$account.' IDENTIFIED BY '.$pdo->quote($appPassword));
    $pdo->exec('GRANT SELECT,INSERT,UPDATE,DELETE ON restaurant_chain_scope_v2.* TO '.$account);
    $config=['host'=>$host,'port'=>$port,'database'=>'restaurant_chain_scope_v2','username'=>$appUser,'password'=>$appPassword];
    file_put_contents($configPath,"<?php\ndeclare(strict_types=1);\n// Cấu hình riêng máy này. Không commit vào Git.\nreturn ".var_export($config,true).";\n");
}

$password=getenv('RESTAURANT_DEMO_PASSWORD');
if (!is_string($password) || strlen($password)<6) {
    fwrite(STDOUT,"Nhap mat khau khoi tao tai khoan demo (toi thieu 6 ky tu; demo nhom: 123456): ");
    $password=trim((string)fgets(STDIN));
    if (strlen($password)<6) { throw new RuntimeException('Mat khau qua ngan.'); }
}
$samples=[
    ['chu_chuoi','NV0001','Chủ chuỗi F&B Nodes','CHU_CHUOI',null],
    ['quan_ly','NV0002','Quản lý Thảo Điền','QUAN_LY','CN01'],
    ['phuc_vu','NV0003','Phục vụ Thảo Điền','PHUC_VU','CN01'],
    ['bep','NV0004','Bếp Thảo Điền','BEP','CN01'],
    ['kho','NV0005','Kho Thảo Điền','KHO','CN01'],
];
$pdo->beginTransaction();
try {
    foreach ($samples as [$username,$id,$name,$role,$branch]) {
        $check=$pdo->prepare('SELECT COUNT(*) FROM TaiKhoan WHERE tenDangNhap=?');$check->execute([$username]);
        if ((int)$check->fetchColumn()>0) { echo "KEEP $username (giu mat khau cu)\n";continue; }
        $pdo->prepare('INSERT INTO NhanVien(maNhanVien,hoTen,maVaiTro,maChiNhanh) VALUES (?,?,?,?)')->execute([$id,$name,$role,$branch]);
        $pdo->prepare('INSERT INTO TaiKhoan(tenDangNhap,matKhau,maNhanVien) VALUES (?,?,?)')->execute([$username,password_hash($password,PASSWORD_ARGON2ID),$id]);
        echo "CREATED $username\n";
    }
    $pdo->commit();
} catch (Throwable $error) { $pdo->rollBack();throw $error; }
echo "Database restaurant_chain_scope_v2 scope V2 (32 sequences) ready. Existing passwords were kept.\n";

require_once __DIR__.'/install_reservation_timer.php';
install_reservation_timer($pdo);
