<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MedLineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeded_admin_can_login_and_access_admin_panel(): void
    {
        $response = $this->post(route('login.store'), [
            'login' => 'administrator',
            'password' => 'administrator',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isAdmin());

        $this->get(route('admin.orders'))->assertOk();
        $this->get(route('orders.index'))->assertForbidden();
        $this->get(route('orders.create'))->assertForbidden();
    }

    public function test_patient_can_create_appointment_and_view_only_own_orders(): void
    {
        $patient = User::factory()->create([
            'lastname' => 'Иванов',
            'firstname' => 'Иван',
            'middlename' => 'Иванович',
        ]);
        $otherPatient = User::factory()->create();
        $newStatusId = Status::where('title', Status::NEW)->value('id');

        $otherOrder = $otherPatient->orders()->create([
            'status_id' => $newStatusId,
            'specialization' => Order::SPECIALIZATIONS[1],
            'doctor' => Order::DOCTORS[1],
            'date' => now()->addDays(2)->toDateString(),
            'time' => '14:00',
            'reason' => 'Чужая причина обращения',
            'payment' => Order::PAYMENTS[1],
        ]);

        $this->actingAs($patient);
        $this->get(route('admin.orders'))->assertForbidden();

        Livewire::test('pages::orders.create')
            ->set('specialization', Order::SPECIALIZATIONS[0])
            ->set('doctor', Order::DOCTORS[0])
            ->set('date', now()->addDay()->toDateString())
            ->set('time', '10:30')
            ->set('reason', 'Температура 38, кашель третий день')
            ->set('payment', Order::PAYMENTS[0])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('orders.index'));

        $order = $patient->orders()->first();
        $this->assertNotNull($order);
        $this->assertSame(Status::NEW, $order->status->title);

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Температура 38, кашель третий день')
            ->assertSee('новая')
            ->assertDontSee($otherOrder->reason);
    }

    public function test_order_creation_validates_inputs_on_server(): void
    {
        $patient = User::factory()->create();
        $this->actingAs($patient);

        Livewire::test('pages::orders.create')
            ->set('specialization', 'Хирург')
            ->set('doctor', 'Неизвестный Врач')
            ->set('date', '2020-01-01')
            ->set('time', '')
            ->set('reason', '')
            ->set('payment', 'Криптовалюта')
            ->call('save')
            ->assertHasErrors(['specialization', 'doctor', 'date', 'time', 'reason', 'payment']);
    }

    public function test_admin_can_view_all_orders_and_update_status_while_patient_cannot(): void
    {
        $patient = User::factory()->create([
            'lastname' => 'Сидорова',
            'firstname' => 'Мария',
            'middlename' => 'Петровна',
            'tel' => '+7 912 345-67-89',
            'email' => 'sidorova@example.com',
        ]);
        $newStatusId = Status::where('title', Status::NEW)->value('id');
        $confirmedStatusId = Status::where('title', 'подтверждена')->value('id');

        $order = $patient->orders()->create([
            'status_id' => $newStatusId,
            'specialization' => Order::SPECIALIZATIONS[2],
            'doctor' => Order::DOCTORS[2],
            'date' => now()->addDays(3)->toDateString(),
            'time' => '15:00',
            'reason' => 'Консультация',
            'payment' => Order::PAYMENTS[2],
        ]);

        // Пациент не может вызвать updateStatus напрямую
        $this->actingAs($patient);
        Livewire::test('pages::admin.orders')
            ->call('updateStatus', $order->id, $confirmedStatusId)
            ->assertForbidden();

        // Администратор видит данные пациента и меняет статус
        $admin = User::where('login', 'administrator')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('Сидорова Мария Петровна')
            ->assertSee('+7 912 345-67-89')
            ->assertSee('sidorova@example.com')
            ->assertSee('Консультация');

        Livewire::test('pages::admin.orders')
            ->call('updateStatus', $order->id, $confirmedStatusId)
            ->assertHasNoErrors();

        $this->assertSame($confirmedStatusId, $order->refresh()->status_id);

        // Пациент видит обновлённый статус
        $this->actingAs($patient);
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('подтверждена');
    }
}
