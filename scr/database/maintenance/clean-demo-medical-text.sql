-- Clean illustrative disclaimers and vague demo dosage text from medical records.
-- Safe to run repeatedly; this migration preserves record IDs and appointment data.
START TRANSACTION;

UPDATE hoso_benhan
SET chan_doan = NULLIF(TRIM(REPLACE(
        REPLACE(REPLACE(chan_doan, ' Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
            'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
        'Dữ liệu minh họa, không tự ý sử dụng', ''
    )), ''),
    loi_khuyen = NULLIF(TRIM(REPLACE(
        REPLACE(REPLACE(loi_khuyen, ' Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
            'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
        'Dữ liệu minh họa, không tự ý sử dụng', ''
    )), ''),
    ket_qua_xet_nghiem = NULLIF(TRIM(REPLACE(
        REPLACE(REPLACE(ket_qua_xet_nghiem, ' Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
            'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
        'Dữ liệu minh họa, không tự ý sử dụng', ''
    )), ''),
    don_thuoc = CASE
        WHEN don_thuoc LIKE '%"ten":"Nước mắt nhân tạo"%'
            THEN REPLACE(REPLACE(REPLACE(don_thuoc,
                'Dùng theo hướng dẫn của bác sĩ', 'Nhỏ 1–2 giọt mỗi bên mắt, 3–4 lần/ngày'),
                'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
                'Dữ liệu minh họa, không tự ý sử dụng', 'Theo dặn dò tại buổi khám')
        WHEN don_thuoc LIKE '%"ten":"Kem dưỡng ẩm không hương liệu"%'
            THEN REPLACE(REPLACE(REPLACE(don_thuoc,
                'Thoa theo hướng dẫn của bác sĩ', 'Thoa lớp mỏng lên vùng da khô, 2 lần/ngày'),
                'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
                'Dữ liệu minh họa, không tự ý sử dụng', 'Theo dặn dò tại buổi khám')
        WHEN don_thuoc LIKE '%"ten":"Nước súc miệng natri clorid 0,9%"%'
            THEN REPLACE(REPLACE(REPLACE(don_thuoc,
                'Súc miệng theo hướng dẫn của bác sĩ', 'Súc miệng khoảng 30 giây, 2 lần/ngày'),
                'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
                'Dữ liệu minh họa, không tự ý sử dụng', 'Không nuốt dung dịch')
        WHEN don_thuoc LIKE '%"ten":"Dung dịch natri clorid 0,9%"%'
            THEN REPLACE(REPLACE(REPLACE(don_thuoc,
                'Dùng theo hướng dẫn của bác sĩ', 'Nhỏ/rửa mũi lượng vừa đủ, 2–3 lần/ngày'),
                'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
                'Dữ liệu minh họa, không tự ý sử dụng', 'Theo dặn dò tại buổi khám')
        WHEN don_thuoc LIKE '%"ten":"Paracetamol 500 mg"%'
            THEN REPLACE(REPLACE(REPLACE(don_thuoc,
                'Dùng theo hướng dẫn của bác sĩ', '1 viên khi cần, cách nhau ít nhất 6 giờ; tối đa 6 viên/ngày'),
                'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
                'Dữ liệu minh họa, không tự ý sử dụng', 'Theo dặn dò tại buổi khám')
        ELSE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(don_thuoc,
            'Dùng theo hướng dẫn của bác sĩ', 'Liều dùng cần được bác sĩ xác nhận trước khi sử dụng'),
            'Thoa theo hướng dẫn của bác sĩ', 'Liều dùng cần được bác sĩ xác nhận trước khi sử dụng'),
            'Súc miệng theo hướng dẫn của bác sĩ', 'Liều dùng cần được bác sĩ xác nhận trước khi sử dụng'),
            'Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.', ''),
            'Dữ liệu minh họa, không tự ý sử dụng', '')
    END
WHERE chan_doan LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
   OR chan_doan LIKE '%Dữ liệu minh họa, không tự ý sử dụng%'
   OR loi_khuyen LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
   OR loi_khuyen LIKE '%Dữ liệu minh họa, không tự ý sử dụng%'
   OR ket_qua_xet_nghiem LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
   OR ket_qua_xet_nghiem LIKE '%Dữ liệu minh họa, không tự ý sử dụng%'
   OR don_thuoc LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
   OR don_thuoc LIKE '%Dữ liệu minh họa, không tự ý sử dụng%'
   OR don_thuoc LIKE '%Dùng theo hướng dẫn của bác sĩ%'
   OR don_thuoc LIKE '%Thoa theo hướng dẫn của bác sĩ%'
   OR don_thuoc LIKE '%Súc miệng theo hướng dẫn của bác sĩ%';

COMMIT;

-- Verification: both values should be zero after the migration.
SELECT
    SUM(
        COALESCE(chan_doan, '') LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
        OR COALESCE(loi_khuyen, '') LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
        OR COALESCE(ket_qua_xet_nghiem, '') LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
        OR COALESCE(don_thuoc, '') LIKE '%Dữ liệu mẫu phục vụ demo, không phải chỉ định y khoa.%'
        OR COALESCE(don_thuoc, '') LIKE '%Dữ liệu minh họa, không tự ý sử dụng%'
    ) AS records_with_demo_disclaimer,
    SUM(
        COALESCE(don_thuoc, '') LIKE '%Dùng theo hướng dẫn của bác sĩ%'
        OR COALESCE(don_thuoc, '') LIKE '%Thoa theo hướng dẫn của bác sĩ%'
        OR COALESCE(don_thuoc, '') LIKE '%Súc miệng theo hướng dẫn của bác sĩ%'
    ) AS records_with_generic_dosage
FROM hoso_benhan;
