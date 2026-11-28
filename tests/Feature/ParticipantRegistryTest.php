<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ParticipantRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_an_unclaimed_minor_card_and_verified_parent_claims_it(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin']));
        $parent = User::factory()->create();
        $data = ['firstname' => 'Кирилл', 'lastname' => 'Иванов', 'birthdate' => '2015-04-01'];

        $this->actingAs($admin)->post(route('admin.participants.store'), $data)->assertSessionHasNoErrors();
        $athlete = Child::sole();
        $this->assertNull($athlete->user_id);
        $this->get(route('admin.participants', ['status' => 'pending', 'q' => 'Иванов Кирилл']))
            ->assertOk()->assertSee('Иванов Кирилл')->assertSee('Ожидает активации');
        $this->post(route('athlete-invitation.store', $athlete), ['email' => $parent->email])->assertSessionHasNoErrors();
        $email = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('~/athlete-invitation/([A-Za-z0-9]{64})~', $email, $matches);

        $this->actingAs($parent)->get(route('athlete-invitation.show', $matches[1]))->assertOk()->assertSee('законным представителем');
        $this->post(route('athlete-invitation.accept', $matches[1]), ['agreement' => 1])->assertRedirect(route('children.edit', $athlete));

        $claimed = $athlete->fresh();
        $this->assertSame($parent->id, $claimed->user_id);
        $this->assertNull($claimed->athlete_user_id);
        $this->assertNotNull($claimed->representation_confirmed_at);
        $this->actingAs($admin)->get(route('admin.participants', ['q' => $parent->email]))->assertOk()->assertSee('Иванов Кирилл')->assertSee($parent->email);
    }
}
