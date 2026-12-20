<?php
declare(strict_types=1);

namespace Fbn\Reservations;

require_once dirname(__DIR__).'/models/DatBan.php';
require_once dirname(__DIR__).'/models/ChiNhanh.php';
require_once dirname(__DIR__).'/models/Ban.php';
require_once dirname(__DIR__).'/BookingError.php';
require_once dirname(__DIR__).'/BookingAvailability.php';
require_once dirname(__DIR__).'/BookingNotification.php';

/** Nhận yêu cầu HTTP, kiểm tra nghiệp vụ và điều phối các Model dùng chung PDO. */
final class DatBanController
{
    use BookingAvailability;
    private DatBan $don;
    private Ban $ban;
    private ChiNhanh $chiNhanh;
    public const STATES=['CHO_XAC_NHAN'=>'Chờ xác nhận','DA_XAC_NHAN'=>'Đã xác nhận','DANG_PHUC_VU'=>'Đang phục vụ','DA_HOAN_TAT'=>'Đã hoàn tất','DA_HUY'=>'Đã hủy'];
    public function __construct(private \PDO $pdo, private ?\Closure $clock=null)
    {
        $this->don=new DatBan($pdo);$this->ban=new Ban($pdo);$this->chiNhanh=new ChiNhanh($pdo);
    }

    /** Điểm vào duy nhất của ba màn hình thuộc module đặt bàn. */
    // Chọn giao diện theo tuyến khách/nhân viên, cập nhật đơn quá hạn rồi truyền kết quả biểu mẫu sang view.
    public function hienThiTrang(string $pageKey): void
    {
        $views=['booking'=>'dat-ban.php','tracking'=>'theo-doi.php','floor'=>'quan-ly.php'];
        if(!isset($views[$pageKey])){http_response_code(404);return;}
        require_once dirname(__DIR__).'/views/helpers.php';
        require_once APP_ROOT.'/layouts/customer-shell.php';

        $this->tuHuyQuaHan();
        $reservationFlash=$_SESSION['reservation_flash']??null;
        unset($_SESSION['reservation_flash']);
        $result=$this->xuLyPost($pageKey);
        $reservationFlash=$_SESSION['reservation_flash']??$reservationFlash;
        unset($_SESSION['reservation_flash']);
        $reservationError=$result['reservationError'];
        $reservationFields=$result['reservationFields'];
        $availability=$result['availability']??null;
        $reservationAlternatives=$result['alternatives']??[];
        $oldInput=array_filter($_POST,'is_string');
        $postAction=post_text('action');
        $stateLabels=self::STATES;

        if($pageKey==='booking'){
            $bookingBranches=$this->danhSachChiNhanh();
            $preferred=$_GET['chi_nhanh']??null;
            if (($_SERVER['REQUEST_METHOD']??'GET')==='GET' && is_string($preferred)
                && in_array($preferred,array_column($bookingBranches,'maChiNhanh'),true)) {
                $oldInput['maChiNhanh']=$preferred;
            }
            $sentBooking=is_array($reservationFlash['booking']??null)?$reservationFlash['booking']:null;
            $sentBranchName='';
            if($sentBooking){
                $sentBranchName=$sentBooking['maChiNhanh'];
                foreach($bookingBranches as $branch){
                    if($branch['maChiNhanh']===$sentBooking['maChiNhanh']){$sentBranchName=$branch['tenChiNhanh'];break;}
                }
            }
            $createRequestKey=$this->khoaBieuMau('web_create');
            $arrivalMin=date('Y-m-d\TH:i');
        }elseif($pageKey==='tracking'){
            $trackingRows=[];$trackingSearched=false;
            if(($_SERVER['REQUEST_METHOD']??'GET')==='POST' && in_array(post_text('action'),['track','guest_resize','guest_cancel'],true) && !$reservationError){
                try{
                    if(post_text('action')==='track')$this->limitPublicLookup();
                    $trackingRows=$this->traCuuDonKhach(post_text('soDienThoai'),post_text('maDatBan'));$trackingSearched=true;
                }catch(\Fbn\Reservations\BookingError $error){$reservationError=$error->getMessage();$reservationFields=$error->fields;http_response_code($error->status);}
            }
        }else{
            $term=is_string($_GET['q']??null)?$_GET['q']:'';$day=is_string($_GET['date']??null)?$_GET['date']:'';$state=is_string($_GET['status']??null)?$_GET['status']:'active';
            $selected=is_string($_GET['reservation']??null)?$_GET['reservation']:post_text('maDatBan');
            $check=isset($_GET['check_tables']);
            $rows=[];$tables=[];$detail=null;$available=null;
            try{
                // Mở trang không có q vẫn lấy danh sách; gửi tìm kiếm phải có từ khóa.
                $searchSubmitted=($_SERVER['REQUEST_METHOD']??'GET')==='GET' && array_key_exists('q',$_GET);
                if($searchSubmitted && trim($term)==='' && $day==='' && $state==='active'){
                    $reservationError='Vui lòng nhập thông tin tìm kiếm.';
                    $reservationFields['q']='Vui lòng nhập tên khách hoặc số điện thoại.';
                    http_response_code(422);
                }else{
                    $rows=$this->traCuuDatBan(current_user(),$term,$day,$state,current_branch_id());
                }
                $tables=$this->danhSachBan(current_user(),current_branch_id());
                if($selected!=='')$detail=$this->chiTiet(current_user(),$selected,current_branch_id());
                if($detail && $detail['trangThai']==='CHO_XAC_NHAN' && $check && can('reservation.manage'))$available=$this->kiemTraBanPhuHop(current_user(),$selected);
            }catch(BookingError $error){$reservationError=$error->getMessage();$reservationFields=$error->fields;http_response_code($error->status);}
            $canWrite=can('reservation.manage');
            $showBranchName=current_branch_id()===null;
            $counterTables=array_values(array_filter($tables,fn($table)=>$table['trangThai']==='TRONG'));
            $counterRequestKey=$canWrite?$this->khoaBieuMau('counter_create'):'';

            $hotlineScreen=($_GET['view']??'')==='hotline' || in_array($postAction,['hotline_check','hotline_create'],true);
            if($hotlineScreen){
                require_permission('reservation.manage');
                $hotlineRequestKey=$this->khoaBieuMau('hotline_create');
                $hotlineTables=$result['hotlineTables']??null;
                $arrivalMin=$this->now()->format('Y-m-d\TH:i');
                $hotlineBranch=current_branch_id();
                $hotlineBranchName=$hotlineBranch;
                foreach($this->danhSachChiNhanh() as $branch){
                    if($branch['maChiNhanh']===$hotlineBranch)$hotlineBranchName=$branch['tenChiNhanh'];
                }
                require dirname(__DIR__).'/views/hotline.php';
                return;
            }

            $counterScreen=($_GET['view']??'')==='counter' || $postAction==='counter_create';
            if($counterScreen){
                require_permission('reservation.manage');
                require dirname(__DIR__).'/views/tai-quay.php';
                return;
            }
        }
        require dirname(__DIR__).'/views/'.$views[$pageKey];
    }

