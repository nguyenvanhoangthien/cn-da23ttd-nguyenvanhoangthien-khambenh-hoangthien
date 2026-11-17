ALTER TABLE thanhtoan
    MODIFY phuong_thuc ENUM('tien_mat','chuyen_khoan','momo','vnpay','zalopay','viettelpay')
    DEFAULT 'tien_mat';
