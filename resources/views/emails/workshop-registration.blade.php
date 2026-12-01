<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Acknowledgement — ICRW</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937; -webkit-font-smoothing: antialiased;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="background-color: #f3f4f6; padding: 32px 14px;">
        <tr>
            <td align="center">
                {{-- Main Institutional Stationery Card --}}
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
                                            Office of Academic Admissions
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Reference & Status Strip --}}
                    <tr>
                        <td style="background-color: #fafafa; padding: 14px 36px; border-bottom: 1px solid #e5e7eb;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
                                <tr>
                                    <td align="left" valign="middle" style="font-size: 12px; color: #6b7280;">
                                        Reference ID:&nbsp;
                                        <span style="font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace; font-size: 13px; font-weight: 700; color: #092145;">{{ $registration->registration_code }}</span>
                                    </td>
                                    <td align="right" valign="middle" style="font-size: 11px; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase; color: #92400e;">
                                        Status: Awaiting Fee Confirmation
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Main Letter Body --}}
                    <tr>
                        <td style="padding: 34px 36px 28px;">

                            {{-- Salutation --}}
                            <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 18px; font-weight: 700; color: #092145; margin-bottom: 12px;">
                                Dear {{ $registration->student_name }},
                            </div>
                            <p style="margin: 0 0 26px; font-size: 14px; line-height: 1.65; color: #374151;">
                                Thank you for applying to the Institute of Creative and Research Writing. We have received your enrollment request and provisionally reserved your seat pending verification of your masterclass fee.
                            </p>

                            {{-- Section 1: Enrollment Summary --}}
                            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding-bottom: 7px; margin-bottom: 14px;">
                                Enrollment Summary
                            </div>

                            <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 17px; font-weight: 700; color: #092145; line-height: 1.35; margin-bottom: 12px;">
                                {{ $workshop->title }}
                            </div>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 28px; font-size: 13.5px;">
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Academic Stream</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->category->name ?? 'Academic Stream' }} &mdash; {{ $workshop->workshop_type ?? 'Live Masterclass' }}</td>
                                </tr>
                                @if(!empty($workshop->instructor_name))
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Faculty Lead</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->instructor_name }}{{ $workshop->instructor_title ? ', ' . $workshop->instructor_title : '' }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Schedule</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->schedule_time }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Duration</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ $workshop->duration }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Format</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">Live Virtual Classroom (Zoom / Interactive Q&amp;A)</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 10px 0 4px; color: #6b7280; font-weight: 600;">Enrollment Fee</td>
                                    <td valign="top" style="padding: 10px 0 4px; color: #092145; font-size: 16px; font-weight: 700;">PKR {{ number_format($registration->payment_amount, 0) }}</td>
                                </tr>
                            </table>

                            {{-- Section 2: Student Portal Credentials (Only for newly auto-created accounts) --}}
                            @if(!empty($plainPassword))
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 28px; background-color: #f8fafc; border-left: 3px solid #092145;">
                                <tr>
                                    <td style="padding: 18px 20px;">
                                        <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #092145; margin-bottom: 6px;">
                                            Student Virtual Campus Access
                                        </div>
                                        <p style="margin: 0 0 12px; font-size: 13px; line-height: 1.55; color: #4b5563;">
                                            Your ICRW student portal account has been activated. Use these credentials to track your enrollment status, join live sessions, and access course materials:
                                        </p>
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="font-size: 13px;">
                                            <tr>
                                                <td width="135" style="padding: 4px 0; color: #6b7280;">Portal URL</td>
                                                <td style="padding: 4px 0;"><a href="{{ url('/student/dashboard') }}" style="color: #092145; font-weight: 600; text-decoration: underline;">{{ url('/') }}</a></td>
                                            </tr>
                                            <tr>
                                                <td width="135" style="padding: 4px 0; color: #6b7280;">Email Address</td>
                                                <td style="padding: 4px 0; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 600; color: #111827;">{{ $registration->student_email }}</td>
                                            </tr>
                                            <tr>
                                                <td width="135" style="padding: 4px 0; color: #6b7280;">Temporary Password</td>
                                                <td style="padding: 4px 0; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145;">{{ $plainPassword }}</td>
                                            </tr>
                                        </table>
                                        <div style="margin-top: 10px; font-size: 11.5px; color: #6b7280;">
                                            For account security, please update this temporary password under <em>Edit Profile</em> after signing in.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            {{-- Section 3: Fee Remittance Details --}}
                            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding-bottom: 7px; margin-bottom: 14px;">
                                Official Fee Remittance Accounts
                            </div>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 28px; font-size: 13.5px;">
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Bank Name</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ cms_setting('payment_bank_name', 'Meezan Bank Limited') }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Account Title</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; font-weight: 600; border-bottom: 1px solid #f3f4f6;">{{ cms_setting('payment_account_title', 'Institute of Creative & Research Writing') }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Account Number</td>
                                    <td valign="top" style="padding: 7px 0; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145; border-bottom: 1px solid #f3f4f6;">{{ cms_setting('payment_account_number', '01020304050607') }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">IBAN</td>
                                    <td valign="top" style="padding: 7px 0; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145; border-bottom: 1px solid #f3f4f6;">{{ cms_setting('payment_iban', 'PK64MEZN0001020304050607') }}</td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280; border-bottom: 1px solid #f3f4f6;">Easypaisa</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827; border-bottom: 1px solid #f3f4f6;">
                                        <span style="font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145;">{{ cms_setting('payment_easypaisa_number', '0300-1234567') }}</span>
                                        <span style="color: #6b7280; font-size: 12.5px;">&nbsp;({{ cms_setting('payment_easypaisa_title', 'ICRW Admissions Office') }})</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="145" valign="top" style="padding: 7px 0; color: #6b7280;">JazzCash</td>
                                    <td valign="top" style="padding: 7px 0; color: #111827;">
                                        <span style="font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #092145;">{{ cms_setting('payment_jazzcash_number', '0301-1234567') }}</span>
                                        <span style="color: #6b7280; font-size: 12.5px;">&nbsp;({{ cms_setting('payment_jazzcash_title', 'ICRW Admissions Office') }})</span>
                                    </td>
                                </tr>
                            </table>

                            {{-- Section 4: Confirmation Steps (Pure Table Layout for Gmail/Outlook compatibility) --}}
                            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding-bottom: 7px; margin-bottom: 14px;">
                                How to Confirm Your Seat
                            </div>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 26px; font-size: 13.5px; line-height: 1.6; color: #374151;">
                                <tr>
                                    <td width="28" valign="top" style="padding: 0 0 10px; font-weight: 700; color: #092145;">01.</td>
                                    <td valign="top" style="padding: 0 0 10px;">Transfer the enrollment fee of <strong>PKR {{ number_format($registration->payment_amount, 0) }}</strong> to any of the authorized ICRW accounts listed above.</td>
                                </tr>
                                <tr>
                                    <td width="28" valign="top" style="padding: 0 0 10px; font-weight: 700; color: #092145;">02.</td>
                                    <td valign="top" style="padding: 0 0 10px;">Send your payment receipt along with Reference ID <strong>{{ $registration->registration_code }}</strong> to our Admissions Desk via WhatsApp or reply directly to this email.</td>
                                </tr>
                                <tr>
                                    <td width="28" valign="top" style="padding: 0; font-weight: 700; color: #092145;">03.</td>
                                    <td valign="top" style="padding: 0;">Upon verification, your seat will be confirmed and your live Zoom classroom link will be activated in your Student Virtual Campus and sent via email.</td>
                                </tr>
                            </table>

                            {{-- Primary CTA --}}
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation" style="margin-bottom: 28px;">
                                <tr>
                                    <td align="left">
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', cms_setting('payment_whatsapp_number', '+923001234567')) }}?text={{ urlencode('Hello ICRW Admissions, sharing my fee payment receipt for Reference ID: ' . $registration->registration_code) }}"
                                           target="_blank"
                                           style="display: inline-block; background-color: #092145; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 4px; font-size: 13px; font-weight: 600; letter-spacing: 0.2px;">
                                            Submit Payment Receipt via WhatsApp
                                        </a>
                                        &nbsp;&nbsp;
                                        <a href="{{ url('/student/dashboard') }}"
                                           target="_blank"
                                           style="display: inline-block; color: #092145; text-decoration: underline; font-size: 13px; font-weight: 600; padding: 10px 4px;">
                                            Open Student Portal
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Formal Sign-Off --}}
                            <div style="border-top: 1px solid #e5e7eb; padding-top: 20px; font-size: 13.5px; line-height: 1.6; color: #374151;">
                                Warm regards,<br>
                                <strong style="color: #092145;">Office of Academic Admissions</strong><br>
                                <span style="color: #6b7280; font-size: 12.5px;">Institute of Creative and Research Writing (ICRW)</span>
                            </div>

                        </td>
                    </tr>

                    {{-- Quiet Institutional Footer --}}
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
