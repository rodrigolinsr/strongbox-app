<?php

namespace App\Console\Commands;

use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('strongbox:install {--name= : First owner name} {--email= : First owner email address} {--organisation= : First organisation name}')]
#[Description('Create the first StrongBox owner and organisation')]
class InstallStrongbox extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Owner name');
        $email = Str::lower($this->option('email') ?: $this->ask('Owner email address'));
        $organisationName = $this->option('organisation') ?: $this->ask('Organisation name');

        if ($name === '' || $organisationName === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('A name, valid email address, and organisation name are required.');

            return self::FAILURE;
        }

        $password = $this->secret('Owner password');

        if (! is_string($password) || $password === '') {
            $this->components->error('A password is required.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $organisationName): void {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make($password)],
            );

            $organisation = Organisation::firstOrCreate(
                ['slug' => Str::slug($organisationName)],
                ['name' => $organisationName, 'created_by' => $user->id],
            );

            $organisation->members()->syncWithoutDetaching([
                $user->id => ['role' => OrganisationMember::RoleOwner],
            ]);
        });

        $this->components->info('StrongBox is ready.');

        return self::SUCCESS;
    }
}
