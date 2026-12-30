ALTER TABLE chuyenkhoa
    ADD COLUMN mo_ta TEXT NULL,
    ADD COLUMN benh_thuong_gap TEXT NULL,
    ADD COLUMN khi_nao_nen_kham TEXT NULL,
    ADD COLUMN dich_vu TEXT NULL;

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc các bệnh lý của xương, khớp, cơ và mô liên kết. Bác sĩ đánh giá triệu chứng, khả năng vận động và tư vấn hướng chăm sóc phù hợp.',
    benh_thuong_gap = 'Thoái hóa khớp\nĐau cổ vai gáy, đau thắt lưng\nViêm khớp dạng thấp\nGout\nLoãng xương',
    khi_nao_nen_kham = 'Đau hoặc sưng khớp kéo dài\nCứng khớp, hạn chế vận động\nĐau lưng hoặc cổ tái phát\nĐau sau chấn thương',
    dich_vu = 'Khám đau cơ, xương, khớp\nĐánh giá tầm vận động\nTư vấn vận động và phục hồi chức năng\nĐánh giá kết quả chẩn đoán hình ảnh'
WHERE ten = 'Cơ xương khớp';

UPDATE chuyenkhoa
SET mo_ta = 'Khám và chăm sóc các vấn đề ở da, tóc và móng. Bác sĩ đánh giá biểu hiện trên da và tư vấn cách chăm sóc phù hợp.',
    benh_thuong_gap = 'Mụn trứng cá\nViêm da cơ địa\nViêm da tiếp xúc\nNấm da\nRụng tóc',
    khi_nao_nen_kham = 'Phát ban hoặc ngứa kéo dài\nTổn thương da lan rộng, tái phát\nNốt ruồi thay đổi kích thước hoặc màu sắc\nRụng tóc nhiều bất thường',
    dich_vu = 'Khám và tư vấn bệnh da liễu\nĐánh giá tổn thương da\nTư vấn chăm sóc da và tóc\nTheo dõi đáp ứng điều trị'
WHERE ten = 'Da liễu';

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc sức khỏe mắt và thị lực ở mọi lứa tuổi. Bác sĩ thăm khám, đánh giá triệu chứng và tư vấn theo tình trạng cụ thể.',
    benh_thuong_gap = 'Tật khúc xạ\nViêm kết mạc\nKhô mắt\nĐục thủy tinh thể\nGlôcôm',
    khi_nao_nen_kham = 'Nhìn mờ hoặc thay đổi thị lực\nĐau, đỏ mắt hoặc chảy ghèn kéo dài\nChói sáng, nhìn quầng quanh đèn\nChấn thương hoặc dị vật vào mắt',
    dich_vu = 'Khám mắt và đo thị lực\nĐánh giá tật khúc xạ\nKhám mắt định kỳ\nTư vấn chăm sóc và theo dõi mắt'
WHERE ten = 'Mắt';

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc sức khỏe trẻ em từ sơ sinh đến tuổi vị thành niên. Bác sĩ thăm khám theo độ tuổi và tư vấn cho gia đình.',
    benh_thuong_gap = 'Sốt và nhiễm siêu vi\nViêm đường hô hấp\nRối loạn tiêu hóa\nDị ứng ở trẻ\nVấn đề dinh dưỡng',
    khi_nao_nen_kham = 'Trẻ sốt hoặc ho kéo dài\nBỏ bú, ăn uống kém hoặc nôn ói nhiều\nCó dấu hiệu mất nước\nCần khám sức khỏe định kỳ',
    dich_vu = 'Khám bệnh nhi khoa\nTheo dõi tăng trưởng và dinh dưỡng\nTư vấn chăm sóc trẻ theo độ tuổi\nTư vấn lịch tiêm chủng'
WHERE ten = 'Nhi khoa';

UPDATE chuyenkhoa
SET mo_ta = 'Khám tổng quát và chăm sóc nhiều vấn đề sức khỏe thường gặp ở người lớn. Bác sĩ đánh giá triệu chứng, tiền sử và tư vấn bước chăm sóc tiếp theo.',
    benh_thuong_gap = 'Tăng huyết áp\nĐái tháo đường\nRối loạn mỡ máu\nBệnh dạ dày\nNhiễm khuẩn thường gặp',
    khi_nao_nen_kham = 'Triệu chứng kéo dài hoặc tái diễn\nCần kiểm tra sức khỏe định kỳ\nCần theo dõi bệnh mạn tính\nĐang dùng nhiều loại thuốc',
    dich_vu = 'Khám nội khoa tổng quát\nTheo dõi bệnh mạn tính\nĐánh giá nguy cơ sức khỏe\nTư vấn xét nghiệm và theo dõi'
