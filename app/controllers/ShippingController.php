<?php
require_once APP_ROOT.'/app/services/ShippingService.php';
require_once APP_ROOT.'/app/core/ShippingBarcode.php';
final class ShippingController {
 private mysqli $db; private ShippingService $service; private bool $carrier;
 public function __construct(){
  $this->carrier=str_starts_with((string)($_GET['route']??''),'carrier_');
  Auth::requireRole($this->carrier?['carrier']:['admin','staff']);
  require APP_ROOT.'/database.php';$this->db=$conn;$this->service=new ShippingService($conn);
  if(!$conn->query("SHOW TABLES LIKE 'shipments'")->fetch_row()){http_response_code(503);exit('Cần chạy scripts/shipping_migration.sql trên database Flora trước khi dùng vận chuyển.');}
 }
 private function ids(): array {
  $raw=$_POST['ids']??[];if(!is_array($raw)||!$raw||count($raw)>200)throw new DomainException('Chọn từ 1 đến 200 đơn.');
  $ids=array_values(array_unique(array_map(fn($v)=>flora_catalog_integer($v),$raw)));sort($ids);return $ids;
 }
 private function text(string $key): string {return flora_catalog_text($key);}
 public function index(): void {
  $status=is_string($_GET['status']??null)?$_GET['status']:'';if(!isset(ShippingService::LABELS[$status]))$status='';
  $q=is_string($_GET['q']??null)?trim($_GET['q']):'';$q=preg_match('/^.{0,100}/us',$q,$m)?$m[0]:'';
  $from=$this->date('from');$to=$this->date('to');if($from!==''&&$to!==''&&$from>$to){http_response_code(400);exit('Khoảng ngày không hợp lệ.');}
  $rows=$this->service->list($status,$q,$from,$to,$this->carrier?(int)Auth::user()['id']:null);
  $counts=[];foreach($this->service->list('','','','',$this->carrier?(int)Auth::user()['id']:null) as $row)$counts[$row['status']]=($counts[$row['status']]??0)+1;
  $carrier=$this->carrier;$title=$carrier?'Vận chuyển Flora':'Quản lý vận chuyển';$csrf=Csrf::token();
  if($carrier){require APP_ROOT.'/app/views/layouts/header.php';}else{require APP_ROOT.'/app/views/layouts/admin_header.php';require APP_ROOT.'/app/views/layouts/admin_sidebar.php';}
  require APP_ROOT.'/app/views/shipping/index.php';
  require APP_ROOT.($carrier?'/app/views/layouts/footer.php':'/app/views/layouts/admin_footer.php');
 }
 private function date(string $key): string { $s=$_GET[$key]??'';if($s==='')return '';if(!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s)||!($d=DateTimeImmutable::createFromFormat('!Y-m-d',$s))||$d->format('Y-m-d')!==$s){http_response_code(400);exit('Ngày không hợp lệ.');}return $s; }
 public function batch(): void {
  flora_catalog_post();$ok=0;$errors=[];
  try {
   $ids=$this->ids();$action=$this->text('action');if(!in_array($action,['confirm','request'],true))throw new DomainException('Thao tác không hợp lệ.');
   $input=[];foreach(['sender_name','sender_phone','sender_address'] as $k)$input[$k]=$this->text($k);
   foreach($ids as $id)try{if($action==='confirm')(new OrderService($this->db))->changeStatus($id,(int)Auth::user()['id'],'confirmed','pending');else $this->service->act($id,(int)Auth::user()['id'],'request',$input);$ok++;}catch(DomainException $e){$errors[]='Đơn #'.$id.': '.$e->getMessage();}
  }catch(DomainException $e){$errors[]=$e->getMessage();}catch(mysqli_sql_exception $e){error_log('Shipping batch SQL '.$e->getCode());$errors[]='Lỗi lưu dữ liệu; tải lại để kiểm tra kết quả.';}
  $_SESSION['flash_message']=['type'=>$errors?'warning':'success','text'=>'Đã xử lý '.$ok.' đơn. '.implode(' ',array_slice($errors,0,6))];
  flora_catalog_redirect(($action??'')==='confirm'?'admin_orders':'admin_shipping');
 }
 public function confirmReturn(): void
 {
  flora_catalog_handle(function () {
   $result = (new OrderService($this->db))->confirmReturnedOrder(flora_catalog_id('order_id'), (int) Auth::user()['id']);
   flora_catalog_success($result['message']);
   flora_catalog_redirect('admin_shipping', ['status' => 'returned']);
  }, 'admin_shipping', ['status' => 'returned']);
 }
 public function printLabels(): void {
  flora_catalog_post();try{$ids=$this->ids();$labels=[];foreach($ids as $id){$this->service->act($id,(int)Auth::user()['id'],'print');$stmt=$this->db->prepare('SELECT s.*,o.* ,s.status shipment_status FROM shipments s JOIN orders o ON o.id=s.order_id WHERE o.id=?');$stmt->bind_param('i',$id);$stmt->execute();$o=$stmt->get_result()->fetch_assoc();$o['items']=(new OrderModel($this->db))->getOrderItems($id);$labels[]=$o;}require APP_ROOT.'/app/views/shipping/print.php';}catch(DomainException $e){http_response_code(400);echo e($e->getMessage());}
 }
 public function scan(): void {
  flora_catalog_post();try{$code=strtoupper(trim($this->text('code')));if(!preg_match('/^FL-[A-F0-9]{16}$/D',$code))throw new DomainException('Mã vận đơn không hợp lệ.');$o=$this->service->orderByCode($code);if(!$o)throw new DomainException('Không tìm thấy vận đơn.');$this->service->act((int)$o['order_id'],(int)Auth::user()['id'],'pickup');flora_catalog_success('Đã ghi nhận mã: '.$code.'. Xem trạng thái vận đơn bên dưới.');}catch(DomainException $e){$_SESSION['flash_message']=['type'=>'error','text'=>$e->getMessage()];}flora_catalog_redirect('carrier_shipping');
 }
 public function update(): void {
  flora_catalog_post();try{$action=$this->text('action');if(!in_array($action,['delivered','failed','shipping','returned'],true))throw new DomainException('Thao tác giao hàng không hợp lệ.');$this->service->act(flora_catalog_id('order_id'),(int)Auth::user()['id'],$action,['note'=>$this->text('note'),'collected'=>$this->text('collected')]);flora_catalog_success('Đã cập nhật hành trình.');}catch(DomainException $e){$_SESSION['flash_message']=['type'=>'error','text'=>$e->getMessage()];}flora_catalog_redirect('carrier_shipping');
 }
}
