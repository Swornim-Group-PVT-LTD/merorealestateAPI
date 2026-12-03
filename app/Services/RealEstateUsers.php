<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RealEstateUsers
{
    public function rules(?User $user = null, bool $checkUnique = true): array
    {
        $email = Rule::unique('AspNetUsers', 'NormalizedEmail');
        $username = Rule::unique('AspNetUsers', 'NormalizedUserName');
        if ($user) {
            $email->ignore($user->getKey(), 'Id');
            $username->ignore($user->getKey(), 'Id');
        }

        return [
            'username' => $checkUnique ? ['required', 'string', 'max:255', $username] : 'required|string|max:255',
            'email' => $checkUnique ? ['required', 'email', 'max:255', $email] : 'required|email|max:255',
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'password' => ($user ? 'nullable' : 'required').'|string|min:8|max:72',
        ];
    }

    public function save(array $data, ?User $user = null, array $profile = []): User
    {
        $user ??= new User([
            'Id' => (string) Str::uuid(),
            'AccessFailedCount' => 0,
            'EmailConfirmed' => false,
            'LockoutEnabled' => true,
            'PhoneNumberConfirmed' => false,
            'TwoFactorEnabled' => false,
            'SecurityStamp' => (string) Str::uuid(),
            'ConcurrencyStamp' => (string) Str::uuid(),
        ]);

        $user->fill([
            'UserName' => $data['username'],
            'NormalizedUserName' => mb_strtoupper($data['username']),
            'Email' => $data['email'],
            'NormalizedEmail' => mb_strtoupper($data['email']),
            'FirstName' => $data['firstname'],
            'LastName' => $data['lastname'],
        ]);

        if (isset($data['password'])) {
            $this->setPassword($user, $data['password']);
        } else {
            $user->save();
        }

        $details = $user->profile()->firstOrNew();
        $details->fill($profile + [
            'usr01user_name' => $user->UserName,
            'usr01email' => $user->Email,
            'usr01first_name' => $user->FirstName,
            'usr01last_name' => $user->LastName,
            'usr01updated_date' => now(),
            'usr01updated_name' => $user->UserName,
        ]);
        if (! $details->exists) {
            $details->fill($profile + [
                'usr01uin' => $user->getKey(),
                'usr01created_date' => now(),
                'usr01created_name' => $user->UserName,
                'usr01status' => true,
                'usr01approved' => true,
                'usr01deleted' => false,
                'usr01reg_role' => 'User',
                'usr01occupation' => '',
                'usr01post' => '',
                'usr01address' => '',
                'usr01contact_number' => '',
                'can_view_all_data' => false,
                'can_view_all_department' => false,
            ]);
        }

        $user->profile()->save($details);

        return $user;
    }

    public function setPassword(User $user, string $password): void
    {
        $user->PasswordHash = Hash::make($password);
        $user->SecurityStamp = (string) Str::uuid();
        $user->save();
        $user->tokens()->delete();
    }
}
