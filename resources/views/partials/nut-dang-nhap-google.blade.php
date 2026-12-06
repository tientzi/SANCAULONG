@php
    $firebaseConfig = app(\App\Services\Auth\GoogleAuthService::class)->cauHinhWeb();
@endphp

@if ($firebaseConfig)
    <div class="mt-5">
        <div class="relative flex items-center justify-center mb-4">
            <div class="border-t border-gray-200 w-full"></div>
            <span class="bg-white px-3 text-xs font-medium text-gray-400 uppercase tracking-wider shrink-0">Hoặc</span>
            <div class="border-t border-gray-200 w-full"></div>
        </div>

        <div id="google-auth-error" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700 font-medium"></div>

        <button
            type="button"
            id="btn-google-login"
            class="w-full flex items-center justify-center gap-2.5 bg-white hover:bg-gray-50 text-gray-700 font-semibold py-2.5 px-4 rounded-lg border border-gray-300 shadow-sm hover:shadow transition duration-150 cursor-pointer text-sm disabled:opacity-60 disabled:cursor-not-allowed"
        >
            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            <span id="btn-google-login-text">{{ $nhanNut ?? 'Tiếp tục với Google' }}</span>
        </button>
    </div>

    <script type="module">
        import { initializeApp, getApps } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js';
        import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js';

        const firebaseConfig = @json($firebaseConfig);
        const app = getApps().length ? getApps()[0] : initializeApp(firebaseConfig);
        const auth = getAuth(app);
        const provider = new GoogleAuthProvider();
        provider.setCustomParameters({ prompt: 'select_account' });

        const btn = document.getElementById('btn-google-login');
        const btnText = document.getElementById('btn-google-login-text');
        const errorBox = document.getElementById('google-auth-error');
        const defaultLabel = btnText ? btnText.textContent : 'Tiếp tục với Google';

        function hienLoi(msg) {
            if (!errorBox) return;
            errorBox.textContent = msg;
            errorBox.classList.remove('hidden');
        }

        function anLoi() {
            if (!errorBox) return;
            errorBox.textContent = '';
            errorBox.classList.add('hidden');
        }

        if (btn) {
            btn.addEventListener('click', async () => {
                anLoi();
                btn.disabled = true;
                if (btnText) btnText.textContent = 'Đang kết nối Google...';

                try {
                    const result = await signInWithPopup(auth, provider);
                    const idToken = await result.user.getIdToken();

                    const res = await fetch(@json(route('dang-nhap.google')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ id_token: idToken }),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        hienLoi(data.message || 'Đăng nhập Google thất bại. Vui lòng thử lại.');
                        return;
                    }

                    window.location.href = data.redirect || @json(route('trang-chu'));
                } catch (err) {
                    const code = err?.code || '';
                    if (code === 'auth/popup-closed-by-user') {
                        hienLoi('Bạn đã đóng cửa sổ đăng nhập Google.');
                    } else if (code === 'auth/popup-blocked') {
                        hienLoi('Trình duyệt đã chặn cửa sổ popup Google. Vui lòng cho phép popup và thử lại.');
                    } else if (code === 'auth/unauthorized-domain') {
                        hienLoi(`Tên miền "${window.location.hostname}" chưa được thêm vào Authorized domains trên Firebase Console.`);
                    } else {
                        hienLoi('Không thể đăng nhập bằng Google lúc này. Vui lòng thử lại.');
                    }
                } finally {
                    btn.disabled = false;
                    if (btnText) btnText.textContent = defaultLabel;
                }
            });
        }
    </script>
@endif
