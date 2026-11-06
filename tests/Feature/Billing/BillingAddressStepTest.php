<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'trypost.self_hosted' => false,
        'trypost.billing.annual_manual_checkout' => true,
    ]);

    $this->account = Account::factory()->create();
    $this->user = User::factory()->create([
        'account_id' => $this->account->id,
        'email_verified_at' => now(),
    ]);
    $this->account->update(['owner_id' => $this->user->id]);
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->user->id,
    ]);
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

test('an account without a payer address is asked for one before the boleto checkout', function (): void {
    $this->actingAs($this->user)
        ->get(route('app.billing.address.create', ['plan' => 'anjo', 'method' => 'boleto']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('billing/Address')
            ->where('plan', 'anjo')
            ->where('method', 'boleto')
            ->where('address.zipcode', '')
            ->where('address.tax_id', '')
            ->where('address.state', '')
            ->where('auth.account.has_billing_address', false));
});

test('an account with a complete payer address goes straight to the boleto checkout', function (): void {
    $this->account->update([
        'billing_tax_id' => '52998224725',
        'billing_zipcode' => '01310100',
        'billing_street' => 'Avenida Paulista',
        'billing_number' => '1000',
        'billing_neighborhood' => 'Bela Vista',
        'billing_city' => 'São Paulo',
        'billing_state' => 'SP',
    ]);
    $this->user->unsetRelation('account');

    $this->actingAs($this->user)
        ->get(route('app.billing.address.create', ['plan' => 'anjo', 'method' => 'boleto']))
        ->assertRedirectContains('interval=yearly')
        ->assertRedirectContains('method=boleto');
});

test('the address form is closed to members and to guests', function (): void {
    $member = User::factory()->create([
        'account_id' => $this->account->id,
        'email_verified_at' => now(),
    ]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));

    $this->actingAs($member)
        ->get(route('app.billing.address.create'))
        ->assertForbidden();

    $this->actingAs($member);
    $this->post(route('app.billing.address'))->assertForbidden();
});

test('a zipcode lookup fills the address without requiring a street number', function (): void {
    Http::fake(['viacep.com.br/*' => Http::response([
        'logradouro' => 'Avenida Paulista',
        'bairro' => 'Bela Vista',
        'localidade' => 'São Paulo',
        'uf' => 'SP',
    ])]);

    $this->actingAs($this->user)
        ->postJson(route('app.billing.address'), ['lookup' => '1', 'zipcode' => '01310100'])
        ->assertOk()
        ->assertJsonPath('street', 'Avenida Paulista')
        ->assertJsonPath('state', 'SP');
});

test('saving a complete address persists it for the boleto checkout', function (): void {
    $this->actingAs($this->user)
        ->postJson(route('app.billing.address'), [
            'tax_id' => '529.982.247-25',
            'zipcode' => '01310100',
            'street' => 'Avenida Paulista',
            'number' => '1000',
            'neighborhood' => 'Bela Vista',
            'city' => 'São Paulo',
            'state' => 'SP',
        ])
        ->assertOk()
        ->assertJsonPath('saved', true);

    expect($this->account->fresh()->hasCompleteBillingAddress())->toBeTrue();
    expect($this->account->fresh()->billing_tax_id)->toBe('52998224725');
    expect($this->account->fresh()->getRawOriginal('billing_tax_id'))->not->toContain('52998224725');
});

test('a boleto requires a valid CPF or CNPJ', function (string $taxId, bool $valid): void {
    $response = $this->actingAs($this->user)->postJson(route('app.billing.address'), [
        'tax_id' => $taxId,
        'zipcode' => '01310100',
        'street' => 'Avenida Paulista',
        'number' => '1000',
        'neighborhood' => 'Bela Vista',
        'city' => 'São Paulo',
        'state' => 'SP',
    ]);

    if ($valid) {
        $response->assertOk();
    } else {
        $response->assertUnprocessable()->assertJsonValidationErrors('tax_id');
    }
})->with([
    'CPF válido' => ['52998224725', true],
    'CNPJ válido' => ['11222333000181', true],
    'CPF repetido' => ['11111111111', false],
    'CPF inválido' => ['52998224726', false],
    'CNPJ inválido' => ['11222333000182', false],
]);

test('the pricing page learns whether the boleto already has a payer address', function (): void {
    $this->actingAs($this->user)
        ->get(route('marketing.pricing', ['interval' => 'yearly']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.account.has_billing_address', false));

    $this->account->update([
        'billing_tax_id' => '52998224725',
        'billing_zipcode' => '01310100',
        'billing_street' => 'Avenida Paulista',
        'billing_number' => '1000',
        'billing_neighborhood' => 'Bela Vista',
        'billing_city' => 'São Paulo',
        'billing_state' => 'SP',
    ]);
    $this->user->unsetRelation('account');

    $this->actingAs($this->user)
        ->get(route('marketing.pricing', ['interval' => 'yearly']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.account.has_billing_address', true));
});
