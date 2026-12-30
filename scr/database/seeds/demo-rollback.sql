-- Remove only records created by database/seeds/demo.sql.
-- Shared specialty catalog entries/descriptions and pre-existing records are
-- intentionally preserved.
USE kham_benh;
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

DELETE FROM thongbao
WHERE dedupe_key LIKE 'DEMO-NOTI-%';

DELETE dg
FROM danhgia dg
JOIN lichhen l ON l.id = dg.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%';

DELETE r
FROM hoan_tien r
JOIN lichhen l ON l.id = r.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%';

DELETE t
FROM thanhtoan t
JOIN lichhen l ON l.id = t.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%'
   OR t.ma_giao_dich LIKE 'DEMO-TXN-%'
   OR t.ma_giao_dich LIKE 'DEMO-%';

DELETE h
FROM hoso_benhan h
JOIN lichhen l ON l.id = h.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%';

DELETE FROM lichhen
WHERE ma_lichhen LIKE 'DEMO-LH-%';

DELETE k
FROM khunggio k
JOIN bacsi b ON b.id = k.id_bacsi
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.bacsi%@demo.medbook.vn'
  AND u.username LIKE 'demo_bacsi_%';

DELETE b
FROM bacsi b
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.bacsi%@demo.medbook.vn'
  AND u.username LIKE 'demo_bacsi_%';

DELETE FROM users
WHERE email LIKE 'demo.%@demo.medbook.vn'
  AND LEFT(username, 5) = 'demo_';

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

SELECT
    (SELECT COUNT(*) FROM users WHERE email LIKE 'demo.%@demo.medbook.vn') AS remaining_demo_users,
    (SELECT COUNT(*) FROM lichhen WHERE ma_lichhen LIKE 'DEMO-LH-%') AS remaining_demo_appointments,
    (SELECT COUNT(*) FROM thanhtoan WHERE ma_giao_dich LIKE 'DEMO-%') AS remaining_demo_transactions,
    (SELECT COUNT(*) FROM thongbao WHERE dedupe_key LIKE 'DEMO-NOTI-%') AS remaining_demo_notifications;
