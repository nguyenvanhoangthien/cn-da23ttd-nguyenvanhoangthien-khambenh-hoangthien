-- Run once on databases created before the simulated payment method was added.
ALTER TABLE thanhtoan
    MODIFY phuong_thuc ENUM('tien_mat','chuyen_khoan','gia_lap','momo','vnpay','zalopay','viettelpay')
    DEFAULT 'tien_mat';
