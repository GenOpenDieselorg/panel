<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\NodeCertificateCheck;

class NodeCertificateAlertController extends ClientApiController
{
    /**
     * Only this user account is shown node certificate alerts.
     */
    private const ALERT_USER_ID = 1;

    /**
     * Return the Wings TLS certificates that expire within the alert window (or already have),
     * plus nodes whose last check failed. Every other user gets an empty list; the check is
     * enforced here, not only in the frontend.
     */
    public function index(Request $request): JsonResponse
    {
        if ((int) $request->user()->id !== self::ALERT_USER_ID) {
            return $this->respond([]);
        }

        $days = max(0, (int) config('pterodactyl.node_monitor.certificate_alert_days', 7));
        $now = CarbonImmutable::now();
        $threshold = $now->addDays($days);

        $alerts = NodeCertificateCheck::query()
            ->with('node:id,name')
            ->where(function ($query) use ($threshold) {
                $query->where('expires_at', '<=', $threshold)->orWhereNotNull('error');
            })
            ->orderByRaw('expires_at IS NULL, expires_at ASC')
            ->get()
            ->filter(fn (NodeCertificateCheck $check) => $check->node !== null)
            ->map(function (NodeCertificateCheck $check) use ($now, $threshold) {
                $expiresAt = $check->expires_at;
                $expiring = $expiresAt !== null && $expiresAt->lte($threshold);

                return [
                    'node_id' => $check->node_id,
                    'node_name' => $check->node->name,
                    'host' => $check->host,
                    'port' => $check->port,
                    'expires_at' => $expiresAt?->toAtomString(),
                    // Whole days left, rounded down; negative once the certificate has expired.
                    'days_left' => $expiresAt !== null ? (int) floor($now->diffInSeconds($expiresAt, false) / 86400) : null,
                    'expired' => $expiresAt !== null && $expiresAt->lte($now),
                    'expiring' => $expiring,
                    'error' => $check->error,
                    'checked_at' => $check->checked_at?->toAtomString(),
                ];
            })
            ->values()
            ->all();

        return $this->respond($alerts, $days);
    }

    /**
     * @param array<int, array<string, mixed>> $alerts
     */
    private function respond(array $alerts, ?int $days = null): JsonResponse
    {
        return new JsonResponse([
            'object' => 'list',
            'data' => $alerts,
            'meta' => ['threshold_days' => $days],
        ]);
    }
}
