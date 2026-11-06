<?php

declare(strict_types=1);

use App\Actions\Invite\CreateInvite;
use App\Enums\Notification\Type;
use App\Enums\SocialAccount\Platform;
use App\Jobs\Middleware\PreserveLocale;
use App\Jobs\SendNotification;
use App\Mail\AccountDisconnected;
use App\Mail\PostPublishFailed;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

/**
 * Last message rendered through the in-memory array transport. The queued
 * mailables run on the sync queue in tests, so the assertions below cover the
 * exact HTML and subject the recipient's mail client would receive.
 */
function renderedEmail(): Email
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
}

test('account disconnected email renders in the recipient locale, not the ambient locale', function () {
    $user = User::factory()->create(['locale' => 'pt-BR']);
    $workspace = Workspace::factory()->create(['name' => 'Acme', 'user_id' => $user->id]);
    $account = SocialAccount::factory()->create([
        'workspace_id' => $workspace->id,
        'platform' => Platform::Instagram,
        'display_name' => 'Minha Conta',
    ]);

    App::setLocale('es');

    (new SendNotification(
        user: $user,
        type: Type::AccountDisconnected,
        mailable: new AccountDisconnected($account),
    ))->handle();

    $email = renderedEmail();

    expect($email->getSubject())->toContain('precisa ser reconectado')
        ->and($email->getSubject())->not->toContain('necesita reconexión')
        ->and($email->getHtmlBody())->toContain('Reconecte sua conta do Instagram');
});

test('post publish failed email renders in the recipient locale, not the ambient locale', function () {
    $user = User::factory()->create(['locale' => 'pt-BR']);
    $workspace = Workspace::factory()->create(['name' => 'Acme', 'user_id' => $user->id]);
    $post = Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
    ]);

    App::setLocale('es');

    (new SendNotification(
        user: $user,
        type: Type::PostFailed,
        mailable: new PostPublishFailed($post),
    ))->handle();

    $email = renderedEmail();

    expect($email->getSubject())->toContain('Seu post não foi publicado em')
        ->and($email->getHtmlBody())->toContain('Seu post precisa de atenção');
});

test('workspace invite email renders in the invitee locale, not the inviter ambient locale', function () {
    config(['trypost.self_hosted' => true]);

    $inviter = User::factory()->create(['locale' => 'es']);
    $invitee = User::factory()->create([
        'email' => 'convidada@example.com',
        'locale' => 'pt-BR',
    ]);
    $workspace = Workspace::factory()->create(['user_id' => $inviter->id]);
    $workspace->members()->attach($inviter->id, membershipPivot('admin'));

    App::setLocale('es');

    $this->actingAs($inviter);

    CreateInvite::execute($workspace, [
        'email' => $invitee->email,
        'is_admin' => false,
        'requires_approval' => false,
    ]);

    $email = renderedEmail();

    expect($email->getSubject())->toContain('Você foi convidado para')
        ->and($email->getHtmlBody())->toContain('Um workspace espera por você');
});
test('constructing a mailable does not freeze the ambient locale into it', function () {
    $account = SocialAccount::factory()->create();

    App::setLocale('es');

    expect((new AccountDisconnected($account))->locale)->toBeNull()
        ->and((new PostPublishFailed(Post::factory()->create()))->locale)->toBeNull();
});

test('a job that switches to Spanish does not change the next job email locale', function () {
    $user = User::factory()->create(['locale' => 'pt-BR']);
    $workspace = Workspace::factory()->create(['name' => 'Acme', 'user_id' => $user->id]);
    $post = Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
    ]);

    App::setLocale('en');

    // A worker job that switches language and is cleaned up by the guard.
    $leaky = new class
    {
        public function handle(): void
        {
            App::setLocale('es');
        }
    };

    (new PreserveLocale)->handle($leaky, function () use ($leaky): void {
        $leaky->handle();
    });

    expect(App::getLocale())->toBe('en');

    // The next job in the same worker still mails the recipient in their locale.
    (new SendNotification(
        user: $user,
        type: Type::PostFailed,
        mailable: new PostPublishFailed($post),
    ))->handle();

    expect(renderedEmail()->getSubject())->toContain('Seu post não foi publicado em');
});
