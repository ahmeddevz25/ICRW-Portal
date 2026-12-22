<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Received</title>
</head>
<body style="margin: 0; padding: 0; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937; -webkit-font-smoothing: antialiased;">
    @php
        $logoFile = public_path('index/welcome/logo-email.png');
        if (!file_exists($logoFile)) {
            $logoFile = public_path('index/welcome/logo.png');
        }
        $logoSrc = (isset($message) && file_exists($logoFile))
            ? $message->embed($logoFile)
            : asset('index/welcome/logo-email.png');
        $contactEmail = cms_setting('contact_email', 'admissions@icrw.net');
        $whatsappDisplay = cms_setting('payment_whatsapp_number', '+92 300 1234567');
        $whatsappDigits = preg_replace('/[^0-9]/', '', $whatsappDisplay);
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="background-color: #ffffff; padding: 28px 16px;">
        <tr>
            <td align="center">
                <table width="580" cellpadding="0" cellspacing="0" border="0" role="presentation" style="max-width: 580px; width: 100%;">

                    {{-- Clean Minimal Header --}}
                    <tr>
                        <td style="padding-bottom: 20px; border-bottom: 1px solid #e5e7eb;">
                            <table cellpadding="0" cellspacing="0" border="0" role="presentation">
                                <tr>
                                    <td width="48" valign="middle" style="padding-right: 12px;">
                                        <img src="{{ $logoSrc }}" alt="ICRW" width="40" height="40" style="display: block; width: 40px; height: 40px; border-radius: 50%;">
                                    </td>
                                    <td valign="middle">
                                        <div style="font-size: 15px; font-weight: 600; color: #111827; line-height: 1.3;">
                                            Institute of Creative and Research Writing
                                        </div>
                                        <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                                            icrw.net
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Main Content --}}
                    <tr>
                        <td style="padding: 28px 0 24px;">
                            <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6; color: #111827;">
                                Hi {{ $registration->student_name }},
                            </p>
                            <p style="margin: 0 0 22px; font-size: 15px; line-height: 1.6; color: #374151;">
                                Thanks for registering for <strong style="color: #111827;">{{ $workshop->title }}</strong>. We have reserved your spot while we wait for your fee confirmation.
                            </p>

                            {{-- Workshop Summary --}}
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 24px; border-top: 1px solid #e5e7eb; font-size: 14px;">
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Reference ID</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; font-weight: 600; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; border-bottom: 1px solid #f3f4f6;">{{ $registration->registration_code }}</td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Workshop</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->title }}</td>
                                </tr>
                                @if(!empty($workshop->instructor_name))
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Instructor</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; border-bottom: 1px solid #f3f4f6;">{{ $workshop->instructor_name }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Schedule</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; border-bottom: 1px solid #f3f4f6;">{{ $workshop->schedule_time }}</td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Duration</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; border-bottom: 1px solid #f3f4f6;">{{ $workshop->duration }}</td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #e5e7eb;">Fee</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #e5e7eb;">PKR {{ number_format($registration->payment_amount, 0) }}</td>
                                </tr>
                            </table>

                            {{-- Newly Created Student Account Credentials --}}
                            @if(!empty($plainPassword))
                            <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #111827;">
                                Your Student Portal Login
                            </p>
                            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6; color: #4b5563;">
                                An account has been created for you so you can check your enrollment status and join live sessions:
                            </p>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 24px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 14px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <div style="margin-bottom: 6px;"><span style="color: #6b7280;">Email:</span> <strong style="color: #111827;">{{ $registration->student_email }}</strong></div>
                                        <div style="margin-bottom: 6px;"><span style="color: #6b7280;">Temporary Password:</span> <strong style="color: #111827; font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ $plainPassword }}</strong></div>
                                        <div style="font-size: 12.5px; color: #6b7280;">You can change this password anytime from your dashboard.</div>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            {{-- Payment Accounts --}}
                            <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #111827;">
                                How to complete your payment
                            </p>
                            <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #4b5563;">
                                Transfer <strong>PKR {{ number_format($registration->payment_amount, 0) }}</strong> to any of the accounts below, then send your payment screenshot along with Reference ID <strong>{{ $registration->registration_code }}</strong> on WhatsApp or by replying to this email.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 24px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13.5px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">Bank</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827; font-weight: 600;">{{ cms_setting('payment_bank_name', 'Meezan Bank Limited') }}</td>
                                            </tr>
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">Account Title</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827;">{{ cms_setting('payment_account_title', 'Institute of Creative & Research Writing') }}</td>
                                            </tr>
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">Account No.</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827; font-weight: 600; font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ cms_setting('payment_account_number', '01020304050607') }}</td>
                                            </tr>
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">IBAN</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827; font-weight: 600; font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ cms_setting('payment_iban', 'PK64MEZN0001020304050607') }}</td>
                                            </tr>
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">Easypaisa</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827;">
                                                    <strong style="font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ cms_setting('payment_easypaisa_number', '0300-1234567') }}</strong>
                                                    <span style="color: #6b7280;">({{ cms_setting('payment_easypaisa_title', 'ICRW Admissions Office') }})</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td width="130" valign="top" style="padding: 4px 0; color: #6b7280;">JazzCash</td>
                                                <td valign="top" style="padding: 4px 0; color: #111827;">
                                                    <strong style="font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ cms_setting('payment_jazzcash_number', '0301-1234567') }}</strong>
                                                    <span style="color: #6b7280;">({{ cms_setting('payment_jazzcash_title', 'ICRW Admissions Office') }})</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Action Button --}}
                            <table cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 26px;">
                                <tr>
                                    <td>
                                        <a href="https://wa.me/{{ $whatsappDigits }}?text={{ urlencode('Hello ICRW Admissions, here is my payment receipt for Reference ID: ' . $registration->registration_code) }}"
                                           target="_blank"
                                           style="display: inline-block; background-color: #092145; color: #ffffff; text-decoration: none; padding: 11px 22px; border-radius: 6px; font-size: 14px; font-weight: 600;">
                                            Send Receipt on WhatsApp
                                        </a>
                                        &nbsp;&nbsp;&nbsp;
                                        <a href="{{ url('/student/dashboard') }}"
                                           target="_blank"
                                           style="display: inline-block; color: #092145; text-decoration: underline; font-size: 14px; font-weight: 500;">
                                            Open Student Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.6; color: #4b5563;">
                                Once we verify your payment, we will email your confirmation along with the live Zoom link.
                            </p>

                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #374151;">
                                Best regards,<br>
                                <strong style="color: #111827;">ICRW Admissions Team</strong>
                            </p>
                        </td>
                    </tr>

                    {{-- Minimal Footer --}}
                    <tr>
                        <td style="padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; line-height: 1.6;">
                            <div>
                                Questions? Reply to this email or WhatsApp us at {{ $whatsappDisplay }} &middot;
                                <a href="mailto:{{ $contactEmail }}" style="color: #4b5563; text-decoration: none;">{{ $contactEmail }}</a>
                            </div>
                            <div style="margin-top: 4px; color: #9ca3af;">
                                &copy; {{ date('Y') }} Institute of Creative and Research Writing, {{ cms_setting('contact_address', 'Lahore, Pakistan') }}
                            </div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
