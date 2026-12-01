<?php

namespace Pterodactyl\Console\Commands\Node;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Pterodactyl\Models\Node;
use Illuminate\Console\Command;
use Pterodactyl\Models\NodeCertificateCheck;

class CheckNodeCertificatesCommand extends Command
{
    protected $signature = 'p:node:check-certificates
                            {--node= : Only check the node with this id}
                            {--timeout=10 : Connection timeout in seconds}';

    protected $description = 'Connects over TLS to each node\'s Wings daemon and stores when its certificate expires.';

    public function handle(): int
    {
        $query = Node::query();

        if ($nodeId = $this->option('node')) {
            $query->where('id', $nodeId);
        }

        $timeout = max(1, min((int) $this->option('timeout'), 60));
        $failures = 0;

        foreach ($query->get() as $node) {
            $host = $node->fqdn;
            $port = (int) $node->daemonListen;
            $result = [
                'host' => Str::limit($host, 191, ''),
                'port' => $port,
                'checked_at' => Carbon::now(),
            ];

            try {
                $certificate = $this->fetchCertificate($host, $port, $timeout);

                $result += [
                    'expires_at' => Carbon::createFromTimestamp($certificate['validTo_time_t'], config('app.timezone')),
                    'subject' => Str::limit($certificate['subject']['CN'] ?? $host, 191, ''),
                    'issuer' => Str::limit($this->formatIssuer($certificate['issuer'] ?? []), 191, ''),
                    'error' => null,
                ];

                $this->info(sprintf('%s: %s:%d expires %s', $node->name, $host, $port, $result['expires_at']->toDateTimeString()));
            } catch (\Throwable $exception) {
                // Keep the last known expiry date; only record the failure.
                $result['error'] = Str::limit($exception->getMessage(), 1000);
                $this->error(sprintf('%s: %s:%d %s', $node->name, $host, $port, $result['error']));
                ++$failures;
            }

            NodeCertificateCheck::query()->updateOrCreate(['node_id' => $node->id], $result);
        }

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Opens a TLS connection and returns the parsed peer certificate. Verification is
     * disabled on purpose so that expired or otherwise invalid certificates can still be read.
     *
     * @return array<string, mixed>
     */
    private function fetchCertificate(string $host, int $port, int $timeout): array
    {
        if ($port <= 0 || $port > 65535) {
            throw new \RuntimeException('invalid daemon port');
        }

        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $client = @stream_socket_client(
            sprintf('ssl://%s:%d', $host, $port),
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($client === false) {
            $last = error_get_last()['message'] ?? null;

            throw new \RuntimeException(trim($errstr) ?: ($last ?: sprintf('connection failed (errno %d)', $errno)));
        }

        try {
            $params = stream_context_get_params($client);
            $peer = $params['options']['ssl']['peer_certificate'] ?? null;

            if (!$peer) {
                throw new \RuntimeException('no peer certificate received');
            }

            $parsed = openssl_x509_parse($peer);
            if (!is_array($parsed) || empty($parsed['validTo_time_t'])) {
                throw new \RuntimeException('could not parse peer certificate');
            }

            return $parsed;
        } finally {
            fclose($client);
        }
    }

    /**
     * @param array<string, string|string[]> $issuer
     */
    private function formatIssuer(array $issuer): string
    {
        $parts = array_filter([
            is_array($issuer['O'] ?? null) ? implode(', ', $issuer['O']) : ($issuer['O'] ?? null),
            is_array($issuer['CN'] ?? null) ? implode(', ', $issuer['CN']) : ($issuer['CN'] ?? null),
        ]);

        return implode(' / ', $parts);
    }
}
