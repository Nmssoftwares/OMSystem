<?php

namespace App\Http\Controllers\User;

use App\Models\BaUserAccount;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BankAccountController extends PortalController
{
    public function __invoke()
    {
        $accounts = $this->owned(BaUserAccount::class)->latest('id')->get();
        foreach ($accounts as $account) {
            $account->proof_available = $this->proofPath($account) !== null;
        }

        return $this->page('bank', compact('accounts'));
    }

    private function proofPath(BaUserAccount $account): ?string
    {
        $path = $account->bank_proof;
        $folder = $account->company_id.'/um/bank/';
        if (!$path || !preg_match('~\A'.preg_quote($folder, '~').'[a-zA-Z0-9_-]+\.(?:jpe?g|png|pdf)\z~i', $path)) {
            return null;
        }

        return Storage::disk('public')->fileExists($path) ? $path : null;
    }

    public function proof(int $account): StreamedResponse
    {
        $record = $this->owned(BaUserAccount::class)->findOrFail($account);
        $path = $this->proofPath($record);
        abort_if($path === null, 404);

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
        abort_unless(isset($extensions[$mime]), 404);

        return $disk->response($path, 'bank-proof.'.$extensions[$mime], [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ], 'inline');
    }
}
