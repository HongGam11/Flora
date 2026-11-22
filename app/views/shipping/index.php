<link rel="stylesheet" href="assets/css/shipping.css">
<section class="flora-shipping">
<h1><?= e($title) ?></h1><p>Flora Delivery — vận chuyển mô phỏng. Thông tin cập nhật đồng bộ khi tải lại trang.</p>
<?php if($carrier): ?>
<p><a href="index.php?route=login">Tài khoản</a> · <a href="index.php?route=change_password">Đổi mật khẩu</a></p>
<form method="post" action="index.php?route=carrier_shipping_scan" class="ship-scan" data-scan-form>
<input type="hidden" name="csrf_token" value="<?=e($csrf)?>">
<label>Mã nhận kiện hàng<input name="code" required maxlength="40" placeholder="Quét mã vạch hoặc nhập mã FL-…" autocomplete="off" data-scan-code></label>
<button type="submit">Nhận kiện theo mã</button><button type="button" data-camera-start>Quét bằng camera</button><button type="button" data-camera-stop hidden>Dừng camera</button>
<video data-camera-video playsinline muted hidden></video><p data-camera-message aria-live="polite"></p>
</form>
<?php endif; ?>
<nav class="ship-tabs" aria-label="Trạng thái vận chuyển">
<a href="index.php?route=<?= $carrier?'carrier_shipping':'admin_shipping' ?>" <?= $status===''?'aria-current="page"':'' ?>>Tất cả (<?= (int)array_sum($counts) ?>)</a>
<?php foreach(ShippingService::LABELS as $key=>$label): ?><a href="index.php?<?=e(http_build_query(['route'=>$carrier?'carrier_shipping':'admin_shipping','status'=>$key,'q'=>$q,'from'=>$from,'to'=>$to]))?>" <?= $status===$key?'aria-current="page"':'' ?>><?=e($label)?> (<?= (int)($counts[$key]??0) ?>)</a><?php endforeach; ?>
</nav>
<form method="get" class="ship-filter"><input type="hidden" name="route" value="<?= $carrier?'carrier_shipping':'admin_shipping' ?>"><input type="hidden" name="status" value="<?=e($status)?>">
<label>Tìm vận đơn/người nhận<input name="q" value="<?=e($q)?>" maxlength="100"></label><label>Từ ngày (UTC)<input type="date" name="from" value="<?=e($from)?>"></label><label>Đến ngày (UTC)<input type="date" name="to" value="<?=e($to)?>"></label><button>Lọc</button>
</form><p>Tối đa 200 vận đơn mới nhất. Chọn tất cả chỉ chọn các dòng đang hiển thị. Số trên tab tính tối đa 200 vận đơn mới nhất.</p>
<?php if(!$carrier): ?><form method="post" action="index.php?route=admin_shipping_print" target="_blank" data-selection-form><input type="hidden" name="csrf_token" value="<?=e($csrf)?>"><button>In phiếu các đơn đã chọn</button><?php endif; ?>
<div class="ship-scroll"><table><thead><tr><?php if(!$carrier): ?><th><input type="checkbox" data-select-all aria-label="Chọn tất cả đơn đang hiển thị"></th><?php endif; ?><th>Vận đơn</th><th>Người nhận</th><th>Địa chỉ nhận</th><th>Hàng hóa</th><th>Thu hộ COD</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr>
<?php if(!$carrier): ?><td><input type="checkbox" name="ids[]" value="<?= (int)$row['order_id'] ?>" data-select-row aria-label="Chọn <?=e($row['order_code'])?>"></td><?php endif; ?>
<td><strong><?=e($row['tracking_code'])?></strong><br><?=e($row['order_code'])?><br><span class="ship-status"><?=e(ShippingService::LABELS[$row['status']])?></span><br><small><?= $row['print_opened_at']?'Đã mở bản in':'Chưa mở bản in' ?></small></td>
<td><?=e($row['recipient_name'])?><br><?=e($row['recipient_phone'])?></td><td><?=e($row['shipping_address'])?><?php if($carrier && $row['status']==='waiting'): ?><hr>Lấy tại: <?=e($row['sender_name'])?> · <?=e($row['sender_phone'])?><br><?=e($row['sender_address'])?><?php endif; ?></td>
<td><?= (int)$row['quantity'] ?> sản phẩm</td><td><?=flora_money($row['payment_method']==='cod'&&$row['payment_status']==='unpaid'?$row['total_amount']:0)?></td>
<td><?php if(!$carrier): ?><a href="index.php?route=admin_orders_detail&amp;id=<?= (int)$row['order_id'] ?>">Chi tiết đơn</a><br><button name="ids[]" value="<?= (int)$row['order_id'] ?>" type="submit" data-print-one>In phiếu</button>
<?php if ($row['status'] === 'returned' && $row['order_status'] === 'shipping'): ?>
    <button type="submit" name="order_id" value="<?= (int) $row['order_id'] ?>" data-confirm-return
        formaction="index.php?route=admin_shipping_return" formtarget="_self">Xác nhận đã nhận hàng hoàn</button>
<?php elseif ($row['status'] === 'returned'): ?>
    <small>Đã xử lý hàng hoàn.</small>
<?php endif; ?>
<?php elseif((int)$row['carrier_id']===(int)Auth::user()['id'] && in_array($row['status'],['shipping','failed'],true)): ?>
<form method="post" action="index.php?route=carrier_shipping_update"><input type="hidden" name="csrf_token" value="<?=e($csrf)?>"><input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
<select name="action"><option value="delivered">Giao thành công</option><option value="failed">Giao thất bại</option><option value="returned">Hoàn hàng</option><?php if($row['status']==='failed'): ?><option value="shipping">Giao lại</option><?php endif; ?></select>
<input name="note" maxlength="400" placeholder="Ghi chú/lý do"><label><input type="checkbox" name="collected" value="1"> Đã thu đủ COD (nếu có)</label><button>Cập nhật</button></form>
<?php else: ?>Quét mã trên kiện hàng để nhận.<?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7">Không có vận đơn phù hợp.</td></tr><?php endif; ?>
</tbody></table></div><?php if(!$carrier): ?></form><?php endif; ?>
<?php if(!$carrier): ?><p><a href="index.php?route=admin_orders">Chọn đơn để xác nhận/yêu cầu lấy hàng</a></p><p>Khi đã nhận lại kiện hoàn, cửa hàng xác nhận để đóng đơn và hoàn tồn kho. Với đơn đã trả tiền, admin xử lý hoàn tiền mô phỏng trong chi tiết đơn.</p><?php endif; ?>
</section><script src="assets/js/shipping.js" defer></script>
