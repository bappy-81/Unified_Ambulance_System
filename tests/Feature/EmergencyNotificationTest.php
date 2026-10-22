<?php

namespace Tests\Feature;

use App\Enums\AmbulanceType;
use App\Models\Ambulance;
use App\Models\EmergencyRequest;
use App\Models\User;
use App\Notifications\EmergencyStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class EmergencyNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_emergency_request_submission_sends_database_notification_to_request_owner(): void
    {
        Notification::fake();
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->post(route('emergency-requests.store'), [
                'caller_name' => $patient->name,
                'phone' => '01712345678',
                'emergency_type' => 'Medical',
                'pickup_address' => 'Saidpur',
            ])
            ->assertRedirect(route('emergency-requests.show', 1));

        Notification::assertSentTo(
            $patient,
            EmergencyStatusNotification::class,
            fn (EmergencyStatusNotification $notification): bool => $notification
                ->toDatabase($patient)['status'] === 'pending',
        );
    }

    public function test_assignment_and_trip_status_changes_notify_only_the_request_owner(): void
    {
        Notification::fake();
        [$dispatcher, $operator, $patient, $emergencyRequest, $ambulance] = $this->fixtures();

        $this->actingAs($dispatcher)
            ->post(route('dispatch.emergency-requests.assign', $emergencyRequest), [
                'ambulance_id' => $ambulance->id,
                'operator_id' => $operator->id,
            ])
            ->assertSessionHasNoErrors();
        $assignment = $emergencyRequest->assignments()->firstOrFail();

        Notification::assertSentTo(
            $patient,
            EmergencyStatusNotification::class,
            fn (EmergencyStatusNotification $notification): bool => str_contains(
                $notification->toDatabase($patient)['message'],
                'assigned',
            ),
        );
        Notification::assertNotSentTo($operator, EmergencyStatusNotification::class);

        $this->actingAs($operator)
            ->post(route('operator.assignments.status', $assignment), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo(
            $patient,
            EmergencyStatusNotification::class,
            fn (EmergencyStatusNotification $notification): bool => $notification
                ->toDatabase($patient)['status'] === 'accepted',
        );

        foreach (['en_route', 'arrived', 'transporting', 'completed'] as $status) {
            $this->post(route('operator.assignments.status', $assignment), ['status' => $status])
                ->assertSessionHasNoErrors();

            Notification::assertSentTo(
                $patient,
                EmergencyStatusNotification::class,
                fn (EmergencyStatusNotification $notification): bool => $notification
                    ->toDatabase($patient)['status'] === $status,
            );
        }
    }

    public function test_dispatch_cancellation_notifies_request_owner(): void
    {
        Notification::fake();
        [$dispatcher, $operator, $patient, $emergencyRequest, $ambulance] = $this->fixtures();

        $this->actingAs($dispatcher)
            ->post(route('dispatch.emergency-requests.assign', $emergencyRequest), [
                'ambulance_id' => $ambulance->id,
                'operator_id' => $operator->id,
            ])
            ->assertSessionHasNoErrors();

        $this->post(route('dispatch.emergency-requests.cancel', $emergencyRequest))
            ->assertSessionHas('success');

        Notification::assertSentTo(
            $patient,
            EmergencyStatusNotification::class,
            fn (EmergencyStatusNotification $notification): bool => $notification
                ->toDatabase($patient)['status'] === 'cancelled',
        );
    }

    public function test_user_can_read_and_mark_only_their_own_notifications_as_read(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $emergencyRequest = $this->makeRequest($patient);
        $ownedNotification = $patient->notifications()->create([
            'id' => (string) str()->uuid(),
            'type' => EmergencyStatusNotification::class,
            'data' => [
                'emergency_request_id' => $emergencyRequest->id,
                'status' => 'pending',
                'message' => 'Request received.',
                'url' => route('emergency-requests.show', $emergencyRequest),
            ],
        ]);
        $otherNotification = $otherPatient->notifications()->create([
            'id' => (string) str()->uuid(),
            'type' => EmergencyStatusNotification::class,
            'data' => ['message' => 'Private notification.'],
        ]);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $this->actingAs($patient)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Request received.')
            ->assertDontSee('Private notification.');

        $this->post(route('notifications.read', $ownedNotification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($ownedNotification->fresh()->read_at);

        $this->post(route('notifications.read', $otherNotification->id))
            ->assertNotFound();

        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_authenticated_users_can_poll_only_their_own_notification_summary(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $notification = $patient->notifications()->create([
            'id' => (string) str()->uuid(),
            'type' => EmergencyStatusNotification::class,
            'data' => [
                'message' => 'Your request was accepted.',
                'url' => route('notifications.index'),
            ],
        ]);
        $otherPatient->notifications()->create([
            'id' => (string) str()->uuid(),
            'type' => EmergencyStatusNotification::class,
            'data' => ['message' => 'Another user notification.'],
        ]);

        $this->actingAs($patient)
            ->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('latest.id', $notification->id)
            ->assertJsonPath('latest.message', 'Your request was accepted.')
            ->assertJsonPath('latest.url', route('notifications.index'))
            ->assertDontSee('Another user notification.');
    }

    public function test_notification_storage_failure_is_logged_without_rolling_back_request(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        Notification::shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('Notification table unavailable.'));
        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Emergency status notification could not be stored.'
                && $context['user_id'] === $patient->id
                && isset($context['emergency_request_id'], $context['exception']));

        $this->actingAs($patient)
            ->post(route('emergency-requests.store'), [
                'caller_name' => $patient->name,
                'phone' => '01712345678',
                'emergency_type' => 'Medical',
                'pickup_address' => 'Saidpur',
            ])
            ->assertRedirect(route('emergency-requests.show', 1))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('emergency_requests', [
            'id' => 1,
            'user_id' => $patient->id,
            'status' => 'pending',
        ]);
    }

    private function fixtures(): array
    {
        $dispatcher = User::factory()->create(['role' => 'dispatcher']);
        $operator = User::factory()->create(['role' => 'operator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $emergencyRequest = $this->makeRequest($patient);
        $ambulance = Ambulance::create([
            'vehicle_number' => 'NOTIFY-001',
            'type' => AmbulanceType::BasicLifeSupport->value,
            'status' => 'available',
            'is_active' => true,
        ]);

        return [$dispatcher, $operator, $patient, $emergencyRequest, $ambulance];
    }

    private function makeRequest(User $patient): EmergencyRequest
    {
        return $patient->emergencyRequests()->create([
            'caller_name' => $patient->name,
            'phone' => '01712345678',
            'emergency_type' => 'Medical',
            'pickup_address' => 'Saidpur',
            'status' => 'pending',
        ]);
    }
}
