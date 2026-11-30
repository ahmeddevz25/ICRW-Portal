<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Received &amp; Fee Payment Details — ICRW</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased; line-height: 1.5; }
        table { border-collapse: collapse; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #f1f5f9; padding: 36px 0; }
        .main-card { max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(9,33,69,0.08); border: 1px solid #e2e8f0; }
        
        /* Header */
        .header { background: linear-gradient(135deg, #092145 0%, #0d2e61 50%, #064e3b 100%); padding: 36px 32px 30px; text-align: center; color: #ffffff; }
        .header-badge { display: inline-block; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); border-radius: 20px; padding: 4px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #fef08a; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 23px; font-weight: 800; letter-spacing: -0.5px; color: #ffffff; }
        .header p { margin: 6px 0 0; color: #cbd5e1; font-size: 13px; font-weight: 500; }

        /* Content */
        .content { padding: 32px 30px; }
        .greeting { font-size: 17px; font-weight: 700; color: #092145; margin-bottom: 12px; }
        .intro-text { font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 20px; }
        
        /* Code Pill */
        .code-banner { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 14px 18px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; }
        .code-label { font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; letter-spacing: 0.5px; }
        .code-val { font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 16px; font-weight: 800; color: #092145; letter-spacing: 0.5px; }

        /* Workshop Summary Card */
        .ws-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; margin: 20px 0 24px; }
        .ws-stream { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: #e0f2fe; color: #0369a1; margin-bottom: 8px; }
        .ws-title { font-size: 18px; font-weight: 800; color: #092145; line-height: 1.4; margin: 0 0 12px; }
        .ws-grid { width: 100%; font-size: 13px; color: #334155; }
        .ws-grid td { padding: 5px 0; vertical-align: top; }
        .ws-grid .meta-label { color: #64748b; width: 120px; font-weight: 600; }
        .ws-grid .meta-value { font-weight: 600; color: #0f172a; }
        .fee-highlight { font-size: 17px; font-weight: 800; color: #047857; }

        /* Bank Account Box */
        .bank-box { background: #ffffff; border: 2px solid #10b981; border-radius: 12px; padding: 22px; margin: 24px 0; box-shadow: 0 4px 12px rgba(16,185,129,0.06); }
        .bank-header { font-size: 15px; font-weight: 800; color: #065f46; margin: 0 0 14px; display: flex; align-items: center; border-bottom: 1px solid #d1fae5; padding-bottom: 10px; }
        .bank-pill { display: inline-block; background: #ecfdf5; color: #047857; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; margin-left: auto; }
        
        .bank-table { width: 100%; font-size: 13px; line-height: 1.6; }
        .bank-table td { padding: 6px 0; vertical-align: top; }
        .bank-table .label-col { width: 130px; color: #475569; font-weight: 600; }
        .bank-table .val-col { color: #0f172a; font-weight: 700; }
        
        .code-box { display: inline-block; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 13.5px; font-weight: 800; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 3px 8px; color: #092145; }
        
        /* Mobile Wallets Sub-card */
        .wallet-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-top: 14px; font-size: 13px; }
        
        /* Steps List */
        .steps-box { background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; padding: 18px 20px; margin: 24px 0; }
        .steps-title { font-size: 14px; font-weight: 800; color: #092145; margin: 0 0 12px; }
        .step-item { font-size: 13px; color: #334155; margin-bottom: 10px; line-height: 1.5; padding-left: 24px; position: relative; }
        .step-number { position: absolute; left: 0; top: 0; width: 18px; height: 18px; border-radius: 50%; background: #092145; color: #fff; font-size: 10px; font-weight: 700; text-align: center; line-height: 18px; }

        /* WhatsApp Button */
        .cta-container { text-align: center; margin: 28px 0 20px; }
        .cta-btn { display: inline-block; background: #25D366; color: #ffffff !important; text-decoration: none; padding: 13px 28px; border-radius: 30px; font-weight: 700; font-size: 14px; box-shadow: 0 4px 14px rgba(37,211,102,0.35); }
        .cta-btn:hover { background: #1eb956; }

        /* Footer */
        .footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 24px 30px; text-align: center; font-size: 12px; color: #64748b; line-height: 1.6; }
        .footer a { color: #092145; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-card">
            {{-- Header --}}
            <div class="header">
                <div class="header-badge">ICRW Academic Admissions</div>
                <h1>Institute of Creative and Research Writing</h1>
                <p>Live Masterclass Registration &amp; Fee Payment Desk</p>
            </div>

            {{-- Body Content --}}
            <div class="content">
                <div class="greeting">Dear {{ $registration->student_name }},</div>
                <p class="intro-text">
                    Thank you for applying to enroll in the ICRW live masterclass. Your registration details have been received and your seat reservation is currently pending fee confirmation.
                </p>

                {{-- Reservation Code Bar --}}
                <table width="100%" cellpadding="0" cellspacing="0" class="code-banner">
                    <tr>
                        <td align="left">
                            <span class="code-label">Reservation Reference ID</span><br>
                            <span class="code-val">{{ $registration->registration_code }}</span>
                        </td>
                        <td align="right">
                            <span style="display: inline-block; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; border-radius: 20px; padding: 4px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                Awaiting Payment
                            </span>
                        </td>
                    </tr>
                </table>

                @if(!empty($plainPassword))
                {{-- Auto-Created Student Virtual Campus Credentials --}}
                <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; padding: 20px; margin: 20px 0;">
                    <div style="font-size: 14px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                        🎓 Student Virtual Campus Credentials
                    </div>
                    <p style="font-size: 13px; color: #166534; margin: 0 0 12px; line-height: 1.5;">
                        An official ICRW Student account has been created for your email. You can use these credentials to access your Student Dashboard, Live Zoom Classes, and Certificates:
                    </p>
                    <table width="100%" cellpadding="0" cellspacing="0" style="font-size: 13px; line-height: 1.8;">
                        <tr>
                            <td style="width: 140px; color: #475569; font-weight: 600;">Student Portal:</td>
                            <td style="color: #092145; font-weight: 700;"><a href="{{ url('/') }}" style="color: #092145; text-decoration: underline;">{{ url('/') }}</a></td>
                        </tr>
                        <tr>
                            <td style="color: #475569; font-weight: 600;">Registered Email:</td>
                            <td style="color: #0f172a; font-weight: 700;"><span class="code-box">{{ $registration->student_email }}</span></td>
                        </tr>
                        <tr>
                            <td style="color: #475569; font-weight: 600;">Initial Password:</td>
                            <td style="color: #0f172a; font-weight: 700;"><span class="code-box" style="color: #047857; background: #ffffff;">{{ $plainPassword }}</span></td>
                        </tr>
                    </table>
                    <div style="margin-top: 10px; font-size: 11.5px; color: #64748b;">
                        <em>Note: You can change your password anytime after logging into your Student Profile.</em>
                    </div>
                </div>
                @endif

                {{-- Workshop Summary --}}
                <div class="ws-card">
                    <span class="ws-stream">{{ $workshop->category->name ?? 'Academic Stream' }} &bull; {{ $workshop->workshop_type ?? 'Live Interactive' }}</span>
                    <div class="ws-title">{{ $workshop->title }}</div>

                    <table class="ws-grid">
                        @if(!empty($workshop->instructor_name))
                        <tr>
                            <td class="meta-label">Faculty Lead:</td>
                            <td class="meta-value">{{ $workshop->instructor_name }} {{ $workshop->instructor_title ? '— ' . $workshop->instructor_title : '' }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="meta-label">Live Schedule:</td>
                            <td class="meta-value">{{ $workshop->schedule_time }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Duration:</td>
                            <td class="meta-value">{{ $workshop->duration }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Format:</td>
                            <td class="meta-value">Live Virtual Classroom (Zoom / Interactive Q&amp;A)</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Enrollment Fee:</td>
                            <td class="meta-value"><span class="fee-highlight">PKR {{ number_format($registration->payment_amount, 0) }}</span></td>
                        </tr>
                    </table>
                </div>

                {{-- Official Fee Payment Accounts Box --}}
                <div class="bank-box">
                    <div class="bank-header">
                        <span>Official Fee Payment Accounts</span>
                        <span class="bank-pill">Authorized ICRW Accounts</span>
                    </div>

                    <table class="bank-table">
                        <tr>
                            <td class="label-col">Bank Name:</td>
                            <td class="val-col">{{ cms_setting('payment_bank_name', 'Meezan Bank Limited') }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Account Title:</td>
                            <td class="val-col">{{ cms_setting('payment_account_title', 'Institute of Creative & Research Writing') }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Account Number:</td>
                            <td class="val-col"><span class="code-box">{{ cms_setting('payment_account_number', '01020304050607') }}</span></td>
                        </tr>
                        <tr>
                            <td class="label-col">IBAN:</td>
                            <td class="val-col"><span class="code-box">{{ cms_setting('payment_iban', 'PK64MEZN0001020304050607') }}</span></td>
                        </tr>
                    </table>

                    {{-- Mobile Wallets Sub-section --}}
                    <div class="wallet-card">
                        <div style="font-weight: 700; color: #092145; margin-bottom: 6px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
                            Mobile Wallet Options:
                        </div>
                        <div style="margin-bottom: 4px;">
                            <strong>Easypaisa:</strong> <span class="code-box" style="font-size: 12.5px;">{{ cms_setting('payment_easypaisa_number', '0300-1234567') }}</span> <span style="color: #64748b;">({{ cms_setting('payment_easypaisa_title', 'ICRW Office') }})</span>
                        </div>
                        <div>
                            <strong>JazzCash:</strong> <span class="code-box" style="font-size: 12.5px;">{{ cms_setting('payment_jazzcash_number', '0301-1234567') }}</span> <span style="color: #64748b;">({{ cms_setting('payment_jazzcash_title', 'ICRW Office') }})</span>
                        </div>
                    </div>
                </div>

                {{-- Step-by-Step Instructions --}}
                <div class="steps-box">
                    <div class="steps-title">3 Simple Steps to Confirm Your Seat:</div>
                    <div class="step-item">
                        <span class="step-number">1</span>
                        Transfer the fee of <strong>PKR {{ number_format($registration->payment_amount, 0) }}</strong> to any of the authorized accounts above (Online Banking, ATM, Easypaisa, or JazzCash).
                    </div>
                    <div class="step-item">
                        <span class="step-number">2</span>
                        Send a clear screenshot / receipt of the payment along with your Reservation ID (<strong>{{ $registration->registration_code }}</strong>) via WhatsApp to our admissions desk or simply reply to this email.
                    </div>
                    <div class="step-item">
                        <span class="step-number">3</span>
                        Once verified by our team, your seat is locked in, and you will receive your official <strong>Zoom Virtual Classroom Passcode &amp; Course Packet</strong> on your registered email &amp; WhatsApp.
                    </div>
                </div>

                {{-- WhatsApp Quick Action Button --}}
                <div class="cta-container">
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', cms_setting('payment_whatsapp_number', '+923001234567')) }}?text=Hello%20ICRW%20Admissions,%20here%20is%20my%20payment%20slip%20for%20Registration%20ID:%20{{ $registration->registration_code }}" target="_blank" class="cta-btn">
                        Submit Payment Slip via WhatsApp &rarr;
                    </a>
                </div>

                <p style="font-size: 12.5px; color: #64748b; margin-top: 24px; text-align: center;">
                    Need assistance? Call or WhatsApp us at <strong>{{ cms_setting('payment_whatsapp_number', '+92 300 1234567') }}</strong> or email <a href="mailto:{{ cms_setting('contact_email', 'info@icrw.net') }}" style="color: #092145; font-weight: 600;">{{ cms_setting('contact_email', 'info@icrw.net') }}</a>.
                </p>
            </div>

            {{-- Footer --}}
            <div class="footer">
                <div>&copy; {{ date('Y') }} Institute of Creative and Research Writing (ICRW). All rights reserved.</div>
                <div style="margin-top: 4px; font-size: 11.5px;">{{ cms_setting('contact_address', 'Lahore, Pakistan') }} &bull; <a href="{{ url('/') }}">Visit Official Website</a></div>
            </div>
        </div>
    </div>
</body>
</html>