    /** Nhận POST, kiểm tra CSRF/quyền và chuyển đến phương thức nghiệp vụ tương ứng. */
    // Nhận yêu cầu POST từ đúng trang, kiểm tra CSRF và quyền; chuyển mỗi thao tác đến hàm nghiệp vụ tương ứng.
    private function xuLyPost(string $pageKey): array
    {
        if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
            require_csrf();
            $action=post_text('action');
            try{
                $actions=['booking'=>['web_create','availability'],'tracking'=>['track','guest_resize','guest_cancel'],'floor'=>['counter_create','hotline_check','hotline_create','confirm','cancel','arrive','staff_resize']];
                if(!in_array($action,$actions[$pageKey]??[],true))throw new BookingError('VALIDATION_ERROR','Thao tác không thuộc trang này.');
                if($action==='availability'){
                    return ['reservationError'=>null,'reservationFields'=>[],'availability'=>$this->xemTinhTrangKhungGio($_POST)];
                }
                if(in_array($action,['guest_resize','guest_cancel'],true)){
                    $this->limitPublicLookup();
                    if($action==='guest_cancel' && post_text('confirm_cancel')!=='1')throw new BookingError('VALIDATION_ERROR','Vui lòng xác nhận hủy yêu cầu.');
                    $d=$this->capNhatDonKhach(post_text('maDatBan'),post_text('soDienThoai'),$_POST,$action==='guest_cancel');
                    $_SESSION['reservation_flash']=['message'=>$action==='guest_cancel'?'Đã hủy yêu cầu đặt bàn.':'Đã cập nhật số khách trên đơn cũ.'];
                    // HienThiTrang sẽ chỉ hiển thị lại đơn sau khi đối chiếu mã + số điện thoại.
                }
                if(in_array($action,['web_create','counter_create','hotline_create'],true)){
                    $key=post_text('request_key');
                    if(empty($_SESSION['reservation_nonce'][$action]) || !hash_equals($_SESSION['reservation_nonce'][$action],$key))throw new BookingError('CONFLICT','Biểu mẫu đã gửi hoặc hết hiệu lực. Tải lại trang trước khi tạo yêu cầu mới.',409);
                }
                if(in_array($action,['counter_create','hotline_check','hotline_create','confirm','cancel','arrive','staff_resize'],true))require_permission('reservation.manage');
                if($action==='web_create'){
                    $d=$this->taoDonDatBan($_POST,true);unset($_SESSION['reservation_nonce'][$action]);
                    // The request has committed; an email failure must not undo the booking.
                    $this->thongBaoTrangThai($d);
                    $_SESSION['reservation_flash']=['message'=>'Yêu cầu đã được gửi, vui lòng chờ xác nhận. Mã đặt bàn: '.$d['maDatBan'].'. Gửi yêu cầu chưa giữ bàn.','booking'=>array_intersect_key($d,array_flip(['maDatBan','maChiNhanh','thoiGianDen','soKhach']))];
                    redirect_to('index.php?page=booking');
                }

                if($action==='hotline_check'){
                    return ['reservationError'=>null,'reservationFields'=>[],'hotlineTables'=>$this->xemBanHotline(current_user(),$_POST)];
                }
                if($action==='hotline_create'){
                    $d=$this->taoDonHotline(current_user(),$_POST);
                    unset($_SESSION['reservation_nonce'][$action]);
                    $_SESSION['reservation_flash']=['message'=>'Đã xác nhận đặt bàn qua hotline. Mã: '.$d['maDatBan']];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }

                if($action==='counter_create'){
                    $d=$this->taoDonTaiQuay(current_user(),$_POST);unset($_SESSION['reservation_nonce'][$action]);
                    $_SESSION['reservation_flash']=['message'=>'Tạo đơn tại quầy thành công. Mã: '.$d['maDatBan']];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }
                if($action==='confirm'){
                    $version=post_text('guest_revision');
                    $d=$this->xacNhanDatBan(current_user(),post_text('maDatBan'),post_text('maBan'),ctype_digit($version)?(int)$version:null);
                    $_SESSION['reservation_flash']=['message'=>'Xác nhận đặt bàn thành công.'];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }
                if($action==='staff_resize'){
                    $d=$this->doiSoKhachNhanVien(current_user(),post_text('maDatBan'),$_POST,post_text('maBan'));
                    $_SESSION['reservation_flash']=['message'=>'Đã cập nhật lịch đặt bàn.'];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }
                if($action==='arrive'){
                    $d=$this->ghiNhanKhachDen(current_user(),post_text('maDatBan'));
                    $_SESSION['reservation_flash']=['message'=>!empty($d['expired'])?'Yêu cầu đã quá hạn giữ chỗ và được tự hủy.':(!empty($d['waiting'])?'Đã ghi nhận khách đến đúng hạn. Bàn đang bận; chờ bố trí bàn.':'Đã ghi nhận khách đến và tiếp nhận vào bàn.')];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }
                if($action==='cancel'){
                    $d=$this->huyDatBan(current_user(),post_text('maDatBan'),post_text('lyDoHuy'));
                    $_SESSION['reservation_flash']=['message'=>'Hủy đặt bàn thành công.'];
                    redirect_to('index.php?page=floor&reservation='.rawurlencode($d['maDatBan']));
                }
            }catch(BookingError $error){
                http_response_code($error->status);
                $alternatives=[];
                if($pageKey==='booking' && $error->errorCode==='NO_AVAILABLE_TABLE'){
                    $alternatives=$this->goiYKhungGio(post_text('maChiNhanh'),$this->guests($_POST),$this->time(post_text('thoiGianDen'),'thoiGianDen'));
                }
                $hotlineTables=null;
                if($action==='hotline_create'){
                    try{$hotlineTables=$this->xemBanHotline(current_user(),$_POST);}catch(BookingError){}
                }
                return ['reservationError'=>$error->getMessage(),'reservationFields'=>$error->fields,'alternatives'=>$alternatives,'hotlineTables'=>$hotlineTables];
            }
        }
        return ['reservationError'=>null,'reservationFields'=>[]];
    }

    private function khoaBieuMau(string $action): string
    {
        $_SESSION['reservation_nonce'][$action]??=bin2hex(random_bytes(24));
        return $_SESSION['reservation_nonce'][$action];
    }

    public function danhSachChiNhanh(): array {return $this->chiNhanh->danhSach();}
    public function danhSachBan(?array $actor,?string $branch=null): array {return $this->ban->danhSach($this->phamVi($actor,$branch));}
    private function now(): \DateTimeImmutable {return $this->clock?($this->clock)():new \DateTimeImmutable('now',new \DateTimeZone('Asia/Ho_Chi_Minh'));}
    public const OPEN_TIME='08:00:00';
    public const CLOSE_TIME='22:00:00';
    private function requireOpen(\DateTimeImmutable $time,string $field='thoiGianDen'): void
    {
        $local=$time->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'));
        if($local->format('H:i:s')<self::OPEN_TIME || $local->format('H:i:s')>=self::CLOSE_TIME)
            throw new BookingError('VALIDATION_ERROR','Nhà hàng nhận khách từ 08:00 đến trước 22:00. Vui lòng chọn thời gian trong giờ mở cửa.',422,[$field=>'Giờ đến từ 08:00 đến trước 22:00.']);
    }
    private function pastHold(array $d): bool
    {
        $now=$this->now()->format('Y-m-d H:i:s');
        return $now>$d['hanGiuCho'] || (substr($d['hanGiuCho'],11)===self::CLOSE_TIME && $now>=$d['hanGiuCho']);
    }
    private function text(array $data,string $key,int $max,bool $required=false): string
    {
        $v=is_string($data[$key]??null)?trim($data[$key]):'';
        if(!mb_check_encoding($v,'UTF-8') || ($required && $v==='') || mb_strlen($v)>$max || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$v))throw new BookingError('VALIDATION_ERROR','Vui lòng kiểm tra thông tin đã nhập.',422,[$key=>"Trường này ".($required?'bắt buộc và ':'')."không quá $max ký tự."]);
        return $v;
    }
    private function guests(array $data): int
    {
        $v=$data['soKhach']??'';
        if(!is_scalar($v)||!preg_match('/^[1-9][0-9]*$/D',(string)$v)||(int)$v>32767)throw new BookingError('VALIDATION_ERROR','Số khách phải là số nguyên dương, tối đa 32767.',422,['soKhach'=>'Nhập số nguyên dương hợp lệ.']);
        return (int)$v;
    }
    public function soDienThoai(string $raw,bool $optional=false): string
    {
        if(!mb_check_encoding($raw,'UTF-8'))throw new BookingError('VALIDATION_ERROR','Số điện thoại không hợp lệ.');
        $p=preg_replace('/[\s.\-]+/u','',trim($raw));
        if($optional && $p==='')return '';
        if(!preg_match('/^0[0-9]{9}$/D',$p))throw new BookingError('VALIDATION_ERROR','Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.',422,['soDienThoai'=>'Nhập số điện thoại hợp lệ.']);
        return $p;
    }
    private function time(string $raw,string $field): \DateTimeImmutable
    {
        $t=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new \DateTimeZone('Asia/Ho_Chi_Minh'));$errors=\DateTimeImmutable::getLastErrors();
        if(!$t || ($errors && ($errors['warning_count']||$errors['error_count'])) || $t->format('Y-m-d\TH:i')!==$raw)throw new BookingError('VALIDATION_ERROR','Ngày giờ không hợp lệ.',422,[$field=>'Chọn ngày giờ hợp lệ.']);
        return $t;
    }
    private function phamVi(?array $actor,?string $branch=null): ?string
    {
        if(!$actor || !in_array($actor['maVaiTro']??'',['PHUC_VU','QUAN_LY','CHU_CHUOI'],true))throw new BookingError('FORBIDDEN','Bạn không có quyền xem đặt bàn.',403);
        if($actor['maVaiTro']==='CHU_CHUOI')return $branch;
        $own=$actor['maChiNhanh']??'';
        if(!$own || ($branch!==null && $own!==$branch))throw new BookingError('FORBIDDEN','Bạn không được truy cập chi nhánh khác.',403);
        return $own;
    }
    private function staff(?array $actor): array
    {
        if(!$actor || ($actor['maVaiTro']??'')!=='PHUC_VU' || empty($actor['maNhanVien']) || empty($actor['maChiNhanh']))throw new BookingError('FORBIDDEN','Chỉ nhân viên phục vụ được xử lý đặt bàn tại chi nhánh của mình.',403);
        return $actor;
    }
    private function access(array $d,array $actor): void
    {
        if($d['maChiNhanh']!==$actor['maChiNhanh'])throw new BookingError('FORBIDDEN','Bạn không được xử lý đặt bàn của chi nhánh khác.',403);
    }
    // Gom các cập nhật liên quan vào một giao dịch; nếu có lỗi thì hoàn tác để đơn và bàn không lệch trạng thái.
    private function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try{$r=$fn();$this->pdo->commit();return $r;}catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    private function branch(string $id,bool $lock=false): void
    {
        if(!$this->chiNhanh->dangHoatDong($id,$lock))throw new BookingError('VALIDATION_ERROR','Chi nhánh không tồn tại hoặc đã ngừng hoạt động.',422,['maChiNhanh'=>'Chọn chi nhánh đang hoạt động.']);
    }
    private function found(string $id,bool $lock=false): array
    {
        $d=$this->don->lay($id,$lock);
        if(!$d)throw new BookingError('NOT_FOUND','Không tìm thấy yêu cầu đặt bàn.',404);
        return $d;
    }
    /** SD-1: chưa gán/giữ bàn. */
    // SD-1: Tạo yêu cầu Chờ xác nhận, chưa gán bàn. Luồng web kiểm tra đặt lặp và còn bàn trước khi ghi.
    public function taoDonDatBan(array $data,bool $kiemTraDatLap=false): array
    {
        $branch=$this->text($data,'maChiNhanh',10,true);$name=$this->text($data,'tenKhach',100,true);
        $phone=$this->soDienThoai($this->text($data,'soDienThoai',30,true));$guests=$this->guests($data);
        $start=$this->time($this->text($data,'thoiGianDen',16,true),'thoiGianDen');$note=$this->text($data,'ghiChu',500);
        $email=$this->text($data,'email',254);
        if(!BookingNotification::isValidEmail($email))throw new BookingError('VALIDATION_ERROR','Email không hợp lệ.',422,['email'=>'Nhập email hợp lệ hoặc để trống.']);
        $this->requireOpen($start);
        if($start<=$this->now())throw new BookingError('VALIDATION_ERROR','Ngày giờ đến phải ở tương lai.',422,['thoiGianDen'=>'Chọn thời gian trong tương lai.']);
        return $this->transaction(function()use($branch,$name,$phone,$guests,$start,$note,$email,$kiemTraDatLap){
            if($kiemTraDatLap){
                // Thứ tự khóa bắt đầu từ chi nhánh; hai lượt gửi cùng lúc không thể tạo hai đơn trùng.
                $lock=$this->pdo->prepare('SELECT maChiNhanh FROM ChiNhanh WHERE maChiNhanh=? FOR UPDATE');
                $lock->execute([$branch]);$lock->fetchColumn();
            }
            $this->branch($branch,true);
            if($kiemTraDatLap){
                $end=min($start->modify('+15 minutes'),$start->setTime(22,0));
                $same=$this->pdo->prepare("SELECT 1 FROM DatBan WHERE maChiNhanh=? AND soDienThoai=? AND trangThai IN ('CHO_XAC_NHAN','DA_XAC_NHAN','DANG_PHUC_VU') AND thoiGianDen<=? AND hanGiuCho>=? LIMIT 1 FOR UPDATE");
                $same->execute([$branch,$phone,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);
                if($same->fetchColumn()!==false)throw new BookingError('DUPLICATE_BOOKING','Đã có yêu cầu đặt bàn trùng khung giờ. Vui lòng tra cứu để sửa đơn cũ hoặc liên hệ chi nhánh nếu cần hai bàn.',409);
            }
            $this->requireAvailableBookingSlot($branch,$guests,$start);
            $id='DB'.strtoupper(bin2hex(random_bytes(9)));
            $this->don->tao(['maDatBan'=>$id,'maChiNhanh'=>$branch,'tenKhach'=>$name,'soDienThoai'=>$phone,'soKhach'=>$guests,'thoiGianDen'=>$start->format('Y-m-d H:i:s'),'ghiChu'=>$note?:null,'emailThongBao'=>$email?:null]);
            return $this->found($id);
        });
    }
    /** SD-2: chỉ trả các trường khách cần xem, không trả hồ sơ/ghi chú nội bộ. */
    public function theoDoiTrangThai(string $phone): array {$this->tuHuyQuaHan();return $this->don->theoSoDienThoai($this->soDienThoai($phone));}
    /** SD-5. */
    // SD-5: Lọc đơn theo từ khóa, ngày và trạng thái trong phạm vi chi nhánh tài khoản được xem.
    public function traCuuDatBan(?array $actor,string $term='',string $date='',string $status='',?string $branch=null): array
    {
        $scope=$this->phamVi($actor,$branch);$this->tuHuyQuaHan();
        if(mb_strlen($term)>100)throw new BookingError('VALIDATION_ERROR','Từ khóa tối đa 100 ký tự.');
        if($date!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))))throw new BookingError('VALIDATION_ERROR','Ngày lọc không hợp lệ.');
        if($status!=='' && $status!=='active' && !array_key_exists($status,self::STATES))throw new BookingError('VALIDATION_ERROR','Trạng thái lọc không hợp lệ.');
        return $this->don->traCuu($scope,trim($term),$date,$status);
    }
    public function chiTiet(?array $actor,string $id,?string $branch=null): array
    {
        $scope=$this->phamVi($actor,$branch);$d=$this->found($id);
        if($scope!==null && $d['maChiNhanh']!==$scope)throw new BookingError('FORBIDDEN','Bạn không được xem đặt bàn chi nhánh khác.',403);
        return $d;
    }
    // Lấy danh sách bàn còn khả dụng cho yêu cầu đang chờ tại đúng chi nhánh và giờ đến.
    public function kiemTraBanPhuHop(?array $actor,string $id): array
    {
        $actor=$this->staff($actor);$d=$this->found($id);$this->access($d,$actor);$this->branch($d['maChiNhanh']);$this->requireOpen(new \DateTimeImmutable($d['thoiGianDen']));
        $until=new \DateTimeImmutable($d['hanGiuCho']);
        if($d['trangThai']!=='CHO_XAC_NHAN')throw new BookingError('CONFLICT','Chỉ kiểm tra xác nhận yêu cầu đang chờ.',409);
        if($this->pastHold($d))throw new BookingError('CONFLICT','Yêu cầu đã quá hạn giữ chỗ hoặc đã đến giờ đóng cửa.',409);
        return $this->ban->danhSachPhuHop($d['maChiNhanh'],(int)$d['soKhach'],$d['thoiGianDen'],$until->format('Y-m-d H:i:s'));
    }
    /** SD-3: khóa ChiNhanh → Ban → DatBan, kiểm tra lại rồi ghi trong một transaction. */
    // SD-3: Khóa chi nhánh, bàn và đơn; kiểm tra đơn còn hiệu lực, bàn đủ chỗ, không vướng lịch trước khi gán. Gửi thư sau khi lưu thành công.
    public function xacNhanDatBan(?array $actor,string $id,string $table,?int $guestVersion=null): array
    {
        $actor=$this->staff($actor);$this->tuHuyQuaHan();
        $result=$this->transaction(function()use($actor,$id,$table,$guestVersion){
            $this->branch($actor['maChiNhanh'],true);
            $b=$this->ban->lay($table,true);$d=$this->found($id,true);$this->access($d,$actor);
            if($d['trangThai']!=='CHO_XAC_NHAN')throw new BookingError('CONFLICT','Yêu cầu không còn ở trạng thái Chờ xác nhận.',409);
            if($guestVersion!==null && (int)$d['guestRevision']!==$guestVersion)throw new BookingError('CONFLICT','Đơn đã cập nhật giờ hoặc số người. Vui lòng xem lại trước khi xác nhận.',409);
            $this->requireOpen(new \DateTimeImmutable($d['thoiGianDen']));
            $until=new \DateTimeImmutable($d['hanGiuCho']);
            if($this->pastHold($d))throw new BookingError('CONFLICT','Yêu cầu đã quá hạn giữ chỗ hoặc đã đến giờ đóng cửa.',409);
            if(!$b || $b['maChiNhanh']!==$d['maChiNhanh'])throw new BookingError('VALIDATION_ERROR','Bàn không thuộc chi nhánh của yêu cầu.');
            if($b['trangThai']==='NGUNG' || (int)$b['sucChua']<(int)$d['soKhach'])throw new BookingError('CONFLICT','Bàn không đủ sức chứa hoặc đã ngừng sử dụng.',409);
            if($this->don->coLichTrung($table,$d['thoiGianDen'],$until->format('Y-m-d H:i:s')))throw new BookingError('CONFLICT','Bàn không còn trống. Vui lòng kiểm tra và chọn bàn khác.',409);
            $this->don->xacNhan($id,$table,$actor['maNhanVien']);
            return $this->found($id);
        });
        $this->thongBaoTrangThai($result);
        return $result;
    }

    private function hotlineTime(array $data): \DateTimeImmutable
    {
        $start=$this->time($this->text($data,'thoiGianDen',16,true),'thoiGianDen');
        $this->requireOpen($start);
        if($start<=$this->now())throw new BookingError('VALIDATION_ERROR','Ngày giờ đến phải ở tương lai.',422,['thoiGianDen'=>'Chọn thời gian trong tương lai.']);
        return $start;
    }

    public function xemBanHotline(?array $actor,array $data): array
    {
        $actor=$this->staff($actor);$branch=$actor['maChiNhanh'];
        $this->branch($branch);
        $guests=$this->guests($data);$start=$this->hotlineTime($data);
        $until=min($start->modify('+15 minutes'),$start->setTime(22,0));
        return $this->ban->danhSachPhuHop($branch,$guests,$start->format('Y-m-d H:i:s'),$until->format('Y-m-d H:i:s'));
    }

    /** Đặt hộ và gán bàn trong cùng giao dịch; chỉ gửi thư sau khi lưu thành công. */
    // Nhân viên đặt trước hộ khách qua hotline. Bàn phải còn chỗ; ngoại lệ đặt lặp chỉ áp dụng khi đã xác nhận là hai nhóm riêng.
    public function taoDonHotline(?array $actor,array $data): array
    {
        $actor=$this->staff($actor);$branch=$actor['maChiNhanh'];
        $name=$this->text($data,'tenKhach',100,true);
        $phone=$this->soDienThoai($this->text($data,'soDienThoai',30,true));
        $email=$this->text($data,'email',254);
        if(!BookingNotification::isValidEmail($email))throw new BookingError('VALIDATION_ERROR','Email không hợp lệ.',422,['email'=>'Nhập email hợp lệ hoặc để trống.']);
        $guests=$this->guests($data);$start=$this->hotlineTime($data);
        $until=min($start->modify('+15 minutes'),$start->setTime(22,0));
        $table=$this->text($data,'maBan',10,true);$note=$this->text($data,'ghiChu',500);
        $separate=($data['confirm_separate_group']??null)==='1';
        $result=$this->transaction(function()use($actor,$branch,$name,$phone,$email,$guests,$start,$until,$table,$note,$separate){
            $this->branch($branch,true);$b=$this->ban->lay($table,true);
            if($start<=$this->now())throw new BookingError('VALIDATION_ERROR','Giờ đến đã qua. Vui lòng chọn giờ khác.');
            if(!$b || $b['maChiNhanh']!==$branch)throw new BookingError('VALIDATION_ERROR','Bàn không thuộc chi nhánh của bạn.');
            if($b['trangThai']==='NGUNG' || (int)$b['sucChua']<$guests)throw new BookingError('CONFLICT','Bàn không đủ sức chứa hoặc đã ngừng sử dụng.',409);
            $startSql=$start->format('Y-m-d H:i:s');$endSql=$until->format('Y-m-d H:i:s');
            $same=$this->pdo->prepare("SELECT 1 FROM DatBan WHERE maChiNhanh=? AND soDienThoai=? AND trangThai IN ('CHO_XAC_NHAN','DA_XAC_NHAN','DANG_PHUC_VU') AND thoiGianDen<=? AND hanGiuCho>=? LIMIT 1 FOR UPDATE");
            $same->execute([$branch,$phone,$endSql,$startSql]);$hasDuplicate=$same->fetchColumn()!==false;$same->closeCursor();
            if($hasDuplicate && !$separate)throw new BookingError('DUPLICATE_BOOKING','Số điện thoại này đã có đơn trùng giờ. Chỉ tạo thêm nếu khách xác nhận cần một bàn riêng. Nếu chỉ đổi số khách, hãy sửa đơn cũ.',409);
            if($this->don->coLichTrung($table,$startSql,$endSql))throw new BookingError('CONFLICT','Bàn này không còn trống trong khung giờ đã chọn. Chọn bàn hoặc giờ khác.',409);
            $id='DB'.strtoupper(bin2hex(random_bytes(9)));
            $this->don->tao(['maDatBan'=>$id,'maChiNhanh'=>$branch,'nguon'=>'HOTLINE','tenKhach'=>$name,'soDienThoai'=>$phone,'soKhach'=>$guests,'thoiGianDen'=>$startSql,'ghiChu'=>$note?:null,'emailThongBao'=>$email?:null,'maNguoiTao'=>$actor['maNhanVien']]);
            $this->don->xacNhan($id,$table,$actor['maNhanVien']);
            return $this->found($id);
        });
        $this->thongBaoTrangThai($result);
        return $result;
    }


    /** SD-4: tiếp nhận ngay; không tự tạo đơn gọi món. */
    // SD-4: Nhận khách đang có mặt. Kiểm tra bàn trống, đủ chỗ và không vướng lịch sắp đến trước khi lưu lượt phục vụ.
    public function taoDonTaiQuay(?array $actor,array $data): array
    {
        $actor=$this->staff($actor);$table=$this->text($data,'maBan',10,true);$guests=$this->guests($data);
        $name=$this->text($data,'tenKhach',100);$phone=$this->soDienThoai($this->text($data,'soDienThoai',30),true);$note=$this->text($data,'ghiChu',500);
        $this->tuHuyQuaHan();
        return $this->transaction(function()use($actor,$table,$guests,$name,$phone,$note){
            $this->branch($actor['maChiNhanh'],true);$b=$this->ban->lay($table,true);$start=$this->now();
            $this->requireOpen($start);
            $until=$start->modify('+15 minutes');
            if(!$b || $b['maChiNhanh']!==$actor['maChiNhanh'])throw new BookingError('VALIDATION_ERROR','Bàn không thuộc chi nhánh của bạn.');
            if($b['trangThai']!=='TRONG' || (int)$b['sucChua']<$guests)throw new BookingError('CONFLICT','Bàn không trống hoặc không đủ sức chứa.',409);
            if($this->don->coLichTrung($table,$start->format('Y-m-d H:i:s'),$until->format('Y-m-d H:i:s')))throw new BookingError('CONFLICT','Bàn đang được giữ chỗ hoặc có lịch trong 15 phút tới.',409);
            $id='DB'.strtoupper(bin2hex(random_bytes(9)));
            $this->don->tao(['maDatBan'=>$id,'maChiNhanh'=>$actor['maChiNhanh'],'maBan'=>$table,'nguon'=>'TAI_QUAY','tenKhach'=>$name?:null,'soDienThoai'=>$phone?:null,'soKhach'=>$guests,'thoiGianDen'=>$start->format('Y-m-d H:i:s'),'thoiGianKhachDen'=>$start->format('Y-m-d H:i:s'),'thoiGianNhanBan'=>$start->format('Y-m-d H:i:s'),'trangThai'=>'DANG_PHUC_VU','maNguoiTao'=>$actor['maNhanVien'],'ghiChu'=>$note?:null]);
            $this->ban->capNhatDangPhucVu($table);return $this->found($id);
        });
    }
    /** Đồng bộ hết hạn; không thay đổi trạng thái vật lý bàn. */
    // Chuyển các đơn đã xác nhận nhưng khách chưa đến sang Đã hủy khi quá hạn giữ chỗ.
    public function tuHuyQuaHan(): int
    {
        return $this->don->tuHuyQuaHan($this->now()->format('Y-m-d H:i:s'));
    }
    /** Nhánh ghi nhận khách đến của xác nhận/theo dõi đặt bàn. */
    // Tách giờ khách đến và giờ nhận bàn. Nếu bàn còn bận, ghi nhận khách đã đến để đơn không tự hủy trong lúc chờ.
    public function ghiNhanKhachDen(?array $actor,string $id): array
    {
        $actor=$this->staff($actor);$this->tuHuyQuaHan();$hint=$this->found($id);$this->access($hint,$actor);
        return $this->transaction(function()use($actor,$id,$hint){
            $this->branch($actor['maChiNhanh'],true);
            $b=$hint['maBan']?$this->ban->lay($hint['maBan'],true):null;
            $d=$this->found($id,true);$this->access($d,$actor);
            if($hint['maBan']!==$d['maBan'])throw new BookingError('CONFLICT','Bàn vừa thay đổi. Vui lòng tải lại.',409);
            if($d['trangThai']==='DANG_PHUC_VU')return $d+['waiting'=>false];
            if($d['trangThai']!=='DA_XAC_NHAN'||!$b)throw new BookingError('CONFLICT','Chỉ ghi nhận khách đến cho yêu cầu đã xác nhận.',409);
            $now=$this->now()->format('Y-m-d H:i:s');
            if($d['thoiGianKhachDen']===null && $this->pastHold($d)){
                $this->don->huy($id,'Tự động hủy: khách chưa đến trước hạn giữ chỗ hoặc giờ đóng cửa',null);
                return $this->found($id)+['expired'=>true,'waiting'=>false];
            }
            if($d['thoiGianKhachDen']===null)$this->requireOpen($this->now());
            // Khách đến đúng hạn nhưng bàn bận vẫn được ghi nhận có mặt, không bị tự hủy.
            $waiting=$b['trangThai']!=='TRONG';
            $this->don->ghiNhanKhachDen($id,$d['thoiGianKhachDen']??$now,$waiting,$now);
            if(!$waiting)$this->ban->capNhatDangPhucVu($b['maBan']);
            return $this->found($id)+['waiting'=>$waiting];
        });
    }
    /** SD-6: giữ lịch sử, chỉ giải phóng khoảng của đơn bị hủy. */
    // SD-6: Ghi lý do hủy và trả khung giờ đã giữ; không đổi bàn thành Trống nếu bàn đang phục vụ lượt khách khác.
    public function huyDatBan(?array $actor,string $id,string $reason): array
    {
        $actor=$this->staff($actor);$reason=$this->text(['lyDoHuy'=>$reason],'lyDoHuy',255,true);
        // Đọc gợi ý trước; sau khóa phải đọc lại, không tin trạng thái đã đọc.
        $hint=$this->found($id);$this->access($hint,$actor);
        $result=$this->transaction(function()use($actor,$id,$reason,$hint){
            $this->branch($actor['maChiNhanh'],true);
            if($hint['maBan']!==null)$this->ban->lay($hint['maBan'],true);
            $d=$this->found($id,true);$this->access($d,$actor);
            if($d['maBan']!==$hint['maBan'])throw new BookingError('CONFLICT','Yêu cầu vừa được gán bàn. Vui lòng tải lại rồi hủy.',409);
            if($d['trangThai']==='DA_HUY')return $d+['_alreadyCancelled'=>true];
            if(!in_array($d['trangThai'],['CHO_XAC_NHAN','DA_XAC_NHAN'],true))throw new BookingError('CONFLICT','Chỉ hủy yêu cầu Chờ xác nhận hoặc Đã xác nhận.',409);
            $this->don->huy($id,$reason,$actor['maNhanVien']);
            // Không UPDATE Ban=TRONG: lịch đã hủy không chiếm chỗ, bàn vật lý có thể đang phục vụ khách khác.
            return $this->found($id);
        });
        if(empty($result['_alreadyCancelled']))$this->thongBaoTrangThai($result);
        unset($result['_alreadyCancelled']);
        return $result;
    }

    private function limitPublicLookup(): void
    {
        $window=$_SESSION['reservation_lookup_window']??['start'=>time(),'count'=>0];
        if(time()-$window['start']>=60)$window=['start'=>time(),'count'=>0];
        $window['count']++;$_SESSION['reservation_lookup_window']=$window;
        if($window['count']>20)throw new BookingError('RATE_LIMITED','Bạn thao tác quá nhanh. Vui lòng thử lại sau một phút.',429);
    }

    // Chuẩn bị thông tin thư xác nhận/hủy sau khi cập nhật đơn; lỗi gửi thư không hoàn tác đơn đã lưu.
    private function thongBaoTrangThai(array $d): void
    {
        if(empty($d['emailThongBao']))return;
        try {
            $s=$this->pdo->prepare('SELECT tenChiNhanh FROM ChiNhanh WHERE maChiNhanh=?');
            $s->execute([$d['maChiNhanh']]);
            BookingNotification::dispatch($d['emailThongBao'],$d['trangThai'],$d['maDatBan'],(string)($s->fetchColumn()?:$d['maChiNhanh']),$d['thoiGianDen'],guestCount:(int)$d['soKhach']);
        } catch(\Throwable $e) {
            error_log('Booking email notification not delivered.');
        }
    }

    private function maTraCuu(string $raw): string
    {
        $id=strtoupper(trim($raw));
        if(!preg_match('/^DB[A-F0-9]{18}$/D',$id))throw new BookingError('VALIDATION_ERROR','Vui lòng nhập mã đặt bàn hợp lệ.',422,['maDatBan'=>'Nhập đúng mã đặt bàn hiển thị khi gửi yêu cầu.']);
        return $id;
    }

    // SD-2: Đối chiếu cả mã đặt bàn và số điện thoại; chỉ trả những thông tin cần để khách theo dõi đơn.
    public function traCuuDonKhach(string $phone,string $code): array
    {
        $id=$this->maTraCuu($code);$phone=$this->soDienThoai($phone);
        $this->tuHuyQuaHan();
        $s=$this->pdo->prepare('SELECT d.maDatBan,d.maBan,c.tenChiNhanh,d.thoiGianDen,d.soKhach,d.trangThai,d.hanGiuCho,d.thoiGianKhachDen,d.maChiNhanh,c.soDienThoai AS soDienThoaiChiNhanh,d.lyDoHuy,b.tenBan FROM DatBan d JOIN ChiNhanh c ON c.maChiNhanh=d.maChiNhanh LEFT JOIN Ban b ON b.maBan=d.maBan WHERE d.maDatBan=? AND d.soDienThoai=?');
        $s->execute([$id,$phone]);$rows=$s->fetchAll(\PDO::FETCH_ASSOC);
        // Không giả lập hotline. Có thể khai báo số thật theo chi nhánh ở cấu hình môi trường.
        foreach($rows as &$row) {
            $branch=$row['maChiNhanh'];
            unset($row['maChiNhanh']);
            $row['lyDoHuyCongKhai']=match($row['lyDoHuy']){
                'Không có bàn phù hợp cho số khách mới. Vui lòng chọn giờ khác.'=>$row['lyDoHuy'],
                'Khách hủy yêu cầu chưa được gán bàn.'=>'Bạn đã hủy yêu cầu đặt bàn.',
                default=>null,
            };
            unset($row['lyDoHuy']);
            $phoneBranch=preg_match('/^[A-Z0-9]+$/D',$branch)?getenv('RESTAURANT_BOOKING_HOTLINE_'.$branch):false;
            $row['hotline']=is_string($phoneBranch)&&preg_match('/^[0-9+ .()-]{8,22}$/D',$phoneBranch)?$phoneBranch:null;
        }
        return $rows;
    }

    private function kiemTraChoSua(array $d): void
    {
        if($d['trangThai']!=='CHO_XAC_NHAN' || $d['maBan']!==null || $this->pastHold($d))throw new BookingError('CONFLICT','Không thể tự sửa hoặc hủy đơn này. Vui lòng liên hệ chi nhánh.',409);
    }

    // Cho khách sửa số lượng hoặc hủy trên chính đơn cũ nếu đơn còn chờ và chưa gán bàn.
    public function capNhatDonKhach(string $code,string $phone,array $data,bool $cancel=false): array
    {
        $id=$this->maTraCuu($code);$phone=$this->soDienThoai($phone);$guests=$cancel?null:$this->guests($data);
        $peek=$this->don->lay($id);
        if(!$peek || $peek['soDienThoai']!==$phone)throw new BookingError('NOT_FOUND','Không tìm thấy đơn theo số điện thoại và mã đã nhập.',404);
        $result=$this->transaction(function()use($id,$phone,$guests,$cancel,$peek){
            if(!$cancel)$this->branch($peek['maChiNhanh'],true);
            $d=$this->found($id,true);
            if($d['soDienThoai']!==$phone)throw new BookingError('NOT_FOUND','Không tìm thấy đơn theo số điện thoại và mã đã nhập.',404);
            $this->kiemTraChoSua($d);
            if($cancel){$this->don->huy($id,'Khách hủy yêu cầu chưa được gán bàn.',null);return $this->found($id);}
            if($guests===(int)$d['soKhach'])return $d;
            $this->requireAvailableBookingSlot($d['maChiNhanh'],$guests,new \DateTimeImmutable($d['thoiGianDen'],new \DateTimeZone('Asia/Ho_Chi_Minh')));
            $this->luuSoKhach($id,$guests,$d,null);return $this->found($id);
        });
        if($cancel)$this->thongBaoTrangThai($result);
        return $result;
    }

    // Lưu số mới, số cũ và tăng phiên bản đơn để tránh nhân viên xác nhận theo thông tin khách đã sửa.
    private function luuSoKhach(string $id,int $guests,array $d,?string $table,?string $newTime=null): void
    {
        $this->pdo->prepare('UPDATE DatBan SET soKhach=?,soKhachCu=?,guestRevision=guestRevision+1,gioSuaSoKhach=?,maBan=?,thoiGianDen=? WHERE maDatBan=?')
            ->execute([$guests,$d['soKhach'],$this->now()->format('Y-m-d H:i:s'),$table,$newTime??$d['thoiGianDen'],$id]);
    }

    // Đổi số khách hoặc giờ trên cùng mã đơn. Nếu cần bàn mới, kiểm tra lịch trước khi cập nhật; lỗi thì giữ nguyên đơn cũ.
    public function doiSoKhachNhanVien(?array $actor,string $id,array $input,string $requestedTable=''): array
    {
        $actor=$this->staff($actor);$guests=$this->guests($input);
        $rawTime=$this->text($input,'thoiGianDen',16);
        $target=$rawTime===''?null:$this->time($rawTime,'thoiGianDen');
        $version=$input['guest_revision']??null;
        if($version!==null && (!is_scalar($version)||!ctype_digit((string)$version)))
            throw new BookingError('VALIDATION_ERROR','Dữ liệu đơn không hợp lệ. Vui lòng tải lại.');
        $this->tuHuyQuaHan();$hint=$this->found($id);$this->access($hint,$actor);
        $result=$this->transaction(function()use($actor,$id,$guests,$requestedTable,$hint,$target,$version){
            $this->branch($actor['maChiNhanh'],true);
            // Theo cùng thứ tự khóa với xác nhận: ChiNhanh -> Ban -> DatBan.
            $s=$this->pdo->prepare("SELECT * FROM Ban WHERE maChiNhanh=? ORDER BY maBan FOR UPDATE");
            $s->execute([$actor['maChiNhanh']]);$tables=$s->fetchAll(\PDO::FETCH_ASSOC);
            $d=$this->found($id,true);$this->access($d,$actor);
            if(!in_array($d['trangThai'],['CHO_XAC_NHAN','DA_XAC_NHAN'],true)||$d['thoiGianKhachDen']!==null||$this->pastHold($d))
                throw new BookingError('CONFLICT','Chỉ cập nhật đơn còn hiệu lực khi khách chưa đến.',409);
            if($d['maBan']!==$hint['maBan'] || (int)$d['guestRevision']!==(int)$hint['guestRevision']
                || ($version!==null && (int)$version!==(int)$d['guestRevision']))
                throw new BookingError('CONFLICT','Đơn vừa thay đổi. Vui lòng tải lại trước khi cập nhật.',409);

            $start=$target??new \DateTimeImmutable($d['thoiGianDen'],new \DateTimeZone('Asia/Ho_Chi_Minh'));
            $startKey=$start->format('Y-m-d H:i:s');
            $timeChanged=$startKey!==$d['thoiGianDen'];
            $this->requireOpen($start);
            if($timeChanged && $start<=$this->now())
                throw new BookingError('VALIDATION_ERROR','Giờ đến mới phải ở tương lai.',422,['thoiGianDen'=>'Chọn giờ đến trong tương lai.']);
            if(!$timeChanged && $guests===(int)$d['soKhach'] && $requestedTable==='')return $d;

            if($d['trangThai']==='CHO_XAC_NHAN'){
                if($requestedTable!=='')throw new BookingError('CONFLICT','Dùng chức năng Xác nhận đặt bàn để gán bàn cho đơn đang chờ.',409);
                $this->requireAvailableBookingSlot($d['maChiNhanh'],$guests,$start);
                $this->luuSoKhach($id,$guests,$d,null,$startKey);
                return $this->found($id);
            }

            if($d['maBan']===null)throw new BookingError('CONFLICT','Đơn đã xác nhận nhưng chưa có bàn. Vui lòng tải lại.',409);
            $end=min($start->modify('+15 minutes'),$start->setTime(22,0))->format('Y-m-d H:i:s');
            $possible=[];
            foreach($tables as $b){
                if($b['trangThai']==='NGUNG'||(int)$b['sucChua']<$guests)continue;
                $table=$b['maBan'];
                if((!$timeChanged && $table===$d['maBan'])||!$this->don->coLichTrung($table,$startKey,$end,$id))$possible[$table]=$b;
            }
if (!$possible) {
                throw new BookingError('NO_AVAILABLE_TABLE','Không có bàn phù hợp ở giờ này. Đơn cũ giữ nguyên. Chọn giờ khác hoặc dùng nút Hủy đặt bàn nếu khách yêu cầu.',409);
            }
            if($requestedTable!==''&&!isset($possible[$requestedTable]))
                throw new BookingError('CONFLICT','Bàn được chọn không phù hợp; vẫn còn bàn khác. Hãy chọn lại hoặc để hệ thống chọn.',409);
            uasort($possible,fn($a,$b)=>[(int)$a['sucChua'],$a['maBan']]<=>[(int)$b['sucChua'],$b['maBan']]);
            $table=$requestedTable!==''?$requestedTable:(isset($possible[$d['maBan']])?$d['maBan']:array_key_first($possible));
            // Ghi giờ và bàn cùng một UPDATE: chưa giữ được chỗ mới thì không nhả chỗ cũ.
            if($timeChanged||$guests!==(int)$d['soKhach']||$table!==$d['maBan'])$this->luuSoKhach($id,$guests,$d,$table,$startKey);
            return $this->found($id);
        });
        return $result;
    }
}
