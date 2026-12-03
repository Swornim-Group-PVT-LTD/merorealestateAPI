<?php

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
