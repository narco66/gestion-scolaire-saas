<?php

namespace App\Services\Finance;

use App\Models\AuditLog;
use App\Models\FinancialPeriod;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinancialPeriodService
{
    public function create(array $payload, User $actor): FinancialPeriod
    {
        return FinancialPeriod::create([
            'tenant_id' => (int) $actor->tenant_id,
            'name' => $payload['name'],
            'scope' => $payload['scope'] ?? 'all',
            'start_date' => $payload['start_date'],
            'end_date' => $payload['end_date'],
            'status' => $payload['status'] ?? 'open',
            'allow_admin_override' => (bool) ($payload['allow_admin_override'] ?? true),
            'school_year_id' => $payload['school_year_id'] ?? null,
            'academic_period_id' => $payload['academic_period_id'] ?? null,
            'notes' => $payload['notes'] ?? null,
            'created_by_user_id' => $actor->id,
            'closed_by_user_id' => ($payload['status'] ?? 'open') === 'closed' ? $actor->id : null,
            'closed_at' => ($payload['status'] ?? 'open') === 'closed' ? now() : null,
            'closure_reason' => ($payload['status'] ?? 'open') === 'closed' ? ($payload['closure_reason'] ?? 'Cloture initiale') : null,
        ]);
    }

    public function close(FinancialPeriod $period, string $reason, User $actor): FinancialPeriod
    {
        if ($period->status === 'closed') {
            throw new RuntimeException('Cette periode est deja cloturee.');
        }

        $period->update([
            'status' => 'closed',
            'closed_by_user_id' => $actor->id,
            'closed_at' => now(),
            'closure_reason' => $reason,
            'reopened_by_user_id' => null,
            'reopened_at' => null,
            'reopen_reason' => null,
        ]);

        return $period->fresh();
    }

    public function reopen(FinancialPeriod $period, string $reason, User $actor): FinancialPeriod
    {
        if ($period->status !== 'closed') {
            throw new RuntimeException('Cette periode n\'est pas cloturee.');
        }

        $period->update([
            'status' => 'open',
            'reopened_by_user_id' => $actor->id,
            'reopened_at' => now(),
            'reopen_reason' => $reason,
        ]);

        return $period->fresh();
    }

    public function assertDateWritable(
        int $tenantId,
        string|\DateTimeInterface $date,
        string $scope,
        User $actor,
        array $options = []
    ): void {
        $targetDate = Carbon::parse($date)->toDateString();

        $period = FinancialPeriod::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'closed')
            ->whereIn('scope', ['all', $scope])
            ->whereDate('start_date', '<=', $targetDate)
            ->whereDate('end_date', '>=', $targetDate)
            ->orderByDesc('id')
            ->first();

        if (! $period) {
            return;
        }

        $override = (bool) ($options['override_closed_period'] ?? false);
        $overrideReason = trim((string) ($options['override_reason'] ?? ''));
        $operation = (string) ($options['operation'] ?? $scope);
        $resourceType = $options['resource_type'] ?? null;
        $resourceId = $options['resource_id'] ?? null;

        $canOverride = false;
        if (method_exists($actor, 'hasAnyRole') && $actor->hasAnyRole(['admin'])) {
            $canOverride = true;
        }
        if (! $canOverride && method_exists($actor, 'can') && $actor->can('finance.periods.override')) {
            $canOverride = true;
        }

        if ($override && $period->allow_admin_override && $canOverride && $overrideReason !== '') {
            $this->auditOverride($period, $actor, $operation, $targetDate, $overrideReason, $resourceType, $resourceId);
            return;
        }

        throw new RuntimeException(sprintf(
            'Periode financiere cloturee (%s) pour %s au %s. Override admin requis.',
            $period->name,
            $scope,
            $targetDate
        ));
    }

    private function auditOverride(
        FinancialPeriod $period,
        User $actor,
        string $operation,
        string $targetDate,
        string $reason,
        ?string $resourceType,
        mixed $resourceId
    ): void {
        if (! config('features.audit_logs')) {
            return;
        }

        AuditLog::query()->create([
            'tenant_id' => $period->tenant_id,
            'user_id' => $actor->id,
            'event' => 'financial_period.override',
            'auditable_type' => FinancialPeriod::class,
            'auditable_id' => $period->id,
            'old_values' => null,
            'new_values' => [
                'period_id' => $period->id,
                'period_name' => $period->name,
                'period_scope' => $period->scope,
                'operation' => $operation,
                'target_date' => $targetDate,
                'reason' => $reason,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
            ],
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'url' => request()?->fullUrl(),
            'method' => request()?->method(),
        ]);
    }
}
