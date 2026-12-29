<?php

namespace App\Http\Controllers\API\User;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends MobileController
{
    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string|max:1024']);
        $id = trim($data['login']);
        $query = User::where('role', User::ROLE_USER)->where('status', 1)->whereHas('company', fn ($q) => $q->where('status', 1));
        if (preg_match('/^(\d{3})-?(\d{3})-?(\d{4})$/D', $id, $m)) {
            $query->whereIn('phone', [$m[1].$m[2].$m[3], $m[1].'-'.$m[2].'-'.$m[3]]);
        } else {
            $query->whereRaw('LOWER(email) = ?', [strtolower($id)]);
        }
        $u = $query->first();
        if (! $u || ! Hash::check($data['password'], $u->password)) {
            return response()->json(['message' => 'Invalid credentials or inactive account.'], 401);
        }
        $info = $this->info($u);
        $token = $u->createToken('mobile', ['user-portal', 'company:'.$u->company_id], now()->addDays(30));

        return response()->json(['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'user' => $info])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return $this->info($request->user());
    }
}
