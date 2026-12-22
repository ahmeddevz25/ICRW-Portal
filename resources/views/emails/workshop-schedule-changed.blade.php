<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Updated</title>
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
        $isVerifiedSeat = in_array($registration->payment_status, ['verified', 'confirmed'], true)
            || $registration->enrollment_status === 'confirmed';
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
                                Quick heads-up: the timing for <strong style="color: #111827;">{{ $workshop->title }}</strong> has been updated. Your enrollment is still active, so you do not need to re-register.
                            </p>

                            {{-- Revised Timing Box --}}
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 24px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 14px;">
                                <tr>
                                    <td style="padding: 16px 18px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                            @if(!empty($previousSchedule) && $previousSchedule !== $newSchedule)
                                            <tr>
                                                <td width="135" valign="top" style="padding: 4px 0 8px; color: #6b7280;">Previous time</td>
                                                <td valign="top" style="padding: 4px 0 8px; color: #9ca3af; text-decoration: line-through;">{{ $previousSchedule }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td width="135" valign="top" style="padding: 4px 0; color: #111827; font-weight: 600;">New time</td>
                                                <td valign="top" style="padding: 4px 0; color: #15803d; font-weight: 700; font-size: 15px;">{{ $newSchedule }}</td>
                                            </tr>
                                            @if(!empty($previousDuration) && $previousDuration !== $workshop->duration)
                                            <tr>
                                                <td width="135" valign="top" style="padding: 8px 0 0; color: #6b7280;">Duration</td>
                                                <td valign="top" style="padding: 8px 0 0; color: #111827;">
                                                    <span style="color: #9ca3af; text-decoration: line-through; margin-right: 6px;">{{ $previousDuration }}</span>
                                                    <strong>{{ $workshop->duration }}</strong>
                                                </td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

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
                                    <td width="140" valign="top" style="padding: 10px 0; color: #6b7280; border-bottom: 1px solid #e5e7eb;">Duration</td>
                                    <td valign="top" style="padding: 10px 0; color: #111827; border-bottom: 1px solid #e5e7eb;">{{ $workshop->duration }}</td>
                                </tr>
                            </table>

                            {{-- Live Classroom Access (Verified/Confirmed Seats Only) --}}
                            @if($isVerifiedSeat && !empty($workshop->zoom_link))
                            <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #111827;">
                                Your meeting link
                            </p>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 24px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 14px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <div style="margin-bottom: 6px; word-break: break-all;">
                                            <span style="color: #6b7280;">Meeting Link:</span>
                                            <a href="{{ $workshop->zoom_link }}" target="_blank" style="color: #092145; font-weight: 600; text-decoration: underline;">{{ $workshop->zoom_link }}</a>
                                        </div>
                                        @if(!empty($workshop->zoom_passcode))
                                        <div style="margin-bottom: 6px;">
                                            <span style="color: #6b7280;">Passcode:</span>
                                            <strong style="color: #111827; font-family: 'SFMono-Regular', Consolas, Menlo, monospace;">{{ $workshop->zoom_passcode }}</strong>
                                        </div>
                                        @endif
                                        <div style="font-size: 12.5px; color: #6b7280;">
                                            Please join using the link above at the new time. The room opens 15 minutes early.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            @else
                            <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.6; color: #4b5563;">
                                Your updated schedule is now visible on your Student Dashboard. Your live Zoom link will appear there automatically as soon as your fee payment is verified.
                            </p>
                            @endif

                            {{-- Action Button --}}
                            <table cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 26px;">
                                <tr>
                                    <td>
                                        <a href="{{ url('/student/dashboard') }}"
                                           target="_blank"
                                           style="display: inline-block; background-color: #092145; color: #ffffff; text-decoration: none; padding: 11px 22px; border-radius: 6px; font-size: 14px; font-weight: 600;">
                                            Open Student Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.6; color: #4b5563;">
                                Sorry for any inconvenience. If the new timing does not work for you or you have any questions, simply reply to this email and we will help you out.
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
                                Admissions Desk: {{ $whatsappDisplay }} &middot;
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
