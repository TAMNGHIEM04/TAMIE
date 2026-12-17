<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelledTransferRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_received_transfers_count_as_awaiting_refund(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = DB::table('orders')->insertGetId([
            'user_id' => $customer->id,
            'recipient_name' => 'Khách thử',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'Hà Nội',
            'payment_method' => 'bank_transfer',
            'status' => 'pending',
            'total_amount' => 120000,
            'transfer_reported_at' => now(),
        ]);
        $adminPath = "/admin/orders/$order";
        $refundAction = route('admin.orders.confirm-refund', $order);

        $this->actingAs($customer)->patch("/orders/$order/cancel")->assertSessionHasNoErrors();
        $this->assertRefundList($customer, $admin, $order, 0, 'cancelled', 'Cần đối soát');
        $this->get($adminPath)->assertSee('Cần đối soát')->assertDontSee($refundAction);
        $this->patch($refundAction)->assertRedirect($adminPath);
        $this->assertDatabaseHas('orders', ['id' => $order, 'refunded_at' => null]);

        $this->patch("$adminPath/reconcile-cancelled-transfer", ['received_amount' => 0])
            ->assertRedirect($adminPath)->assertSessionHasNoErrors();
        $this->assertRefundList($customer, $admin, $order, 0, 'cancelled', 'Chưa nhận tiền');
        $this->get($adminPath)->assertSee('Chưa nhận tiền')->assertDontSee($refundAction);

        $this->patch("$adminPath/reconcile-cancelled-transfer", ['received_amount' => 100000])
            ->assertRedirect($adminPath)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['id' => $order, 'transfer_received_amount' => 100000]);
        $this->assertRefundList($customer, $admin, $order, 1, 'pending_refund', 'Chờ hoàn tiền');
        $this->get($adminPath)->assertSee('Chờ hoàn tiền')->assertSee($refundAction);

        $this->patch($refundAction)->assertRedirect($adminPath);
        $this->assertNotNull(DB::table('orders')->where('id', $order)->value('refunded_at'));
        $this->assertRefundList($customer, $admin, $order, 0, 'refunded', 'Đã hoàn tiền');
        $this->get($adminPath)->assertSee('Đã hoàn tiền')->assertDontSee($refundAction);
    }

    private function assertRefundList(
        User $customer,
        User $admin,
        int $order,
        int $waiting,
        string $status,
        string $label,
    ): void {
        foreach ([[$customer, '/orders'], [$admin, '/admin/orders']] as [$user, $path]) {
            $this->actingAs($user);
            $refunds = $this->get("$path?status=pending_refund")->assertOk();
            $this->assertSame($waiting, $refunds->viewData('counts')['pending_refund']);
            $this->assertSame(1 - $waiting, $refunds->viewData('counts')['cancelled']);
            $this->assertSame($waiting ? [$order] : [], $refunds->viewData('orders')->pluck('id')->all());

            $cancelled = $this->get("$path?status=cancelled")->assertOk();
            $this->assertSame($waiting ? [] : [$order], $cancelled->viewData('orders')->pluck('id')->all());
            ($waiting ? $refunds : $cancelled)->assertSee('data-status="'.$status.'"', false)->assertSee($label);
            $this->get("$path/$order")->assertOk()->assertSee('data-status="'.$status.'"', false)->assertSee($label);
        }
    }
}
