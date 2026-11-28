<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditLog
{
    /**
     * Context keys containing any of these fragments are dropped before logging.
     *
     * @var list<string>
     */
    private const SENSITIVE_FRAGMENTS = ['password', 'token', 'secret', 'authorization', 'cookie', 'nik'];

    /**
     * Write one structured business event to the audit channel.
     *
     * Never pass request bodies or free text; log identifiers, counts and status changes only.
     *
     * @param  array<string, mixed>  $context
     */
    public static function record(string $event, string $entity, string|int|null $entityId, string $outcome = 'success', array $context = []): void
    {
        rescue(static function () use ($event, $entity, $entityId, $outcome, $context): void {
            $payload = [
                'entity' => $entity,
                'entity_id' => $entityId,
                'outcome' => $outcome,
                'actor_id' => Auth::id(),
                'ip' => request()->ip(),
                ...self::scrub($context),
            ];

            $logger = Log::channel('audit');
            $outcome === 'success' ? $logger->info($event, $payload) : $logger->warning($event, $payload);
        }, report: false);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function scrub(array $context): array
    {
        return array_filter(
            $context,
            static function (string|int $key): bool {
                foreach (self::SENSITIVE_FRAGMENTS as $fragment) {
                    if (str_contains(strtolower((string) $key), $fragment)) {
                        return false;
                    }
                }

                return true;
            },
            ARRAY_FILTER_USE_KEY,
        );
    }
}
