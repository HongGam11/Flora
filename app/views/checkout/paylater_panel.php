<?php
/** @var int $payLaterTotal @var int $term */
$schedule = CheckoutService::payLaterSchedule($payLaterTotal, $term);
$titleTag = !empty($payLaterPage) ? 'h1' : 'h2';
?>
<div class="flora-paylater" role="region" aria-labelledby="flora-paylater-title" data-total="<?= $payLaterTotal ?>">
    <div class="flora-paylater-heading">
        <<?= $titleTag ?> id="flora-paylater-title">Ví trả sau <em>Flora</em></<?= $titleTag ?>>
        <p class="flora-paylater-notice"><strong>Chỉ là mô phỏng.</strong> Không thu tiền thật, không mở ví và không phát sinh khoản nợ.</p>
    </div>
    <dl class="flora-paylater-facts">
        <div><dt>Chọn kỳ hạn</dt><dd>Từ 2 đến 12 tháng</dd></div>
        <div><dt>Phí mô phỏng</dt><dd>0₫</dd></div>
        <div><dt>Lãi mô phỏng</dt><dd>0%</dd></div>
        <div><dt>Thời hạn xác nhận</dt><dd><?= CheckoutService::ONLINE_PAYMENT_TTL_MINUTES ?> phút từ lúc đặt</dd></div>
    </dl>
    <div class="flora-paylater-calculator">
        <div>
            <p class="flora-paylater-bill">Hóa đơn của bạn <strong><?= flora_money($payLaterTotal) ?></strong></p>
            <fieldset class="flora-paylater-terms">
                <legend>Kỳ hạn trả góp</legend>
                <div>
                    <?php foreach (CheckoutService::PAYLATER_TERMS as $months): ?>
                        <label>
                            <input type="radio" name="paylater_term" value="<?= $months ?>" <?= $months === $term ? 'checked' : '' ?>>
                            <span><?= $months ?> tháng</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        </div>
        <div class="flora-paylater-estimate" aria-live="polite">
            <span>Tiền góp mỗi tháng</span>
            <strong class="flora-paylater-monthly"><?= flora_money($schedule[0]) ?></strong>
            <small>Dư do làm tròn được tính vào kỳ cuối.</small>
            <dl><div><dt>Phí</dt><dd>0₫</dd></div><div><dt>Tổng trả góp</dt><dd><?= flora_money($payLaterTotal) ?></dd></div></dl>
        </div>
    </div>
    <details class="flora-paylater-schedule">
        <summary>Xem lịch trả góp minh họa</summary>
        <ol>
            <?php foreach ($schedule as $index => $amount): ?>
                <li>Kỳ <?= $index + 1 ?><strong><?= flora_money($amount) ?></strong></li>
            <?php endforeach; ?>
        </ol>
    </details>
</div>
