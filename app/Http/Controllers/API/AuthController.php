<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LegacyPasswords;
use App\Services\RealEstateUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function __construct(private LegacyPasswords $passwords, private RealEstateUsers $users) {}

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:1024']);
        $user = $this->findByEmail($data['email']);

        if (! $user || $user->LockoutEnd?->isFuture() || $user->profile?->usr01deleted
            || ($user->profile && ! $user->profile->usr01status)
            || ! $this->passwords->verify($data['password'], $user->PasswordHash)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $profile = $user->profile;
        $expiration = now()->addHours(3);
        $token = $user->createToken('real-estate', ['*'], $expiration);

        return [
            'id' => $user->getKey(),
            'userName' => $user->UserName,
            'email' => $user->Email,
            'firstName' => $user->FirstName,
            'lastName' => $user->LastName,
            'occupation' => $profile?->usr01occupation,
            'post' => $profile?->usr01post,
            'contactNumber' => $profile?->usr01contact_number,
            'profileImagePath' => $profile?->usr01profile_img_path === null ? null : str_replace('\\', '/', $profile->usr01profile_img_path),
            'role' => $profile?->usr01reg_role,
            'address' => $profile?->usr01address,
            'token' => $token->plainTextToken,
            'expiration' => $expiration->toISOString(),
        ];
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'currentpassword' => 'required|string|max:1024',
            'newpassword' => 'required|string|min:8|max:72',
            'confirmpassword' => 'required|same:newpassword',
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::where('NormalizedEmail', mb_strtoupper($data['email']))->lockForUpdate()->firstOrFail();
            if (! $this->passwords->verify($data['currentpassword'], $user->PasswordHash)) {
                return response()->json('Current password is incorrect.', 400);
            }

            $this->users->setPassword($user, $data['newpassword']);
            $this->passwordCodes($user)->delete();

            return response()->json('Password Changed Successfully');
        });
    }

    public function forgotPassword(Request $request): array
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        $user = $this->findByEmail($data['email']);
        $message = 'If the account exists, a reset code has been sent to its email address.';

        if ($user) {
            DB::transaction(function () use ($user) {
                User::lockForUpdate()->findOrFail($user->getKey());
                $code = (string) random_int(100000, 999999);
                $this->passwordCodes($user)->updateOrInsert(
                    ['user_id' => $user->getKey()],
                    ['code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(30)],
                );
                Mail::raw("Your Mero Real Estate password reset code is {$code}. It expires in 30 minutes.", function ($mail) use ($user) {
                    $mail->to($user->Email)->subject('Reset your Mero Real Estate password');
                });
            });
        }

        return ['message' => $message];
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'generatedotpcode' => 'required|digits:6',
            'newpassword' => 'required|string|min:8|max:72',
            'confirmpassword' => 'required|same:newpassword',
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::where('NormalizedEmail', mb_strtoupper($data['email']))->lockForUpdate()->first();
            $code = $user ? $this->passwordCodes($user)->where('expires_at', '>=', now())->first() : null;
            if (! $code || ! Hash::check((string) $data['generatedotpcode'], $code->code_hash)) {
                return response()->json(['message' => 'Invalid OTP code.'], 400);
            }

            $this->users->setPassword($user, $data['newpassword']);
            $this->passwordCodes($user)->delete();

            return ['message' => 'Password has been reset successfully.'];
        });
    }

    private function findByEmail(string $email): ?User
    {
        return User::with('profile')->where('NormalizedEmail', mb_strtoupper($email))->first();
    }

    private function passwordCodes(User $user)
    {
        return DB::table('real_estate_password_codes')->where('user_id', $user->getKey());
    }
}
