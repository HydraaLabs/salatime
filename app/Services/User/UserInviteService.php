<?php

namespace App\Services\User;

use App\Mail\User\UserInvitationMail;
use App\Models\User;
use App\Services\BaseService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserInviteService extends BaseService
{
    public function __construct(User $model)
    {
        $this->model = $model;
    }

    /**
     * Random invitation token mailed to the user; only its hash is stored.
     */
    protected ?string $plainToken = null;

    public function invite(): static
    {
        $this->plainToken = Str::random(64);

        $this->model->fill([
            'first_name' => request()->get('first_name'),
            'last_name' => request()->get('last_name'),
            'email' => request()->get('email'),
            'invitation_token' => hash('sha256', $this->plainToken)
        ])->save();

        return $this;
    }

    public function assignRole(): static
    {
        $this->model->roles()->attach(request()->get('role'));
        return $this;
    }

    public function sendInvitationMail(): static
    {
        Mail::to($this->model->email)
            ->send(new UserInvitationMail($this->model, $this->plainToken));

        return $this;
    }
}
