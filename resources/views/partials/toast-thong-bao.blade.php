{{--
    Toast Popup thông báo nổi ở góc trên phải màn hình (dùng chung cho cả layout khách & quản trị).
    Tự động bật nổi mọi session('thanh_cong'), session('loi'), $errors->any()
    và cung cấp window.hienThongBao(noiDung, loai) cho các kiểm tra phía client.
--}}
<div id="toast-container" class="fixed top-5 right-5 z-[110] flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none" aria-live="polite"></div>

@php
    $toastBanDau = [];
    if (session('thanh_cong')) {
        $toastBanDau[] = ['loai' => 'thanh_cong', 'tieu_de' => 'Thành công', 'noi_dung' => (string) session('thanh_cong')];
    }
    if (session('loi')) {
        $toastBanDau[] = ['loai' => 'loi', 'tieu_de' => 'Có lỗi xảy ra', 'noi_dung' => (string) session('loi')];
    }
    if ($errors->any()) {
        $dsLoi = $errors->all();
        $noiDungLoi = count($dsLoi) === 1
            ? $dsLoi[0]
            : implode(' • ', array_slice($dsLoi, 0, 4)).(count($dsLoi) > 4 ? ' ...' : '');
        $toastBanDau[] = ['loai' => 'loi', 'tieu_de' => 'Vui lòng kiểm tra lại thông tin', 'noi_dung' => $noiDungLoi];
    }
@endphp

<script>
(function () {
    const container = document.getElementById('toast-container');

    const activeToasts = new Map();

    window.hienThongBao = function (noiDung, loai = 'loi', tieuDe = null, thoiGianMs = null) {
        if (!container || !noiDung) return;

        // Chống spam trùng lặp: nếu cùng thông báo đang hiển thị thì làm nổi nhẹ và gia hạn thời gian tắt
        const toastKey = `${loai}|${noiDung}`;
        if (activeToasts.has(toastKey)) {
            const existing = activeToasts.get(toastKey);
            if (existing.el && existing.el.isConnected) {
                clearTimeout(existing.timer);
                existing.el.classList.add('ring-2', 'ring-offset-1', 'ring-rose-300');
                setTimeout(() => existing.el.classList.remove('ring-2', 'ring-offset-1', 'ring-rose-300'), 280);
                if (existing.ms > 0) {
                    existing.timer = setTimeout(existing.dong, existing.ms);
                }
                return;
            }
            activeToasts.delete(toastKey);
        }

        const styleMap = {
            thanh_cong: {
                wrap: 'bg-white border-emerald-300 text-gray-800',
                bar: 'bg-emerald-500',
                iconBg: 'bg-emerald-100 text-emerald-600',
                title: tieuDe || 'Thành công',
                icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                ms: thoiGianMs ?? 5500,
            },
            canh_bao: {
                wrap: 'bg-white border-amber-300 text-gray-800',
                bar: 'bg-amber-500',
                iconBg: 'bg-amber-100 text-amber-600',
                title: tieuDe || 'Lưu ý',
                icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                ms: thoiGianMs ?? 6500,
            },
            loi: {
                wrap: 'bg-white border-rose-300 text-gray-800',
                bar: 'bg-rose-500',
                iconBg: 'bg-rose-100 text-rose-600',
                title: tieuDe || 'Thông báo lỗi',
                icon: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ms: thoiGianMs ?? 8000,
            },
        };

        const cfg = styleMap[loai] || styleMap.loi;
        const el = document.createElement('div');
        el.className = `pointer-events-auto relative overflow-hidden rounded-xl border shadow-lg p-3.5 pr-9 transition-all duration-200 transform translate-x-4 opacity-0 ${cfg.wrap}`;
        el.setAttribute('role', 'alert');

        el.innerHTML = `
            <div class="absolute left-0 top-0 bottom-0 w-1 ${cfg.bar}"></div>
            <div class="flex items-start gap-2.5 pl-1">
                <span class="w-7 h-7 rounded-lg ${cfg.iconBg} inline-flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${cfg.icon}"></path>
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-gray-900 toast-title"></div>
                    <div class="text-xs text-gray-600 mt-0.5 leading-relaxed break-words toast-body"></div>
                </div>
            </div>
            <button type="button" class="toast-close absolute top-2.5 right-2.5 text-gray-400 hover:text-gray-700 p-1 rounded cursor-pointer" aria-label="Đóng thông báo">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        `;

        el.querySelector('.toast-title').textContent = cfg.title;
        el.querySelector('.toast-body').textContent = noiDung;

        const dong = () => {
            activeToasts.delete(toastKey);
            el.classList.add('opacity-0', 'translate-x-4');
            setTimeout(() => el.remove(), 220);
        };

        el.querySelector('.toast-close').addEventListener('click', dong);
        container.appendChild(el);

        requestAnimationFrame(() => {
            el.classList.remove('opacity-0', 'translate-x-4');
        });

        let timer = null;
        if (cfg.ms > 0) {
            timer = setTimeout(dong, cfg.ms);
        }
        activeToasts.set(toastKey, { el, dong, timer, ms: cfg.ms });
    };

    const danhSachBanDau = @json($toastBanDau, JSON_UNESCAPED_UNICODE);
    if (Array.isArray(danhSachBanDau) && danhSachBanDau.length > 0) {
        danhSachBanDau.forEach((item, idx) => {
            setTimeout(() => window.hienThongBao(item.noi_dung, item.loai, item.tieu_de), idx * 150);
        });
    }

    // Tự động cuộn & focus tới ô input đầu tiên bị lỗi validation từ server (nếu có)
    @if ($errors->any())
        const firstErrorKey = @json($errors->keys()[0] ?? null);
        if (firstErrorKey) {
            const target = document.querySelector(`[name="${firstErrorKey}"]`);
            if (target) {
                target.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    @endif
})();
</script>
