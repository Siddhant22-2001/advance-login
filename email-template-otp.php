<!DOCTYPE html>

<html>
<head>
<meta charset="UTF-8">
<title>OTP Verification</title>
</head>

<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif;">

    <table align="center" width="100%" cellpadding="0" cellspacing="0" style="padding:40px 0;">
        <tr>
            <td align="center">

                <table width="500" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; box-shadow:0 3px 10px rgba(0,0,0,0.08);">

                    <!-- Header -->

                    <tr>
                        <td style="background:#1a1a1a; color:#ffffff; text-align:center; padding:25px; border-radius:8px 8px 0 0;">
                            <h2 style="margin:0; font-weight:bold;">SecureApp Authentication</h2>
                        </td>
                    </tr>

                    <!-- Body -->

                    <tr>
                        <td style="padding:35px; text-align:center; color:#333333;">

                            <p style="font-size:18px; margin-bottom:10px;">Hello <?php echo htmlspecialchars($user_name); ?>!</p>

                            <p style="color:#666666; font-size:14px; line-height:1.6;">
                                We received a request to access your SecureApp account.
                                Use the verification code below to complete your login.
                            </p>

                            <!-- OTP Box -->

                            <div style="margin:30px 0;">
                                <span style="display:inline-block; background:#f1f5ff; border:2px dashed #4a6cf7; padding:15px 30px; font-size:32px; letter-spacing:8px; font-weight:bold; color:#4a6cf7; border-radius:6px;">
                                    <?php echo htmlspecialchars($otp); ?>
                                </span>
                            </div>

                            <p style="color:#777777; font-size:14px;">
                                This code will expire in <b>5 minutes</b>. Do not share it with anyone.
                            </p>

                            <!-- Security Notice -->

                            <p style="margin-top:25px; font-size:13px; color:#999999;">
                                If you did not request this code, please ignore this email or change your password immediately.
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->

                    <tr>
                        <td style="background:#f7f7f7; text-align:center; padding:20px; font-size:12px; color:#888888; border-radius:0 0 8px 8px;">
                            © <?php echo date('Y'); ?> SecureApp. All rights reserved.<br>
                            This is an automated message. Please do not reply.
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
