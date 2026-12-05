<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Đặt lại mật khẩu - Sân Cầu Lông Ngôi Sao</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f3f4f6; margin: 0; padding: 24px; color: #1f2937;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e5e7eb; padding: 28px;">
        <h2 style="margin: 0 0 12px; color: #059669;">Sân Cầu Lông Ngôi Sao</h2>
        <p style="margin: 0 0 12px; font-size: 14px;">Xin chào <strong>{{ $hoTen }}</strong>,</p>
        <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6;">
            Bạn vừa yêu cầu đặt lại mật khẩu cho tài khoản của mình. Bấm vào nút bên dưới để tạo mật khẩu mới (liên kết có hiệu lực trong <strong>{{ $soPhutHieuLuc }} phút</strong>):
        </p>
        <p style="text-align: center; margin: 24px 0;">
            <a href="{{ $lienKetDatLai }}" style="display: inline-block; background-color: #059669; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 14px; padding: 12px 24px; border-radius: 8px;">
                Đặt lại mật khẩu ngay
            </a>
        </p>
        <p style="margin: 0 0 8px; font-size: 12px; color: #6b7280;">
            Nếu nút không hoạt động, hãy sao chép đường dẫn sau vào trình duyệt:
        </p>
        <p style="margin: 0 0 18px; font-size: 12px; word-break: break-all; color: #047857;">
            {{ $lienKetDatLai }}
        </p>
        <p style="margin: 0; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; padding-top: 12px;">
            Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này — mật khẩu hiện tại của bạn vẫn an toàn.
        </p>
    </div>
</body>
</html>
