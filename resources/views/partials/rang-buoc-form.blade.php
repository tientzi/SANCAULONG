{{--
    Bộ ràng buộc định dạng đầu vào toàn cục (ngăn nhập sai định dạng ngay khi gõ/dán)
    và bắt lỗi HTML5 invalid bằng Toast thông báo nổi tiếng Việt thay vì im lặng hoặc báo ở đầu trang.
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

    // Gắn tự động pattern / maxlength / inputmode cho mọi input nhập liệu (trừ form tìm kiếm GET)
    function khoiTaoRangBuoc() {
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

    // Chặn ký tự sai ngay lúc nhấn phím ở các ô số / tiền / SĐT / mã / email
    document.addEventListener('keydown', function (e) {
        const el = e.target;
        if (!el || el.tagName !== 'INPUT') return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) return;

        const loai = xacDinhLoai(el);
        if (loai === 'phone' || loai === 'money') {
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        } else if (loai === 'nonneg-number') {
            if (['e', 'E', '+', '-'].includes(e.key)) {
                e.preventDefault();
            }
        } else if (loai === 'code') {
            if (!/^[a-zA-Z0-9_-]$/.test(e.key)) {
                e.preventDefault();
            }
        } else if (loai === 'email') {
            if (e.key === ' ') {
                e.preventDefault();
            }
        }
    });

    // Làm sạch giá trị khi gõ / dán (paste)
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
            const cleaned = el.value.replace(/\D+/g, '');
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'code') {
            const cleaned = el.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            if (el.value !== cleaned) el.value = cleaned;
        } else if (loai === 'email') {
            const cleaned = el.value.replace(/\s+/g, '');
            if (el.value !== cleaned) el.value = cleaned;
        }
    });

    // Kiểm tra khớp mật khẩu xác nhận trước khi gửi form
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

    // Bắt sự kiện invalid của HTML5 trên mọi form -> bật Toast nổi tiếng Việt + focus đúng ô sai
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

        const label = el.id ? document.querySelector(`label[for="${el.id}"]`) : el.closest('div')?.querySelector('label');
        const tenTruong = (label ? label.textContent.replace('*', '').trim() : (el.placeholder || el.name || 'Trường thông tin'));

        let msg = `${tenTruong}: dữ liệu chưa hợp lệ.`;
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
        }

        if (typeof window.hienThongBao === 'function') {
            window.hienThongBao(msg, 'loi', 'Thông tin chưa hợp lệ');
        }
    }, true);
})();
</script>
