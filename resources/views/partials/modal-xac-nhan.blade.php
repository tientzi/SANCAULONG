{{--
    Popup Modal xác nhận dùng chung cho toàn hệ thống (thay thế hoàn toàn window.confirm() mặc định).
    Cách dùng trên <form>:
      data-confirm="Nội dung xác nhận..."
      data-confirm-title="Tiêu đề popup" (tùy chọn)
      data-confirm-btn="Chữ nút xác nhận" (tùy chọn)
      data-confirm-variant="danger|warning|primary" (mặc định: danger)
      data-confirm-reason-field="ly_do_huy" (tùy chọn: kiểm tra & hiện lý do đã nhập trong popup)
      data-confirm-extra="Thông tin bổ sung (vd hoàn tiền)" (tùy chọn)
--}}
<div id="global-confirm-modal" class="fixed inset-0 z-[120] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
    <div id="confirm-modal-backdrop" class="fixed inset-0 bg-gray-900/50 backdrop-blur-[1px] transition-opacity"></div>

    <div class="relative bg-white rounded-2xl border border-gray-200 shadow-2xl max-w-md w-full p-6 space-y-4 z-10">
        <div class="flex items-start gap-3.5">
            <div id="confirm-modal-icon-wrap" class="w-11 h-11 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 id="confirm-modal-title" class="text-base font-bold text-gray-900">Xác nhận thao tác</h3>
                <p id="confirm-modal-message" class="text-sm text-gray-600 mt-1 leading-relaxed"></p>
            </div>
        </div>

        <div id="confirm-modal-extra" class="hidden rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-900 leading-relaxed"></div>
        <div id="confirm-modal-reason-box" class="hidden rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-xs text-gray-700">
            <span class="font-semibold text-gray-500 block mb-0.5">Lý do đã nhập:</span>
            <span id="confirm-modal-reason-text" class="text-gray-900 break-words"></span>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100">
            <button type="button" id="confirm-modal-cancel" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium cursor-pointer transition">
                Quay lại
            </button>
            <button type="button" id="confirm-modal-ok" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm cursor-pointer transition">
                Xác nhận
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('global-confirm-modal');
    const backdrop = document.getElementById('confirm-modal-backdrop');
    const titleEl = document.getElementById('confirm-modal-title');
    const msgEl = document.getElementById('confirm-modal-message');
    const extraEl = document.getElementById('confirm-modal-extra');
    const reasonBox = document.getElementById('confirm-modal-reason-box');
    const reasonText = document.getElementById('confirm-modal-reason-text');
    const iconWrap = document.getElementById('confirm-modal-icon-wrap');
    const btnCancel = document.getElementById('confirm-modal-cancel');
    const btnOk = document.getElementById('confirm-modal-ok');

    let pendingForm = null;

    function dongModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        pendingForm = null;
    }

    function moModal(form) {
        const message = form.dataset.confirm || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
        const title = form.dataset.confirmTitle || 'Xác nhận thao tác';
        const btnLabel = form.dataset.confirmBtn || 'Xác nhận';
        const variant = form.dataset.confirmVariant || 'danger';
        const extra = form.dataset.confirmExtra || '';
        const reasonField = form.dataset.confirmReasonField || '';

        if (reasonField) {
            const input = form.querySelector(`[name="${reasonField}"]`);
            if (input && input.required && input.value.trim() === '') {
                input.focus();
                input.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
                if (typeof window.hienThongBao === 'function') {
                    window.hienThongBao('Vui lòng nhập lý do trước khi xác nhận hủy.', 'loi', 'Thiếu lý do hủy');
                }
                return;
            }
            if (input && input.value.trim() !== '') {
                reasonText.textContent = input.value.trim();
                reasonBox.classList.remove('hidden');
            } else {
                reasonBox.classList.add('hidden');
            }
        } else {
            reasonBox.classList.add('hidden');
        }

        titleEl.textContent = title;
        msgEl.textContent = message;
        btnOk.textContent = btnLabel;

        if (extra) {
            extraEl.textContent = extra;
            extraEl.classList.remove('hidden');
        } else {
            extraEl.classList.add('hidden');
        }

        if (variant === 'warning') {
            iconWrap.className = 'w-11 h-11 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0';
            btnOk.className = 'px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm cursor-pointer transition';
        } else if (variant === 'primary') {
            iconWrap.className = 'w-11 h-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0';
            btnOk.className = 'px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer transition';
        } else {
            iconWrap.className = 'w-11 h-11 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0';
            btnOk.className = 'px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm cursor-pointer transition';
        }

        pendingForm = form;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        btnOk.focus();
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.matches('form[data-confirm]')) return;
        if (form.dataset.confirmApproved === '1') {
            delete form.dataset.confirmApproved;
            return;
        }
        e.preventDefault();
        moModal(form);
    });

    btnCancel.addEventListener('click', dongModal);
    backdrop.addEventListener('click', dongModal);
    btnOk.addEventListener('click', function () {
        if (!pendingForm) return;
        const formToSubmit = pendingForm;
        dongModal();
        formToSubmit.dataset.confirmApproved = '1';
        formToSubmit.requestSubmit ? formToSubmit.requestSubmit() : formToSubmit.submit();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            dongModal();
        }
    });
})();
</script>
