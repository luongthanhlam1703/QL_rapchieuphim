import { BrowserQRCodeReader } from '@zxing/browser';

let cleanupScanner = () => {};
function initializeScanner() {
cleanupScanner();
const startButton = document.getElementById('start-qr-scan');
const stopButton = document.getElementById('stop-qr-scan');
const preview = document.getElementById('qr-camera-preview');
const scanner = document.getElementById('qr-scanner');
const status = document.getElementById('qr-scan-status');

if (startButton && stopButton && preview && scanner && status) {
    const reader = new BrowserQRCodeReader();
    const codeLabel = scanner.dataset.codeLabel || 'mã đơn hàng';
    let controls = null;
    let running = false;
    let generation = 0;
    let lastCode = '';
    let lastSeenAt = 0;

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('qr-scan-error', isError);
    };

    const stop = () => {
        generation++;
        running = false;
        controls?.stop();
        controls = null;
        preview.srcObject?.getTracks().forEach((track) => track.stop());
        preview.srcObject = null;
        scanner.hidden = true;
        startButton.disabled = false;
        stopButton.disabled = true;
        setStatus('Camera đã tắt.');
    };

    startButton.addEventListener('click', async () => {
        if (running) return;
        if (!navigator.mediaDevices?.getUserMedia) {
            setStatus('Trình duyệt hoặc địa chỉ trang này không hỗ trợ mở camera. Hãy dùng HTTPS hoặc localhost.', true);
            return;
        }

        running = true;
        const currentGeneration = ++generation;
        startButton.disabled = true;
        stopButton.disabled = false;
        scanner.hidden = false;
        setStatus('Đang mở camera...');

        try {
            const nextControls = await reader.decodeFromConstraints(
                { audio: false, video: { facingMode: { ideal: 'environment' } } },
                preview,
                (result, _error, scanControls) => {
                    if (!result || !running || currentGeneration !== generation) return;

                    const code = result.getText().trim().toUpperCase();
                    if (!/^[A-Z0-9-]{4,60}$/.test(code)) {
                        setStatus(`QR này không chứa ${codeLabel} hợp lệ.`, true);
                        return;
                    }

                    if (scanner.dataset.scanEvent) {
                        const seenAt = Date.now();
                        const repeated = code === lastCode && seenAt - lastSeenAt < 1500;
                        lastCode = code;
                        lastSeenAt = seenAt;
                        if (!repeated) document.dispatchEvent(new CustomEvent(scanner.dataset.scanEvent, { detail: { code } }));
                        return;
                    }
                    scanControls.stop();
                    controls = null;
                    running = false;
                    setStatus(`Đã quét ${codeLabel} ${code}. Đang tra cứu...`);
                    const url = new URL(scanner.dataset.lookupUrl, window.location.origin);
                    url.searchParams.set(scanner.dataset.lookupParam || 'q', code);
                    if (document.body.classList.contains('cashier-shell')) {
                        document.dispatchEvent(new CustomEvent('cashier:navigate', { detail: { url: url.toString() } }));
                    } else {
                        window.location.assign(url.toString());
                    }
                },
            );

            if (!running || currentGeneration !== generation) {
                nextControls.stop();
                return;
            }

            controls = nextControls;
            setStatus(`Đưa QR ${codeLabel} vào giữa khung hình.`);
        } catch (error) {
            if (currentGeneration !== generation) return;
            stop();
            const message = error?.name === 'NotAllowedError'
                ? 'Quyền camera đã bị từ chối. Hãy cho phép camera trong trình duyệt rồi thử lại.'
                : error?.name === 'NotFoundError'
                    ? 'Không tìm thấy camera trên thiết bị này.'
                    : 'Không mở được camera. Kiểm tra thiết bị hoặc quyền truy cập rồi thử lại.';
            setStatus(message, true);
        }
    });

    stopButton.addEventListener('click', stop);
    window.addEventListener('pagehide', stop);
    cleanupScanner = () => { stop(); window.removeEventListener('pagehide', stop); };
}

}
initializeScanner();
document.addEventListener('cashier:updated', initializeScanner);
document.addEventListener('cashier:leaving', () => cleanupScanner());
