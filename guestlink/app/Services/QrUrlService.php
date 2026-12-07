<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Facades\Cache;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrUrlService
{
    /** Per-request memoized host/tunnel/LAN detection to avoid repeated disk/DNS lookups on batch QR sheets. */
    private static ?array $memoHostContext = null;

    private static function escapeWifiField(string $value): string
    {
        return str_replace(['\\', ';', ',', '"', ':'], ['\\\\', '\\;', '\\,', '\\"', '\\:'], $value);
    }

    /**
     * Cache wrapper that safely falls back to direct generation if the file cache store encounters a transient error.
     */
    private static function safeCacheRemember(string $key, int $ttlSeconds, callable $callback): string
    {
        try {
            return (string) Cache::remember($key, $ttlSeconds, $callback);
        } catch (\Throwable $e) {
            return (string) $callback();
        }
    }

    /**
     * Get current hotel-wide Wi-Fi configuration & auto-connect QR SVGs.
     * Supports periodic Wi-Fi reset/cleanup while keeping guest experience 100% scan-only (no manual voucher typing).
     */
    public static function getWifiConfig(): array
    {
        $configPath = storage_path('app/hotel_wifi.json');
        $saved = [];
        if (file_exists($configPath)) {
            $decoded = json_decode(@file_get_contents($configPath), true);
            if (is_array($decoded)) {
                $saved = $decoded;
            }
        }

        $wifiSsid = $saved['ssid'] ?? config('services.guestlink.wifi_ssid', 'MadisonPark_Guest');
        $wifiPassword = array_key_exists('password', $saved)
            ? (string) $saved['password']
            : (string) config('services.guestlink.wifi_password', 'luxurywelcome');
        $rawMode = $saved['qr_mode'] ?? 'local';
        $qrMode = in_array($rawMode, ['local', 'public'], true) ? $rawMode : 'local';
        $customLanIp = trim((string) ($saved['custom_lan_ip'] ?? ''));
        $lastResetAt = $saved['last_reset_at'] ?? now()->startOfDay()->toDateTimeString();

        $escapedSsid = self::escapeWifiField($wifiSsid);
        $escapedPass = self::escapeWifiField($wifiPassword);
        $wifiPayload = $wifiPassword !== ''
            ? "WIFI:T:WPA;S:{$escapedSsid};P:{$escapedPass};;"
            : "WIFI:T:nopass;S:{$escapedSsid};;";

        $wifiQr = self::safeCacheRemember('qr_svg_wifi320_' . md5($wifiPayload), 3600, function () use ($wifiPayload) {
            return (string) QrCode::format('svg')
                ->size(320)->margin(2)->errorCorrection('M')->generate($wifiPayload);
        });

        $wifiQrMini = self::safeCacheRemember('qr_svg_wifi110_' . md5($wifiPayload), 3600, function () use ($wifiPayload) {
            return (string) QrCode::format('svg')
                ->size(110)->margin(1)->errorCorrection('M')->generate($wifiPayload);
        });

        return [
            'wifiSsid'      => $wifiSsid,
            'wifiPassword'  => $wifiPassword,
            'wifiPayload'   => $wifiPayload,
            'wifiQr'        => $wifiQr,
            'wifiQrMini'    => $wifiQrMini,
            'wifiLastReset' => $lastResetAt,
            'qrMode'        => $qrMode,
            'customLanIp'   => $customLanIp,
        ];
    }

    /**
     * Save or reset hotel-wide Wi-Fi & QR mode configuration.
     */
    public static function updateWifiConfig(string $ssid, ?string $password, ?string $qrMode = null, ?string $customLanIp = null): array
    {
        $current = self::getWifiConfig();

        $data = [
            'ssid'          => trim($ssid) ?: 'MadisonPark_Guest',
            'password'      => trim((string) $password),
            'qr_mode'       => in_array($qrMode, ['local', 'public'], true) ? $qrMode : ($current['qrMode'] ?? 'local'),
            'custom_lan_ip' => $customLanIp !== null ? trim($customLanIp) : ($current['customLanIp'] ?? ''),
            'last_reset_at' => now()->toDateTimeString(),
        ];

        @file_put_contents(storage_path('app/hotel_wifi.json'), json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        self::$memoHostContext = null;

        return self::getWifiConfig();
    }

    /**
     * Quick toggle between 'local' (Local Wi-Fi Network QR) and 'public' (Cloudflare Tunnel QR).
     */
    public static function setQrMode(string $mode, ?string $customLanIp = null): array
    {
        $current = self::getWifiConfig();
        return self::updateWifiConfig(
            $current['wifiSsid'],
            $current['wifiPassword'],
            in_array($mode, ['local', 'public'], true) ? $mode : 'local',
            $customLanIp
        );
    }

    /**
     * Resolve public and local URLs + QR SVGs for a room.
     */
    public static function resolveRoomUrls(Room $room): array
    {
        $currentHost = rtrim(request()->getSchemeAndHttpHost(), '/');
        $reqHostName = strtolower((string) request()->getHost());

        if (self::$memoHostContext === null || (self::$memoHostContext['host_key'] ?? '') !== $currentHost) {
            $isPrivateOrLocalHost = in_array($reqHostName, ['', 'localhost', '127.0.0.1', '::1'], true)
                || str_ends_with($reqHostName, '.trycloudflare.com')
                || (bool) preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $reqHostName);

            $isCloudDomain = !$isPrivateOrLocalHost;

            if ($isCloudDomain) {
                $tunnelHost = $currentHost;
                $hasTunnel = true;
            } else {
                $configuredTunnel = config('services.guestlink.cloudflare_tunnel_url', '');
                $tunnelLogCandidates = [
                    storage_path('tunnel.log'),
                    base_path('../tools/tunnel.log'),
                    base_path('storage/tunnel.log'),
                    storage_path('logs/tunnel.log'),
                ];
                foreach ($tunnelLogCandidates as $logFile) {
                    if (file_exists($logFile)) {
                        $logData = @file_get_contents($logFile);
                        if ($logData && preg_match('/https:\/\/[a-zA-Z0-9-]+\.trycloudflare\.com/', $logData, $tMatches)) {
                            $configuredTunnel = $tMatches[0];
                            break;
                        }
                    }
                }

                if (!empty($configuredTunnel)) {
                    $tunnelHost = rtrim($configuredTunnel, '/');
                    $hasTunnel = true;
                } elseif (!in_array($reqHostName, ['', 'localhost', '127.0.0.1', '::1'], true)) {
                    $tunnelHost = $currentHost;
                    $hasTunnel = true;
                } else {
                    $tunnelHost = null;
                    $hasTunnel = false;
                }
            }

            $wifiData = self::getWifiConfig();

            $lanHost = !empty($wifiData['customLanIp']) ? $wifiData['customLanIp'] : config('services.guestlink.local_lan_ip', '');
            if (empty($lanHost)) {
                $reqHost = request()->getHost();
                if ($reqHost && !in_array($reqHost, ['localhost', '127.0.0.1']) && !str_ends_with($reqHost, '.trycloudflare.com')) {
                    $lanHost = $reqHost;
                } else {
                    $candidates = @gethostbynamel(gethostname()) ?: [];
                    foreach ($candidates as $ip) {
                        if ($ip !== '127.0.0.1' && !str_starts_with($ip, '169.254.') && $ip !== '192.168.56.1') {
                            $lanHost = $ip;
                            break;
                        }
                    }
                    if (empty($lanHost)) {
                        $fallbackIp = gethostbyname(gethostname());
                        $lanHost = ($fallbackIp && $fallbackIp !== '127.0.0.1' && !str_starts_with($fallbackIp, '169.254.'))
                            ? $fallbackIp
                            : '192.168.254.147';
                    }
                }
            }
            $port = request()->getPort();
            $portSuffix = ($port && !in_array($port, [80, 443])) ? ":{$port}" : ':8000';

            self::$memoHostContext = [
                'host_key'      => $currentHost,
                'isCloudDomain' => $isCloudDomain,
                'tunnelHost'    => $tunnelHost,
                'hasTunnel'     => $hasTunnel,
                'wifiData'      => $wifiData,
                'lanHost'       => $lanHost,
                'portSuffix'    => $portSuffix,
            ];
        }

        $isCloudDomain = self::$memoHostContext['isCloudDomain'];
        $tunnelHost    = self::$memoHostContext['tunnelHost'];
        $hasTunnel     = self::$memoHostContext['hasTunnel'];
        $wifiData      = self::$memoHostContext['wifiData'];
        $lanHost       = self::$memoHostContext['lanHost'];
        $portSuffix    = self::$memoHostContext['portSuffix'];

        $publicUrl = $tunnelHost ? "{$tunnelHost}/guest/{$room->qr_token}" : "http://{$lanHost}{$portSuffix}/guest/{$room->qr_token}";
        $localUrl = ($isCloudDomain && empty($wifiData['customLanIp']))
            ? $publicUrl
            : "http://{$lanHost}{$portSuffix}/guest/{$room->qr_token}";
        $cloudBase = $isCloudDomain
            ? $currentHost
            : rtrim((string) config('services.guestlink.cloud_url', 'https://guestlink-madison-park.onrender.com'), '/');
        $cloudUrl = "{$cloudBase}/guest/{$room->qr_token}";

        $publicQr = self::safeCacheRemember('qr_svg_pub_' . md5($publicUrl), 3600, function () use ($publicUrl) {
            return (string) QrCode::format('svg')
                ->size(320)->margin(2)->errorCorrection('H')->generate($publicUrl);
        });

        $localQr = ($localUrl === $publicUrl)
            ? $publicQr
            : self::safeCacheRemember('qr_svg_loc_' . md5($localUrl), 3600, function () use ($localUrl) {
                return (string) QrCode::format('svg')
                    ->size(320)->margin(2)->errorCorrection('H')->generate($localUrl);
            });

        $cloudQr = ($cloudUrl === $publicUrl)
            ? $publicQr
            : self::safeCacheRemember('qr_svg_cld_' . md5($cloudUrl), 3600, function () use ($cloudUrl) {
                return (string) QrCode::format('svg')
                    ->size(320)->margin(2)->errorCorrection('H')->generate($cloudUrl);
            });

        $preferredMode = ($isCloudDomain || (($wifiData['qrMode'] ?? 'local') === 'public' && $hasTunnel))
            ? 'public'
            : 'local';

        return array_merge([
            'room'          => $room,
            'publicUrl'     => $publicUrl,
            'localUrl'      => $localUrl,
            'cloudUrl'      => $cloudUrl,
            'publicQr'      => $publicQr,
            'localQr'       => $localQr,
            'cloudQr'       => $cloudQr,
            'lanHost'       => $lanHost,
            'portSuffix'    => $portSuffix,
            'hasTunnel'     => $hasTunnel,
            'isCloudDomain' => $isCloudDomain,
            'preferredMode' => $preferredMode,
        ], $wifiData);
    }
}
