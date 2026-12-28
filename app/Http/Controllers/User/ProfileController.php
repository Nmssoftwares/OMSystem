<?php

namespace App\Http\Controllers\User;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends PortalController
{
    public function __invoke()
    {
        $documents = $this->owned(\App\Models\UserDocument::class);
        if (request()->has('document')) {
            $id = request()->query('document');
            $side = request()->query('side');
            abort_unless(is_string($id) && ctype_digit($id) && in_array($side, ['front', 'back'], true), 404);
            $document = $documents->findOrFail($id);
            $path = $document->{"document_{$side}_path"};
            $folder = auth()->user()->company_id.'/um/documents';
            abort_unless($path && dirname($path) === $folder && preg_match('/^[\w-]+\.(jpe?g|png|pdf)$/iD', basename($path)), 404);
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            abort_unless($disk->exists($path), 404);
            $mime = $disk->mimeType($path);
            abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

            return $disk->response($path, 'preview.'.pathinfo($path, PATHINFO_EXTENSION), [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        return $this->page('profile', [
            'documents' => $documents->get(),
            'companyName' => auth()->user()->company?->company_name ?? 'OMSystem',
        ]);
    }

    private function account(): Builder
    {
        $worker = auth()->user();
        abort_unless($worker->company_id && (int) $worker->status === 1, 403);

        return User::query()->whereKey(auth()->id())
            ->where('company_id', $worker->company_id)
            ->where('role', User::ROLE_USER)
            ->where('status', 1);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $account = $this->account();
        $id = auth()->id();
        $phone = $request->input('phone');
        if (is_string($phone) && preg_match('/^(\d{3})-?(\d{3})-?(\d{4})$/D', $phone, $parts)) {
            $request->merge(['phone' => $parts[1].'-'.$parts[2].'-'.$parts[3]]);
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'regex:/^\d{3}-\d{3}-\d{4}$/D', Rule::unique('users', 'phone')->ignore($id)],
            'dob' => 'nullable|date|before_or_equal:today',
            'gender' => 'nullable|integer|in:1,2,3',
        ], [
            'phone.regex' => 'Enter a 10-digit phone number.',
            'phone.unique' => 'This contact number is already registered by another account.',
            'email.unique' => 'This email address is already registered by another account.',
        ]);

        // Login also accepts legacy phone records stored without hyphens.
        if (User::where('phone', str_replace('-', '', $data['phone']))->whereKeyNot($id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'This contact number is already registered by another account.']);
        }

        try {
            if (!$account->update($data) && !$account->exists()) {
                abort(403);
            }
        } catch (UniqueConstraintViolationException $e) {
            return response()->json(['status' => 'error', 'message' => 'That email or phone number is already in use.'], 422);
        }

        return response()->json(['status' => 'success', 'message' => 'Profile updated successfully.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ], ['password.confirmed' => 'The confirmation password does not match.']);

        abort_unless($this->account()->update(['password' => Hash::make($data['password'])]), 403);

        return response()->json(['status' => 'success', 'message' => 'Password updated successfully.']);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['profile_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $image = $request->file('profile_image');
        $account = $this->account();
        $path = 'uploads/profile_images/'.$image->hashName();
        try {
            $image->move(public_path('uploads/profile_images'), basename($path));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['status' => 'error', 'message' => 'Failed to upload profile image.'], 500);
        }

        return $this->changePhoto($account, $path);
    }

    public function removeProfileImage(): JsonResponse
    {
        return $this->changePhoto($this->account(), null);
    }

    private function changePhoto(Builder $account, ?string $path): JsonResponse
    {
        try {
            $old = DB::transaction(function () use ($account, $path) {
                $worker = (clone $account)->lockForUpdate()->firstOrFail(['profile_image']);
                $account->update(['profile_image' => $path]);

                return $worker->profile_image;
            });
        } catch (\Throwable $e) {
            if ($path) {
                File::delete(public_path($path));
            }
            report($e);
            return response()->json(['status' => 'error', 'message' => 'Could not update your profile photo.'], 500);
        }

        if ($old && $old !== $path && preg_match('~\Auploads/profile_images/[\w-]+\.(?:jpe?g|png|webp)\z~i', $old)
            && !User::where('profile_image', $old)->exists()) {
            File::delete(public_path($old));
        }

        return response()->json([
            'status' => 'success',
            'message' => $path ? 'Profile photo updated successfully.' : 'Profile image removed successfully.',
            'image_url' => $path ? asset($path) : null,
        ]);
    }
}
