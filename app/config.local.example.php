<?php
// Sao chép thành config.local.php trên máy chạy Flora rồi thay các giá trị.
putenv('SEPAY_WEBHOOK_SECRET=THAY_KHOA_WEBHOOK');
putenv('SEPAY_ACCOUNT_NUMBER=THAY_SO_TAI_KHOAN');
putenv('SEPAY_GATEWAY=THAY_TEN_GATEWAY');
// Dùng đúng mã ngân hàng VietQR và tên chủ tài khoản.
putenv('SEPAY_QR_BANK=THAY_MA_NGAN_HANG');
putenv('SEPAY_ACCOUNT_NAME=THAY_TEN_CHU_TAI_KHOAN');
