<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã OTP đặt lại mật khẩu</title>
</head>
<body style="font-family: Arial, sans-serif; color: #18181b; line-height: 1.6;">
    <div style="max-width: 520px; margin: 0 auto; padding: 24px; border: 1px solid #e4e4e7; border-radius: 12px;">
        <h2 style="margin-top: 0;">Xin chào {{ $fullName }},</h2>
        <p>Bạn đã yêu cầu đặt lại mật khẩu cho tài khoản tại <strong>Shop Quần Áo</strong>.</p>
        <p>Mã OTP xác thực của bạn là:</p>
        <div style="margin: 20px 0; padding: 14px; background-color: #f4f4f5; border-radius: 8px; text-align: center; font-size: 28px; font-weight: bold; letter-spacing: 6px;">
            {{ $otp }}
        </div>
        <p>Mã OTP này có hiệu lực trong vòng <strong>5 phút</strong>. Vui lòng không chia sẻ mã này cho bất kỳ ai.</p>
        <p style="font-size: 13px; color: #71717a;">Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email này.</p>
    </div>
</body>
</html>
