<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaymentRecorded;
use App\Livewire\Invoices\Show as InvoiceShow;
use App\Livewire\Payments\Index;
use App\Livewire\Roles\Form as RoleForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderPaymentCorrection;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Reports\SalesReport;
use App\Services\Orders\OrderPaymentCorrectionService;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentCorrectionTest extends TestCase
{
    private function payment(User $actor, array $orderData = [], string $amount = '100000.00'): OrderPayment
    {
        $customer = Customer::factory()->create(['branch_id' => $actor->branch_id]);
        $order = Order::create([
            'branch_id' => $actor->branch_id,
            'customer_id' => $customer->id,
            'created_by' => $actor->id,
            'status' => OrderStatus::InProgress,
            'payment_status' => PaymentStatus::Paid,
            'order_date' => now()->toDateString(),
            'subtotal' => 100000,
            'total' => 100000,
            ...$orderData,
        ]);

        return OrderPayment::create([
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'amount' => $amount,
            'received_by' => $actor->id,
            'reference' => 'ORIGINAL-RECEIPT',
            'note' => 'Original payment note',
            'paid_at' => now(),
        ])->refresh();
    }

    private function correct(OrderPayment $payment, User $actor, string $amount, int $version = 0): OrderPayment
    {
        return app(OrderPaymentCorrectionService::class)->correct($payment->id, [
            'amount' => $amount,
            'reason' => 'An extra zero was entered.',
        ], $version, $actor);
    }

    public function test_delegated_correction_retains_original_details_and_audit_without_a_new_receipt_event(): void
    {
        Event::fake([OrderPaymentRecorded::class]);
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.correct');
        $payment = $this->payment($actor);
        $paidAt = $payment->paid_at;

        $this->correct($payment, $actor, '10000');

        $payment->refresh();
        $order = $payment->order->refresh();
        $this->assertSame('10000.00', $payment->amount);
        $this->assertSame(1, $payment->correction_version);
        $this->assertSame($actor->id, $payment->received_by);
        $this->assertTrue($paidAt->equalTo($payment->paid_at));
        $this->assertSame('ORIGINAL-RECEIPT', $payment->reference);
        $this->assertSame('Original payment note', $payment->note);
        $this->assertSame(PaymentStatus::Partial, $order->payment_status);
        $this->assertSame(90000.0, $order->balance_due);
        $this->assertDatabaseHas('order_payment_corrections', [
            'order_payment_id' => $payment->id,
            'branch_id' => $this->branch->id,
            'order_id' => $order->id,
            'version' => 1,
            'action' => 'corrected',
            'old_amount' => 100000,
            'new_amount' => 10000,
            'corrected_by' => $actor->id,
            'corrected_by_name' => $actor->name,
            'reason' => 'An extra zero was entered.',
        ]);
        Event::assertNotDispatched(OrderPaymentRecorded::class);
        $this->assertSame(10000.0, (new SalesReport([]))->summary()['total_received']);
        Livewire::test(InvoiceShow::class, ['invoice' => $order->invoice])
            ->assertViewHas('financialSummary', fn ($summary) => $summary['paid'] === 10000.0 && $summary['balance'] === 90000.0);
    }

    public function test_view_or_create_permission_alone_does_not_allow_correction_or_void(): void
    {
        $actor = $this->actingAsRole('accountant');
        $payment = $this->payment($actor);

        Livewire::test(Index::class)->assertDontSee('Correct Amount')->assertDontSee('Void Entry')
            ->call('openEditAmountModal', $payment->id)->assertForbidden();
        Livewire::test(Index::class)->call('updateAmount')->assertForbidden();
        Livewire::test(Index::class)->call('voidPayment')->assertForbidden();

        try {
            $this->correct($payment, $actor, '10000');
            $this->fail('Service allowed a correction without permission.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('100000.00', $payment->fresh()->amount);
        $this->assertDatabaseCount('order_payment_corrections', 0);
    }

    public function test_correction_requires_payment_view_access_too(): void
    {
        $actor = $this->actingAsRole('sales');
        $actor->givePermissionTo('payments.correct');
        $payment = $this->payment($actor);

        Livewire::test(Index::class)->assertForbidden();
        $this->expectException(HttpException::class);
        $this->correct($payment, $actor, '10000');
    }

    public function test_correction_and_void_are_independent_permissions(): void
    {
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.correct');
        $payment = $this->payment($actor);

        Livewire::test(Index::class)->assertSee('Correct Amount')->assertDontSee('Void Entry')
            ->call('openVoidPaymentModal', $payment->id)->assertForbidden();

        $this->expectException(HttpException::class);
        app(OrderPaymentCorrectionService::class)->void($payment->id, 'Duplicate receipt entry.', 0, $actor);
    }

    public function test_form_correction_normalizes_amount_requires_reason_and_displays_history(): void
    {
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.correct');
        $payment = $this->payment($actor);

        Livewire::test(Index::class)
            ->call('openEditAmountModal', $payment->id)
            ->assertSet('originalAmount', '100000.00')
            ->set('editingAmount', '10,000.00')
            ->set('correctionReason', '   ')
            ->call('updateAmount')->assertHasErrors('correctionReason')
            ->set('correctionReason', '  Wrong amount entered.  ')
            ->call('updateAmount')->assertHasNoErrors()
            ->assertSet('showEditAmountModal', false)
            ->call('openHistoryModal', $payment->id)
            ->assertSee('Wrong amount entered.')->assertSee($actor->name);

        $this->assertSame('10000.00', $payment->fresh()->amount);
        $this->assertSame('Wrong amount entered.', $payment->corrections()->first()->reason);
    }

    public function test_void_retains_entry_and_history_but_excludes_it_from_balances_and_reports(): void
    {
        Event::fake([OrderPaymentRecorded::class]);
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.void');
        $payment = $this->payment($actor);

        Livewire::test(Index::class)
            ->assertDontSee('Correct Amount')->assertSee('Void Entry')
            ->call('openVoidPaymentModal', $payment->id)
            ->set('correctionReason', 'Duplicate entry, no money was received.')
            ->call('voidPayment')->assertHasNoErrors()
            ->assertViewHas('stats', fn ($stats) => $stats['total_amount'] === 0.0 && $stats['total_count'] === 0)
            ->assertViewHas('payments', fn ($rows) => $rows->total() === 0)
            ->set('includeVoided', true)
            ->assertViewHas('payments', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('stats', fn ($stats) => $stats['total_amount'] === 0.0 && $stats['total_count'] === 0)
            ->assertSee('Voided')
            ->call('openHistoryModal', $payment->id)
            ->assertSee('Duplicate entry, no money was received.');

        $this->assertSoftDeleted('order_payments', ['id' => $payment->id, 'amount' => 100000, 'status' => 'voided']);
        $this->assertDatabaseHas('order_payment_corrections', ['action' => 'voided', 'old_amount' => 100000, 'new_amount' => null]);
        $order = $payment->order->refresh();
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(100000.0, $order->balance_due);
        $this->assertEquals(0, (new SalesReport([]))->summary()['total_received']);
        Livewire::test(InvoiceShow::class, ['invoice' => $order->invoice])
            ->assertViewHas('financialSummary', fn ($summary) => $summary['paid'] === 0.0 && $summary['balance'] === 100000.0);
        Event::assertNotDispatched(OrderPaymentRecorded::class);

        $this->expectException(ValidationException::class);
        app(OrderPaymentCorrectionService::class)->void($payment->id, 'Repeated void attempt.', 1, $actor);
    }

    public function test_gateway_markers_block_both_actions_even_for_superadmin(): void
    {
        $actor = $this->actingAsRole('superadmin');
        foreach (['gateway' => 'pesapal', 'gateway_reference' => 'GATEWAY-RECEIPT'] as $field => $value) {
            $payment = $this->payment($actor);
            $payment->update([$field => $value]);

            foreach (['correct', 'void'] as $operation) {
                try {
                    $operation === 'correct'
                        ? $this->correct($payment, $actor, '10000')
                        : app(OrderPaymentCorrectionService::class)->void($payment->id, 'Wrong payment entry.', 0, $actor);
                    $this->fail('Gateway payment was changed.');
                } catch (ValidationException $exception) {
                    $this->assertArrayHasKey('payment', $exception->errors());
                }
            }

            $this->assertSame('100000.00', $payment->fresh()->amount);
            $this->assertFalse($payment->fresh()->trashed());
        }

        Livewire::test(Index::class)->assertDontSee('Correct Amount')->assertDontSee('Void Entry');
        $this->assertDatabaseCount('order_payment_corrections', 0);
    }

    public function test_overpayment_is_blocked_even_for_superadmin_and_counts_other_payments(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor, [], '50000.00');
        OrderPayment::create(['branch_id' => $this->branch->id, 'order_id' => $payment->order_id, 'amount' => 40000]);

        Livewire::test(Index::class)->call('openEditAmountModal', $payment->id)
            ->set('editingAmount', '60000.01')->set('correctionReason', 'Wrong amount entered.')
            ->call('updateAmount')->assertHasErrors('editingAmount');

        $this->assertSame('50000.00', $payment->fresh()->amount);
        $this->assertDatabaseCount('order_payment_corrections', 0);
    }

    public function test_storefront_correction_uses_grand_total_for_balance_and_status(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor, ['order_type' => 'storefront', 'total' => 100000, 'grand_total' => 150000], '80000.00');

        $this->correct($payment, $actor, '120000');
        $this->assertSame(PaymentStatus::Partial, $payment->order->refresh()->payment_status);
        $this->assertSame(30000.0, $payment->order->refresh()->balance_due);

        $this->correct($payment, $actor, '150000', 1);
        $this->assertSame(PaymentStatus::Paid, $payment->order->refresh()->payment_status);
        $this->assertSame(0.0, $payment->order->refresh()->balance_due);
    }

    public function test_stale_form_cannot_overwrite_another_correction_or_void_it(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        $form = Livewire::test(Index::class)->call('openEditAmountModal', $payment->id);

        $this->correct($payment, $actor, '10000');

        $form->set('editingAmount', '20000')->set('correctionReason', 'Stale amount correction.')
            ->call('updateAmount')->assertHasErrors('payment');

        try {
            app(OrderPaymentCorrectionService::class)->void($payment->id, 'Stale void attempt.', 0, $actor);
            $this->fail('Stale void was allowed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertSame('10000.00', $payment->fresh()->amount);
        $this->assertDatabaseCount('order_payment_corrections', 1);
    }

    public function test_invalid_precision_zero_negative_oversized_and_unchanged_amounts_are_rejected(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        foreach (['0', '-10', '1.001', '1e3', '1000000000000', '100000'] as $amount) {
            try {
                $this->correct($payment, $actor, $amount);
                $this->fail('Invalid amount was allowed: '.$amount);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('amount', $exception->errors());
            }
        }

        $this->assertSame('100000.00', $payment->fresh()->amount);
        $this->assertDatabaseCount('order_payment_corrections', 0);
    }

    public function test_branch_boundaries_apply_to_action_history_and_direct_service_calls(): void
    {
        $global = $this->actingAsRole('superadmin', $this->otherBranch);
        $foreignPayment = $this->payment($global);
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo(['payments.correct', 'payments.void']);

        foreach (['openEditAmountModal', 'openVoidPaymentModal', 'openHistoryModal'] as $action) {
            try {
                Livewire::test(Index::class)->call($action, $foreignPayment->id);
                $this->fail('Another branch payment was accessible.');
            } catch (ModelNotFoundException $exception) {
                $this->assertSame(OrderPayment::class, $exception->getModel());
            }
        }

        // Missing branch context must not widen direct service access.
        BranchContext::clear();
        $this->expectException(ModelNotFoundException::class);
        $this->correct($foreignPayment, $actor, '10000');
    }

    public function test_permission_revoked_after_opening_form_is_enforced_on_save(): void
    {
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.correct');
        $payment = $this->payment($actor);
        $form = Livewire::test(Index::class)->call('openEditAmountModal', $payment->id);
        $actor->revokePermissionTo('payments.correct');

        $form->set('editingAmount', '10000')->set('correctionReason', 'Wrong amount entered.')
            ->call('updateAmount')->assertForbidden();

        $this->assertSame('100000.00', $payment->fresh()->amount);
    }

    public function test_transaction_link_alone_prevents_manual_correction(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        $transaction = PaymentTransaction::create([
            'branch_id' => $payment->branch_id,
            'order_id' => $payment->order_id,
            'gateway' => 'pesapal',
            'merchant_reference' => 'TXN-LINK-ONLY',
            'amount' => 100000,
        ]);
        $payment->update(['payment_transaction_id' => $transaction->id]);

        $this->expectException(ValidationException::class);
        $this->correct($payment, $actor, '10000');
    }

    public function test_payment_identity_and_revision_cannot_be_tampered_with_in_the_form(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);

        foreach (['editingPaymentId' => 999, 'editingVersion' => 999] as $property => $value) {
            try {
                Livewire::test(Index::class)->call('openEditAmountModal', $payment->id)->set($property, $value);
                $this->fail('Locked payment state was changed.');
            } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException $exception) {
                $this->assertStringContainsString($property, $exception->getMessage());
            }
        }
    }

    public function test_small_decimal_payments_are_checked_in_exact_minor_units(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor, ['total' => '0.30'], '0.10');
        OrderPayment::create(['branch_id' => $this->branch->id, 'order_id' => $payment->order_id, 'amount' => '0.10']);

        $this->correct($payment, $actor, '0.20');

        $this->assertSame('0.20', $payment->fresh()->amount);
        $this->assertSame(PaymentStatus::Paid, $payment->order->refresh()->payment_status);
    }

    public function test_a_viewer_can_read_correction_history_without_mutation_permissions(): void
    {
        $admin = $this->actingAsRole('superadmin');
        $payment = $this->payment($admin);
        $this->correct($payment, $admin, '10000');
        $this->actingAsRole('accountant');

        Livewire::test(Index::class)->assertSee('History')->assertDontSee('Correct Amount')->assertDontSee('Void Entry')
            ->call('openHistoryModal', $payment->id)->assertSee('An extra zero was entered.');
    }

    public function test_failed_audit_insert_rolls_back_payment_and_version(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        OrderPaymentCorrection::creating(fn () => throw new RuntimeException('Audit storage unavailable.'));

        try {
            $this->correct($payment, $actor, '10000');
            $this->fail('Correction succeeded without audit storage.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit storage unavailable.', $exception->getMessage());
        }

        $this->assertSame('100000.00', $payment->fresh()->amount);
        $this->assertSame(0, $payment->fresh()->correction_version);
        $this->assertSame(PaymentStatus::Paid, $payment->order->refresh()->payment_status);
        $this->assertDatabaseCount('order_payment_corrections', 0);
    }

    public function test_existing_correction_history_cannot_be_edited_or_deleted(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        $this->correct($payment, $actor, '10000');
        $history = $payment->corrections()->firstOrFail();

        foreach (['update', 'delete'] as $operation) {
            try {
                $operation === 'update' ? $history->update(['reason' => 'Rewrite history']) : $history->delete();
                $this->fail('Audit history was mutable.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('cannot be', $exception->getMessage());
            }
        }

        $this->assertSame('An extra zero was entered.', $history->fresh()->reason);
        $this->assertDatabaseCount('order_payment_corrections', 1);
    }

    public function test_permission_options_are_grouped_and_can_be_assigned_to_a_role(): void
    {
        $this->actingAsRole('admin');
        $role = Role::findByName('accountant');
        $correct = Permission::findByName('payments.correct');
        $void = Permission::findByName('payments.void');

        Livewire::test(RoleForm::class, ['role' => $role])
            ->assertSee('Correct Payment Amount')->assertSee('Void Payment Entry')
            ->assertSee('data-permission-group="Payments"', false)
            ->set('permissions.'.$correct->id, true)
            ->set('permissions.'.$void->id, true)
            ->call('save')->assertHasNoErrors();

        $this->assertTrue($role->fresh()->hasPermissionTo('payments.correct'));
        $this->assertTrue($role->fresh()->hasPermissionTo('payments.void'));
        $this->assertTrue($role->fresh()->hasPermissionTo('payments.view'));
    }

    public function test_permission_migration_preserves_custom_assignments_and_does_not_expand_other_roles(): void
    {
        $actor = $this->actingAsRole('accountant');
        $actor->givePermissionTo('payments.correct');
        $role = Role::findByName('accountant');
        $role->givePermissionTo('orders.update');
        $before = $role->permissions()->pluck('name')->sort()->values()->all();
        $migration = require database_path('migrations/2026_11_04_000002_add_payment_correction_permissions.php');

        $migration->up();
        $migration->up();

        $this->assertSame($before, $role->fresh()->permissions()->pluck('name')->sort()->values()->all());
        $this->assertTrue($actor->fresh()->hasDirectPermission('payments.correct'));
        $this->assertFalse(Role::findByName('admin')->hasPermissionTo('payments.correct'));
        $this->assertFalse($role->fresh()->hasPermissionTo('payments.void'));
        $this->assertTrue(Role::findByName('superadmin')->hasPermissionTo('payments.correct'));
        $this->assertTrue(Role::findByName('superadmin')->hasPermissionTo('payments.void'));
    }

    public function test_schema_migration_round_trip_and_resume_preserve_existing_payments(): void
    {
        $actor = $this->actingAsRole('superadmin');
        $payment = $this->payment($actor);
        $migration = require database_path('migrations/2026_11_04_000001_add_order_payment_corrections.php');

        // This is the isolated test database, never the development database.
        $migration->down();
        $this->assertFalse(Schema::hasTable('order_payment_corrections'));
        $migration->up();
        $migration->up();

        $this->assertSame('100000.00', $payment->fresh()->amount);
        $this->assertSame(0, $payment->fresh()->correction_version);
        $this->correct($payment, $actor, '10000');
        $this->assertDatabaseCount('order_payment_corrections', 1);
    }
}
