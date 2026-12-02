<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisitor
{
    private static ?bool $tableExists = null;

    /**
     * Track real human visits to public website pages (non-blocking & bot-filtered).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (!$this->shouldTrack($request, $response)) {
                return $response;
            }

            if (self::$tableExists === null) {
                self::$tableExists = Schema::hasTable('site_visits');
            }
            if (!self::$tableExists) {
                return $response;
            }

            $ip = $request->ip() ?: '0.0.0.0';
            $ua = (string) ($request->userAgent() ?? '');
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $tz = config('app.timezone', 'Asia/Karachi');
            $todayPkt = now()->timezone($tz)->toDateString();

            $path = '/' . ltrim($request->path(), '/');
            $queryId = $request->query('id');
            $fullPath = $queryId ? ($path . '?id=' . $queryId) : $path;
            $fullPath = mb_substr($fullPath, 0, 255);

            $visitorHash = hash('sha256', $ip . '|' . mb_substr($ua, 0, 180));

            // Deduplicate rapid reloads of the exact same page within 60 seconds by the same visitor
            $alreadyTracked = SiteVisit::where('visitor_hash', $visitorHash)
                ->where('path', $fullPath)
                ->where('created_at', '>=', now()->subSeconds(60))
                ->exists();

            if ($alreadyTracked) {
                return $response;
            }

            $uaInfo = SiteVisit::parseUserAgent($ua);
            $referrer = $request->headers->get('referer');
            $referrerSource = SiteVisit::parseReferrerSource($referrer, $request->getHost());

            SiteVisit::create([
                'session_id'      => $sessionId,
                'visitor_hash'    => $visitorHash,
                'ip_address'      => $ip,
                'user_id'         => Auth::id(),
                'path'            => $fullPath,
                'page_title'      => SiteVisit::resolvePageTitle($path, is_string($queryId) ? $queryId : null),
                'referrer'        => $referrer ? mb_substr($referrer, 0, 500) : null,
                'referrer_source' => $referrerSource,
                'device_type'     => $uaInfo['device_type'],
                'browser'         => $uaInfo['browser'],
                'os'              => $uaInfo['os'],
                'user_agent'      => $ua ? mb_substr($ua, 0, 1000) : null,
                'visited_date'    => $todayPkt,
            ]);
        } catch (\Throwable $e) {
            // Never interrupt public page rendering if tracking fails
            \Log::debug('Visitor tracking skipped: ' . $e->getMessage());
        }

        return $response;
    }

    /**
     * Determine whether this HTTP request represents a trackable public human page view.
     */
    private function shouldTrack(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($response->getStatusCode() !== 200) {
            return false;
        }

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            return false;
        }

        // Only track public frontend pages
        $isPublicPage = $request->is('/')
            || $request->is('faculty')
            || $request->is('workshop-details')
            || $request->is('page/*')
            || $request->is('demo')
            || $request->is('demo/faculty')
            || $request->is('demo/workshop-details')
            || $request->is('demo/page/*');

        if (!$isPublicPage) {
            return false;
        }

        // Ignore known bots & crawlers
        $ua = strtolower((string) ($request->userAgent() ?? ''));
        $bots = [
            'bot', 'crawl', 'spider', 'slurp', 'mediapartners', 'adsbot',
            'facebookexternalhit', 'twitterbot', 'linkedinbot', 'whatsapp',
            'telegrambot', 'bingpreview', 'curl/', 'wget/', 'python-requests',
            'postmanruntime', 'headlesschrome', 'lighthouse', 'uptimerobot',
        ];
        foreach ($bots as $bot) {
            if ($ua !== '' && str_contains($ua, $bot)) {
                return false;
            }
        }

        return true;
    }
}
