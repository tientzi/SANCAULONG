{{--
    Bộ ràng buộc định dạng đầu vào toàn cục (ngăn nhập sai định dạng ngay khi gõ/dán),
    tự động gắn nút con mắt hiển thị/ẩn mật khẩu cho mọi input[type="password"],
    và bắt lỗi HTML5 invalid bằng Toast thông báo nổi tiếng Việt với tên trường rõ ràng.
--}}
<script>
(function () {
    const PHONE_NAMES = new Set(['so_dien_thoai', 'so_dien_thoai_khach', 'sdt', 'dien_thoai']);
    const MONEY_NAMES = new Set([
        'so_tien', 'gia_ban', 'don_gia', 'don_gia_nhap', 'gia_moi_gio',
        'tien_dau_ca', 'tien_thuc_te', 'muc_phi', 'gia_tri_giam',
        'giam_toi_da', 'don_hang_toi_thieu', 'gia_co_dinh'
    ]);
    const CODE_NAMES = new Set(['ma_khuyen_mai', 'ma_code', 'sku', 'ma_co_so_code', 'ma_san_code']);
    const NO_SPACE_NAMES = new Set(['tai_khoan', 'email']);

    function tenTruongGoc(el) {
        return (el.getAttribute('name') || '').replace(/\[\d*\]/g, '').replace(/.*\[([^\]]+)\]$/, '$1');
    }

    function tenHienThiTruong(el) {
        if (el.dataset.tenTruong) return el.dataset.tenTruong.trim();
        if (el.dataset.tenDichVu) return el.dataset.tenDichVu.trim();
        const aria = el.getAttribute('aria-label');
        if (aria && aria.trim()) return aria.trim().replace(/^Số lượng\s+/i, '');
        if (el.id) {
            const lbl = document.querySelector(`label[for="${el.id}"]`);
            if (lbl) return lbl.textContent.replace(/\*/g, '').replace(/\(.*?\)/g, '').trim();
        }
        const nearLbl = el.closest('div')?.querySelector('label');
        if (nearLbl) return nearLbl.textContent.replace(/\*/g, '').replace(/\(.*?\)/g, '').trim();
        if (el.placeholder) return el.placeholder.trim();
        return 'Trường thông tin';
    }

    function laFormGuiDuLieu(el) {
        const form = el.closest('form');
        return !!form && (form.getAttribute('method') || 'GET').toUpperCase() !== 'GET';
    }

    function xacDinhLoai(el) {
        if (el.dataset.format) return el.dataset.format;
        const name = tenTruongGoc(el);
        if (PHONE_NAMES.has(name) || el.type === 'tel') return 'phone';
        if (MONEY_NAMES.has(name)) return 'money';
        if (CODE_NAMES.has(name)) return 'code';
        if (el.type === 'email' || NO_SPACE_NAMES.has(name)) return 'email';
        if (el.type === 'number' && el.min !== '' && Number(el.min) >= 0) return 'nonneg-number';
        return null;
    }

    // Tự động gắn nút con mắt hiển thị/ẩn mật khẩu cho mọi ô input[type="password"]
    function ganNutHienMatKhau() {
        document.querySelectorAll('input[type="password"]').forEach((input) => {
            if (input.dataset.pwToggleAttached === '1') return;
            input.dataset.pwToggleAttached = '1';

            const wrapper = document.createElement('div');
            wrapper.className = 'relative';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);
            input.classList.add('pr-10');

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-700 cursor-pointer focus:outline-none';
            btn.setAttribute('aria-label', 'Hiển thị hoặc ẩn mật khẩu');
            btn.setAttribute('title', 'Hiển thị mật khẩu');

            const iconMo = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>';
            const iconDong = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>';
            btn.innerHTML = iconMo;

            btn.addEventListener('click', () => {
                const dangAn = input.type === 'password';
                input.type = dangAn ? 'text' : 'password';
                btn.innerHTML = dangAn ? iconDong : iconMo;
                btn.setAttribute('title', dangAn ? 'Ẩn mật khẩu' : 'Hiển thị mật khẩu');
            });

            wrapper.appendChild(btn);
        });
    }

    // Gắn tự động pattern / maxlength / inputmode cho mọi input nhập liệu (trừ form tìm kiếm GET)
    function khoiTaoRangBuoc() {
        ganNutHienMatKhau();

        document.querySelectorAll('form input').forEach((el) => {
            if (!laFormGuiDuLieu(el)) return;
            const loai = xacDinhLoai(el);
            if (loai === 'phone') {
                el.setAttribute('inputmode', 'numeric');
                if (!el.getAttribute('maxlength') || Number(el.getAttribute('maxlength')) > 11) {
                    el.setAttribute('maxlength', '11');
                }
                if (!el.getAttribute('pattern')) {
                    el.setAttribute('pattern', '0[0-9]{9,10}');
                }
                if (!el.dataset.formatMsg) {
                    el.dataset.formatMsg = 'Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng số 0.';
                }
            } else if (loai === 'money') {
                el.setAttribute('inputmode', 'numeric');
                if (el.type !== 'number' && !el.getAttribute('pattern')) {
                    el.setAttribute('pattern', '[0-9]+');
                }
                if (!el.dataset.formatMsg) {
                    el.dataset.formatMsg = 'Vui lòng chỉ nhập số tiền nguyên không âm (chữ số 0–9).';
                }
            } else if (loai === 'code') {
                if (!el.getAttribute('pattern')) {
                    el.setAttribute('pattern', '[A-Za-z0-9_-]+');
                }
                if (!el.dataset.formatMsg) {
                    el.dataset.formatMsg = 'Mã chỉ được gồm chữ cái không dấu, chữ số, dấu gạch ngang (-) hoặc gạch dưới (_).';
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', khoiTaoRangBuoc);
    } else {
        khoiTaoRangBuoc();
    }

    document.addEventListener('keydown', function (e) {
        const el = e.target;
        if (!el || el.tagName !== 'INPUT') return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) return;

        const loai = xacDinhLoai(el);
        if (loai === 'phone' || loai === 'money') {
            if (!/^[0-9]$/.test(e.key)) e.preventDefault();
        } else if (loai === 'nonneg-number') {
            if (['e', 'E', '+', '-'].includes(e.key)) e.preventDefault();
        } else if (loai === 'code') {
            if (!/^[a-zA-Z0-9_-]$/.test(e.key)) e.preventDefault();
        } else if (loai === 'email') {
            if (e.key === ' ') e.preventDefault();
        }
    });

    document.addEventListener('input', function (e) {
        const el = e.target;
        if (!el || el.tagName !== 'INPUT') return;
        el.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200');
        el.setCustomValidity('');

        const loai = xacDinhLoai(el);
        if (loai === 'phone') {
            const cleaned = el.value.replace(/\D+/g, '').slice(0, 11);
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'money') {
            const cleaned = el.value.replace(/\D+/g, '').slice(0, 12);
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'code') {
            const cleaned = el.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'email') {
            const cleaned = el.value.replace(/\s+/g, '');
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'nonneg-number' && el.max !== '') {
            // Ngăn nhập tràn quá nhiều chữ số so với giới hạn max (vd 1111111111)
            const maxLen = String(Math.ceil(Number(el.max))).length + 2;
            if (el.value.length > maxLen) {
                el.value = el.value.slice(0, maxLen);
            }
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const pw = form.querySelector('input[name="mat_khau"]');
        const pwConfirm = form.querySelector('input[name="mat_khau_confirmation"]');
        if (pw && pwConfirm && pw.value !== '' && pwConfirm.value !== pw.value) {
            e.preventDefault();
            pwConfirm.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
            pwConfirm.focus();
            if (typeof window.hienThongBao === 'function') {
                window.hienThongBao('Mật khẩu xác nhận không khớp với mật khẩu đã nhập.', 'loi', 'Thông tin chưa hợp lệ');
            }
        }
    }, true);

    let lastInvalidTs = 0;
    document.addEventListener('invalid', function (e) {
        const el = e.target;
        if (!el) return;
        e.preventDefault();

        const now = Date.now();
        if (now - lastInvalidTs < 150) return;
        lastInvalidTs = now;

        el.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.focus({ preventScroll: true });

        const tenTruong = tenHienThiTruong(el);

        let msg = `"${tenTruong}": dữ liệu chưa hợp lệ.`;
        if (el.validity.valueMissing) {
            msg = `Vui lòng nhập đầy đủ "${tenTruong}".`;
        } else if (el.validity.typeMismatch && el.type === 'email') {
            msg = `"${tenTruong}" chưa đúng định dạng email (VD: ten@gmail.com).`;
        } else if (el.validity.patternMismatch) {
            msg = el.dataset.formatMsg || `"${tenTruong}" chưa đúng định dạng yêu cầu.`;
        } else if (el.validity.tooShort) {
            msg = `"${tenTruong}" phải có ít nhất ${el.minLength} ký tự.`;
        } else if (el.validity.tooLong) {
            msg = `"${tenTruong}" không được vượt quá ${el.maxLength} ký tự.`;
        } else if (el.validity.rangeUnderflow) {
            msg = `"${tenTruong}" phải lớn hơn hoặc bằng ${el.min}.`;
        } else if (el.validity.rangeOverflow) {
            msg = `"${tenTruong}" không được vượt quá ${el.max}.`;
        } else if (el.validity.stepMismatch) {
            msg = `"${tenTruong}" phải nhập theo đúng bước nhảy (${el.step}).`;
        }

        if (typeof window.hienThongBao === 'function') {
            window.hienThongBao(msg, 'loi', 'Thông tin chưa hợp lệ');
        }
    }, true);
})();
</script>
