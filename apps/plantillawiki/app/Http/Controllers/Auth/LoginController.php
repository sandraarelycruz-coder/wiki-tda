<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Response\ApiResponse;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class LoginController extends Controller
{
    /**
     * Login
     *
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            if (! $token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'message' => 'Credenciales incorrectas',
                ], 401);
            }

            /** @var \Illuminate\Database\Eloquent\Model $user */
            $user = auth('api')->user();
            $user->last_login_at = now();
            $user->saveQuietly();
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');
            $data['token'] = $token;
            $data['user'] = $user;

            return ApiResponse::success('Inicio de sesión exitoso', 200, $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Error al iniciar sesión', 500);
        }
    }

    /**
     * Logout
     *
     */
    public function logout(){
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
           return ApiResponse::success("Sesión cerrada");
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al desconectarse',
            ], 500);
        }
    }

    /**
     * Refresh
     *
     */
    public function refresh()
    {
        try {
            $token = JWTAuth::refresh();
            /** @var \Illuminate\Database\Eloquent\Model $user */
            $user = auth('api')->user();
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            return response()->json([
                'token' => $token,
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al refrescar el token',
            ], 500);
        }
    }

    public function me()
    {
        try {
            /** @var \Illuminate\Database\Eloquent\Model $user */
            $user = auth('api')->user();
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            return response()->json($user);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al obtener el usuario',
            ], 500);
        }
    }
}
