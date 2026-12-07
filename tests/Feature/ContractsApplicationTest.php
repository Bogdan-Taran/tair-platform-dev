<?php

namespace Tests\Feature;

use App\Mail\EmailCodeMessage;
use App\Models\Contract;
use App\Models\User;
use App\Support\ConsentText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\TestCase;

class ContractsApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_consent_and_verified_email_then_allows_phone_login_and_password_recovery(): void
    {
        Mail::fake();
        ConsentText::publish('Тестовое согласие на обработку данных.');
        $data = [
            'full_name' => 'Иванова Анна Петровна', 'phone' => '8 (901) 123-45-67', 'email' => 'ANNA@example.test',
            'password' => 'Договор2026', 'password_confirmation' => 'Договор2026', 'consent_version_id' => 1,
        ];

        $this->get(route('register'))->assertOk()->assertSee('Читать согласие');
        $this->from(route('register'))->post(route('register.send'), $data)->assertSessionHasErrors('consent');
        $this->postJson(route('register.send'), [...$data, 'consent' => '1'])->assertJsonPath('redirect', route('auth.challenge', 'register'));
        $this->assertDatabaseCount('users', 0);
        $this->get(route('auth.challenge', 'register'))->assertOk()->assertSee('Подтверждение почты');
        $registrationCode = $this->sentCode('register');
        $this->assertNotSame($registrationCode, DB::table('email_codes')->value('code_hash'));
        $this->from(route('auth.challenge', 'register'))->post(route('auth.confirm', 'register'), ['code' => $this->wrongCode($registrationCode)])
            ->assertSessionHasErrors(['code' => 'Неверный код. Проверьте письмо и попробуйте ещё раз.']);
        $this->post(route('auth.confirm', 'register'), ['code' => $registrationCode])->assertRedirect(route('dashboard'));
        $user = User::where('email', 'anna@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('consents', ['user_id' => $user->id, 'consent_version_id' => 1, 'contract_id' => null]);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Не указана');

        $this->post(route('logout'))->assertRedirect(route('index'));
        $this->post(route('login.send'), ['identifier' => '+7 901 123 45 67'])->assertRedirect(route('auth.challenge', 'login'));
        $this->get(route('auth.challenge', 'login'))->assertOk()->assertSee('привязанную к этому номеру');
        $this->post(route('auth.confirm', 'login'), ['code' => $this->sentCode('login')])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        $this->post(route('password.email'), ['identifier' => $user->email])->assertRedirect(route('auth.challenge', 'password'));
        $this->post(route('auth.confirm', 'password'), ['code' => $this->sentCode('password')])->assertRedirect(route('password.reset'));
        $this->get(route('password.reset'))->assertOk()->assertSee('Новый пароль');
        $this->post(route('password.store'), ['password' => 'Updated2026', 'password_confirmation' => 'Updated2026'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Updated2026', $user->refresh()->password_hash));
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_login_code_expires_is_rate_limited_and_is_bound_to_the_current_flow(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->post(route('login.send'), ['identifier' => $user->email]);
        $first = $this->sentCode('login');
        $this->travel(11)->minutes();
        $this->from(route('auth.challenge', 'login'))->post(route('auth.confirm', 'login'), ['code' => $first])
            ->assertSessionHasErrors(['code' => 'Код больше не действует. Запросите новый код.']);
        $this->post(route('auth.resend', 'login'))->assertRedirect(route('auth.challenge', 'login'));
        $new = $this->sentCode('login');
        for ($attempts = 0; $attempts < 5; $attempts++) {
            $response = $this->post(route('auth.confirm', 'login'), ['code' => $this->wrongCode($new)]);
        }
        $response->assertSessionHasErrors(['code' => 'Слишком много попыток. Запросите новый код.']);
        $this->post(route('auth.confirm', 'login'), ['code' => $new])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_guest_can_sign_for_a_child_and_only_the_proven_session_and_owner_can_download(): void
    {
        Mail::fake();
        $version = $this->version();
        $key = $version->public_link_key;
        $data = [...$this->signature(), 'signs_for' => 'child', 'child_name' => 'Петров Илья Павлович', 'child_birth_date' => '12.02.2016'];

        $this->get(route('contracts.sign', $key))->assertOk()->assertSee('Указывайте действующий email');
        $this->post(route('contracts.sign.start', $key), [...$data, 'passport_number' => 'abc'])
            ->assertSessionHasErrors('passport_number');
        $this->post(route('contracts.sign.start', $key), $data)->assertRedirect(route('contracts.sign.challenge', $key));
        $this->get(route('contracts.sign.challenge', $key))->assertOk()->assertSee('Петров Илья Павлович');
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);
        $this->assertDatabaseCount('children', 0);
        $contract = Contract::sole();
        $this->get(route('documents.pdf', $contract))->assertNotFound();
        $this->post(route('contracts.sign.confirm', $key), ['code' => $this->sentCode('sign')])->assertRedirect(route('contracts.signed', $contract));
        $contract->refresh();
        $owner = User::where('email', $data['email'])->firstOrFail();
        $this->assertGuest();
        $this->assertDatabaseHas('children', ['parent_id' => $owner->id, 'firstname' => 'Илья']);
        $this->assertSame('ТАИР-'.now()->year.'-0001', $contract->contract_no);
        $this->assertStringContainsString('Петров Илья Павлович', $contract->signed_text);
        $this->assertNotSame('123456', DB::table('contract_details')->value('passport_number'));
        $this->assertDatabaseHas('consents', ['user_id' => $owner->id, 'contract_id' => $contract->id]);

        $this->get(route('contracts.signed', $contract))->assertOk()->assertSee('Договор успешно подписан');
        $pdf = $this->get(route('documents.pdf', $contract))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString(rawurlencode('Петрова_Анна_Ивановна_ДоговорНаОказаниеПлатныхУслугТАИР'), $pdf->headers->get('Content-Disposition'));
        $this->actingAs(User::factory()->create())->get(route('documents.show', $contract))->assertNotFound();
        $this->get(route('documents.pdf', $contract))->assertNotFound();
        $this->actingAs($owner)->get(route('documents', absolute: false))->assertOk()->assertSee('Петров Илья Павлович');
        $this->get(route('documents.show', $contract))->assertOk()->assertSee('Петров Илья Павлович');
    }

    public function test_template_revisions_retirement_and_registry_work_with_document_history(): void
    {
        Mail::fake();
        $administrator = User::factory()->create(['role_id' => User::ADMIN]);
        $client = User::factory()->create();
        $this->actingAs($client)->get(route('admin.documents'))->assertForbidden();
        $data = $this->templateInput();

        $this->actingAs($administrator)->get(route('admin.templates.create'))->assertOk();
        $this->post(route('admin.templates.store'), $data)->assertRedirect();
        $v1 = DB::table('contract_template_versions')->sole();
        $this->get(route('admin.templates.show', $v1->id))->assertOk()->assertSee('Версия 4');
        $this->get(route('admin.templates.index'))->assertOk()->assertSee('Ссылка для подписания');
        ConsentText::publish('Текст согласия.');
        $this->actingAs($client)->post(route('contracts.sign.start', $v1->public_link_key), $this->signature())->assertRedirect();
        $this->actingAs($administrator)->get(route('admin.documents', ['status' => 'pending', 'q' => 'петрова анна']))
            ->assertOk()->assertSee('Петрова Анна Ивановна');
        $this->actingAs($client)->post(route('contracts.sign.confirm', $v1->public_link_key), ['code' => $this->sentCode('sign')])->assertRedirect();
        $contract = Contract::sole();

        $this->actingAs($administrator)->patch(route('admin.templates.update', $v1->id), [...$data, 'body' => 'Новый текст шаблона.'])
            ->assertRedirect();
        $v2 = DB::table('contract_template_versions')->latest('id')->first();
        $this->assertSame(5, (int) $v2->version_no);
        $this->get(route('contracts.sign', $v1->public_link_key))->assertStatus(410);
        $this->get(route('documents.show', $contract))->assertOk()->assertSee('Первоначальный текст')->assertDontSee('Новый текст шаблона.');
        $this->from(route('admin.templates.index'))->delete(route('admin.templates.delete', $v1->id))->assertSessionHasErrors('version');
        $this->patch(route('admin.templates.retire', $v2->id))->assertRedirect(route('admin.templates.index'));
        $this->get(route('contracts.sign', $v2->public_link_key))->assertStatus(410);
        $this->delete(route('admin.templates.delete', $v2->id))->assertRedirect(route('admin.templates.index'));
        $this->assertDatabaseMissing('contract_template_versions', ['id' => $v2->id]);

        $this->get(route('admin.documents', ['status' => 'active', 'q' => 'АННА ИВАНОВНА', 'sort' => 'name']))->assertOk()
            ->assertSee('Согласие на обработку ПДн')->assertSee('Петрова Анна Ивановна');
        $contract->update(['expires_at' => now()->subDay()]);
        $this->get(route('admin.documents', ['status' => 'expired']))->assertOk()->assertSee('Истёк')->assertDontSee('Согласие на обработку ПДн');
    }

    public function test_children_are_owned_and_reused_and_email_changes_require_a_new_code(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $data = ['child_name' => 'Петров Илья Павлович', 'child_birth_date' => '12.02.2016'];
        $this->actingAs($owner)->get(route('children.index'))->assertOk()->assertSee('Вы пока не добавили');
        $this->post(route('children.store'), $data)->assertRedirect(route('children.index'));
        $child = $owner->children()->sole();
        $this->get(route('children.edit', $child))->assertOk()->assertSee('Редактирование карточки');
        $this->actingAs(User::factory()->create())->patch(route('children.update', $child), $data)->assertNotFound();
        $this->actingAs($owner)->patch(route('children.update', $child), [...$data, 'child_birth_date' => '13.02.2016'])->assertRedirect();
        $this->assertSame('2016-02-13', $child->refresh()->birth_date->toDateString());
        $version = $this->version();
        $key = $version->public_link_key;
        $this->post(route('contracts.sign.start', $key), [...$this->signature(), ...$data, 'child_birth_date' => '13.02.2016', 'signs_for' => 'child'])
            ->assertRedirect(route('contracts.sign.challenge', $key));
        $this->post(route('contracts.sign.confirm', $key), ['code' => $this->sentCode('sign')])->assertSessionHasNoErrors()->assertRedirect(route('contracts.signed', Contract::sole()));
        $this->assertSame($child->id, Contract::sole()->child_id);
        $this->assertDatabaseCount('children', 1);

        $this->patch(route('profile.update'), ['full_name' => 'Петрова Анна Ивановна', 'phone' => $owner->phone, 'email' => 'new@example.test'])->assertRedirect();
        $this->get(route('profile.edit'))->assertOk()->assertSee('Подтверждение электронной почты');
        $this->assertNotSame('new@example.test', $owner->refresh()->email);
        $this->post(route('profile.email.confirm'), ['code' => $this->sentCode('email_change')])->assertRedirect(route('profile.edit'));
        $this->assertSame('new@example.test', $owner->refresh()->email);
    }

    public function test_a_guest_cannot_replace_the_contact_of_an_existing_account_or_sign_a_retired_version(): void
    {
        Mail::fake();
        $version = $this->version();
        $key = $version->public_link_key;
        $account = User::factory()->create(['phone' => '+79012345678']);

        $this->post(route('contracts.sign.start', $key), [...$this->signature(), 'phone' => $account->phone])
            ->assertSessionHasErrors(['phone', 'email']);
        Mail::assertNothingSent();

        $this->post(route('contracts.sign.start', $key), $this->signature())->assertRedirect(route('contracts.sign.challenge', $key));
        DB::table('contract_template_versions')->where('id', $version->id)->update(['retired_at' => now()]);
        $this->post(route('contracts.sign.confirm', $key), ['code' => $this->sentCode('sign')])->assertStatus(410);
        $this->assertDatabaseMissing('users', ['email' => 'signer@example.test']);
        $this->assertNull(Contract::sole()->signed_at);
    }

    public function test_public_club_pages_remain_open_without_signing_in(): void
    {
        foreach (['/', '/our-team', '/our-branches', '/about-club', '/summer-camp-2026', '/summer-camp-beret'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('documents'))->assertRedirect(route('login'));
    }

    public function test_demo_accounts_cover_both_roles_and_two_client_scenarios_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('children', 1);

        $admin = User::query()->where('email', 'admin@tair.test')->sole();
        $athlete = User::query()->where('email', 'athlete@tair.test')->sole();
        $parent = User::query()->where('email', 'parent@tair.test')->sole();
        $this->assertSame(User::ADMIN, $admin->role_id);
        $this->assertSame(User::CLIENT, $athlete->role_id);
        $this->assertSame(User::CLIENT, $parent->role_id);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertNotNull($athlete->email_verified_at);
        $this->assertNotNull($parent->email_verified_at);

        $this->actingAs($admin)->get(route('admin.documents'))->assertOk();
        $this->actingAs($athlete)->get(route('children.index'))->assertOk()->assertSee('Вы пока не добавили ни одного ребёнка.');
        $this->actingAs($parent)->get(route('children.index'))->assertOk()->assertSee('Лебедева Анна Ивановна');
    }

    public function test_demo_accounts_are_skipped_outside_local_and_testing_environments(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_demo_admin_can_sign_in_with_a_code_from_the_local_mail_log(): void
    {
        $this->seed();
        config(['mail.default' => 'log']);
        $mailLog = new TestHandler;
        Log::shouldReceive('channel')->with('single')->andReturn(new Logger('test-mail', [$mailLog]));

        $this->post(route('login.send'), ['identifier' => 'admin@tair.test'])
            ->assertRedirect(route('auth.challenge', 'login'));

        $message = $mailLog->getRecords()[0]->message;
        $this->assertStringContainsString('To: admin@tair.test', $message);
        $this->assertSame(1, preg_match('/Код подтверждения ТАИР\.Договоры: ([0-9]{6})/u', $message, $matches));

        $this->post(route('auth.confirm', 'login'), ['code' => $matches[1]])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('admin.documents'));
    }

    private function sentCode(string $purpose): string
    {
        return Mail::sent(EmailCodeMessage::class, fn ($mail) => $mail->purpose === $purpose)->last()->code;
    }

    private function wrongCode(string $correct): string
    {
        return $correct === '000000' ? '000001' : '000000';
    }

    private function signature(): array
    {
        return [
            'email' => 'signer@example.test', 'phone' => '+7 900 000 00 01', 'signs_for' => 'self',
            'full_name' => 'Петрова Анна Ивановна', 'birth_date' => '01.05.1989',
            'passport_series' => '98 01', 'passport_number' => '123456', 'passport_issued_at' => '10.05.2015',
            'passport_issued_by' => 'Отдел УФМС', 'address' => 'Томск, ул. Тестовая, д. 1',
            'correct' => '1', 'terms' => '1', 'consent' => '1', 'consent_version_id' => 1,
        ];
    }

    private function templateInput(): array
    {
        return [
            'name' => 'Договор на оказание платных услуг', 'version_no' => 4, 'validity_days' => 365,
            'numbering_rule' => 'ТАИР-{год}-{номер}', 'body' => 'Первоначальный текст. Спортсмен: {{ фио_спортсмена }}.',
        ];
    }

    private function version(): object
    {
        ConsentText::publish('Тестовое согласие на обработку данных.');
        $admin = User::factory()->create(['role_id' => User::ADMIN]);
        $original = Auth::user();
        $this->actingAs($admin)->post(route('admin.templates.store'), $this->templateInput())->assertRedirect();
        if ($original) {
            $this->actingAs($original);
        } else {
            Auth::forgetGuards();
        }

        return DB::table('contract_template_versions')->whereNotNull('public_link_key')->firstOrFail();
    }
}
