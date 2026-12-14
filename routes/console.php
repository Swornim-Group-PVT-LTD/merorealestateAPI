<?php

use App\Http\Middleware\RequireAdministrator;
use App\Models\User;
use App\Services\RealEstateUsers;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

Artisan::command('real-estate:create-admin {email} {username}', function (RealEstateUsers $users) {
    $data = [
        'email' => $this->argument('email'),
        'username' => $this->argument('username'),
        'firstname' => $this->ask('First name'),
        'lastname' => $this->ask('Last name'),
        'password' => $this->secret('Password'),
    ];
    $validation = $data;
    $validation['email'] = mb_strtoupper($data['email']);
    $validation['username'] = mb_strtoupper($data['username']);
    $validator = Validator::make($validation, $users->rules());
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    DB::transaction(fn () => $users->save($data, profile: ['usr01reg_role' => 'Admin']));
    $this->info('Administrator created.');

    return 0;
})->purpose('Create a real estate API administrator');

Artisan::command('real-estate:grant-listing-editor {username}', function () {
    $user = User::query()->where('NormalizedUserName', mb_strtoupper(trim($this->argument('username'))))->first();
    $profile = $user?->profile;

    if (! $profile || ! $profile->usr01status || $profile->usr01deleted) {
        $this->error('No active account with that username was found.');

        return 1;
    }

    $adminRoles = array_map(fn ($role) => mb_strtolower(trim($role)), explode(',', config('real_estate.admin_roles')));
    if (in_array(mb_strtolower(trim($profile->usr01reg_role)), $adminRoles, true)) {
        $this->info('This administrator already has listing access.');

        return 0;
    }

    $profile->update(['usr01reg_role' => RequireAdministrator::LISTING_EDITOR_ROLE]);
    $this->info('This account can now publish properties and edit agents.');

    return 0;
})->purpose('Grant property publishing and agent editing to an existing account');
