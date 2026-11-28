<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ZoomMeetingService
{
    /**
     * Check if Zoom API credentials are configured in .env or config.
     */
    public static function isConfigured(): bool
    {
        $accountId = config('services.zoom.account_id', env('ZOOM_ACCOUNT_ID'));
        $clientId = config('services.zoom.client_id', env('ZOOM_CLIENT_ID'));
        $clientSecret = config('services.zoom.client_secret', env('ZOOM_CLIENT_SECRET'));

        return !empty($accountId) && !empty($clientId) && !empty($clientSecret);
    }

    /**
     * Create Authentic Meeting Credentials via Official Zoom API.
     * Supports both Instant Meetings (type=1) and Scheduled Meetings (type=2 with start_time & duration).
     */
    public static function createMeeting(
        string $topic = 'ICRW Live Masterclass',
        int $durationMinutes = 120,
        string $platform = 'zoom',
        ?string $startTime = null,
        int $meetingType = 2
    ): array {
        $platform = strtolower(trim($platform));

        if ($platform === 'meet') {
            return [
                'success'    => false,
                'is_meet'    => true,
                'open_url'   => 'https://meet.google.com/new',
                'message'    => 'Google Meet meetings must be launched via your Google Account at meet.google.com/new to generate authentic room links.',
            ];
        }

        $accountId = config('services.zoom.account_id', env('ZOOM_ACCOUNT_ID'));
        $clientId = config('services.zoom.client_id', env('ZOOM_CLIENT_ID'));
        $clientSecret = config('services.zoom.client_secret', env('ZOOM_CLIENT_SECRET'));

        if (!empty($accountId) && !empty($clientId) && !empty($clientSecret)) {
            try {
                // Request Access Token from Zoom Official OAuth Server-to-Server
                $tokenResponse = Http::asForm()
                    ->withBasicAuth($clientId, $clientSecret)
                    ->timeout(10)
                    ->post('https://zoom.us/oauth/token', [
                        'grant_type' => 'account_credentials',
                        'account_id' => $accountId,
                    ]);

                if ($tokenResponse->successful()) {
                    $tokenData = $tokenResponse->json();
                    $accessToken = $tokenData['access_token'] ?? null;

                    if ($accessToken) {
                        $payload = [
                            'topic'     => $topic,
                            'type'      => $meetingType, // 1 = Instant, 2 = Scheduled
                            'timezone'  => 'Asia/Karachi',
                            'settings'  => [
                                'host_video'        => true,
                                'participant_video' => true,
                                'join_before_host'  => false,
                                'mute_upon_entry'   => true,
                                'waiting_room'      => true,
                            ],
                        ];

                        if ($meetingType === 2) {
                            $payload['duration'] = $durationMinutes;
                            if (!empty($startTime)) {
                                $payload['start_time'] = date('Y-m-d\TH:i:s', strtotime($startTime));
                            }
                        }

                        $meetingResponse = Http::withToken($accessToken)
                            ->timeout(12)
                            ->post('https://api.zoom.us/v2/users/me/meetings', $payload);

                        if ($meetingResponse->successful()) {
                            $m = $meetingResponse->json();

                            $formattedSchedule = null;
                            if ($meetingType === 1) {
                                $formattedSchedule = 'Today • Live Instant Masterclass';
                            } elseif (!empty($startTime)) {
                                $tsStart = strtotime($startTime);
                                $tsEnd = $tsStart + ($durationMinutes * 60);
                                $formattedSchedule = date('l, M j • g:i A', $tsStart) . ' – ' . date('g:i A', $tsEnd) . ' PKT';
                            }

                            return [
                                'success'            => true,
                                'is_live_api'        => true,
                                'platform'           => 'Official Zoom Live API',
                                'meeting_type'       => $meetingType === 1 ? 'instant' : 'scheduled',
                                'link'               => $m['join_url'] ?? "https://zoom.us/j/{$m['id']}",
                                'passcode'           => $m['password'] ?? strtoupper(Str::random(8)),
                                'meeting_id'         => (string) ($m['id'] ?? ''),
                                'start_time'         => $m['start_time'] ?? null,
                                'duration'           => $m['duration'] ?? $durationMinutes,
                                'formatted_schedule' => $formattedSchedule,
                                'message'            => $meetingType === 1 
                                    ? 'Instant Zoom room created on Zoom servers successfully!' 
                                    : 'Verified Zoom Meeting scheduled on Zoom servers successfully!',
                            ];
                        }

                        $err = $meetingResponse->json()['message'] ?? 'Zoom meeting creation failed.';
                        if (str_contains(strtolower($err), 'scopes')) {
                            $err = "Zoom Scope Required: Please ensure 'meeting:write:meeting:admin' is added in Zoom Marketplace Scopes, provide a description, and click Continue to save.";
                        }

                        return [
                            'success' => false,
                            'message' => 'Zoom API Error: ' . $err,
                        ];
                    }
                }

                $tokenErr = $tokenResponse->json()['reason'] ?? ($tokenResponse->json()['message'] ?? 'Failed to authenticate with Zoom OAuth.');
                if (str_contains(strtolower($tokenErr), 'disabled by the developer')) {
                    $tokenErr = "Zoom App is currently in Draft / Inactive status in Zoom Marketplace. Please visit the 'Activation' tab in your Zoom App and click 'Activate your app'.";
                }

                return [
                    'success' => false,
                    'message' => 'Zoom Auth: ' . $tokenErr,
                ];
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'message' => 'Zoom Connection Error: ' . $e->getMessage(),
                ];
            }
        }

        return [
            'success'     => false,
            'is_live_api' => false,
            'needs_keys'  => true,
            'open_url'    => 'https://zoom.us/meeting/schedule',
            'message'     => 'Zoom Server-to-Server OAuth credentials not found in .env.',
            'help'        => "To enable instant 1-click automatic Zoom meeting scheduling, add ZOOM_ACCOUNT_ID, ZOOM_CLIENT_ID, and ZOOM_CLIENT_SECRET to your .env file.",
        ];
    }
}
