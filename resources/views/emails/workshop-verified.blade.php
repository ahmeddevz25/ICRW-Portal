<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Confirmed — ICRW Masterclass</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #f4f6f9; padding: 30px 0; }
        .main-card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #092145 0%, #064e3b 100%); padding: 32px 30px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { margin: 6px 0 0; color: #a7f3d0; font-size: 13px; font-weight: 600; }
        .content { padding: 32px 30px; }
        .greeting { font-size: 16px; font-weight: 600; color: #0f172a; margin-bottom: 12px; }
        .success-banner { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 16px 20px; margin-bottom: 24px; color: #065f46; font-size: 14px; font-weight: 600; }
        .ws-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .ws-title { font-size: 18px; font-weight: 700; color: #092145; margin: 8px 0; }
        .zoom-box { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .zoom-title { font-size: 15px; font-weight: 700; color: #1e40af; margin-bottom: 8px; }
        .footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 30px; text-align: center; font-size: 12px; color: #64748b; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-card">
            {{-- Header --}}
            <div class="header">
                <h1>Institute of Creative and Research Writing</h1>
                <p>Official Enrollment &amp; Payment Confirmation</p>
            </div>

            {{-- Content --}}
            <div class="content">
                <div class="success-banner">
                    ✔ Payment Verified: Your seat in this live masterclass is officially confirmed!
                </div>

                <div class="greeting">Dear {{ $registration->student_name }},</div>
                <p style="font-size: 14px; line-height: 1.6; color: #334155;">
                    We are pleased to inform you that your fee payment of <strong>PKR {{ number_format($registration->payment_amount, 0) }}</strong> has been verified and your live masterclass seat is now secured under ID: <strong style="color: #092145;">{{ $registration->registration_code }}</strong>.
                </p>

                {{-- Workshop Summary --}}
                <div class="ws-card">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #0284c7; letter-spacing: 0.5px;">
                        {{ $workshop->category->name ?? 'Academic Stream' }} • {{ $workshop->workshop_type }}
                    </div>
                    <div class="ws-title">{{ $workshop->title }}</div>
                    <div style="font-size: 13px; color: #475569; line-height: 1.6;">
                        <div><strong>Schedule:</strong> {{ $workshop->schedule_time }}</div>
                        <div><strong>Duration:</strong> {{ $workshop->duration }}</div>
                    </div>
                </div>

                {{-- Access Details --}}
                <div class="zoom-box">
                    <div class="zoom-title">Live Interactive Room Access</div>
                    <p style="font-size: 13px; color: #1e3a8a; margin: 0 0 8px; line-height: 1.5;">
                        The private Zoom interactive link will be activated 30 minutes prior to the live session start time. You will also receive an SMS/WhatsApp reminder with direct one-click meeting credentials.
                    </p>
                    <div style="font-size: 13px; color: #1e3a8a; font-weight: 600;">
                        Format: {{ $workshop->venue_or_link }}
                    </div>
                </div>

                <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin-top: 24px;">
                    Please ensure you have a stable internet connection and audio capability for interactive Q&amp;A critique sessions.
                </p>
            </div>

            {{-- Footer --}}
            <div class="footer">
                <div>&copy; {{ date('Y') }} Institute of Creative and Research Writing (ICRW). All rights reserved.</div>
                <div style="margin-top: 4px;">{{ cms_setting('contact_address', 'Lahore, Pakistan') }}</div>
            </div>
        </div>
    </div>
</body>
</html>
