<?php

namespace App\Console\Commands;

use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'kopa:create-admin';

    protected $description = 'Create an owner account using hidden password prompts (no default credentials)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively; passwords must not be passed on the command line.');

            return self::FAILURE;
        }
        $data = ['name' => trim((string) $this->ask('Owner name')), 'email' => mb_strtolower(trim((string) $this->ask('Owner email'))), 'password' => $this->secret('Password (at least 12 characters, letters and numbers)'), 'password_confirmation' => $this->secret('Confirm password')];
        $validator = Validator::make($data, ['name' => 'required|string|max:80', 'email' => 'required|email|max:254|unique:users', 'password' => ['required', 'confirmed', Password::defaults()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->only(['name', 'email', 'password'])->all());
            $user->forceFill(['role' => 'owner', 'status' => 'active', 'email_verified_at' => now()])->save();
            ModerationAction::create(['actor_id' => $user->id, 'member_id' => $user->id, 'action' => 'owner_created', 'reason' => 'Created through the interactive server command.']);
        });
        $this->info('Owner created. Sign in at /account.html and open /admin.');

        return self::SUCCESS;
    }
}
