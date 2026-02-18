<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
  public function login(Request $request)
  {
    $data = $request->validate([
      'email' => 'required|email',
      'password' => 'required|string',
    ]);

    if (!Auth::attempt($data)) {
      return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $user = $request->user();
    $token = $user->createToken('web')->plainTextToken;

    return response()->json([
      'ok' => true,
      'token' => $token,
      'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
    ]);
  }

  public function logout(Request $request)
  {
    $request->user()->currentAccessToken()?->delete();
    return response()->json(['ok' => true]);
  }
}
