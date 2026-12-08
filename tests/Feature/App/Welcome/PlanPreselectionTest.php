<?php

declare(strict_types=1);

use App\Enums\User\Goal;
use App\Enums\User\Persona;
use App\Enums\User\PreviousSoftware;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

beforeEach(function () {
    config(['trypost.self_hosted' => false]);
});

test('guest registering with plan and interval sees them preselected on welcome plan', function () {
    $this->get(route('register', ['plan' => 'anjo', 'interval' => 'yearly']))
        ->assertOk();

    $this->post(route('register.store'), [
        'name' => 'Plan Buyer',
        'email' => 'plan-buyer@example.com',
        'password' => strongPassword(),
        'locale' => 'pt-BR',
    ])->assertRedirect(route('app.welcome'));

    $this->post(route('app.welcome.persona.store'), [
        'persona' => Persona::Creator->value,
    ])->assertRedirect(route('app.welcome.goals'));

    $this->post(route('app.welcome.goals.store'), [
        'goals' => [Goal::SaveTime->value],
    ])->assertRedirect(route('app.welcome.software'));

    $this->post(route('app.welcome.software.store'), [
        'previous_software' => PreviousSoftware::None->value,
    ])->assertRedirect(route('app.welcome.plan'));

    $this->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', 'anjo')
            ->where('selectedInterval', 'yearly')
        );
});

test('guest registering without query params gets null preselection props on welcome plan', function () {
    $this->get(route('register'))->assertOk();

    $this->post(route('register.store'), [
        'name' => 'Default Buyer',
        'email' => 'default-buyer@example.com',
        'password' => strongPassword(),
        'locale' => 'pt-BR',
    ])->assertRedirect(route('app.welcome'));

    $user = User::where('email', 'default-buyer@example.com')->firstOrFail();
    $user->update([
        'persona' => Persona::Creator->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::None->value,
    ]);

    $this->actingAs($user->fresh())
        ->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', null)
            ->where('selectedInterval', null)
        );
});

test('guest registering with invalid plan or interval ignores them', function () {
    $this->get(route('register', ['plan' => 'invalid', 'interval' => 'weekly']))
        ->assertOk();

    $this->post(route('register.store'), [
        'name' => 'Invalid Param Buyer',
        'email' => 'invalid-buyer@example.com',
        'password' => strongPassword(),
        'locale' => 'pt-BR',
    ])->assertRedirect(route('app.welcome'));

    $user = User::where('email', 'invalid-buyer@example.com')->firstOrFail();
    $user->update([
        'persona' => Persona::Creator->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::None->value,
    ]);

    $this->actingAs($user->fresh())
        ->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', null)
            ->where('selectedInterval', null)
        );
});

test('guest switching from register to login preserves selected plan and interval through login', function () {
    $password = strongPassword();
    $user = User::factory()->create([
        'password' => Hash::make($password),
        'persona' => Persona::Agency->value,
        'goals' => [Goal::ManageClients->value],
        'previous_software' => PreviousSoftware::Buffer->value,
    ]);

    $this->get(route('register', ['plan' => 'serafim', 'interval' => 'yearly']))
        ->assertOk();

    $this->get(route('login'))->assertOk();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => $password,
    ])->assertRedirect(route('app.calendar'));

    $this->get(route('app.calendar'))
        ->assertRedirect(route('app.welcome.plan'));

    $this->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', 'serafim')
            ->where('selectedInterval', 'yearly')
        );
});

test('google oauth redirect and callback preserves selected plan and interval', function () {
    config([
        'trypost.google_auth_enabled' => true,
        'services.google_auth.client_id' => 'test-client-id',
        'services.google_auth.client_secret' => 'test-client-secret',
    ]);

    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getId')->andReturn('google-user-123');
    $socialiteUser->shouldReceive('getName')->andReturn('Google Buyer');
    $socialiteUser->shouldReceive('getEmail')->andReturn('google-buyer@example.com');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
    $provider->shouldReceive('user')->andReturn($socialiteUser);

    Socialite::shouldReceive('driver')
        ->with('google-auth')
        ->andReturn($provider);

    $this->get(route('auth.google.redirect', ['plan' => 'serafim', 'interval' => 'yearly']))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth');

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('app.welcome'));

    $user = User::where('email', 'google-buyer@example.com')->firstOrFail();
    $user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::ManageClients->value],
        'previous_software' => PreviousSoftware::None->value,
    ]);

    $this->actingAs($user->fresh())
        ->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', 'serafim')
            ->where('selectedInterval', 'yearly')
        );
});

test('github oauth redirect and callback preserves selected plan and interval', function () {
    config([
        'trypost.github_auth_enabled' => true,
        'services.github.client_id' => 'test-github-id',
        'services.github.client_secret' => 'test-github-secret',
    ]);

    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getId')->andReturn('github-user-456');
    $socialiteUser->shouldReceive('getName')->andReturn('GitHub Buyer');
    $socialiteUser->shouldReceive('getNickname')->andReturn('ghbuyer');
    $socialiteUser->shouldReceive('getEmail')->andReturn('github-buyer@example.com');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('scopes')->with(['read:user', 'user:email'])->andReturnSelf();
    $provider->shouldReceive('redirect')->andReturn(redirect('https://github.com/login/oauth/authorize'));
    $provider->shouldReceive('user')->andReturn($socialiteUser);

    Socialite::shouldReceive('driver')
        ->with('github')
        ->andReturn($provider);

    $this->get(route('auth.github.redirect', ['plan' => 'serafim', 'interval' => 'yearly']))
        ->assertRedirect('https://github.com/login/oauth/authorize');

    $this->get(route('auth.github.callback'))
        ->assertRedirect(route('app.welcome'));

    $user = User::where('email', 'github-buyer@example.com')->firstOrFail();
    $user->update([
        'persona' => Persona::Developer->value,
        'goals' => [Goal::UseMcp->value],
        'previous_software' => PreviousSoftware::None->value,
    ]);

    $this->actingAs($user->fresh())
        ->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', 'serafim')
            ->where('selectedInterval', 'yearly')
        );
});

test('logged in owner without subscription visiting subscribe with query params redirects with preselection', function () {
    $user = User::factory()->create([
        'persona' => Persona::Creator->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::None->value,
    ]);

    $this->actingAs($user)
        ->get(route('app.subscribe', ['plan' => 'anjo', 'interval' => 'yearly']))
        ->assertRedirect(route('app.welcome.plan'));

    $this->actingAs($user)
        ->get(route('app.welcome.plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/welcome/Plan', false)
            ->where('selectedPlan', 'anjo')
            ->where('selectedInterval', 'yearly')
        );
});

test('invited user registering with plan and interval clears selection and redirects to invite', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $owner->id,
    ]);
    $invite = Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => 'invited-member@example.com',
        'workspaces' => [$workspace->id],
    ]);

    $this->get(route('register', [
        'plan' => 'anjo',
        'interval' => 'yearly',
        'invite' => $invite->id,
    ]))->assertOk();

    $response = $this->post(route('register.store'), [
        'name' => 'Invited Member',
        'email' => 'invited-member@example.com',
        'password' => strongPassword(),
        'invite' => $invite->id,
        'locale' => 'pt-BR',
    ]);

    $response->assertRedirect(route('app.invites.show', $invite));
    $response->assertSessionMissing('selected_plan_slug');
    $response->assertSessionMissing('selected_billing_interval');
});
