<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\DatLaiMatKhauMail;
use App\Models\NguoiDung;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controller xử lý quy trình quên mật khẩu và đặt lại mật khẩu qua liên kết email.
 */
class QuenMatKhauController extends Controller
{
    public const SO_PHUT_HIEU_LUC = 60;

    /**
     * Hiển thị biểu mẫu yêu cầu gửi liên kết đặt lại mật khẩu.
     */
    public function hienFormQuen(): View
    {
        return view('auth.quen-mat-khau');
    }

    /**
     * Tạo token đặt lại mật khẩu có thời hạn và gửi liên kết tới email người dùng.
     */
    public function guiLienKet(Request $request): RedirectResponse
    {
        // Kiểm tra email hợp lệ và tìm tài khoản đang hoạt động
        $duLieu = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email đã đăng ký.',
            'email.email' => 'Địa chỉ email chưa đúng định dạng.',
        ]);

        $email = strtolower(trim($duLieu['email']));
        $nguoiDung = NguoiDung::whereRaw('LOWER(email) = ?', [$email])
            ->where('trang_thai', 'ACTIVE')
            ->first();

        if (! $nguoiDung) {
            return back()
                ->withInput()
                ->with('loi', 'Không tìm thấy tài khoản đang hoạt động nào với địa chỉ email này.');
        }

        // Sinh token ngẫu nhiên và lưu bản băm vào bảng password_reset_tokens
        $tokenGoc = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => hash('sha256', $tokenGoc),
                'created_at' => now(),
            ],
        );

        // Gửi email chứa liên kết đặt lại mật khẩu
        $lienKet = route('dat-lai-mat-khau', [
            'token' => $tokenGoc,
            'email' => $email,
        ]);

        try {
            Mail::to($nguoiDung->email)->send(new DatLaiMatKhauMail(
                hoTen: $nguoiDung->ho_ten,
                lienKetDatLai: $lienKet,
                soPhutHieuLuc: self::SO_PHUT_HIEU_LUC,
            ));
        } catch (\Throwable $e) {
            Log::error('Gửi email đặt lại mật khẩu thất bại: '.$e->getMessage());

            return back()
                ->withInput()
                ->with('loi', 'Hệ thống tạm thời chưa thể gửi email (vui lòng kiểm tra cấu hình SMTP hoặc thử lại sau).');
        }

        return back()->with('thanh_cong', 'Đã gửi liên kết đặt lại mật khẩu tới email '.$email.'. Vui lòng kiểm tra hộp thư (kể cả mục Spam/Thư rác) trong vòng '.self::SO_PHUT_HIEU_LUC.' phút.');
    }

    /**
     * Hiển thị biểu mẫu nhập mật khẩu mới từ liên kết đặt lại.
     */
    public function hienFormDatLai(Request $request, string $token): View
    {
        $email = strtolower(trim((string) $request->query('email', '')));

        return view('auth.dat-lai-mat-khau', compact('token', 'email'));
    }

    /**
     * Xác minh token, kiểm tra hạn sử dụng và cập nhật mật khẩu mới cho tài khoản.
     */
    public function xuLyDatLai(Request $request): RedirectResponse
    {
        // Kiểm tra dữ liệu đầu vào
        $duLieu = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'mat_khau' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu mới.',
            'mat_khau.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'mat_khau.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        // Xác thực token và kiểm tra thời gian hiệu lực
        $email = strtolower(trim($duLieu['email']));
        $banGhi = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $banGhi || ! hash_equals((string) $banGhi->token, hash('sha256', $duLieu['token']))) {
            return back()->withInput(['email' => $email])->with('loi', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã được sử dụng.');
        }

        if ($banGhi->created_at && Carbon::parse($banGhi->created_at)->addMinutes(self::SO_PHUT_HIEU_LUC)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return redirect()->route('quen-mat-khau')->with('loi', 'Liên kết đặt lại mật khẩu đã hết hạn. Vui lòng yêu cầu gửi lại email mới.');
        }

        // Cập nhật mật khẩu mới và xóa token đã sử dụng
        $nguoiDung = NguoiDung::whereRaw('LOWER(email) = ?', [$email])
            ->where('trang_thai', 'ACTIVE')
            ->first();

        if (! $nguoiDung) {
            return back()->with('loi', 'Tài khoản không tồn tại hoặc đã bị khóa.');
        }

        $nguoiDung->update(['mat_khau_hash' => $duLieu['mat_khau']]);
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->route('dang-nhap')->with('thanh_cong', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