WHERE ten = 'Nội khoa';

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc răng, nướu, hàm và các mô liên quan trong khoang miệng. Bác sĩ thăm khám và tư vấn phương án phù hợp với tình trạng răng miệng.',
    benh_thuong_gap = 'Sâu răng\nViêm nướu, viêm nha chu\nRăng khôn gây đau\nRăng nhạy cảm\nLệch khớp cắn',
    khi_nao_nen_kham = 'Đau răng hoặc ê buốt kéo dài\nNướu sưng, chảy máu\nĐau vùng răng khôn\nCần kiểm tra răng miệng định kỳ',
    dich_vu = 'Khám và tư vấn răng miệng\nĐánh giá răng và nướu\nTư vấn vệ sinh răng miệng\nTư vấn điều trị và chăm sóc răng'
WHERE ten = 'Răng hàm mặt';

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc sức khỏe sinh sản, phụ khoa và thai kỳ. Bác sĩ thăm khám, tư vấn theo độ tuổi và nhu cầu sức khỏe.',
    benh_thuong_gap = 'Rối loạn kinh nguyệt\nViêm nhiễm phụ khoa\nU xơ tử cung\nU nang buồng trứng\nVấn đề sức khỏe thai kỳ',
    khi_nao_nen_kham = 'Đau bụng dưới hoặc ra huyết bất thường\nKhí hư thay đổi, ngứa hoặc đau\nTrễ kinh hoặc cần tư vấn kế hoạch hóa\nCần khám và theo dõi thai kỳ',
    dich_vu = 'Khám phụ khoa\nTư vấn sức khỏe sinh sản\nTư vấn và theo dõi thai kỳ\nTư vấn kế hoạch hóa gia đình'
WHERE ten = 'Sản phụ khoa';

UPDATE chuyenkhoa
SET mo_ta = 'Khám các vấn đề ở tai, mũi, họng và đường hô hấp trên. Bác sĩ đánh giá triệu chứng và tư vấn cách theo dõi, chăm sóc.',
    benh_thuong_gap = 'Viêm mũi dị ứng\nViêm xoang\nViêm họng\nViêm tai giữa\nAmidan viêm',
    khi_nao_nen_kham = 'Đau tai hoặc nghe kém kéo dài\nNghẹt mũi, đau vùng mặt dai dẳng\nĐau họng hoặc khàn tiếng kéo dài\nViêm tái phát nhiều lần',
    dich_vu = 'Khám tai, mũi, họng\nĐánh giá triệu chứng đường hô hấp trên\nTư vấn chăm sóc và theo dõi\nTư vấn kiểm tra chuyên sâu khi cần'
WHERE ten = 'Tai mũi họng';

UPDATE chuyenkhoa
SET mo_ta = 'Đánh giá và chăm sóc các rối loạn của não, tủy sống và hệ thần kinh. Bác sĩ thăm khám triệu chứng, tiền sử và chức năng thần kinh.',
    benh_thuong_gap = 'Đau đầu, đau nửa đầu\nRối loạn tiền đình\nĐộng kinh\nRối loạn giấc ngủ\nBệnh lý thần kinh ngoại biên',
    khi_nao_nen_kham = 'Đau đầu tái diễn hoặc kéo dài\nTê yếu tay chân\nChóng mặt, mất thăng bằng\nCo giật hoặc rối loạn ý thức',
    dich_vu = 'Khám và đánh giá thần kinh\nĐánh giá đau đầu và chóng mặt\nTheo dõi rối loạn thần kinh\nTư vấn xét nghiệm, chẩn đoán hình ảnh khi cần'
WHERE ten = 'Thần kinh';

UPDATE chuyenkhoa
SET mo_ta = 'Chăm sóc tim và hệ tuần hoàn, bao gồm đánh giá triệu chứng và nguy cơ tim mạch. Bác sĩ tư vấn theo tiền sử và kết quả thăm khám.',
    benh_thuong_gap = 'Tăng huyết áp\nRối loạn nhịp tim\nBệnh mạch vành\nSuy tim\nRối loạn mỡ máu',
    khi_nao_nen_kham = 'Đau hoặc tức ngực\nHồi hộp, tim đập bất thường\nKhó thở khi gắng sức\nCần theo dõi huyết áp hoặc bệnh tim mạch',
    dich_vu = 'Khám và đánh giá tim mạch\nTheo dõi huyết áp\nĐánh giá nguy cơ tim mạch\nTư vấn theo dõi và chăm sóc'
WHERE ten = 'Tim mạch';
