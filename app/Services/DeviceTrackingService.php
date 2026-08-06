<?php

namespace App\Services;

use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class DeviceTrackingService
{
    /**
     * Collect comprehensive device and visitor information
     */
    public function collectTrackingInfo(Request $request): array
    {
        return [
            'ip_address' => $this->getIpAddress($request),
            'user_agent' => $this->getUserAgent($request),
            'referrer' => $this->getReferrer($request),
            'country_code' => null,
            'device_type' => $this->getDeviceType(),
            'device_details' => $this->getDeviceDetails()
        ];
    }

    /**
     * Get IP Address
     */
    protected function getIpAddress(Request $request): string
    {
        return $request->ip();
    }

    /**
     * Get User Agent String
     */
    protected function getUserAgent(Request $request): string
    {
        return $request->userAgent() ?? 'Unknown';
    }

    /**
     * Get Referrer URL
     */
    protected function getReferrer(Request $request): ?string
    {
        return $request->headers->get('referer');
    }

    /**
     * Detect Device Type
     */
    protected function getDeviceType(): string
    {
        $agent = new Agent();

        if ($agent->isDesktop()) {
            return 'desktop';
        }

        if ($agent->isMobile()) {
            return 'mobile';
        }

        if ($agent->isTablet()) {
            return 'tablet';
        }

        return 'unknown';
    }

    /**
     * Collect Detailed Device Information
     */
    protected function getDeviceDetails(): array
    {
        $agent = new Agent();

        return [
            'platform' => $agent->platform(),
            'platform_version' => $agent->version($agent->platform()),
            'browser' => $agent->browser(),
            'browser_version' => $agent->version($agent->browser()),
            'is_mobile' => $agent->isMobile(),
            'is_tablet' => $agent->isTablet(),
            'is_desktop' => $agent->isDesktop(),
            'language' => $agent->languages()[0] ?? null,
        ];
    }
}
