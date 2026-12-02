<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteVisit extends Model
{
    protected $fillable = [
        'session_id',
        'visitor_hash',
        'ip_address',
        'user_id',
        'path',
        'page_title',
        'referrer',
        'referrer_source',
        'device_type',
        'browser',
        'os',
        'user_agent',
        'visited_date',
    ];

    protected $casts = [
        'visited_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Parse basic device, browser, and OS from a User-Agent string.
     */
    public static function parseUserAgent(?string $ua): array
    {
        $uaStr = (string) $ua;
        $uaLower = strtolower($uaStr);

        // Device type
        $device = 'Desktop';
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $uaStr)) {
            $device = 'Tablet';
        } elseif (preg_match('/mobile|iphone|ipod|android|blackberry|opera mini|iemobile|wpdesktop/i', $uaStr)) {
            $device = 'Mobile';
        }

        // Browser
        $browser = 'Other';
        if (str_contains($uaLower, 'edg/') || str_contains($uaLower, 'edge/')) {
            $browser = 'Edge';
        } elseif (str_contains($uaLower, 'opr/') || str_contains($uaLower, 'opera')) {
            $browser = 'Opera';
        } elseif (str_contains($uaLower, 'firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($uaLower, 'chrome/') || str_contains($uaLower, 'crios/')) {
            $browser = 'Chrome';
        } elseif (str_contains($uaLower, 'safari/')) {
            $browser = 'Safari';
        }

        // Operating System
        $os = 'Other';
        if (str_contains($uaLower, 'windows')) {
            $os = 'Windows';
        } elseif (str_contains($uaLower, 'android')) {
            $os = 'Android';
        } elseif (str_contains($uaLower, 'iphone') || str_contains($uaLower, 'ipad') || str_contains($uaLower, 'ipod')) {
            $os = 'iOS';
        } elseif (str_contains($uaLower, 'mac os x') || str_contains($uaLower, 'macintosh')) {
            $os = 'macOS';
        } elseif (str_contains($uaLower, 'linux')) {
            $os = 'Linux';
        }

        return [
            'device_type' => $device,
            'browser'     => $browser,
            'os'          => $os,
        ];
    }

    /**
     * Categorize traffic referrer into a clean source label.
     */
    public static function parseReferrerSource(?string $referrer, ?string $currentHost = null): string
    {
        if (empty($referrer)) {
            return 'Direct';
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        if (empty($host)) {
            return 'Direct';
        }

        if ($currentHost && (str_contains($host, strtolower($currentHost)) || str_contains(strtolower($currentHost), $host))) {
            return 'Internal';
        }

        if (str_contains($host, 'google.')) {
            return 'Google';
        }
        if (str_contains($host, 'facebook.') || str_contains($host, 'fb.com') || str_contains($host, 'm.facebook')) {
            return 'Facebook';
        }
        if (str_contains($host, 'instagram.')) {
            return 'Instagram';
        }
        if (str_contains($host, 'whatsapp.') || str_contains($host, 'wa.me')) {
            return 'WhatsApp';
        }
        if (str_contains($host, 'linkedin.') || str_contains($host, 'lnkd.in')) {
            return 'LinkedIn';
        }
        if (str_contains($host, 'youtube.') || str_contains($host, 'youtu.be')) {
            return 'YouTube';
        }
        if (str_contains($host, 't.co') || str_contains($host, 'twitter.') || str_contains($host, 'x.com')) {
            return 'X / Twitter';
        }
        if (str_contains($host, 'bing.') || str_contains($host, 'yahoo.') || str_contains($host, 'duckduckgo.')) {
            return 'Search Engine';
        }

        return preg_replace('/^www\./', '', $host);
    }

    /**
     * Resolve a human-friendly page label from a request path.
     */
    public static function resolvePageTitle(string $path, ?string $queryId = null): string
    {
        $clean = trim(preg_replace('#^demo/?#', '', ltrim($path, '/')), '/');

        if ($clean === '' || $clean === '/') {
            return 'Home Page';
        }
        if ($clean === 'faculty') {
            return 'Faculty Directory';
        }
        if ($clean === 'workshop-details') {
            return $queryId ? "Workshop Details ({$queryId})" : 'Workshop Details';
        }
        if (str_starts_with($clean, 'page/')) {
            $slug = substr($clean, 5);
            return 'Page: ' . ucwords(str_replace('-', ' ', $slug));
        }

        return '/' . $clean;
    }
}
