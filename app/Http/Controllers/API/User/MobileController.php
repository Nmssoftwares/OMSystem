<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\User\PortalController;
use App\Models\AmAssetAssignment;
use App\Models\BaUserAccount;
use App\Models\User;
use App\Models\VhAssignment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

abstract class MobileController extends PortalController
{
    protected function monthly(bool $pay = true): array
    {
        $current = now()->toImmutable()->startOfMonth();
        $allowed = array_map(fn ($i) => $current->subMonths($i)->format('Y-m'), range(0, 11));
        request()->validate(['month' => ['sometimes', 'string', Rule::in($allowed)]]);
        $data = $this->monthData(12, $pay);
        $counts = $data['days']->countBy('attendance_code');
        $data['summary'] = [
            'present' => $counts->get(1, 0),
            'half_day' => $counts->get(2, 0),
            'absent' => $data['absent'],
            'ot' => $data['days']->where('attendance_code', '>', 2)->count(),
            'total' => (float) $data['units'],
        ];

        return $data;
    }

    protected function moduleFlags(User $user): array
    {
        $assetsCount = AmAssetAssignment::where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->count();

        $vehiclesCount = VhAssignment::where('company_id', $user->company_id)
            ->where('driver_id', $user->id)
            ->count();

        $hasBankAccount = BaUserAccount::where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->exists();

        return [
            'has_bank_account' => $hasBankAccount,
            'has_assets' => $assetsCount > 0,
            'has_vehicles' => $vehiclesCount > 0,
            'assets_count' => $assetsCount,
            'vehicles_count' => $vehiclesCount,
        ];
    }

    protected function fileUrl(?string $path, string $folder): ?string
    {
        if (! $path || dirname($path) !== $folder || ! preg_match('~^[a-zA-Z0-9_-]+\.(?:png|webp|jpe?g|pdf)$~iD', basename($path))) {
            return null;
        }

        return Storage::disk('public')->exists($path)
            ? request()->getSchemeAndHttpHost().'/storage/'.$path
            : null;
    }

    protected function info(User $user): array
    {
        $path = $user->profile_image;
        if ($path && preg_match('~^uploads/profile_images/[\w-]+\.(jpe?g|png|webp)$~iD', $path) && is_file(public_path($path))) {
            // Mirror older web photos on the public disk without changing the web record.
            $disk = Storage::disk('public');
            $target = 'profile_images/legacy_'.hash('sha256', $path).'.'.pathinfo($path, PATHINFO_EXTENSION);
            if (! $disk->exists($target)) {
                $disk->put($target, file_get_contents(public_path($path)));
            }
            $path = $target;
        }

        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'name' => trim($user->first_name.' '.$user->last_name),
            'role' => 'User',
            'company' => $user->company->company_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_image_url' => $this->fileUrl(preg_replace('~^storage/~', '', $path ?? ''), 'profile_images'),
        ] + $this->moduleFlags($user);
    }
}