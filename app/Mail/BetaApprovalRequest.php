<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BetaApprovalRequest extends Mailable
{
    use Queueable, SerializesModels;

    public $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function build()
    {
        return $this->subject('New Beta Access Request')
            ->view('emails.beta_approval_request')
            ->with([
                'user' => $this->user,
                'approvalUrl' => url("/api/v1/approve-user/{$this->user->id}"),
            ]);
    }
}
