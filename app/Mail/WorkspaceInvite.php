<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Invite\ResolveInviteWorkspaces;
use App\Models\Invite;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvite extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invite $invite
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.workspace_invite.subject', [
                'workspace' => $this->workspaceName(),
            ], $this->locale),
        );
    }

    public function content(): Content
    {
        $workspaceName = $this->workspaceName();

        return new Content(
            view: 'mail.workspace-invite',
            with: [
                'title' => __('mail.workspace_invite.title', ['workspace' => $workspaceName], $this->locale),
                'previewText' => __('mail.workspace_invite.preview', ['workspace' => $workspaceName], $this->locale),
                'locale' => $this->locale,
                'accountName' => $workspaceName,
                'roleLabel' => $this->roleLabel(),
                'url' => route('app.invites.show', $this->invite),
            ],
        );
    }

    /**
     * The invite no longer stores a role row: it says whether the invitee
     * becomes an admin, or a member whose posts wait for approval.
     */
    private function roleLabel(): string
    {
        return match (true) {
            (bool) $this->invite->is_admin => __('mail.workspace_invite.roles.admin', [], $this->locale),
            (bool) $this->invite->requires_approval => __('mail.workspace_invite.roles.needs_approval', [], $this->locale),
            default => __('mail.workspace_invite.roles.member', [], $this->locale),
        };
    }

    public function attachments(): array
    {
        return [];
    }

    private function workspaceName(): string
    {
        return ResolveInviteWorkspaces::execute($this->invite)->first()?->name ?? '';
    }
}
