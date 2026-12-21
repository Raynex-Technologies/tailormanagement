<?php

namespace Tests\Feature\Reports;

use App\Enums\CapitalAllocationStatus;
use App\Reports\CapitalAuditReport;
use App\Services\Capital\CapitalAllocationService;
use Tests\TestCase;

class CapitalAuditFiltersTest extends TestCase
{
    public function test_accountant_status_period_and_branch_apply_to_review_and_export(): void
    {
        $actor = $this->actingAsRole('admin');
        $accountant = $this->createUserWithRole('accountant');
        $otherAccountant = $this->createUserWithRole('accountant');
        $remoteAccountant = $this->createUserWithRole('accountant', $this->otherBranch);
        $service = app(CapitalAllocationService::class);
        $assign = fn ($user) => $service->assign([
            'branch_id' => $user->branch_id,
            'accountant_id' => $user->id,
            'starts_on' => now()->startOfMonth()->toDateString(),
            'ends_on' => now()->endOfMonth()->toDateString(),
            'initial_amount' => 100000,
        ], $actor);

        $selected = $assign($accountant);
        $other = $assign($otherAccountant);
        $remote = $assign($remoteAccountant);
        $service->createDebit($selected, 12500.25, $actor, note: 'Synthetic workshop supplies');
        $service->createDebit($other, 20000, $actor);
        $service->createDebit($remote, 30000, $actor);
        $past = $service->createDebit($selected, 5000, $actor);
        $past->forceFill(['created_at' => now()->subMonthNoOverflow()])->save();

        $filters = [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->endOfMonth()->toDateString(),
            'accountant_id' => $accountant->id,
            'status' => CapitalAllocationStatus::Open->value,
        ];
        $report = new CapitalAuditReport($filters);
        $this->assertSame(12500.25, $report->summary()['period_debits']);
        $this->assertSame(1, $report->summary()['transaction_count']);
        $this->assertSame('Synthetic workshop supplies', $report->transactions()->sole()->note);
        $this->assertContains('Synthetic workshop supplies', $report->exportTransactions()[1]);
        $this->assertContains(CapitalAllocationStatus::Open->label(), $report->exportAllocations()[1]);
        $this->assertSame(32500.25, (new CapitalAuditReport(array_diff_key($filters, ['accountant_id' => true])))->summary()['period_debits']);

        $selected->update(['status' => CapitalAllocationStatus::Closed]);
        $this->assertSame(0, $report->summary()['transaction_count']);
        $this->assertCount(1, $report->exportTransactions());
    }
}
