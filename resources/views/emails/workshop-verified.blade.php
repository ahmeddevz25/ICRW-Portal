<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Confirmation — ICRW</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937; -webkit-font-smoothing: antialiased;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="background-color: #f3f4f6; padding: 32px 14px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" role="presentation" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 4px; overflow: hidden;">

                    {{-- Institutional Masthead --}}
                    <tr>
                        <td style="background-color: #092145; padding: 28px 36px; border-bottom: 3px solid #c5a059;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                <tr>
                                    <td width="54" valign="middle" style="padding-right: 14px;">
                                        <img src="{{ asset('index/welcome/logo.png') }}" alt="ICRW" width="46" height="46" style="display: block; width: 46px; height: 46px; border-radius: 50%; background-color: #ffffff; padding: 2px; border: 1px solid #c5a059;">
                                    </td>
                                    <td valign="middle">
                                        <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 19px; font-weight: 700; color: #ffffff; line-height: 1.25; letter-spacing: 0.2px;">
                                            Institute of Creative and Research Writing
                                        </div>
                                        <div style="font-size: 10px; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase; color: #d6b672; margin-top: 4px;">
                                            Official Enrollment Confirmation
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Reference & Confirmed Status Strip --}}
                    <tr>
                        <td style="background-color: #fafafa; padding: 14px 36px; border-bottom: 1px solid #e5e7eb;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                <tr>
                                    <td align="left" valign="middle" style="font-size: 12px; color: #6b7280;">
                                        Reference ID:&nbsp;
                                        <span style="font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-size: 13px; font-weight: 700; color: #092145;">{{ $registration->registration_code }}</span>
                                    </td>
                                    <td align="right" valign="middle" style="font-size: 11px; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase; color: #065f46;">
                                        Status: Seat Confirmed
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Letter Body --}}
                    <tr>
                        <td style="padding: 34px 36px 28px;">

                            <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 18px; font-weight: 700; color: #092145; margin-bottom: 12px;">
                                Dear {{ $registration->student_name }},
                            </div>
                            <p style="margin: 0 0 26px; font-size: 14px; line-height: 1.65; color: #374151;">
                                We are pleased to confirm that your enrollment fee of <strong>PKR {{ number_format($registration->payment_amount, 0) }}</strong> has been verified. Your seat for the upcoming live masterclass is officially confirmed.
                            </p>

                            {{-- Masterclass Details --}}
                            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding-bottom: 7px; margin-bottom: 14px;">
                                Confirmed Masterclass Details
                            </div>

                            <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 17px; font-weight: 700; color: #092145; line-height: 1.35; margin-bottom: 12px;">
                                {{ $workshop->title }}
                            </div>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 26px; font-size: 13.5px;">
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Academic Stream</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->category->name ?? 'Academic Stream' }} &mdash; {{ $workshop->workshop_type ?? 'Live Masterclass' }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Schedule</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->schedule_time }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Duration</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->duration }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280;">Format</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600;">{{ $workshop->venue_or_link ?: 'Live Virtual Classroom (Zoom)' }}</td>
                                </tr>
                            </table>

                            {{-- Virtual Classroom Access Callout --}}
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 26px; background-color: #f8fafc; border-left: 3px solid #092145;">
                                <tr>
                                    <td style="padding: 18px 20px;">
                                        <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #092145; margin-bottom: 6px;">
                                            Live Classroom Access
                                        </div>
                                        <p style="margin: 0 0 12px; font-size: 13px; line-height: 1.55; color: #4b5563;">
                                            Your live session credentials are now active in your Student Virtual Campus. The virtual room opens 15 minutes prior to the scheduled start time.
                                        </p>
                                        @if(!empty($workshop->zoom_link))
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="font-size: 13px;">
                                            <tr>
                                                <td width="120" style="padding: 4px 0; color: #6b7280;">Session Link</td>
                                                <td style="padding: 4px 0;"><a href="{{ $workshop->zoom_link }}" target="_blank" style="color: #092145; font-weight: 600; text-decoration: underline;">{{ $workshop->zoom_link }}</a></td>
                                            </tr>
                                            @if(!empty($workshop->zoom_passcode))
                                            <tr>
                                                <td width="120" style="padding: 4px 0; color: #6b7280;">Passcode</td>
                                                <td style="padding: 4px 0; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145;">{{ $workshop->zoom_passcode }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            {{-- CTA --}}
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 28px;">
                                <tr>
                                    <td align="left">
                                        <a href="{{ url('/student/dashboard') }}"
                                           target="_blank"
                                           style="display: inline-block; background-color: #092145; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 4px; font-size: 13px; font-weight: 600; letter-spacing: 0.2px;">
                                            Access Student Virtual Campus
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 22px; font-size: 13px; line-height: 1.6; color: #6b7280;">
                                Please ensure a stable internet connection and working audio prior to joining so you can participate fully in live critique and Q&amp;A discussions.
                            </p>

                            {{-- Formal Sign-Off --}}
                            <div style="border-top: 1px solid #e5e7eb; padding-top: 20px; font-size: 13.5px; line-height: 1.6; color: #374151;">
                                Warm regards,<br>
                                <strong style="color: #092145;">Office of Academic Admissions</strong><br>
                                <span style="color: #6b7280; font-size: 12.5px;">Institute of Creative and Research Writing (ICRW)</span>
                            </div>

                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color: #f9fafb; border-top: 1px solid #e5e7eb; padding: 18px 36px; text-align: center; font-size: 12px; color: #6b7280; line-height: 1.6;">
                            <div>
                                Admissions Desk: <strong>{{ cms_setting('payment_whatsapp_number', '+92 300 1234567') }}</strong>
                                &nbsp;&bull;&nbsp;
                                <a href="mailto:{{ cms_setting('contact_email', 'admissions@icrw.net') }}" style="color: #092145; text-decoration: none; font-weight: 600;">{{ cms_setting('contact_email', 'admissions@icrw.net') }}</a>
                            </div>
                            <div style="margin-top: 4px; font-size: 11.5px; color: #9ca3af;">
                                &copy; {{ date('Y') }} Institute of Creative and Research Writing &bull; {{ cms_setting('contact_address', 'Lahore, Pakistan') }} &bull; <a href="{{ url('/') }}" style="color: #6b7280; text-decoration: underline;">icrw.net</a>
                            </div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
