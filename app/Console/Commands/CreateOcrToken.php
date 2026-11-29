<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('ocr:token {email : The user\'s email address} {--name=default : A name for the token} {--revoke : Delete all of the user\'s tokens instead}')]
#[Description('Create (or revoke) an API token with the "ocr" ability')]
class CreateOcrToken extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->components->error('Please give a valid email address.');

            return self::INVALID;
        }

        if ($this->option('revoke')) {
            return $this->revoke($email);
        }

        $user = User::firstOrCreate(['email' => $email], [
            'name' => Str::before($email, '@'),
            'password' => Str::password(32),
        ]);

        $token = $user->createToken((string) $this->option('name'), ['ocr']);

        $this->components->info("Token for [{$user->email}]. It is shown only once:");
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }

    private function revoke(string $email): int
    {
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $this->components->error("No user with the email [{$email}].");

            return self::FAILURE;
        }

        $count = $user->tokens()->delete();

        $this->components->info("Revoked {$count} token(s) for [{$email}].");

        return self::SUCCESS;
    }
}
