import { Html5Qrcode } from 'html5-qrcode';

document.addEventListener('DOMContentLoaded', () => {
    const btnBat = document.getElementById('btn-bat-camera');
    const btnTat = document.getElementById('btn-tat-camera');
    const vungQuet = document.getElementById('vung-quet-qr');
    const trangThai = document.getElementById('trang-thai-camera');
    const formTraCuu = document.getElementById('form-tra-cuu-qr');
    const inputMaDon = document.getElementById('input-ma-don');

    if (!btnBat || !vungQuet) {
        return;
    }

    let scanner = null;
    let dangQuet = false;

    const hienTrangThai = (text, loi = false) => {
        if (!trangThai) return;
        trangThai.textContent = text;
        trangThai.className = loi ? 'text-xs text-rose-600' : 'text-xs text-gray-500';
    };

    const xuLyKetQua = (noiDung) => {
        const chuoi = (noiDung || '').trim();
        if (!chuoi) return;

        // Nếu mã QR là URL check-in cùng domain => chuyển hướng trực tiếp
        try {
            const url = new URL(chuoi);
            if (url.origin === window.location.origin && url.pathname.includes('/quan-tri/check-in/')) {
                window.location.href = url.toString();
                return;
            }
        } catch {
            // Không phải URL => coi như mã đơn
        }

        if (inputMaDon && formTraCuu) {
            inputMaDon.value = chuoi;
            formTraCuu.submit();
        }
    };

    const tatCamera = async () => {
        if (scanner && dangQuet) {
            try {
                await scanner.stop();
            } catch {
                // Bỏ qua lỗi dừng camera
            }
            dangQuet = false;
        }
        vungQuet.classList.add('hidden');
        btnBat.classList.remove('hidden');
        btnTat?.classList.add('hidden');
        hienTrangThai('Camera đã tắt.');
    };

    btnBat.addEventListener('click', async () => {
        vungQuet.classList.remove('hidden');
        btnBat.classList.add('hidden');
        btnTat?.classList.remove('hidden');
        hienTrangThai('Đang mở camera...');

        try {
            scanner = scanner || new Html5Qrcode('vung-quet-qr');
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                async (decodedText) => {
                    hienTrangThai('Đã quét mã, đang mở đơn...');
                    await tatCamera();
                    xuLyKetQua(decodedText);
                },
                () => {},
            );
            dangQuet = true;
            hienTrangThai('Đưa mã QR của khách vào khung camera để check-in.');
        } catch (err) {
            hienTrangThai('Không mở được camera (hãy cấp quyền camera hoặc nhập mã đơn bên cạnh).', true);
            await tatCamera();
        }
    });

    btnTat?.addEventListener('click', tatCamera);
});
