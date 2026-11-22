<?php
require_once __DIR__.'/OrderService.php';
final class ShippingService
{
    public const LABELS = ['waiting'=>'Chờ lấy hàng','shipping'=>'Đang giao','delivered'=>'Giao thành công','failed'=>'Giao thất bại','returned'=>'Hoàn hàng','cancelled'=>'Đã hủy'];
    public function __construct(private mysqli $db) {}
    private function one(string $sql,string $types='',array $args=[]): ?array { $s=$this->db->prepare($sql); if($types!=='') flora_bind($s,$types,$args); $s->execute(); return $s->get_result()->fetch_assoc() ?: null; }
    private function exec(string $sql,string $types,array $args): void { $s=$this->db->prepare($sql);flora_bind($s,$types,$args);$s->execute(); }
    private function event(int $id,string $status,string $note,int $actor): void { $this->exec('INSERT INTO shipment_events(shipment_id,status,note,actor_id) VALUES(?,?,?,?)','issi',[$id,$status,$note,$actor]); }
    public function forOrder(int $id): ?array { return $this->one('SELECT * FROM shipments WHERE order_id=?','i',[$id]); }
    public function history(int $id): array { $s=$this->db->prepare('SELECT * FROM shipment_events WHERE shipment_id=? ORDER BY id');$s->bind_param('i',$id);$s->execute();return $s->get_result()->fetch_all(MYSQLI_ASSOC); }
    public function act(int $orderId,int $actorId,string $action,array $input=[]): void
    {
        for($try=0;;$try++) {
            $this->db->begin_transaction();
            try {
                $u=$this->one('SELECT role,status FROM users WHERE id=? FOR UPDATE','i',[$actorId]);
                if(!$u || $u['status']!=='active') throw new DomainException('Tài khoản không hoạt động.');
                $shop=in_array($u['role'],['staff','admin'],true);
                if(!$shop && $u['role']!=='carrier') throw new DomainException('Không có quyền vận chuyển.');
                $o=$this->one('SELECT * FROM orders WHERE id=? FOR UPDATE','i',[$orderId]);
                if(!$o) throw new DomainException('Không tìm thấy đơn.');
                $s=$this->one('SELECT * FROM shipments WHERE order_id=? FOR UPDATE','i',[$orderId]);
                if($action==='request') {
                    if(!$shop) throw new DomainException('Chỉ shop được yêu cầu lấy hàng.');
                    if($o['status']!=='confirmed') throw new DomainException('Đơn phải được xác nhận trước khi yêu cầu lấy hàng.');
                    if($o['payment_method']!=='cod' && !in_array($o['payment_status'],['paid','not_required'],true)) throw new DomainException('Đơn online chưa thanh toán.');
                    if(!$s) {
                        foreach(['sender_name'=>100,'sender_phone'=>20,'sender_address'=>500] as $key=>$max) {
                            if(!is_string($input[$key]??null) || trim($input[$key])==='' || preg_match('/^.{1,'.$max.'}$/us',trim($input[$key]))!==1) throw new DomainException('Cần nhập thông tin người gửi hợp lệ.');
                        }
                        if(!preg_match('/^[0-9+ ().-]{8,20}$/D',$input['sender_phone'])) throw new DomainException('Điện thoại người gửi không hợp lệ.');
                        $code='FL-'.strtoupper(bin2hex(random_bytes(8)));
                        $this->exec('INSERT INTO shipments(order_id,tracking_code,sender_name,sender_phone,sender_address) VALUES(?,?,?,?,?)','issss',[$orderId,$code,trim($input['sender_name']),trim($input['sender_phone']),trim($input['sender_address'])]);
                        $id=(int)$this->db->insert_id;
                        $this->event($id,'waiting','Shop yêu cầu đơn vị vận chuyển đến lấy hàng.',$actorId);
                        (new OrderStatusHistoryModel($this->db))->addHistory($orderId,'confirmed','Chờ lấy hàng. Mã vận đơn: '.$code,$actorId,'confirmed');
                    }
                } else {
                    if(!$s) throw new DomainException('Đơn chưa có vận đơn.');
                    if($action==='print') {
                        if(!$shop) throw new DomainException('Chỉ shop được mở bản in.');
                        $this->exec('UPDATE shipments SET print_opened_at=UTC_TIMESTAMP() WHERE id=?','i',[(int)$s['id']]);
                    } else {
                        if($u['role']!=='carrier') throw new DomainException('Chỉ tài khoản vận chuyển được quét/cập nhật giao hàng.');
                        if($action==='pickup') {
                            if((int)$s['carrier_id']===$actorId && $s['status']!=='waiting') { $this->db->commit();return; }
                            if($s['status']!=='waiting' || $o['status']!=='confirmed') throw new DomainException('Vận đơn không còn chờ lấy hàng.');
                            $this->exec("UPDATE shipments SET status='shipping',carrier_id=?,picked_up_at=UTC_TIMESTAMP() WHERE id=?",'ii',[$actorId,(int)$s['id']]);
                            $this->exec("UPDATE orders SET status='shipping' WHERE id=?",'i',[$orderId]);
                            (new OrderStatusHistoryModel($this->db))->addHistory($orderId,'shipping','Bên vận chuyển đã quét nhận kiện hàng.',$actorId,'confirmed');
                            $this->event((int)$s['id'],'shipping','Đã quét mã và nhận hàng tại shop.',$actorId);
                        } else {
                            if((int)$s['carrier_id']!==$actorId) throw new DomainException('Bạn không phụ trách vận đơn này.');
                            if($o['status']!=='shipping') throw new DomainException('Đơn không còn đang giao.');
                            if(!in_array($s['status'],['shipping','failed'],true)) throw new DomainException('Không thể cập nhật trạng thái này.');
                            if(!in_array($action,['delivered','failed','shipping','returned'],true)) throw new DomainException('Thao tác không hợp lệ.');
                            if($action==='shipping' && $s['status']!=='failed') throw new DomainException('Chỉ giao lại sau khi giao thất bại.');
                            if($action==='delivered') {
                                if($o['payment_method']==='cod' && (int)$o['total_amount']>0) {
                                    if(($input['collected']??'')!=='1') throw new DomainException('Cần xác nhận đã thu đủ COD.');
                                    if($o['payment_status']!=='unpaid') throw new DomainException('Trạng thái COD không hợp lệ.');
                                    (new PaymentTransactionModel($this->db))->recordCodReceipt($orderId,(int)$o['total_amount'],$actorId);
                                } elseif(!in_array($o['payment_status'],['paid','not_required'],true)) throw new DomainException('Đơn chưa thanh toán.');
                                $this->exec("UPDATE orders SET status='completed',payment_status=IF(total_amount=0,'not_required','paid'),completed_at=UTC_TIMESTAMP() WHERE id=?",'i',[$orderId]);
                                (new OrderStatusHistoryModel($this->db))->addHistory($orderId,'completed','Vận chuyển xác nhận giao thành công.',$actorId,'shipping');
                            }
                            $note=trim((string)($input['note']??''));
                            if(preg_match('/^.{0,400}$/us',$note)!==1) throw new DomainException('Ghi chú tối đa 400 ký tự.');
                            if(in_array($action,['failed','returned'],true) && $note==='') throw new DomainException('Cần ghi lý do giao thất bại hoặc hoàn hàng.');
                            $this->exec('UPDATE shipments SET status=? WHERE id=?','si',[$action,(int)$s['id']]);
                            $this->event((int)$s['id'],$action,self::LABELS[$action].($note!==''?' — '.$note:''),$actorId);
                        }
                    }
                }
                $this->db->commit();return;
            } catch(Throwable $e) { $this->db->rollback();if($e instanceof mysqli_sql_exception && in_array($e->getCode(),[1205,1213],true) && $try<2)continue;throw $e; }
        }
    }
    public function list(string $status,string $q,string $from,string $to,?int $carrier=null): array {
        $sql="SELECT s.*,o.order_code,o.recipient_name,o.recipient_phone,o.shipping_address,o.payment_status,o.payment_method,o.total_amount,o.status order_status,(SELECT SUM(quantity) FROM order_items WHERE order_id=o.id) quantity FROM shipments s JOIN orders o ON o.id=s.order_id WHERE (?='' OR s.status=?) AND (?='' OR s.tracking_code LIKE ? OR o.order_code LIKE ? OR o.recipient_name LIKE ? OR o.recipient_phone LIKE ?) AND (?='' OR s.created_at>=?) AND (?='' OR s.created_at<DATE_ADD(?,INTERVAL 1 DAY))";
        $like='%'.$q.'%';$a=[$status,$status,$q,$like,$like,$like,$like,$from,$from,$to,$to];$types=str_repeat('s',11);
        if($carrier!==null){$sql.=" AND (s.status='waiting' OR s.carrier_id=?)";$a[]=$carrier;$types.='i';}
        $sql.=' ORDER BY s.id DESC LIMIT 200';$s=$this->db->prepare($sql);flora_bind($s,$types,$a);$s->execute();return $s->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function orderByCode(string $code): ?array { return $this->one('SELECT order_id FROM shipments WHERE tracking_code=?','s',[$code]); }
}
