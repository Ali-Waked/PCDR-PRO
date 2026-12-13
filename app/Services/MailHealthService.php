<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Reports the configured mail transport and performs a lightweight, read-only
 * connectivity check for SMTP mailers.
 *
 * Credentials are never included in the returned payload.
 */
final class MailHealthService
{
    /** @return array{mailer: string, transport: string, host: ?string, port: ?int, encryption: ?string, from: array{address: ?string, name: ?string}, configured: bool, deliverable: bool, problem: ?string} */
    public function status(?string $mailer = null): array
    {
        $name = $mailer ?: (string) config('mail.default', 'log');
        $config = (array) config('mail.mailers.'.$name, []);
        $transport = (string) ($config['transport'] ?? 'unknown');
        $host = isset($config['host']) && $config['host'] !== '' ? (string) $config['host'] : null;
        $port = isset($config['port']) && $config['port'] !== '' ? (int) $config['port'] : null;
        $encryption = $this->encryption($config['scheme'] ?? null, $port);
        $deliverable = ! in_array($transport, ['log', 'array'], true);

        $configured = true;
        $problem = null;

        if (in_array($transport, ['log', 'array'], true)) {
            $problem = $transport === 'log' ? 'log_mailer' : 'array_mailer';
        } elseif ($transport === 'smtp') {
            if ($host === null) {
                $configured = false;
                $problem = 'missing_host';
            } elseif ($port === null || $port <= 0) {
                $configured = false;
                $problem = 'missing_port';
            } elseif (($config['username'] ?? null) !== null && ($config['password'] ?? null) === null) {
                $configured = false;
                $problem = 'missing_password';
            }
        }

        return [
            'mailer' => $name,
            'transport' => $transport,
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'from' => [
                'address' => config('mail.from.address'),
                'name' => config('mail.from.name'),
            ],
            'configured' => $configured,
            'deliverable' => $deliverable,
            'problem' => $problem,
        ];
    }

    /** @return array{supported: bool, ok: bool, message: string, latency_ms: ?int} */
    public function connectivity(?int $timeout = null, ?string $mailer = null): array
    {
        $status = $this->status($mailer);

        if ($status['transport'] !== 'smtp') {
            return [
                'supported' => false,
                'ok' => false,
                'message' => 'unsupported_transport',
                'latency_ms' => null,
            ];
        }

        $host = $status['host'];
        $port = $status['port'];

        if ($host === null || $port === null) {
            return [
                'supported' => true,
                'ok' => false,
                'message' => 'not_configured',
                'latency_ms' => null,
            ];
        }

        $timeout = max(1, $timeout ?? (int) config('mail.health_timeout', 5));
        $target = ($status['encryption'] === 'ssl' ? 'ssl://' : '').$host.':'.$port;
        $startedAt = microtime(true);
        $errno = 0;
        $error = '';

        $socket = @stream_socket_client($target, $errno, $error, $timeout);

        $latency = (int) round((microtime(true) - $startedAt) * 1000);

        if ($socket === false) {
            return [
                'supported' => true,
                'ok' => false,
                'message' => $this->sanitize($error !== '' ? $error : 'connection_failed'),
                'latency_ms' => $latency,
            ];
        }

        fclose($socket);

        return [
            'supported' => true,
            'ok' => true,
            'message' => 'connected',
            'latency_ms' => $latency,
        ];
    }

    /**
     * Turn a delivery exception into a short, credential-free explanation that
     * can be shown to a CMS administrator.
     */
    public function reason(Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        if ($message === '') {
            $message = $exception instanceof TransportExceptionInterface
                ? 'The mail transport rejected the message.'
                : 'The mail could not be delivered.';
        }

        return Str::limit($this->sanitize($message), 280);
    }

    private function encryption(mixed $scheme, ?int $port): ?string
    {
        $scheme = is_string($scheme) ? Str::lower($scheme) : '';

        if (in_array($scheme, ['smtps', 'ssl', 'tls', 'starttls'], true)) {
            return $scheme === 'smtps' ? 'ssl' : ($scheme === 'starttls' ? 'tls' : $scheme);
        }

        return $port === 465 ? 'ssl' : ($port === 587 ? 'tls' : null);
    }

    private function sanitize(string $message): string
    {
        $secrets = [
            (string) config('mail.mailers.smtp.password', ''),
            (string) config('mail.mailers.smtp.username', ''),
        ];

        foreach (array_filter($secrets) as $secret) {
            $message = str_replace($secret, '[redacted]', $message);
        }

        return trim($message);
    }
}
