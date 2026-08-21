<?php

namespace App\Modules\Identity\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\UseCases\AuthenticateIdentityUseCase;
use App\Modules\Identity\Application\UseCases\RegisterIdentityUseCase;
use App\Modules\Identity\Presentation\Requests\LoginRequest;
use App\Modules\Identity\Presentation\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IdentityController extends Controller
{
    private RegisterIdentityUseCase $registerUseCase;
    private AuthenticateIdentityUseCase $authenticateUseCase;

    public function __construct(
        RegisterIdentityUseCase $registerUseCase,
        AuthenticateIdentityUseCase $authenticateUseCase
    ) {
        $this->registerUseCase = $registerUseCase;
        $this->authenticateUseCase = $authenticateUseCase;
    }

    public function register(RegisterRequest $request)
    {
        try {
            $this->registerUseCase->execute($request->validated('email'), $request->validated('password'));
            
            if ($request->wantsJson() && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Identidad registrada exitosamente.'], 201);
            }
            return redirect()->route('login')->with('success', 'Cuenta creada. Por favor inicia sesión.');
        } catch (\Exception $e) {
            if ($request->wantsJson() && !$request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage()], 400);
            }
            return back()->withErrors(['email' => $e->getMessage()]);
        }
    }

    public function login(LoginRequest $request)
    {
        $success = $this->authenticateUseCase->execute($request->validated('email'), $request->validated('password'));

        if (!$success) {
            if ($request->wantsJson() && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Credenciales inválidas.'], 401);
            }
            return back()->withErrors(['email' => 'Las credenciales proporcionadas no son correctas.']);
        }

        $request->session()->regenerate();
        
        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json(['message' => 'Autenticación exitosa.']);
        }
        // Cada rol debe iniciar en un Ã¡rea que realmente pueda abrir. No usamos
        // "intended" porque una URL guardada (por ejemplo /dashboard) puede
        // pertenecer a una secciÃ³n que el usuario no tiene autorizada.
        $identity = $request->user();
        $destination = $identity?->hasPermission('dashboard.view')
            ? '/dashboard'
            : ($identity?->hasPermission('pos.access') ? '/pos' : '/staff/my-profile');

        return redirect()->to($destination);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json(['message' => 'Sesión cerrada.']);
        }
        return redirect('/login');
    }
}
