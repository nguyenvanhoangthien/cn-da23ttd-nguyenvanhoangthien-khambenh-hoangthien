-- Optional MedBook demo data. Run after database/schema.sql.
-- Demo account password: Demo@123 (bcrypt).
-- Every date is based on CURDATE(); demo accounts use @demo.medbook.vn and
-- demo appointments/transactions use the DEMO prefix.
USE kham_benh;
SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS tmp_demo_specialties;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_doctors;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_patients;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_numbers;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_appointments;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_weekdays;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_sessions;

CREATE TEMPORARY TABLE tmp_demo_specialties (
    ten VARCHAR(200) PRIMARY KEY,
    icon VARCHAR(100) NOT NULL,
    mo_ta TEXT NOT NULL,
    benh_thuong_gap TEXT NOT NULL,
    khi_nao_nen_kham TEXT NOT NULL,
    dich_vu TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tmp_demo_specialties VALUES
('Cơ xương khớp', 'fa-bone',
 'Khám và chăm sóc các vấn đề về xương, khớp, cơ và mô liên kết. Bác sĩ đánh giá triệu chứng, khả năng vận động và tư vấn hướng chăm sóc phù hợp.',
 CONCAT('Thoái hóa khớp', CHAR(10), 'Đau cổ vai gáy, đau thắt lưng', CHAR(10), 'Viêm khớp dạng thấp', CHAR(10), 'Gout', CHAR(10), 'Loãng xương'),
 CONCAT('Đau hoặc sưng khớp kéo dài', CHAR(10), 'Cứng khớp, hạn chế vận động', CHAR(10), 'Đau lưng hoặc cổ tái phát', CHAR(10), 'Đau sau chấn thương'),
 CONCAT('Khám đau cơ, xương, khớp', CHAR(10), 'Đánh giá tầm vận động', CHAR(10), 'Tư vấn vận động và phục hồi chức năng', CHAR(10), 'Đánh giá kết quả chẩn đoán hình ảnh')),
('Da liễu', 'fa-hand-dots',
 'Khám và chăm sóc các vấn đề ở da, tóc và móng. Bác sĩ đánh giá biểu hiện trên da và tư vấn cách chăm sóc phù hợp.',
 CONCAT('Mụn trứng cá', CHAR(10), 'Viêm da cơ địa', CHAR(10), 'Viêm da tiếp xúc', CHAR(10), 'Nấm da', CHAR(10), 'Rụng tóc'),
 CONCAT('Phát ban hoặc ngứa kéo dài', CHAR(10), 'Tổn thương da lan rộng hoặc tái phát', CHAR(10), 'Nốt ruồi thay đổi kích thước hoặc màu sắc', CHAR(10), 'Rụng tóc nhiều bất thường'),
 CONCAT('Khám và tư vấn bệnh da liễu', CHAR(10), 'Đánh giá tổn thương da', CHAR(10), 'Tư vấn chăm sóc da và tóc', CHAR(10), 'Theo dõi đáp ứng chăm sóc')),
('Mắt', 'fa-eye',
 'Chăm sóc sức khỏe mắt và thị lực ở mọi lứa tuổi. Bác sĩ thăm khám, đánh giá triệu chứng và tư vấn theo tình trạng cụ thể.',
 CONCAT('Tật khúc xạ', CHAR(10), 'Viêm kết mạc', CHAR(10), 'Khô mắt', CHAR(10), 'Đục thủy tinh thể', CHAR(10), 'Glôcôm'),
 CONCAT('Nhìn mờ hoặc thay đổi thị lực', CHAR(10), 'Đau, đỏ mắt hoặc chảy ghèn kéo dài', CHAR(10), 'Chói sáng, nhìn quầng quanh đèn', CHAR(10), 'Chấn thương hoặc dị vật vào mắt'),
 CONCAT('Khám mắt và đo thị lực', CHAR(10), 'Đánh giá tật khúc xạ', CHAR(10), 'Khám mắt định kỳ', CHAR(10), 'Tư vấn chăm sóc và theo dõi mắt')),
('Nhi khoa', 'fa-baby',
 'Chăm sóc sức khỏe trẻ em từ sơ sinh đến tuổi vị thành niên. Bác sĩ thăm khám theo độ tuổi và tư vấn cho gia đình.',
 CONCAT('Sốt và nhiễm siêu vi', CHAR(10), 'Viêm đường hô hấp', CHAR(10), 'Rối loạn tiêu hóa', CHAR(10), 'Dị ứng ở trẻ', CHAR(10), 'Vấn đề dinh dưỡng'),
 CONCAT('Trẻ sốt hoặc ho kéo dài', CHAR(10), 'Bỏ bú, ăn uống kém hoặc nôn ói nhiều', CHAR(10), 'Có dấu hiệu mất nước', CHAR(10), 'Cần khám sức khỏe định kỳ'),
 CONCAT('Khám bệnh nhi khoa', CHAR(10), 'Theo dõi tăng trưởng và dinh dưỡng', CHAR(10), 'Tư vấn chăm sóc trẻ theo độ tuổi', CHAR(10), 'Tư vấn lịch tiêm chủng')),
('Nội khoa', 'fa-heart-pulse',
 'Khám tổng quát và chăm sóc nhiều vấn đề sức khỏe thường gặp ở người lớn. Bác sĩ đánh giá triệu chứng, tiền sử và tư vấn bước chăm sóc tiếp theo.',
 CONCAT('Tăng huyết áp', CHAR(10), 'Đái tháo đường', CHAR(10), 'Rối loạn mỡ máu', CHAR(10), 'Bệnh dạ dày', CHAR(10), 'Nhiễm khuẩn thường gặp'),
 CONCAT('Triệu chứng kéo dài hoặc tái diễn', CHAR(10), 'Cần kiểm tra sức khỏe định kỳ', CHAR(10), 'Cần theo dõi bệnh mạn tính', CHAR(10), 'Đang dùng nhiều loại thuốc'),
 CONCAT('Khám nội khoa tổng quát', CHAR(10), 'Theo dõi bệnh mạn tính', CHAR(10), 'Đánh giá nguy cơ sức khỏe', CHAR(10), 'Tư vấn xét nghiệm và theo dõi')),
('Răng hàm mặt', 'fa-tooth',
 'Chăm sóc răng, nướu, hàm và các mô liên quan trong khoang miệng. Bác sĩ thăm khám và tư vấn phương án phù hợp với tình trạng răng miệng.',
 CONCAT('Sâu răng', CHAR(10), 'Viêm nướu, viêm nha chu', CHAR(10), 'Răng khôn gây đau', CHAR(10), 'Răng nhạy cảm', CHAR(10), 'Lệch khớp cắn'),
 CONCAT('Đau răng hoặc ê buốt kéo dài', CHAR(10), 'Nướu sưng hoặc chảy máu', CHAR(10), 'Đau vùng răng khôn', CHAR(10), 'Cần kiểm tra răng miệng định kỳ'),
 CONCAT('Khám và tư vấn răng miệng', CHAR(10), 'Đánh giá răng và nướu', CHAR(10), 'Tư vấn vệ sinh răng miệng', CHAR(10), 'Tư vấn điều trị và chăm sóc răng')),
('Sản phụ khoa', 'fa-venus',
 'Chăm sóc sức khỏe sinh sản, phụ khoa và thai kỳ. Bác sĩ thăm khám, tư vấn theo độ tuổi và nhu cầu sức khỏe.',
 CONCAT('Rối loạn kinh nguyệt', CHAR(10), 'Viêm nhiễm phụ khoa', CHAR(10), 'U xơ tử cung', CHAR(10), 'U nang buồng trứng', CHAR(10), 'Vấn đề sức khỏe thai kỳ'),
 CONCAT('Đau bụng dưới hoặc ra huyết bất thường', CHAR(10), 'Khí hư thay đổi, ngứa hoặc đau', CHAR(10), 'Trễ kinh hoặc cần tư vấn kế hoạch hóa', CHAR(10), 'Cần khám và theo dõi thai kỳ'),
 CONCAT('Khám phụ khoa', CHAR(10), 'Tư vấn sức khỏe sinh sản', CHAR(10), 'Tư vấn và theo dõi thai kỳ', CHAR(10), 'Tư vấn kế hoạch hóa gia đình')),
('Tai mũi họng', 'fa-ear-listen',
 'Khám các vấn đề ở tai, mũi, họng và đường hô hấp trên. Bác sĩ đánh giá triệu chứng và tư vấn cách theo dõi, chăm sóc.',
 CONCAT('Viêm mũi dị ứng', CHAR(10), 'Viêm xoang', CHAR(10), 'Viêm họng', CHAR(10), 'Viêm tai giữa', CHAR(10), 'Amidan viêm'),
 CONCAT('Đau tai hoặc nghe kém kéo dài', CHAR(10), 'Nghẹt mũi, đau vùng mặt dai dẳng', CHAR(10), 'Đau họng hoặc khàn tiếng kéo dài', CHAR(10), 'Viêm tái phát nhiều lần'),
 CONCAT('Khám tai, mũi, họng', CHAR(10), 'Đánh giá triệu chứng đường hô hấp trên', CHAR(10), 'Tư vấn chăm sóc và theo dõi', CHAR(10), 'Tư vấn kiểm tra chuyên sâu khi cần')),
('Thần kinh', 'fa-brain',
 'Đánh giá và chăm sóc các rối loạn của não, tủy sống và hệ thần kinh. Bác sĩ thăm khám triệu chứng, tiền sử và chức năng thần kinh.',
 CONCAT('Đau đầu, đau nửa đầu', CHAR(10), 'Rối loạn tiền đình', CHAR(10), 'Rối loạn giấc ngủ', CHAR(10), 'Đau thần kinh ngoại biên'),
 CONCAT('Đau đầu tái diễn hoặc kéo dài', CHAR(10), 'Tê bì tay chân', CHAR(10), 'Chóng mặt, mất thăng bằng', CHAR(10), 'Cần đánh giá triệu chứng thần kinh'),
 CONCAT('Khám và đánh giá thần kinh', CHAR(10), 'Đánh giá đau đầu và chóng mặt', CHAR(10), 'Theo dõi triệu chứng thần kinh', CHAR(10), 'Tư vấn kiểm tra chuyên sâu khi cần')),
('Tim mạch', 'fa-heart',
 'Chăm sóc tim và hệ tuần hoàn, bao gồm đánh giá triệu chứng và nguy cơ tim mạch. Bác sĩ tư vấn theo tiền sử và kết quả thăm khám.',
 CONCAT('Tăng huyết áp', CHAR(10), 'Rối loạn nhịp tim', CHAR(10), 'Bệnh mạch vành', CHAR(10), 'Suy tim', CHAR(10), 'Rối loạn mỡ máu'),
 CONCAT('Đau hoặc tức ngực', CHAR(10), 'Hồi hộp, tim đập bất thường', CHAR(10), 'Khó thở khi gắng sức', CHAR(10), 'Cần theo dõi huyết áp hoặc bệnh tim mạch'),
 CONCAT('Khám và đánh giá tim mạch', CHAR(10), 'Theo dõi huyết áp', CHAR(10), 'Đánh giá nguy cơ tim mạch', CHAR(10), 'Tư vấn theo dõi và chăm sóc'));

CREATE TEMPORARY TABLE tmp_demo_doctors (
    seq INT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    fullname VARCHAR(200) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    gender ENUM('Nam','Nữ','Khác') NOT NULL,
    specialty VARCHAR(200) NOT NULL,
    hoc_vi VARCHAR(100) NOT NULL,
    kinh_nghiem INT NOT NULL,
    gia_kham DECIMAL(12,0) NOT NULL,
    mo_ta TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tmp_demo_doctors VALUES
(1,'demo_bacsi_01','demo.bacsi01@demo.medbook.vn','Lê Minh Phúc','0967000001','Nam','Cơ xương khớp','ThS. Y khoa',12,250000,'Bác sĩ thăm khám các vấn đề cơ xương khớp thường gặp. Tư vấn vận động, chăm sóc và theo dõi phù hợp với từng người bệnh.'),
(2,'demo_bacsi_02','demo.bacsi02@demo.medbook.vn','Trần Quốc Bảo','0967000002','Nam','Cơ xương khớp','BS CKI',8,260000,'Bác sĩ có kinh nghiệm chăm sóc đau lưng, đau khớp và hạn chế vận động. Luôn giải thích rõ kế hoạch theo dõi và chăm sóc tại nhà.'),
(3,'demo_bacsi_03','demo.bacsi03@demo.medbook.vn','Nguyễn Thị Thanh Hương','0967000003','Nữ','Da liễu','BS CKI',10,270000,'Bác sĩ thăm khám các vấn đề thường gặp về da, tóc và móng. Tư vấn chăm sóc da an toàn, phù hợp với tình trạng cụ thể.'),
(4,'demo_bacsi_04','demo.bacsi04@demo.medbook.vn','Phạm Ngọc Mai','0967000004','Nữ','Da liễu','ThS. Y khoa',7,280000,'Bác sĩ tư vấn chăm sóc các tình trạng da thường gặp và cách theo dõi tại nhà. Chú trọng lắng nghe tiền sử và thói quen chăm sóc da.'),
(5,'demo_bacsi_05','demo.bacsi05@demo.medbook.vn','Võ Hoàng Long','0967000005','Nam','Mắt','ThS. Y khoa',15,290000,'Bác sĩ thăm khám sức khỏe mắt và đánh giá thị lực. Hướng dẫn chăm sóc mắt, nghỉ ngơi hợp lý và theo dõi khi triệu chứng thay đổi.'),
(6,'demo_bacsi_06','demo.bacsi06@demo.medbook.vn','Đặng Thị Thu Hà','0967000006','Nữ','Mắt','BS CKI',6,300000,'Bác sĩ có kinh nghiệm khám các vấn đề mắt thường gặp ở nhiều lứa tuổi. Tư vấn rõ ràng về chăm sóc và lịch kiểm tra phù hợp.'),
(7,'demo_bacsi_07','demo.bacsi07@demo.medbook.vn','Nguyễn Khánh Linh','0967000007','Nữ','Nhi khoa','BS CKI',9,310000,'Bác sĩ chăm sóc sức khỏe trẻ em và tư vấn cho gia đình theo độ tuổi. Thăm khám nhẹ nhàng, giải thích dễ hiểu và thực tế.'),
(8,'demo_bacsi_08','demo.bacsi08@demo.medbook.vn','Trương Minh Tâm','0967000008','Nam','Nhi khoa','ThS. Y khoa',13,320000,'Bác sĩ theo dõi các bệnh lý nhi khoa thường gặp và tăng trưởng của trẻ. Đồng hành cùng gia đình trong việc chăm sóc sức khỏe hằng ngày.'),
(9,'demo_bacsi_09','demo.bacsi09@demo.medbook.vn','Phan Thị Ngọc Anh','0967000009','Nữ','Nội khoa','ThS. Y khoa',16,330000,'Bác sĩ khám nội khoa tổng quát và theo dõi sức khỏe người trưởng thành. Tư vấn điều chỉnh thói quen và kế hoạch tái khám phù hợp.'),
(10,'demo_bacsi_10','demo.bacsi10@demo.medbook.vn','Lê Quốc Trung','0967000010','Nam','Nội khoa','BS CKII',20,340000,'Bác sĩ có kinh nghiệm chăm sóc các vấn đề nội khoa thường gặp. Đánh giá triệu chứng và giải thích hướng theo dõi sức khỏe dễ hiểu.'),
(11,'demo_bacsi_11','demo.bacsi11@demo.medbook.vn','Hồ Minh Tân','0967000011','Nam','Răng hàm mặt','BS CKI',11,350000,'Bác sĩ khám và tư vấn sức khỏe răng miệng. Hướng dẫn vệ sinh răng, chăm sóc nướu và theo dõi các triệu chứng thường gặp.'),
(12,'demo_bacsi_12','demo.bacsi12@demo.medbook.vn','Nguyễn Thùy Dương','0967000012','Nữ','Răng hàm mặt','ThS. Y khoa',8,360000,'Bác sĩ thăm khám răng, nướu và khớp cắn. Tư vấn phương án chăm sóc phù hợp, chú trọng sự thoải mái và dễ hiểu cho người bệnh.'),
(13,'demo_bacsi_13','demo.bacsi13@demo.medbook.vn','Trần Ngọc Ánh','0967000013','Nữ','Sản phụ khoa','BS CKI',14,370000,'Bác sĩ tư vấn sức khỏe phụ khoa và sinh sản theo nhu cầu từng người. Thăm khám cẩn trọng, tôn trọng riêng tư và giải thích rõ ràng.'),
(14,'demo_bacsi_14','demo.bacsi14@demo.medbook.vn','Võ Thị Bích Ngọc','0967000014','Nữ','Sản phụ khoa','ThS. Y khoa',9,380000,'Bác sĩ chăm sóc sức khỏe phụ nữ và theo dõi thai kỳ. Tư vấn dựa trên thông tin thăm khám và khuyến nghị chuyên môn phù hợp.'),
(15,'demo_bacsi_15','demo.bacsi15@demo.medbook.vn','Bùi Thành Đạt','0967000015','Nam','Tai mũi họng','BS CKI',17,390000,'Bác sĩ thăm khám các vấn đề tai, mũi, họng thường gặp. Tư vấn chăm sóc đường hô hấp trên và cách theo dõi triệu chứng.'),
(16,'demo_bacsi_16','demo.bacsi16@demo.medbook.vn','Phạm Minh Châu','0967000016','Nữ','Tai mũi họng','ThS. Y khoa',5,400000,'Bác sĩ có kinh nghiệm chăm sóc các vấn đề tai mũi họng ở trẻ em và người lớn. Luôn đưa ra hướng dẫn theo dõi cụ thể, dễ áp dụng.'),
(17,'demo_bacsi_17','demo.bacsi17@demo.medbook.vn','Lâm Quốc Huy','0967000017','Nam','Thần kinh','BS CKII',18,410000,'Bác sĩ đánh giá các triệu chứng đau đầu, chóng mặt và tê bì thường gặp. Tư vấn theo dõi và kiểm tra thêm khi có chỉ định phù hợp.'),
(18,'demo_bacsi_18','demo.bacsi18@demo.medbook.vn','Đỗ Thị Hồng','0967000018','Nữ','Thần kinh','ThS. Y khoa',12,420000,'Bác sĩ thăm khám các vấn đề thần kinh và giấc ngủ. Chú trọng khai thác triệu chứng, tiền sử và hướng dẫn theo dõi an toàn.'),
(19,'demo_bacsi_19','demo.bacsi19@demo.medbook.vn','Nguyễn Thanh Tùng','0967000019','Nam','Tim mạch','TS. Y khoa',22,430000,'Bác sĩ thăm khám và theo dõi sức khỏe tim mạch. Tư vấn kiểm soát yếu tố nguy cơ, lối sống và kế hoạch tái khám phù hợp.'),
(20,'demo_bacsi_20','demo.bacsi20@demo.medbook.vn','Huỳnh Thị Mỹ Duyên','0967000020','Nữ','Tim mạch','BS CKII',15,440000,'Bác sĩ có kinh nghiệm đánh giá huyết áp và các triệu chứng tim mạch thường gặp. Giải thích kết quả thăm khám rõ ràng, hướng dẫn chăm sóc thiết thực.');

CREATE TEMPORARY TABLE tmp_demo_patients (
    seq INT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    fullname VARCHAR(200) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    gender ENUM('Nam','Nữ','Khác') NOT NULL,
    ngaysinh DATE NOT NULL,
    diachi VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tmp_demo_patients VALUES
(1,'demo_benhnhan_01','demo.benhnhan01@demo.medbook.vn','Nguyễn Thị Minh Châu','0917000001','Nữ','1991-04-12','Phường 1, thành phố Trà Vinh, Trà Vinh'),
(2,'demo_benhnhan_02','demo.benhnhan02@demo.medbook.vn','Trần Văn Quốc Hưng','0917000002','Nam','1987-09-23','Phường 5, thành phố Trà Vinh, Trà Vinh'),
(3,'demo_benhnhan_03','demo.benhnhan03@demo.medbook.vn','Lê Thị Ngọc Lan','0917000003','Nữ','1995-02-08','Phường 7, thành phố Trà Vinh, Trà Vinh'),
(4,'demo_benhnhan_04','demo.benhnhan04@demo.medbook.vn','Phạm Minh Khang','0917000004','Nam','2000-11-17','Phường 8, thành phố Trà Vinh, Trà Vinh'),
(5,'demo_benhnhan_05','demo.benhnhan05@demo.medbook.vn','Võ Thị Thuỳ Dung','0917000005','Nữ','1993-07-26','Xã Long Đức, thành phố Trà Vinh, Trà Vinh'),
(6,'demo_benhnhan_06','demo.benhnhan06@demo.medbook.vn','Nguyễn Hoàng Nam','0917000006','Nam','1989-12-05','Thị trấn Càng Long, huyện Càng Long, Trà Vinh'),
(7,'demo_benhnhan_07','demo.benhnhan07@demo.medbook.vn','Đặng Thị Bảo Trân','0917000007','Nữ','1998-03-19','Thị trấn Cầu Kè, huyện Cầu Kè, Trà Vinh'),
(8,'demo_benhnhan_08','demo.benhnhan08@demo.medbook.vn','Bùi Quốc Bảo','0917000008','Nam','1992-06-11','Thị trấn Tiểu Cần, huyện Tiểu Cần, Trà Vinh'),
(9,'demo_benhnhan_09','demo.benhnhan09@demo.medbook.vn','Phan Thị Mỹ Linh','0917000009','Nữ','2001-01-30','Phường 1, thành phố Vĩnh Long, Vĩnh Long'),
(10,'demo_benhnhan_10','demo.benhnhan10@demo.medbook.vn','Lâm Minh Tuấn','0917000010','Nam','1985-05-14','Phường 2, thành phố Vĩnh Long, Vĩnh Long'),
(11,'demo_benhnhan_11','demo.benhnhan11@demo.medbook.vn','Huỳnh Ngọc Hân','0917000011','Nữ','1996-10-02','Phường 4, thành phố Vĩnh Long, Vĩnh Long'),
(12,'demo_benhnhan_12','demo.benhnhan12@demo.medbook.vn','Đỗ Thành Đạt','0917000012','Nam','1990-08-21','Phường 8, thành phố Vĩnh Long, Vĩnh Long'),
(13,'demo_benhnhan_13','demo.benhnhan13@demo.medbook.vn','Nguyễn Thị Kim Ngân','0917000013','Nữ','1999-04-06','Phường 9, thành phố Vĩnh Long, Vĩnh Long'),
(14,'demo_benhnhan_14','demo.benhnhan14@demo.medbook.vn','Trương Gia Bảo','0917000014','Nam','2003-02-27','Thị trấn Long Hồ, huyện Long Hồ, Vĩnh Long'),
(15,'demo_benhnhan_15','demo.benhnhan15@demo.medbook.vn','Phạm Thị Thanh Tuyền','0917000015','Nữ','1988-12-13','Thị trấn Mang Thít, huyện Mang Thít, Vĩnh Long'),
(16,'demo_benhnhan_16','demo.benhnhan16@demo.medbook.vn','Lê Minh Trí','0917000016','Nam','1994-09-09','Phường Ninh Kiều, quận Ninh Kiều, Cần Thơ'),
(17,'demo_benhnhan_17','demo.benhnhan17@demo.medbook.vn','Võ Thị Ánh Tuyết','0917000017','Nữ','1997-06-18','Phường An Bình, quận Ninh Kiều, Cần Thơ'),
(18,'demo_benhnhan_18','demo.benhnhan18@demo.medbook.vn','Nguyễn Quốc Thịnh','0917000018','Nam','1986-03-24','Phường Cái Khế, quận Ninh Kiều, Cần Thơ'),
(19,'demo_benhnhan_19','demo.benhnhan19@demo.medbook.vn','Đinh Thị Hồng Nhung','0917000019','Nữ','2002-07-15','Phường Xuân Khánh, quận Ninh Kiều, Cần Thơ'),
(20,'demo_benhnhan_20','demo.benhnhan20@demo.medbook.vn','Cao Nhật Minh','0917000020','Nam','1993-11-01','Phường An Khánh, quận Ninh Kiều, Cần Thơ'),
(21,'demo_benhnhan_21','demo.benhnhan21@demo.medbook.vn','Trần Thị Diễm My','0917000021','Nữ','1990-02-16','Phường Long Tuyền, quận Bình Thủy, Cần Thơ'),
(22,'demo_benhnhan_22','demo.benhnhan22@demo.medbook.vn','Hồ Minh Nhật','0917000022','Nam','2004-10-29','Phường Trà An, quận Bình Thủy, Cần Thơ'),
(23,'demo_benhnhan_23','demo.benhnhan23@demo.medbook.vn','Mai Thị Phương Thảo','0917000023','Nữ','1984-05-20','Thị trấn Châu Thành, huyện Châu Thành, Trà Vinh'),
(24,'demo_benhnhan_24','demo.benhnhan24@demo.medbook.vn','Dương Hoàng Phúc','0917000024','Nam','1996-08-04','Thị trấn Trà Ôn, huyện Trà Ôn, Vĩnh Long'),
(25,'demo_benhnhan_25','demo.benhnhan25@demo.medbook.vn','Tạ Thị Thu Hiền','0917000025','Nữ','1992-01-09','Phường Hưng Lợi, quận Ninh Kiều, Cần Thơ'),
(26,'demo_benhnhan_26','demo.benhnhan26@demo.medbook.vn','Nguyễn Thành Công','0917000026','Nam','1983-07-31','Thị trấn Cầu Ngang, huyện Cầu Ngang, Trà Vinh'),
(27,'demo_benhnhan_27','demo.benhnhan27@demo.medbook.vn','Lý Thị Cẩm Vân','0917000027','Nữ','2001-12-22','Thị trấn Vũng Liêm, huyện Vũng Liêm, Vĩnh Long'),
(28,'demo_benhnhan_28','demo.benhnhan28@demo.medbook.vn','Phan Hoàng Sơn','0917000028','Nam','1995-03-03','Phường Tân An, quận Ninh Kiều, Cần Thơ'),
(29,'demo_benhnhan_29','demo.benhnhan29@demo.medbook.vn','Ngô Thị Bích Phượng','0917000029','Nữ','1989-10-12','Thị trấn Duyên Hải, thị xã Duyên Hải, Trà Vinh'),
(30,'demo_benhnhan_30','demo.benhnhan30@demo.medbook.vn','Vương Minh Quân','0917000030','Nam','1998-06-25','Phường 1, thành phố Vĩnh Long, Vĩnh Long');

CREATE TEMPORARY TABLE tmp_demo_numbers (n INT PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO tmp_demo_numbers VALUES
(1),(2),(3),(4),(5),(6),(7),(8),(9),(10),
(11),(12),(13),(14),(15),(16),(17),(18),(19),(20),
(21),(22),(23),(24),(25),(26),(27),(28),(29),(30),
(31),(32),(33),(34),(35),(36),(37),(38),(39),(40),
(41),(42),(43),(44),(45),(46),(47),(48),(49),(50),
(51),(52),(53),(54),(55),(56),(57),(58),(59),(60),
(61),(62),(63),(64),(65),(66),(67),(68),(69),(70),
(71),(72),(73),(74),(75),(76),(77),(78),(79),(80);

CREATE TEMPORARY TABLE tmp_demo_appointments (
    demo_no INT PRIMARY KEY,
    patient_seq INT NOT NULL,
    doctor_seq INT NOT NULL,
    ngay_kham DATE NOT NULL,
    gio_kham TIME NOT NULL,
    trangthai VARCHAR(30) NOT NULL,
    loai_kham VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tmp_demo_appointments
SELECT
    n,
    MOD(n - 1, 30) + 1,
    MOD(n - 1, 20) + 1,
    CASE
        WHEN n <= 10 THEN DATE_ADD(DATE_SUB(CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE), INTERVAL 3 MONTH), INTERVAL MOD(n * 2, 20) DAY)
        WHEN n <= 25 THEN DATE_ADD(DATE_SUB(CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE), INTERVAL 2 MONTH), INTERVAL MOD(n * 7, 25) DAY)
        WHEN n <= 50 THEN DATE_ADD(DATE_SUB(CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE), INTERVAL 1 MONTH), INTERVAL MOD(n * 7, 25) DAY)
        ELSE DATE_ADD(CURDATE(), INTERVAL 1 + MOD(n - 51, 14) DAY)
    END,
    CASE
        WHEN MOD(n * 7, 18) < 10 THEN SEC_TO_TIME(7 * 3600 + MOD(n * 7, 18) * 1800)
        ELSE SEC_TO_TIME(13 * 3600 + (MOD(n * 7, 18) - 10) * 1800)
    END,
    CASE
        WHEN n <= 50 AND MOD(n, 13) = 0 THEN 'da_huy'
        WHEN n <= 50 THEN 'hoan_thanh'
        WHEN MOD(n, 7) = 0 THEN 'cho_thanh_toan'
        ELSE 'da_xac_nhan'
    END,
    CASE WHEN MOD(n, 2) = 0 THEN 'truc_tuyen' ELSE 'tai_phong' END
FROM tmp_demo_numbers;

CREATE TEMPORARY TABLE tmp_demo_weekdays (thu_trong_tuan VARCHAR(2) PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO tmp_demo_weekdays VALUES ('2'),('3'),('4'),('5'),('6'),('7'),('CN');

CREATE TEMPORARY TABLE tmp_demo_sessions (
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    loai VARCHAR(20) NOT NULL,
    PRIMARY KEY (gio_bat_dau, loai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO tmp_demo_sessions VALUES
('07:00:00','11:30:00','tai_phong'),
('13:00:00','16:30:00','tai_phong'),
('07:00:00','11:30:00','truc_tuyen'),
('13:00:00','16:30:00','truc_tuyen');

SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- Add missing catalog entries, but never duplicate or overwrite populated
-- specialty descriptions.
INSERT INTO chuyenkhoa (ten, mota, icon, trangthai, mo_ta, benh_thuong_gap, khi_nao_nen_kham, dich_vu)
SELECT s.ten, s.mo_ta, s.icon, 1, s.mo_ta, s.benh_thuong_gap, s.khi_nao_nen_kham, s.dich_vu
FROM tmp_demo_specialties s
WHERE NOT EXISTS (SELECT 1 FROM chuyenkhoa c WHERE c.ten = s.ten);

UPDATE chuyenkhoa c
JOIN tmp_demo_specialties s ON s.ten = c.ten
SET c.mota = COALESCE(NULLIF(TRIM(c.mota), ''), s.mo_ta),
    c.mo_ta = COALESCE(NULLIF(TRIM(c.mo_ta), ''), s.mo_ta),
    c.benh_thuong_gap = COALESCE(NULLIF(TRIM(c.benh_thuong_gap), ''), s.benh_thuong_gap),
    c.khi_nao_nen_kham = COALESCE(NULLIF(TRIM(c.khi_nao_nen_kham), ''), s.khi_nao_nen_kham),
    c.dich_vu = COALESCE(NULLIF(TRIM(c.dich_vu), ''), s.dich_vu)
WHERE c.ten IN (SELECT ten FROM tmp_demo_specialties);

-- The insert only considers exact demo identities. Existing accounts are not
-- updated, and partial username/email collisions are skipped safely.
INSERT INTO users (username, password, email, fullname, phone, gender, role, trangthai)
SELECT d.username, '$2y$10$P.JprkAxRWL.56c7.nAOWeyz.c/J6Vw.7z9NGoOcXPy15swzmTNjG',
       d.email, d.fullname, d.phone, d.gender, 'bacsi', 'hoatdong'
FROM tmp_demo_doctors d
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.username = d.username OR u.email = d.email);

INSERT INTO users (username, password, email, fullname, phone, gender, ngaysinh, diachi, role, trangthai)
SELECT p.username, '$2y$10$P.JprkAxRWL.56c7.nAOWeyz.c/J6Vw.7z9NGoOcXPy15swzmTNjG',
       p.email, p.fullname, p.phone, p.gender, p.ngaysinh, p.diachi, 'benhnhan', 'hoatdong'
FROM tmp_demo_patients p
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.username = p.username OR u.email = p.email);

INSERT INTO bacsi (user_id, id_chuyenkhoa, hoc_vi, noi_cong_tac, kinh_nghiem, gia_kham, mo_ta, xac_thuc, diem_danh_gia, so_luot_kham)
SELECT u.id, c.id, d.hoc_vi, 'Bệnh viện Đại học Trà Vinh', d.kinh_nghiem, d.gia_kham, d.mo_ta, 'da_xac_thuc', 0, 0
FROM tmp_demo_doctors d
JOIN users u ON u.username = d.username AND u.email = d.email AND u.role = 'bacsi'
JOIN (SELECT ten, MIN(id) AS id FROM chuyenkhoa GROUP BY ten) c ON c.ten = d.specialty
WHERE NOT EXISTS (SELECT 1 FROM bacsi b WHERE b.user_id = u.id);

-- khunggio is a recurring weekday schedule. Appointment instances below are
-- date-specific; each slot is on a 30-minute grid between 07:00 and 16:30.
INSERT INTO khunggio (id_bacsi, thu_trong_tuan, gio_bat_dau, gio_ket_thuc, loai, so_slot, trangthai)
SELECT b.id, w.thu_trong_tuan, s.gio_bat_dau, s.gio_ket_thuc, s.loai, 10, 1
FROM tmp_demo_weekdays w
CROSS JOIN tmp_demo_sessions s
CROSS JOIN tmp_demo_doctors d
JOIN users u ON u.username = d.username AND u.email = d.email
JOIN bacsi b ON b.user_id = u.id
WHERE NOT EXISTS (
    SELECT 1 FROM khunggio k
    WHERE k.id_bacsi = b.id
      AND k.thu_trong_tuan = w.thu_trong_tuan
      AND k.gio_bat_dau = s.gio_bat_dau
      AND k.gio_ket_thuc = s.gio_ket_thuc
      AND k.loai = s.loai
);

INSERT INTO lichhen
    (ma_lichhen, id_benhnhan, id_bacsi, ngay_kham, gio_kham, loai_kham, trieu_chung, ghi_chu,
     trangthai, ly_do_huy, nguoi_huy, huy_luc, link_video, phi_kham, thanh_toan, created_at)
SELECT
    CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0')),
    patient.id,
    doctor.id,
    a.ngay_kham,
    a.gio_kham,
    a.loai_kham,
    CASE specialty.ten
        WHEN 'Cơ xương khớp' THEN 'Đau mỏi vùng cổ vai gáy sau thời gian làm việc, kéo dài vài ngày.'
        WHEN 'Da liễu' THEN 'Da vùng cánh tay ngứa và nổi mẩn nhẹ trong ba ngày gần đây.'
        WHEN 'Mắt' THEN 'Mắt đỏ, ngứa và chảy nước mắt nhẹ trong ba ngày.'
        WHEN 'Nhi khoa' THEN 'Trẻ ho nhẹ, sổ mũi và ăn kém từ hôm qua.'
        WHEN 'Nội khoa' THEN 'Đầy bụng nhẹ sau ăn, triệu chứng xuất hiện khoảng hai ngày.'
        WHEN 'Răng hàm mặt' THEN 'Răng hàm ê buốt khi ăn đồ lạnh trong vài ngày.'
        WHEN 'Sản phụ khoa' THEN 'Khó chịu nhẹ vùng bụng dưới, cần được tư vấn sức khỏe.'
        WHEN 'Tai mũi họng' THEN 'Đau họng nhẹ và khàn tiếng sau khi thay đổi thời tiết.'
        WHEN 'Thần kinh' THEN 'Đau đầu nhẹ từng lúc và ngủ chưa sâu trong vài ngày.'
        WHEN 'Tim mạch' THEN 'Thỉnh thoảng hồi hộp nhẹ khi vận động, muốn được kiểm tra.'
        ELSE 'Khó chịu nhẹ trong vài ngày, mong được bác sĩ tư vấn.'
    END,
    'Nội dung mẫu minh họa quy trình khám bệnh.',
    a.trangthai,
    CASE WHEN a.trangthai = 'da_huy' THEN 'Bác sĩ có việc đột xuất; lịch hẹn được hoàn tiền theo phương thức thanh toán.' ELSE NULL END,
    CASE WHEN a.trangthai = 'da_huy' THEN 'bacsi' ELSE NULL END,
    CASE WHEN a.trangthai = 'da_huy' THEN TIMESTAMP(a.ngay_kham, a.gio_kham) ELSE NULL END,
    CASE WHEN a.loai_kham = 'truc_tuyen' THEN CONCAT('https://meet.jit.si/medbook-demo-', REPLACE(UUID(), '-', '')) ELSE NULL END,
    doctor.gia_kham,
    CASE WHEN a.trangthai = 'cho_thanh_toan' THEN 'chua_thanh_toan' ELSE 'da_thanh_toan' END,
    CASE WHEN a.ngay_kham > CURDATE() THEN NOW() ELSE TIMESTAMP(a.ngay_kham, '00:00:00') END
FROM tmp_demo_appointments a
JOIN tmp_demo_patients p ON p.seq = a.patient_seq
JOIN users patient ON patient.username = p.username AND patient.email = p.email
JOIN tmp_demo_doctors d ON d.seq = a.doctor_seq
JOIN users doctor_user ON doctor_user.username = d.username AND doctor_user.email = d.email
JOIN bacsi doctor ON doctor.user_id = doctor_user.id
JOIN chuyenkhoa specialty ON specialty.id = doctor.id_chuyenkhoa
WHERE NOT EXISTS (
    SELECT 1 FROM lichhen existing
    WHERE existing.ma_lichhen = CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0'))
);

INSERT INTO thanhtoan
    (id_lichhen, id_benhnhan, so_tien, phuong_thuc, moi_truong, ma_giao_dich,
     ma_giao_dich_ngan_hang, ma_tham_chieu_cong_thanh_toan, xac_nhan_boi, xac_nhan_luc,
     trang_thai, created_at)
SELECT
    l.id,
    l.id_benhnhan,
    l.phi_kham,
    CASE MOD(a.demo_no, 3)
        WHEN 0 THEN 'vnpay_sandbox'
        WHEN 1 THEN 'chuyen_khoan'
        ELSE 'tien_mat'
    END,
    'thu_nghiem',
    CONCAT('DEMO-TXN-', LPAD(a.demo_no, 5, '0')),
    CASE WHEN MOD(a.demo_no, 3) = 1 THEN CONCAT('DEMO-BANK-', LPAD(a.demo_no, 5, '0')) ELSE NULL END,
    CASE WHEN MOD(a.demo_no, 3) = 0 THEN CONCAT('DEMO-REF-', LPAD(a.demo_no, 5, '0')) ELSE NULL END,
    CASE WHEN a.trangthai = 'cho_thanh_toan' THEN NULL ELSE (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1) END,
    CASE WHEN a.trangthai = 'cho_thanh_toan' THEN NULL
         WHEN l.ngay_kham > CURDATE() THEN DATE_SUB(NOW(), INTERVAL 15 MINUTE)
         ELSE TIMESTAMP(l.ngay_kham, '00:01:00') END,
    CASE WHEN a.trangthai = 'cho_thanh_toan' THEN 'cho_xu_ly' ELSE 'thanh_cong' END,
    CASE WHEN a.trangthai = 'cho_thanh_toan' THEN DATE_SUB(NOW(), INTERVAL 15 MINUTE)
         WHEN l.ngay_kham > CURDATE() THEN DATE_SUB(NOW(), INTERVAL 15 MINUTE)
         ELSE TIMESTAMP(l.ngay_kham, '00:01:00') END
FROM tmp_demo_appointments a
JOIN lichhen l ON l.ma_lichhen = CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0'))
WHERE NOT EXISTS (SELECT 1 FROM thanhtoan t WHERE t.id_lichhen = l.id);

INSERT INTO hoan_tien
    (id_lichhen, id_thanhtoan, so_tien, ly_do, trang_thai, ma_giao_dich_hoan, created_at)
SELECT
    l.id,
    t.id,
    t.so_tien,
    'Bác sĩ có việc đột xuất; hoàn tiền cho lịch hẹn demo.',
    CASE WHEN MOD(a.demo_no, 2) = 0 THEN 'da_hoan_tien' ELSE 'cho_xu_ly' END,
    CASE WHEN MOD(a.demo_no, 2) = 0 THEN CONCAT('DEMO-REFUND-', LPAD(a.demo_no, 5, '0')) ELSE NULL END,
    NOW()
FROM tmp_demo_appointments a
JOIN lichhen l ON l.ma_lichhen = CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0'))
JOIN thanhtoan t ON t.id_lichhen = l.id AND t.trang_thai = 'thanh_cong'
WHERE a.trangthai = 'da_huy'
  AND NOT EXISTS (SELECT 1 FROM hoan_tien r WHERE r.id_lichhen = l.id);

UPDATE thanhtoan t
JOIN hoan_tien r ON r.id_thanhtoan = t.id
SET t.trang_thai = CASE WHEN r.trang_thai = 'da_hoan_tien' THEN 'hoan_tien' ELSE 'cho_hoan_tien' END
WHERE t.ma_giao_dich LIKE 'DEMO-TXN-%';

UPDATE lichhen l
JOIN hoan_tien r ON r.id_lichhen = l.id
SET l.thanh_toan = CASE WHEN r.trang_thai = 'da_hoan_tien' THEN 'hoan_tien' ELSE 'cho_hoan_tien' END
WHERE l.ma_lichhen LIKE 'DEMO-LH-%';

-- Clean only clearly invalid sample text; IDs, appointment state, amount and
-- date are deliberately left unchanged.
UPDATE lichhen l
LEFT JOIN bacsi b ON b.id = l.id_bacsi
LEFT JOIN chuyenkhoa c ON c.id = b.id_chuyenkhoa
SET l.trieu_chung = CASE c.ten
    WHEN 'Cơ xương khớp' THEN 'Đau mỏi vùng cổ vai gáy sau thời gian làm việc, kéo dài vài ngày.'
    WHEN 'Da liễu' THEN 'Da vùng cánh tay ngứa và nổi mẩn nhẹ trong ba ngày gần đây.'
    WHEN 'Mắt' THEN 'Mắt đỏ, ngứa và chảy nước mắt nhẹ trong ba ngày.'
    WHEN 'Nhi khoa' THEN 'Trẻ ho nhẹ, sổ mũi và ăn kém từ hôm qua.'
    WHEN 'Nội khoa' THEN 'Đầy bụng nhẹ sau ăn, triệu chứng xuất hiện khoảng hai ngày.'
    WHEN 'Răng hàm mặt' THEN 'Răng hàm ê buốt khi ăn đồ lạnh trong vài ngày.'
    WHEN 'Sản phụ khoa' THEN 'Khó chịu nhẹ vùng bụng dưới, cần được tư vấn sức khỏe.'
    WHEN 'Tai mũi họng' THEN 'Đau họng nhẹ và khàn tiếng sau khi thay đổi thời tiết.'
    WHEN 'Thần kinh' THEN 'Đau đầu nhẹ từng lúc và ngủ chưa sâu trong vài ngày.'
    WHEN 'Tim mạch' THEN 'Thỉnh thoảng hồi hộp nhẹ khi vận động, muốn được kiểm tra.'
    ELSE 'Khó chịu nhẹ trong vài ngày, mong được bác sĩ tư vấn.'
END
WHERE l.trieu_chung IS NOT NULL
  AND (CHAR_LENGTH(TRIM(l.trieu_chung)) < 5
       OR LOWER(TRIM(l.trieu_chung)) IN ('a','1','2','ho','ung thư','sắp chết'));

UPDATE hoso_benhan h
LEFT JOIN bacsi b ON b.id = h.id_bacsi
LEFT JOIN chuyenkhoa c ON c.id = b.id_chuyenkhoa
SET h.chan_doan = CASE
        WHEN h.chan_doan IS NOT NULL
         AND (CHAR_LENGTH(TRIM(h.chan_doan)) < 5
              OR LOWER(TRIM(h.chan_doan)) IN ('a','1','2','ho','ung thư','sắp chết'))
        THEN CASE c.ten
            WHEN 'Cơ xương khớp' THEN 'Đau thắt lưng cơ năng, cần theo dõi và điều chỉnh tư thế.'
            WHEN 'Da liễu' THEN 'Viêm da cơ địa mức độ nhẹ, cần chăm sóc da phù hợp.'
            WHEN 'Mắt' THEN 'Viêm kết mạc dị ứng nhẹ, cần vệ sinh mắt và theo dõi.'
            WHEN 'Nhi khoa' THEN 'Viêm đường hô hấp trên mức độ nhẹ, trẻ cần được theo dõi.'
            WHEN 'Nội khoa' THEN 'Rối loạn tiêu hóa nhẹ, cần theo dõi chế độ ăn uống.'
            WHEN 'Răng hàm mặt' THEN 'Sâu răng mức độ nhẹ, cần chăm sóc và tái khám.'
            WHEN 'Sản phụ khoa' THEN 'Khám phụ khoa định kỳ, chưa ghi nhận vấn đề cần xử trí cấp.'
            WHEN 'Tai mũi họng' THEN 'Viêm họng cấp mức độ nhẹ, cần chăm sóc và theo dõi.'
            WHEN 'Thần kinh' THEN 'Đau đầu căng cơ mức độ nhẹ, cần nghỉ ngơi và theo dõi.'
            WHEN 'Tim mạch' THEN 'Huyết áp cần được theo dõi định kỳ theo hướng dẫn bác sĩ.'
            ELSE 'Tình trạng sức khỏe thường gặp, cần theo dõi theo hướng dẫn.'
        END
        ELSE h.chan_doan
    END,
    h.loi_khuyen = CASE
        WHEN h.loi_khuyen IS NOT NULL
         AND (CHAR_LENGTH(TRIM(h.loi_khuyen)) < 5
              OR LOWER(TRIM(h.loi_khuyen)) IN ('a','1','2','ho','ung thư','sắp chết'))
        THEN 'Nghỉ ngơi, uống đủ nước và theo dõi triệu chứng.'
        ELSE h.loi_khuyen
    END,
    h.ket_qua_xet_nghiem = CASE
        WHEN h.ket_qua_xet_nghiem IS NOT NULL
         AND (CHAR_LENGTH(TRIM(h.ket_qua_xet_nghiem)) < 5
              OR LOWER(TRIM(h.ket_qua_xet_nghiem)) IN ('a','1','2','ho','ung thư','sắp chết'))
        THEN 'Ghi nhận theo thăm khám; không đính kèm kết quả xét nghiệm.'
        ELSE h.ket_qua_xet_nghiem
    END,
    h.don_thuoc = CASE
        WHEN h.don_thuoc IS NOT NULL
         AND (LOWER(TRIM(h.don_thuoc)) IN ('a','1','2','ho','ung thư','sắp chết')
              OR LOWER(h.don_thuoc) LIKE '%"ten":"a"%'
              OR LOWER(h.don_thuoc) LIKE '%ung thư%'
              OR LOWER(h.don_thuoc) LIKE '%sắp chết%')
        THEN '[{"ten":"Paracetamol 500 mg","lieu":"1 viên khi cần, cách nhau ít nhất 6 giờ; tối đa 6 viên/ngày","ngay":"3","ghi_chu":"Theo dặn dò tại buổi khám"}]'
        ELSE h.don_thuoc
    END
WHERE (h.chan_doan IS NOT NULL
       AND (CHAR_LENGTH(TRIM(h.chan_doan)) < 5
            OR LOWER(TRIM(h.chan_doan)) IN ('a','1','2','ho','ung thư','sắp chết')))
   OR (h.loi_khuyen IS NOT NULL
       AND (CHAR_LENGTH(TRIM(h.loi_khuyen)) < 5
            OR LOWER(TRIM(h.loi_khuyen)) IN ('a','1','2','ho','ung thư','sắp chết')))
   OR (h.ket_qua_xet_nghiem IS NOT NULL
       AND (CHAR_LENGTH(TRIM(h.ket_qua_xet_nghiem)) < 5
            OR LOWER(TRIM(h.ket_qua_xet_nghiem)) IN ('a','1','2','ho','ung thư','sắp chết')))
   OR (h.don_thuoc IS NOT NULL
       AND (LOWER(TRIM(h.don_thuoc)) IN ('a','1','2','ho','ung thư','sắp chết')
            OR LOWER(h.don_thuoc) LIKE '%"ten":"a"%'
            OR LOWER(h.don_thuoc) LIKE '%ung thư%'
            OR LOWER(h.don_thuoc) LIKE '%sắp chết%'));

INSERT INTO hoso_benhan
    (id_lichhen, id_benhnhan, id_bacsi, chan_doan, don_thuoc, loi_khuyen, ket_qua_xet_nghiem, tai_kham_sau, created_at)
SELECT
    l.id,
    l.id_benhnhan,
    l.id_bacsi,
    CASE c.ten
        WHEN 'Cơ xương khớp' THEN 'Đau thắt lưng cơ năng, cần theo dõi và điều chỉnh tư thế.'
        WHEN 'Da liễu' THEN 'Viêm da cơ địa mức độ nhẹ, cần chăm sóc da phù hợp.'
        WHEN 'Mắt' THEN 'Viêm kết mạc dị ứng nhẹ, cần vệ sinh mắt và theo dõi.'
        WHEN 'Nhi khoa' THEN 'Viêm đường hô hấp trên mức độ nhẹ, trẻ cần được theo dõi.'
        WHEN 'Nội khoa' THEN 'Rối loạn tiêu hóa nhẹ, cần theo dõi chế độ ăn uống.'
        WHEN 'Răng hàm mặt' THEN 'Sâu răng mức độ nhẹ, cần chăm sóc và tái khám.'
        WHEN 'Sản phụ khoa' THEN 'Khám phụ khoa định kỳ, chưa ghi nhận vấn đề cần xử trí cấp.'
        WHEN 'Tai mũi họng' THEN 'Viêm họng cấp mức độ nhẹ, cần chăm sóc và theo dõi.'
        WHEN 'Thần kinh' THEN 'Đau đầu căng cơ mức độ nhẹ, cần nghỉ ngơi và theo dõi.'
        WHEN 'Tim mạch' THEN 'Huyết áp cần được theo dõi định kỳ theo hướng dẫn bác sĩ.'
        ELSE 'Tình trạng sức khỏe thường gặp, cần theo dõi theo hướng dẫn.'
    END,
    CASE c.ten
        WHEN 'Mắt' THEN '[{"ten":"Nước mắt nhân tạo","lieu":"Nhỏ 1–2 giọt mỗi bên mắt, 3–4 lần/ngày","ngay":"5","ghi_chu":"Theo dặn dò tại buổi khám"}]'
        WHEN 'Da liễu' THEN '[{"ten":"Kem dưỡng ẩm không hương liệu","lieu":"Thoa lớp mỏng lên vùng da khô, 2 lần/ngày","ngay":"7","ghi_chu":"Theo dặn dò tại buổi khám"}]'
        WHEN 'Nhi khoa' THEN '[{"ten":"Dung dịch natri clorid 0,9%","lieu":"Nhỏ/rửa mũi lượng vừa đủ, 2–3 lần/ngày","ngay":"3","ghi_chu":"Theo dặn dò tại buổi khám"}]'
        WHEN 'Răng hàm mặt' THEN '[{"ten":"Nước súc miệng natri clorid 0,9%","lieu":"Súc miệng khoảng 30 giây, 2 lần/ngày","ngay":"3","ghi_chu":"Không nuốt dung dịch"}]'
        WHEN 'Tai mũi họng' THEN '[{"ten":"Dung dịch natri clorid 0,9%","lieu":"Nhỏ/rửa mũi lượng vừa đủ, 2–3 lần/ngày","ngay":"3","ghi_chu":"Theo dặn dò tại buổi khám"}]'
        ELSE '[{"ten":"Paracetamol 500 mg","lieu":"1 viên khi cần, cách nhau ít nhất 6 giờ; tối đa 6 viên/ngày","ngay":"3","ghi_chu":"Theo dặn dò tại buổi khám"}]'
    END,
    'Nghỉ ngơi, uống đủ nước và theo dõi triệu chứng.',
    'Ghi nhận theo thăm khám; không đính kèm kết quả xét nghiệm.',
    CASE WHEN MOD(a.demo_no, 3) = 0 THEN 7 WHEN MOD(a.demo_no, 5) = 0 THEN 14 ELSE NULL END,
    TIMESTAMP(l.ngay_kham, l.gio_kham)
FROM tmp_demo_appointments a
JOIN lichhen l ON l.ma_lichhen = CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0'))
JOIN bacsi b ON b.id = l.id_bacsi
JOIN chuyenkhoa c ON c.id = b.id_chuyenkhoa
WHERE l.trangthai = 'hoan_thanh'
  AND NOT EXISTS (SELECT 1 FROM hoso_benhan h WHERE h.id_lichhen = l.id);

INSERT INTO danhgia (id_lichhen, id_benhnhan, id_bacsi, so_sao, nhan_xet, created_at)
SELECT l.id, l.id_benhnhan, l.id_bacsi,
       CASE MOD(a.demo_no, 10) WHEN 0 THEN 3 WHEN 1 THEN 4 ELSE 5 END,
       CASE MOD(a.demo_no, 6)
           WHEN 0 THEN 'Buổi khám diễn ra nhẹ nhàng, bác sĩ giải thích rõ ràng và hướng dẫn chăm sóc cụ thể.'
           WHEN 1 THEN 'Được tiếp đón chu đáo, tư vấn dễ hiểu và thời gian khám phù hợp.'
           WHEN 2 THEN 'Không gian sạch sẽ, bác sĩ lắng nghe kỹ và trả lời đầy đủ các thắc mắc.'
           WHEN 3 THEN 'Quy trình đặt lịch thuận tiện, buổi tư vấn rõ ràng và thân thiện.'
           WHEN 4 THEN 'Thông tin được giải thích dễ hiểu, bác sĩ tận tình trong suốt buổi khám.'
           ELSE 'Khám đúng giờ, hướng dẫn chăm sóc thiết thực và thái độ gần gũi.'
       END,
       TIMESTAMP(l.ngay_kham, l.gio_kham)
FROM tmp_demo_appointments a
JOIN lichhen l ON l.ma_lichhen = CONCAT('DEMO-LH-', LPAD(a.demo_no, 4, '0'))
WHERE l.trangthai = 'hoan_thanh'
  AND NOT EXISTS (SELECT 1 FROM danhgia dg WHERE dg.id_lichhen = l.id)
ORDER BY a.demo_no;

UPDATE bacsi b
JOIN users u ON u.id = b.user_id AND u.email LIKE 'demo.bacsi%@demo.medbook.vn'
LEFT JOIN (
    SELECT id_bacsi, AVG(so_sao) AS diem_tb
    FROM danhgia
    GROUP BY id_bacsi
) r ON r.id_bacsi = b.id
LEFT JOIN (
    SELECT id_bacsi, COUNT(*) AS so_luot
    FROM lichhen
    WHERE trangthai = 'hoan_thanh'
    GROUP BY id_bacsi
) v ON v.id_bacsi = b.id
SET b.diem_danh_gia = COALESCE(r.diem_tb, 0),
    b.so_luot_kham = COALESCE(v.so_luot, 0);

-- Example event notifications for patients, doctors and an existing admin.
INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT l.id_benhnhan, 'Lịch khám đã được xác nhận',
       CONCAT('Lịch hẹn ', l.ma_lichhen, ' ngày ', DATE_FORMAT(l.ngay_kham, '%d/%m/%Y'), ' đã được xác nhận.'),
       '/CN/lich-hen.php', 'Xem lịch hẹn', 'DEMO-NOTI-PATIENT-CONFIRMED', 1, NOW()
FROM lichhen l
WHERE l.ma_lichhen = 'DEMO-LH-0052'
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-PATIENT-CONFIRMED');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT l.id_benhnhan, 'Nhắc lịch khám ngày mai',
       CONCAT('Bạn có lịch hẹn ', l.ma_lichhen, ' vào ngày mai lúc ', TIME_FORMAT(l.gio_kham, '%H:%i'), '.'),
       '/CN/lich-hen.php', 'Xem lịch hẹn', 'DEMO-NOTI-PATIENT-TOMORROW', 0, NOW()
FROM lichhen l
WHERE l.ma_lichhen = 'DEMO-LH-0051'
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-PATIENT-TOMORROW');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT l.id_benhnhan, 'Lịch hẹn đã hủy và đang hoàn tiền',
       CONCAT('Lịch hẹn ', l.ma_lichhen, ' đã được hủy do bác sĩ có việc đột xuất. Khoản thanh toán đang được xử lý hoàn tiền.'),
       '/CN/lich-hen.php', 'Xem trạng thái', 'DEMO-NOTI-PATIENT-REFUND', 0, NOW()
FROM lichhen l
WHERE l.ma_lichhen = 'DEMO-LH-0013'
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-PATIENT-REFUND');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT u.id, 'Lịch khám sắp tới',
       CONCAT('Bạn có lịch khám ', l.ma_lichhen, ' vào ngày mai lúc ', TIME_FORMAT(l.gio_kham, '%H:%i'), '.'),
       '/CN/bacsi/lich-hen.php', 'Quản lý lịch hẹn', 'DEMO-NOTI-DOCTOR-TOMORROW', 1, NOW()
FROM lichhen l
JOIN bacsi b ON b.id = l.id_bacsi
JOIN users u ON u.id = b.user_id
WHERE l.ma_lichhen = 'DEMO-LH-0051'
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-DOCTOR-TOMORROW');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT u.id, 'Cập nhật lịch hẹn',
       CONCAT('Lịch hẹn ', l.ma_lichhen, ' đã được hủy do bác sĩ có việc đột xuất.'),
       '/CN/bacsi/lich-hen.php', 'Xem lịch hẹn', 'DEMO-NOTI-DOCTOR-CANCELLED', 1, NOW()
FROM lichhen l
JOIN bacsi b ON b.id = l.id_bacsi
JOIN users u ON u.id = b.user_id
WHERE l.ma_lichhen = 'DEMO-LH-0013'
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-DOCTOR-CANCELLED');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT u.id, 'Có lịch hẹn demo mới',
       CONCAT('Lịch hẹn ', l.ma_lichhen, ' đã được ghi nhận trong hệ thống demo.'),
       '/CN/admin/thanh-toan.php', 'Mở quản trị', 'DEMO-NOTI-ADMIN-BOOKING', 1, NOW()
FROM lichhen l
JOIN users u ON u.role = 'admin'
WHERE l.ma_lichhen = 'DEMO-LH-0052'
  AND u.id = (SELECT MIN(id) FROM users WHERE role = 'admin')
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-ADMIN-BOOKING');

INSERT INTO thongbao (user_id, title, message, action_url, action_label, dedupe_key, is_read, created_at)
SELECT u.id, 'Có yêu cầu hoàn tiền demo',
       CONCAT('Yêu cầu hoàn tiền cho lịch hẹn ', l.ma_lichhen, ' đang chờ xử lý.'),
       '/CN/admin/thanh-toan.php', 'Mở thanh toán', 'DEMO-NOTI-ADMIN-REFUND', 0, NOW()
FROM lichhen l
JOIN users u ON u.role = 'admin'
WHERE l.ma_lichhen = 'DEMO-LH-0013'
  AND u.id = (SELECT MIN(id) FROM users WHERE role = 'admin')
  AND NOT EXISTS (SELECT 1 FROM thongbao n WHERE n.dedupe_key = 'DEMO-NOTI-ADMIN-REFUND');

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

-- Final checks: each result should be empty/zero except the monthly revenue,
-- review and doctor-count result sets.
SELECT
    (SELECT COUNT(*) FROM lichhen WHERE trieu_chung IS NOT NULL AND CHAR_LENGTH(TRIM(trieu_chung)) < 5) AS short_symptoms,
    (SELECT COUNT(*) FROM hoso_benhan WHERE chan_doan IS NOT NULL AND CHAR_LENGTH(TRIM(chan_doan)) < 5) AS short_diagnoses,
    (SELECT COUNT(*) FROM hoso_benhan WHERE loi_khuyen IS NOT NULL AND CHAR_LENGTH(TRIM(loi_khuyen)) < 5) AS short_advice,
    (SELECT COUNT(*) FROM hoso_benhan WHERE don_thuoc IS NOT NULL AND CHAR_LENGTH(TRIM(don_thuoc)) < 5) AS short_prescription_text;

SELECT COUNT(*) AS completed_appointments_without_record
FROM lichhen l
LEFT JOIN hoso_benhan h ON h.id_lichhen = l.id
WHERE l.trangthai = 'hoan_thanh' AND h.id IS NULL;

SELECT COUNT(*) AS mismatched_successful_demo_payments
FROM thanhtoan t
JOIN lichhen l ON l.id = t.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%'
  AND t.trang_thai = 'thanh_cong'
  AND (t.so_tien <> l.phi_kham OR l.thanh_toan <> 'da_thanh_toan');

SELECT l.trangthai, COUNT(*) AS so_lich
FROM lichhen l
WHERE l.ma_lichhen LIKE 'DEMO-LH-%'
GROUP BY l.trangthai
ORDER BY l.trangthai;

SELECT DATE_FORMAT(t.created_at, '%Y-%m') AS thang,
       SUM(CASE WHEN t.trang_thai = 'thanh_cong' THEN t.so_tien ELSE 0 END) AS doanh_thu_thanh_cong,
       SUM(CASE WHEN t.trang_thai IN ('cho_hoan_tien','hoan_tien') THEN t.so_tien ELSE 0 END) AS tien_hoan_cho_va_da_xu_ly
FROM thanhtoan t
JOIN lichhen l ON l.id = t.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%'
GROUP BY DATE_FORMAT(t.created_at, '%Y-%m')
ORDER BY thang;

SELECT ngay_kham, gio_kham, COUNT(*) AS so_lich_trung
FROM lichhen
WHERE ma_lichhen LIKE 'DEMO-LH-%'
GROUP BY id_bacsi, ngay_kham, gio_kham
HAVING COUNT(*) > 1;

SELECT c.ten AS chuyen_khoa, COUNT(DISTINCT b.id) AS so_bac_si_demo
FROM tmp_demo_specialties s
JOIN chuyenkhoa c ON c.ten = s.ten
JOIN bacsi b ON b.id_chuyenkhoa = c.id
JOIN users u ON u.id = b.user_id AND u.email LIKE 'demo.bacsi%@demo.medbook.vn'
GROUP BY c.ten
HAVING COUNT(DISTINCT b.id) < 2;

SELECT COUNT(*) AS so_danh_gia_demo,
       MIN(so_sao) AS sao_thap_nhat,
       MAX(so_sao) AS sao_cao_nhat
FROM danhgia d
JOIN lichhen l ON l.id = d.id_lichhen
WHERE l.ma_lichhen LIKE 'DEMO-LH-%';

SELECT COUNT(*) AS duplicate_demo_patient_phones
FROM (
    SELECT phone
    FROM users
    WHERE email LIKE 'demo.benhnhan%@demo.medbook.vn'
    GROUP BY phone
    HAVING COUNT(*) > 1
) duplicate_phones;

DROP TEMPORARY TABLE IF EXISTS tmp_demo_specialties;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_doctors;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_patients;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_numbers;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_appointments;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_weekdays;
DROP TEMPORARY TABLE IF EXISTS tmp_demo_sessions;
