<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

if (!$lichhen) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
        <title>Không thể vào phòng tư vấn</title>
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: #f3f7fb; font: 16px/1.6 Arial, sans-serif; color: #172b4d; }
            main { max-width: 440px; padding: 36px; border: 1px solid #e0e8f2; border-radius: 18px; background: #fff; box-shadow: 0 12px 40px #18315318; text-align: center; }
            h1 { font-size: clamp(1.5rem, 5vw, 1.8rem); line-height: 1.25; }
            p { color: #52657d; }
            a { display: inline-block; min-height: 46px; margin-top: 16px; padding: 11px 20px; border-radius: 9px; background: #1167d8; color: #fff; font-weight: 700; text-decoration: none; }
            a:hover { background: #0f55ad; }
            a:focus-visible { outline: 3px solid #8bb9f4; outline-offset: 3px; }
        </style>
    </head>
    <body>
        <main>
            <h1>Không thể vào phòng tư vấn</h1>
            <p>Chỉ lịch tư vấn trực tuyến đã được bác sĩ xác nhận mới có thể vào phòng. Lịch đã hoàn thành, đã hủy hoặc tài khoản không thuộc lịch hẹn không được truy cập.</p>
            <a href="<?= htmlspecialchars($back_url, ENT_QUOTES, 'UTF-8') ?>">Quay lại</a>
        </main>
    </body>
    </html>
    <?php return; ?>
<?php
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2545">
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <title>Tư vấn trực tuyến - MedBook</title>
    <style>
        :root { color-scheme: light; font-family: Inter, "Segoe UI", Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #172b4d; background: #f3f6fb; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f3f6fb; }
        button, a { -webkit-tap-highlight-color: transparent; }
        button:focus-visible, a:focus-visible { outline: 3px solid #8bb9f4; outline-offset: 3px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px max(22px, calc((100% - 1440px) / 2)); background: #0b2545; color: #fff; }
        .brand { display: flex; align-items: center; gap: 11px; font-size: 1.1rem; font-weight: 750; letter-spacing: .01em; }
        .brand-icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 12px; background: #1d72e8; font-size: 1.2rem; }
        .secure-label { color: #e2eeff; font-size: .9rem; }
        .page { width: min(1440px, 100%); margin: 0 auto; padding: 30px 22px 42px; }
        .page-heading { display: flex; justify-content: space-between; align-items: end; gap: 16px; margin-bottom: 20px; }
        h1 { margin: 0 0 6px; color: #102a4c; font-size: clamp(1.6rem, 3vw, 2.1rem); line-height: 1.25; }
        .subtitle { margin: 0; color: #52657d; font-size: 1rem; }
        .appointment-code { padding: 9px 13px; border: 1px solid #dce5f0; border-radius: 9px; background: #fff; color: #465a74; font-size: .9rem; white-space: nowrap; }
        .layout { display: grid; grid-template-columns: minmax(270px, 320px) minmax(0, 1fr); gap: 20px; align-items: start; }
        .panel { overflow: hidden; border: 1px solid #e0e8f2; border-radius: 16px; background: #fff; box-shadow: 0 10px 32px #1831530b; }
        .details { padding: 22px; }
        .details h2 { margin: 0 0 18px; font-size: 1.1rem; }
        .person { display: flex; align-items: center; gap: 12px; margin-bottom: 19px; }
        .avatar { display: grid; place-items: center; flex: 0 0 46px; height: 46px; border-radius: 14px; background: #e8f2ff; color: #1768ce; font-weight: 750; }
        .person-label, .info-label { margin-bottom: 3px; color: #52657d; font-size: .9rem; }
        .person-name, .info-value { color: #203854; font-size: 1rem; font-weight: 650; }
        .specialty { margin-top: 3px; color: #52657d; font-size: .9rem; }
        .info { padding: 14px 0; border-top: 1px solid #edf1f6; }
        .notice { margin-top: 19px; padding: 13px 14px; border: 1px solid #d9e8fb; border-radius: 10px; background: #f0f7ff; color: #345b83; font-size: .9rem; line-height: 1.6; }
        .call-panel { min-width: 0; }
        .call-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 19px; border-bottom: 1px solid #e8edf4; }
        .call-heading strong { font-size: 1rem; }
        .call-status { display: inline-flex; align-items: center; gap: 7px; color: #52657d; font-size: .9rem; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; background: #96a4b7; }
        .status-dot.active { background: #16a36a; box-shadow: 0 0 0 4px #16a36a20; }
        .participants { display: flex; flex-wrap: wrap; gap: 9px; padding: 12px 19px; border-bottom: 1px solid #e8edf4; }
        .participant { display: inline-flex; align-items: center; gap: 8px; padding: 7px 10px; border: 1px solid #e4eaf2; border-radius: 999px; background: #f9fbfe; color: #465a74; font-size: .9rem; }
        .participant-dot { width: 8px; height: 8px; border-radius: 50%; background: #96a4b7; }
        .participant.online { border-color: #bce7d3; background: #f0fbf5; color: #17613e; }
        .participant.online .participant-dot { background: #16a36a; }
        .call-notice { width: 100%; margin-top: 12px; color: #52657d; font-size: .9rem; line-height: 1.55; }
        .call-notice:empty { display: none; }
        .call-content { display: grid; min-height: 520px; place-items: center; padding: 24px; background: #f9fbfe; }
        .join-card { width: min(430px, 100%); padding: 28px; border: 1px solid #e3eaf3; border-radius: 16px; background: #fff; text-align: center; box-shadow: 0 8px 26px #1831530b; }
        .video-icon { display: grid; place-items: center; width: 62px; height: 62px; margin: 0 auto 17px; border-radius: 20px; background: #eaf3ff; color: #1768ce; font-size: 1.8rem; }
        .join-card h2 { margin: 0 0 9px; font-size: 1.25rem; line-height: 1.3; }
        .join-card p { margin: 0; color: #52657d; font-size: .95rem; line-height: 1.6; }
        .device-check { margin-top: 20px; text-align: left; }
        .device-check > p { margin-bottom: 12px; }
        .device-preview { display: block; width: 100%; aspect-ratio: 16 / 9; margin: 14px 0 10px; border-radius: 10px; background: #0b2545; object-fit: cover; }
        .device-level { display: block; width: 100%; height: 12px; margin-top: 7px; accent-color: #16a36a; }
        .device-check-status { margin-top: 10px !important; color: #345b83 !important; font-size: .9rem !important; }
        .device-check-status.error { color: #a12828 !important; }
        .primary-button, .back-button { display: inline-flex; justify-content: center; align-items: center; gap: 9px; min-height: 48px; padding: 0 20px; border: 0; border-radius: 10px; background: #1768ce; color: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; transition: background .16s ease, transform .16s ease; }
        .primary-button { width: 100%; margin-top: 22px; }
        .primary-button:hover, .back-button:hover { background: #0f55ad; transform: translateY(-1px); }
        .primary-button:disabled { opacity: .7; cursor: not-allowed; transform: none; }
        .back-button { margin-top: 18px; padding: 0 15px; background: #e9eff7; color: #304761; font-size: .9rem; }
        .back-button:hover { background: #dce7f3; color: #203854; }
        .record-button { display: none; margin-top: 16px; }
        .video-frame { display: none; width: 100%; min-height: 520px; height: min(72vh, 760px); border: 0; border-radius: 8px; background: #111827; }
        .legacy-card { max-width: 500px; }
        .legacy-card .primary-button { text-decoration: none; }
        .footer { margin-top: 17px; }
        .error { margin-top: 13px !important; color: #a12828 !important; }
        @media (max-width: 800px) {
            .page { padding: 22px 14px 32px; }
            .layout { grid-template-columns: 1fr; }
            .details { order: 2; }
            .call-content { min-height: 440px; padding: 14px; }
            .video-frame { min-height: 430px; height: 65vh; }
            .page-heading { align-items: start; flex-direction: column; }
        }
        @media (max-width: 480px) {
            .topbar { padding: 13px 15px; }
            .secure-label { font-size: .8rem; }
            .call-heading { align-items: start; flex-direction: column; }
            .call-content { min-height: 400px; }
            .video-frame { min-height: 400px; }
            .join-card { padding: 23px 18px; }
            .details { padding: 18px; }
            .appointment-code { white-space: normal; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand"><span class="brand-icon" aria-hidden="true">✚</span> MedBook <span style="font-weight:400">| Tư vấn trực tuyến</span></div>
        <div class="secure-label">Không cần cài ứng dụng</div>
    </header>

    <main class="page">
        <div class="page-heading">
            <div>
                <h1>Phòng tư vấn video</h1>
                <p class="subtitle">Kết nối trực tiếp với bác sĩ ngay trên trình duyệt.</p>
            </div>
            <div class="appointment-code">Mã lịch hẹn: <strong><?= $escape($lichhen['ma_lichhen']) ?></strong></div>
        </div>

        <div class="layout">
            <aside class="panel details">
                <h2>Thông tin buổi tư vấn</h2>
                <div class="person">
                    <div class="avatar" aria-hidden="true">BS</div>
                    <div>
                        <div class="person-label">Bác sĩ</div>
                        <div class="person-name"><?= $escape($lichhen['ten_bacsi'] ?? 'Bác sĩ') ?></div>
                        <?php if (!empty($lichhen['ten_chuyenkhoa'])): ?>
                            <div class="specialty"><?= $escape($lichhen['ten_chuyenkhoa']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="person">
                    <div class="avatar" aria-hidden="true">BN</div>
                    <div>
                        <div class="person-label">Bệnh nhân</div>
                        <div class="person-name"><?= $escape($lichhen['ten_benhnhan'] ?? 'Bệnh nhân') ?></div>
                    </div>
                </div>
                <div class="info">
                    <div class="info-label">Thời gian</div>
                    <div class="info-value"><?= date('d/m/Y', strtotime($lichhen['ngay_kham'])) ?> lúc <?= date('H:i', strtotime($lichhen['gio_kham'])) ?></div>
                </div>
                <div class="notice">
                    Cuộc gọi truyền âm thanh và video thời gian thực bằng WebRTC qua Jitsi Meet, ngay trong trình duyệt — không cần cài thêm phần mềm. Hãy cho phép camera và micro khi được hỏi. Cần kết nối Internet; website triển khai thực tế nên sử dụng HTTPS. Hiện không bật ghi âm/ghi hình; cần có sự đồng ý của cả hai bên và nơi lưu trữ an toàn trước khi triển khai.
                </div>
                <a class="back-button" href="<?= $escape($back_url) ?>">Quay lại lịch hẹn</a>
            </aside>

            <section class="panel call-panel" aria-label="Cuộc gọi video">
                <div class="call-heading">
                    <strong>Cuộc gọi video trực tiếp</strong>
                    <span class="call-status"><span id="status-dot" class="status-dot"></span><span id="call-status" role="status">Sẵn sàng kết nối</span></span>
                </div>
                <?php if ($room_name !== ''): ?>
                <div class="participants" aria-label="Trạng thái người tham gia">
                    <span class="participant" id="doctor-presence"><span class="participant-dot"></span><span>Bác sĩ: <span class="presence-state">Offline</span></span></span>
                    <span class="participant" id="patient-presence"><span class="participant-dot"></span><span>Bệnh nhân: <span class="presence-state">Offline</span></span></span>
                    <div class="call-notice" id="call-notice" role="status" aria-live="polite"></div>
                </div>
                <?php endif; ?>
                <div class="call-content">
                    <?php if ($room_name !== ''): ?>
                        <?php if ($role === 'bacsi'): ?>
                        <a class="primary-button record-button" id="record-button" href="/CN/bacsi/ke-don-thuoc.php?lichhen=<?= (int) $lichhen['id'] ?>">
                            Ghi kết quả và kê đơn thuốc
                        </a>
                        <?php endif; ?>
                        <div class="join-card" id="join-card">
                            <div class="video-icon" aria-hidden="true">▣</div>
                            <h2>Sẵn sàng bắt đầu?</h2>
                            <p>Phòng riêng cho lịch hẹn này. Bác sĩ và bệnh nhân tham gia bằng tài khoản của mình; hãy cho phép camera và micro khi được hỏi.</p>
                            <div class="device-check">
                                <p>Bước 1: Kiểm tra camera và micro trước khi vào phòng.</p>
                                <button class="primary-button" id="device-check-button" type="button">Kiểm tra camera và micro</button>
                                <div id="device-check-results" hidden>
                                    <video class="device-preview" id="device-preview" autoplay muted playsinline aria-label="Xem trước camera"></video>
                                    <label for="microphone-level">Mức âm thanh micro</label>
                                    <meter class="device-level" id="microphone-level" min="0" max="1" value="0">0</meter>
                                </div>
                                <p class="device-check-status" id="device-check-status" role="status" aria-live="polite"></p>
                            </div>
                            <button class="primary-button" id="join-button" type="button" disabled>▶ &nbsp;Tham gia cuộc gọi</button>
                            <p id="join-error" class="error" role="alert" hidden></p>
                        </div>
                        <div id="video-frame" class="video-frame" aria-label="Khung gọi video"></div>
                    <?php elseif ($legacy_link !== ''): ?>
                        <div class="join-card legacy-card">
                            <div class="video-icon" aria-hidden="true">▣</div>
                            <h2>Lịch hẹn đang dùng Google Meet</h2>
                            <p>Đây là liên kết được tạo trước khi phòng gọi tích hợp trong trang được bật.</p>
                            <a class="primary-button" href="<?= $escape($legacy_link) ?>" target="_blank" rel="noopener noreferrer">Mở cuộc gọi</a>
                        </div>
                    <?php else: ?>
                        <div class="join-card">
                            <div class="video-icon" aria-hidden="true">◷</div>
                            <h2>Chưa có phòng gọi</h2>
                            <p>Không tìm thấy phòng video cho lịch hẹn này. Vui lòng liên hệ bộ phận hỗ trợ để được trợ giúp.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php if ($room_name !== ''): ?>
    <script>
        const JITSI_ROOM = <?= json_encode($room_name, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const DISPLAY_NAME = <?= json_encode((string) $fullname, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const USER_ROLE = <?= json_encode($role === 'bacsi' ? 'doctor' : 'patient', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const ROLE_LABEL = USER_ROLE === 'doctor' ? 'BS' : 'BN';
        let jitsiApi;
        let jitsiScriptPromise;
        const remoteParticipants = new Map();
        let notificationTimer;

        const setCallStatus = (message, active = false) => {
            document.getElementById('call-status').textContent = message;
            document.getElementById('status-dot').classList.toggle('active', active);
        };

        const setPresence = (role, online) => {
            const element = document.getElementById(role === 'doctor' ? 'doctor-presence' : 'patient-presence');
            element.classList.toggle('online', online);
            element.querySelector('.presence-state').textContent = online ? 'Online · Đã sẵn sàng' : 'Offline';
        };

        const showNotice = (message) => {
            const notice = document.getElementById('call-notice');
            notice.textContent = message;
            window.clearTimeout(notificationTimer);
            notificationTimer = window.setTimeout(() => { notice.textContent = ''; }, 8000);
        };

        const participantRole = (displayName) => {
            if (typeof displayName !== 'string') return null;
            if (displayName.startsWith('BS: ')) return 'doctor';
            if (displayName.startsWith('BN: ')) return 'patient';
            return null;
        };

        const updateRemotePresence = () => {
            const onlineRoles = new Set(remoteParticipants.values());
            setPresence('doctor', USER_ROLE === 'doctor' || onlineRoles.has('doctor'));
            setPresence('patient', USER_ROLE === 'patient' || onlineRoles.has('patient'));
        };

        const participantJoined = ({ id, participantId, displayName } = {}) => {
            const participantKey = id || participantId;
            if (!participantKey) return;
            const joinedRole = participantRole(displayName);
            remoteParticipants.set(participantKey, joinedRole);
            updateRemotePresence();
            if (joinedRole && joinedRole !== USER_ROLE) {
                showNotice(`${joinedRole === 'doctor' ? 'Bác sĩ' : 'Bệnh nhân'} đã vào phòng tư vấn.`);
                setCallStatus('Cả hai đã sẵn sàng', true);
            } else if (!joinedRole) {
                showNotice('Có người tham gia mới trong phòng.');
            }
        };

        const participantLeft = ({ id, participantId } = {}) => {
            const participantKey = id || participantId;
            if (!participantKey || !remoteParticipants.has(participantKey)) return;
            const leftRole = remoteParticipants.get(participantKey);
            remoteParticipants.delete(participantKey);
            updateRemotePresence();
            if (leftRole && leftRole !== USER_ROLE) {
                showNotice(`${leftRole === 'doctor' ? 'Bác sĩ' : 'Bệnh nhân'} đã rời phòng.`);
                setCallStatus('Đang chờ người tham gia quay lại', true);
            }
        };

        const loadJitsiApi = () => {
            if (window.JitsiMeetExternalAPI) return Promise.resolve();
            if (!jitsiScriptPromise) {
                jitsiScriptPromise = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://meet.jit.si/external_api.js';
                    script.async = true;
                    script.onload = resolve;
                    script.onerror = () => reject(new Error('Không tải được dịch vụ gọi video. Vui lòng kiểm tra kết nối Internet và thử lại.'));
                    document.head.appendChild(script);
                });
            }
            return jitsiScriptPromise;
        };

        const deviceCheckButton = document.getElementById('device-check-button');
        const deviceCheckResults = document.getElementById('device-check-results');
        const deviceCheckStatus = document.getElementById('device-check-status');
        const devicePreview = document.getElementById('device-preview');
        const microphoneLevel = document.getElementById('microphone-level');
        const joinButton = document.getElementById('join-button');
        let deviceCheckStream;
        let deviceAudioContext;
        let deviceCheckTimer;
        let deviceLevelFrame;

        const stopDeviceCheck = () => {
            window.clearTimeout(deviceCheckTimer);
            window.cancelAnimationFrame(deviceLevelFrame);
            if (deviceCheckStream) {
                deviceCheckStream.getTracks().forEach(track => track.stop());
                deviceCheckStream = null;
            }
            devicePreview.srcObject = null;
            if (deviceAudioContext && deviceAudioContext.state !== 'closed') {
                deviceAudioContext.close().catch(error => console.error('Không thể đóng AudioContext:', error));
            }
            deviceAudioContext = null;
        };

        deviceCheckButton.addEventListener('click', async () => {
            deviceCheckButton.disabled = true;
            joinButton.disabled = true;
            deviceCheckStatus.classList.remove('error');
            deviceCheckStatus.textContent = 'Đang kiểm tra camera và micro...';
            deviceCheckResults.hidden = true;
            stopDeviceCheck();

            try {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    throw new Error('Trình duyệt cần HTTPS và hỗ trợ kiểm tra camera, micro.');
                }
                deviceCheckStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                devicePreview.srcObject = deviceCheckStream;
                await devicePreview.play();

                const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextConstructor) {
                    throw new Error('Trình duyệt không hỗ trợ kiểm tra micro.');
                }
                deviceAudioContext = new AudioContextConstructor();
                await deviceAudioContext.resume();
                const analyser = deviceAudioContext.createAnalyser();
                analyser.fftSize = 512;
                deviceAudioContext.createMediaStreamSource(deviceCheckStream).connect(analyser);
                const samples = new Uint8Array(analyser.fftSize);
                const updateMicrophoneLevel = () => {
                    analyser.getByteTimeDomainData(samples);
                    let sumSquares = 0;
                    samples.forEach(sample => {
                        const normalized = (sample - 128) / 128;
                        sumSquares += normalized * normalized;
                    });
                    microphoneLevel.value = Math.min(1, Math.sqrt(sumSquares / samples.length) * 4);
                    deviceLevelFrame = window.requestAnimationFrame(updateMicrophoneLevel);
                };
                deviceCheckResults.hidden = false;
                updateMicrophoneLevel();
                deviceCheckStatus.textContent = 'Thiết bị đang hoạt động. Đang kiểm tra trong 5 giây...';
                deviceCheckTimer = window.setTimeout(() => {
                    stopDeviceCheck();
                    deviceCheckButton.disabled = false;
                    deviceCheckButton.textContent = 'Kiểm tra lại thiết bị';
                    joinButton.disabled = false;
                    deviceCheckStatus.textContent = 'Đã kiểm tra xong. Camera và micro đã tắt; bạn có thể tham gia cuộc gọi.';
                }, 5000);
            } catch (deviceError) {
                stopDeviceCheck();
                deviceCheckButton.disabled = false;
                deviceCheckResults.hidden = true;
                deviceCheckStatus.classList.add('error');
                if (['NotAllowedError', 'PermissionDeniedError', 'SecurityError'].includes(deviceError.name)) {
                    deviceCheckStatus.textContent = 'Bạn đã từ chối quyền truy cập camera hoặc micro. Hãy cho phép quyền trong cài đặt trình duyệt.';
                } else if (['NotFoundError', 'DevicesNotFoundError'].includes(deviceError.name)) {
                    deviceCheckStatus.textContent = 'Không tìm thấy camera hoặc micro trên thiết bị.';
                } else if (['NotReadableError', 'TrackStartError'].includes(deviceError.name)) {
                    deviceCheckStatus.textContent = 'Camera hoặc micro đang được ứng dụng khác sử dụng.';
                } else {
                    deviceCheckStatus.textContent = deviceError.message || 'Không thể kiểm tra thiết bị. Vui lòng thử lại.';
                }
            }
        });

        window.addEventListener('pagehide', stopDeviceCheck);

        document.getElementById('join-button').addEventListener('click', async () => {
            const button = document.getElementById('join-button');
            const error = document.getElementById('join-error');
            button.disabled = true;
            error.hidden = true;
            setCallStatus('Đang kết nối...');

            try {
                await loadJitsiApi();
                document.getElementById('join-card').hidden = true;
                const frame = document.getElementById('video-frame');
                frame.style.display = 'block';
                jitsiApi = new window.JitsiMeetExternalAPI('meet.jit.si', {
                    roomName: JITSI_ROOM,
                    parentNode: frame,
                    width: '100%',
                    height: '100%',
                    userInfo: { displayName: `${ROLE_LABEL}: ${DISPLAY_NAME}` },
                    configOverwrite: {
                        prejoinConfig: { enabled: true },
                        disableDeepLinking: true,
                        p2p: { enabled: true },
                        resolution: 720,
                        startWithAudioMuted: false,
                        startWithVideoMuted: false
                    },
                    interfaceConfigOverwrite: {
                        TOOLBAR_BUTTONS: ['microphone', 'camera', 'chat', 'hangup', 'tileview', 'settings']
                    }
                });
                jitsiApi.addListener('videoConferenceJoined', () => {
                    updateRemotePresence();
                    setCallStatus('Đang chờ người tham gia', true);
                    jitsiApi.getParticipantsInfo().forEach(participantJoined);
                });
                jitsiApi.addListener('participantJoined', participantJoined);
                jitsiApi.addListener('participantLeft', participantLeft);
                jitsiApi.addListener('videoConferenceLeft', () => {
                    remoteParticipants.clear();
                    setPresence('doctor', false);
                    setPresence('patient', false);
                    setCallStatus('Cuộc gọi đã kết thúc');
                    <?php if ($role === 'bacsi'): ?>
                    document.getElementById('record-button').style.display = 'inline-flex';
                    <?php endif; ?>
                });
                jitsiApi.addListener('readyToClose', () => {
                    jitsiApi.dispose();
                    jitsiApi = null;
                    frame.style.display = 'none';
                    document.getElementById('join-card').hidden = false;
                    button.disabled = false;
                    remoteParticipants.clear();
                    setPresence('doctor', false);
                    setPresence('patient', false);
                    setCallStatus('Cuộc gọi đã kết thúc');
                    <?php if ($role === 'bacsi'): ?>
                    document.getElementById('record-button').style.display = 'inline-flex';
                    <?php endif; ?>
                });
                jitsiApi.addListener('cameraError', () => setCallStatus('Không truy cập được camera'));
                jitsiApi.addListener('micError', () => setCallStatus('Không truy cập được micro'));
            } catch (callError) {
                document.getElementById('join-card').hidden = false;
                error.textContent = callError.message || 'Không thể khởi tạo cuộc gọi. Vui lòng thử lại.';
                error.hidden = false;
                button.disabled = false;
                setCallStatus('Chưa thể kết nối');
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
