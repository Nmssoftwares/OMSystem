<?php

namespace App\Http\Controllers\API\User\Pr;

use App\Http\Controllers\API\User\MobileController;
use App\Models\User;
use App\Models\UserDocument;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends MobileController
{
    public function show(Request $request)
    {
        $u = $request->user();
        $folder = $u->company_id.'/um/documents';

        return $this->info($u) + [
            'dob' => $u->dob,
            'gender' => [1 => 'Male', 2 => 'Female', 3 => 'Other'][$u->gender] ?? null,
            'documents' => $this->owned(UserDocument::class)->get()->map(fn ($d) => [
                'id' => $d->id,
                'title' => $d->document_type_name,
                'verified' => (bool) $d->is_verified,
                'front_url' => $this->fileUrl($d->document_front_path, $folder),
                'back_url' => $this->fileUrl($d->document_back_path, $folder),
            ]),
        ];
    }

    private function editableUser(Request $request): User
    {
        $actor = $request->user();

        return User::whereKey($actor->id)->where('company_id', $actor->company_id)
            ->where('role', User::ROLE_USER)->where('status', 1)->lockForUpdate()->firstOrFail();
    }

    public function update(Request $request)
    {
        $actor = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($actor)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($actor)],
        ]);
        if (array_diff($request->keys(), ['name', 'email', 'phone'])) {
            throw ValidationException::withMessages(['profile' => 'Only name, email and phone can be updated.']);
        }

        // Login accepts both plain and hyphenated versions of a ten-digit phone.
        if (preg_match('/^(\d{3})-?(\d{3})-?(\d{4})$/D', $data['phone'] ?? '', $parts)) {
            $variants = [$parts[1].$parts[2].$parts[3], $parts[1].'-'.$parts[2].'-'.$parts[3]];
            if (User::whereKeyNot($actor->id)->whereIn('phone', $variants)->exists()) {
                throw ValidationException::withMessages(['phone' => 'This phone number is already in use.']);
            }
        }
        try {
            $user = DB::transaction(function () use ($request, $data) {
                $user = $this->editableUser($request);
                if ($data['name'] !== trim($user->first_name.' '.$user->last_name)) {
                    [$first,$last] = array_pad(preg_split('/\s+/u', trim($data['name']), 2), 2, '');
                    if (mb_strlen($first) > 100 || mb_strlen($last) > 100) {
                        throw ValidationException::withMessages(['name' => 'First and last names must each be at most 100 characters.']);
                    }
                    $user->first_name = $first;
                    $user->last_name = $last;
                }
                $user->email = $data['email'];
                if (array_key_exists('phone', $data)) {
                    $user->phone = $data['phone'];
                }
                $user->saveOrFail();

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['profile' => 'This email or phone number is already in use.']);
        }

        return response()->json(['message' => 'Profile updated successfully.', 'user' => $this->info($user)]);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = $this->editableUser($request);
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
            }
            if (Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => 'Choose a different password from your current password.']);
            }
            $user->password = Hash::make($data['password']);
            $user->saveOrFail();
        });

        return response()->json(['message' => 'Password updated successfully.']);
    }

    public function image(Request $request)
    {
        $request->validate(['profile_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048']);
        abort_if(array_diff($request->keys(), ['profile_image']), 422, 'Only the profile image may be updated.');
        $disk = Storage::disk('public');
        $path = $disk->putFile('profile_images', $request->file('profile_image'));
        abort_unless($path, 500, 'Upload failed.');
        $user = $request->user();
        try {
            $old = DB::transaction(function () use ($user, $path) {
                $u = User::whereKey($user->id)->where('company_id', $user->company_id)->where('status', 1)->where('role', User::ROLE_USER)->lockForUpdate()->firstOrFail();
                $old = $u->profile_image;
                // Existing Blade templates resolve this column relative to public/.
                $u->profile_image = 'storage/'.$path;
                $u->saveOrFail();

                return $old;
            });
        } catch (\Throwable $e) {
            $disk->delete($path);
            throw $e;
        }
        if ($old && preg_match('~^(storage/|uploads/)?profile_images/[\w-]+\.(?:png|webp|jpe?g)$~iD', $old)) {
            $relative = preg_replace('~^storage/~', '', $old);
            if (! User::whereIn('profile_image', [$relative, 'storage/'.$relative])->exists()) {
                if (str_starts_with($old, 'uploads/')) {
                    $disk->delete('profile_images/legacy_'.hash('sha256', $old).'.'.pathinfo($old, PATHINFO_EXTENSION));
                    File::delete(public_path($old));
                } else {
                    $disk->delete($relative);
                }
            }
        }

        return ['profile_image_url' => request()->getSchemeAndHttpHost().'/storage/'.$path];
    }
}
