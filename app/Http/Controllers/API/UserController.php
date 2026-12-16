<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RealEstateMedia;
use App\Services\RealEstateUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function __construct(private RealEstateUsers $users, private RealEstateMedia $media) {}

    public function index()
    {
        return User::with('profile:usr01uin,usr01reg_role')->get()->map(fn (User $user) => [
            'id' => $user->getKey(),
            'username' => $user->UserName,
            'email' => $user->Email,
            'role' => $user->profile?->usr01reg_role,
        ]);
    }

    public function show(string $id): array
    {
        return $this->serialize(User::findOrFail($id));
    }

    public function store(Request $request): array
    {
        $data = $this->validateUser($request);

        return DB::transaction(function () use ($data) {
            $user = $this->users->save($data);

            return ['message' => 'User created successfully', 'user' => $this->serialize($user)];
        });
    }

    public function register(Request $request): array
    {
        $data = $this->validateUser($request, extra: [
            'occupation' => 'required|string|max:255',
            'post' => 'required|string|max:255',
            'address' => 'required|string|max:10000',
            'contactno' => 'required|string|max:255',
            'regroles' => 'required|string|max:255',
            'confirmpassword' => 'required|same:password',
            'can_view_all_data' => 'sometimes|boolean',
            'can_view_all_department' => 'sometimes|boolean',
            'isactive' => 'sometimes|boolean',
            'approved' => 'sometimes|nullable|boolean',
            'profileimg' => 'sometimes|nullable|'.RealEstateMedia::IMAGE,
        ]);

        return $this->media->transaction(function () use ($data) {
            $profile = [
                'usr01occupation' => $data['occupation'],
                'usr01post' => $data['post'],
                'usr01address' => $data['address'],
                'usr01contact_number' => $data['contactno'],
                'usr01reg_role' => $data['regroles'],
                'usr01status' => $data['isactive'] ?? true,
                'usr01approved' => $data['approved'] ?? true,
                'can_view_all_data' => $data['can_view_all_data'] ?? false,
                'can_view_all_department' => $data['can_view_all_department'] ?? false,
            ];
            if (isset($data['profileimg'])) {
                $profile['usr01profile_img_path'] = $this->media->store($data['profileimg'], 'ProfileImages');
            }

            $this->users->save($data, profile: $profile);

            return [
                'ref_id' => null,
                'status' => true,
                'error_msg' => null,
                'error_sms_otp' => null,
                'error_email_otp' => null,
                'online_form2_pase_link' => null,
            ];
        });
    }

    public function update(Request $request, string $id): array
    {
        return DB::transaction(function () use ($request, $id) {
            $user = User::lockForUpdate()->findOrFail($id);
            $data = $this->validateUser($request, $user);

            return $this->serialize($this->users->save($data, $user));
        });
    }

    public function destroy(string $id): array
    {
        return DB::transaction(function () use ($id) {
            $user = User::lockForUpdate()->findOrFail($id);
            $user->tokens()->delete();
            DB::table('real_estate_password_codes')->where('user_id', $id)->delete();
            $user->profile()->delete();
            $user->delete();

            return ['message' => 'User deleted successfully'];
        });
    }

    private function validateUser(Request $request, ?User $user = null, array $extra = []): array
    {
        $input = $request->all();
        $data = $request->validate($this->users->rules($user, checkUnique: false) + $extra);
        $input['email'] = mb_strtoupper($data['email']);
        $input['username'] = mb_strtoupper($data['username']);
        Validator::make($input, $this->users->rules($user) + $extra)->validate();

        return $data;
    }

    private function serialize(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'username' => $user->UserName,
            'email' => $user->Email,
            'firstName' => $user->FirstName,
            'lastName' => $user->LastName,
        ];
    }
}
