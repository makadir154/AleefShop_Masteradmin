<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class LogStoreActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        try {
            $response = $next($request);
            try {
                $this->write($request, $response->getStatusCode(), (int) round((microtime(true) - $started) * 1000));
            } catch (\Throwable $ignored) {
                // Activity logging must never break Store Panel operations.
            }

            return $response;
        } catch (\Throwable $exception) {
            try {
                $this->write($request, 500, (int) round((microtime(true) - $started) * 1000), $exception);
            } catch (\Throwable $ignored) {
                // Never replace the real application exception with a logger failure.
            }
            throw $exception;
        }
    }

    private function write(Request $request, int $statusCode, int $durationMs, ?\Throwable $exception = null): void
    {
        if (! Schema::hasTable('store_activity_logs')) {
            return;
        }

        $storeId = (int) (storeConfigHelper::storeId() ?? 0);
        if ($storeId <= 0) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === 'store-panel.activity-logs.fetch') {
            return;
        }

        $actor = storeConfigHelper::actor();
        $actorName = trim((string) ($actor?->name ?? ''));
        if ($actorName === '') {
            $actorName = trim((string) (($actor?->f_name ?? '').' '.($actor?->l_name ?? '')));
        }
        if ($actorName === '') {
            $actorName = (string) ($actor?->email ?? 'Unknown User');
        }

        $data = $request->isMethodSafe() ? $request->query() : $request->all();
        $data = $this->redactSensitive($data);
        $data = $this->trimPayload($data);
        if ($exception) {
            $data['_exception'] = class_basename($exception);
            $data['_error'] = mb_substr((string) $exception->getMessage(), 0, 500);
        }

        $payload = [
            'store_id' => $storeId,
            'actor_type' => storeConfigHelper::authType(),
            'actor_id' => storeConfigHelper::actorId(),
            'actor_name' => mb_substr($actorName, 0, 160),
            'method' => strtoupper($request->method()),
            'route_name' => $routeName !== '' ? mb_substr($routeName, 0, 180) : null,
            'controller_action' => mb_substr((string) ($request->route()?->getActionName() ?? ''), 0, 255),
            'event_type' => $this->eventType($request),
            'description' => mb_substr($this->description($request, $routeName), 0, 255),
            'url' => mb_substr($request->fullUrl(), 0, 1000),
            'ip_address' => mb_substr((string) $request->ip(), 0, 45),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'response_status' => $statusCode,
            'duration_ms' => max(0, $durationMs),
            'request_data' => $data === [] ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Compatibility with the older store_activity_logs schema found in existing AlefMart databases.
        if (Schema::hasColumn('store_activity_logs', 'action')) $payload['action'] = mb_substr($payload['event_type'], 0, 80);
        if (Schema::hasColumn('store_activity_logs', 'module')) $payload['module'] = 'store_panel';
        if (Schema::hasColumn('store_activity_logs', 'vendor_id')) $payload['vendor_id'] = storeConfigHelper::vendorId();
        if (Schema::hasColumn('store_activity_logs', 'meta')) $payload['meta'] = $payload['request_data'];
        if (Schema::hasColumn('store_activity_logs', 'occurred_at')) $payload['occurred_at'] = now();

        // Drop fields not present until the reconciliation migration is applied. Logging stays fail-safe.
        foreach (array_keys($payload) as $column) {
            if (! Schema::hasColumn('store_activity_logs', $column)) unset($payload[$column]);
        }
        DB::table('store_activity_logs')->insert($payload);
    }

    private function eventType(Request $request): string
    {
        if ($request->isMethod('POST')) return 'create/action';
        if ($request->isMethod('PUT') || $request->isMethod('PATCH')) return 'update';
        if ($request->isMethod('DELETE')) return 'delete';
        if (str_contains((string) $request->route()?->getName(), 'export')) return 'export';
        if (str_contains((string) $request->route()?->getName(), 'print')) return 'print';
        if (str_contains((string) $request->route()?->getName(), 'report')) return 'report';
        return 'view';
    }

    private function description(Request $request, string $routeName): string
    {
        $label = $routeName !== '' ? str_replace(['store-panel.', '.', '-', '_'], ['', ' › ', ' ', ' '], $routeName) : trim($request->path());
        return ucfirst(strtolower($request->method())).' '.$label;
    }

    private function redactSensitive(array $data): array
    {
        $sensitive = ['password','password_confirmation','current_password','_token','card_number','cvv','cvc','secret','api_key','token','access_token','refresh_token'];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                $data[$key] = '[REDACTED]';
                continue;
            }
            if (is_array($value)) {
                $data[$key] = $this->redactSensitive($value);
            }
        }

        return $data;
    }

    private function trimPayload(array $data): array
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false && strlen($json) <= 12000) {
            return $data;
        }

        return ['_summary' => 'Request payload omitted because it exceeded 12 KB.', '_keys' => array_slice(array_keys($data), 0, 100)];
    }
}
