<?php

namespace App\Console\Commands;

use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SetStaffRole extends Command
{
    protected $signature = 'kopa:staff {email : Existing verified member email} {role : member, moderator or admin}';

    protected $description = 'Assign a staff role through trusted server access, with confirmation and an audit event';

    public function handle(): int
    {
        $data = ['email' => mb_strtolower(trim((string) $this->argument('email'))), 'role' => $this->argument('role')];
        $validator = Validator::make($data, ['email' => 'required|email', 'role' => ['required', Rule::in(['member', 'moderator', 'admin'])]]);
        if ($validator->fails()) {
            $this->error('Provide a valid email and one of: member, moderator, admin.');

            return self::FAILURE;
        }
        $user = User::where('email', $data['email'])->first();
        if (! $user || $user->role === 'owner' || ! $user->hasVerifiedEmail() || $user->status !== 'active') {
            $this->error('Choose an existing, active, email-verified non-owner account.');

            return self::FAILURE;
        }
        if (! $this->confirm('Change '.$user->email.' to '.$data['role'].'?')) {
            $this->warn('No role was changed.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($user, $data): void {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->role === 'owner' || $locked->status !== 'active' || ! $locked->hasVerifiedEmail()) {
                throw new \RuntimeException('The account changed. Review it and run the command again.');
            }
            $previous = $locked->role;
            $locked->role = $data['role'];
            $locked->save();
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            ModerationAction::create(['member_id' => $locked->id, 'action' => 'staff_role_changed', 'reason' => 'Trusted server operator changed role from '.$previous.' to '.$locked->role.'.']);
        });
        $this->info('Role updated and existing sessions ended. The member must sign in again.');

        return self::SUCCESS;
    }
}
