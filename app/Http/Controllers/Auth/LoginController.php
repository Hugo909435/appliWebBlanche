<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ApiModel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Validation - AdminLTE utilise 'email'
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $email = $request->input('email');
        $password = $request->input('password');

        Log::info('Login attempt', ['email' => $email]);

        try {
            // Appel API pour l'authentification
            $response = ApiModel::postLogin('login', [
                'email' => $email,
                'password' => $password
            ]);

            Log::info('API Login Response', ['response' => $response]);

            // Vérifier si la réponse contient un token
            $token = null;

            if (isset($response->success->token)) {
                $token = $response->success->token;
            } elseif (isset($response->token)) {
                $token = $response->token;
            } elseif (isset($response->access_token)) {
                $token = $response->access_token;
            }

            if (!$token) {
                Log::warning('Login failed: No token in response', ['response' => $response]);

                $errorMessage = 'Identifiants incorrects.';
                if (isset($response->message)) {
                    $errorMessage = $response->message;
                } elseif (isset($response->error)) {
                    $errorMessage = $response->error;
                }

                throw ValidationException::withMessages([
                    'email' => $errorMessage
                ]);
            }

            // Stocker le token dans la session
            Session::put('api_token', $token);

            Log::info('Token stored', ['token_preview' => substr($token, 0, 20) . '...']);

            // Récupérer les informations de l'utilisateur
            // Vérifiez bien le nom de la route dans votre API
            // Ça peut être: 'user', 'me', 'getUserConnect', 'user/me', etc.
            try {
                $userResponse = ApiModel::getWithToken('getUserConnect');
                Log::info('getUserConnect Response', ['user' => $userResponse]);
            } catch (\Exception $e) {
                Log::error('getUserConnect failed', ['error' => $e->getMessage()]);

                // Essayez d'autres routes possibles
                try {
                    $userResponse = ApiModel::getWithToken('user');
                    Log::info('user Response', ['user' => $userResponse]);
                } catch (\Exception $e2) {
                    try {
                        $userResponse = ApiModel::getWithToken('me');
                        Log::info('me Response', ['user' => $userResponse]);
                    } catch (\Exception $e3) {
                        Log::error('All user routes failed');
                        Session::forget('api_token');
                        throw ValidationException::withMessages([
                            'email' => 'Impossible de récupérer les informations utilisateur. Route API incorrecte.'
                        ]);
                    }
                }
            }

            // Vérifier si l'utilisateur existe
            if (!isset($userResponse->id)) {
                Log::error('No user ID in response', ['response' => $userResponse]);
                Session::forget('api_token');
                throw ValidationException::withMessages([
                    'email' => 'Impossible de récupérer les informations utilisateur.'
                ]);
            }

            // Créer l'objet User et le stocker en session
            // L'API retourne 'name' au lieu de 'firstName' et 'lastName'
            $user = new User([
                'id' => $userResponse->id,
                'name' => $userResponse->name ?? '',
                'email' => $userResponse->email ?? '',
                'passwordIsEdit' => $userResponse->passwordIsEdit ?? $userResponse->password_is_edit ?? false,
            ]);

            Session::put('user', $user);

            Log::info('Login successful', ['user_id' => $user->id, 'name' => $user->name]);

            // Redirection vers la page home
            return redirect()->route('home');

        } catch (ValidationException $e) {
            Log::warning('Validation exception', ['errors' => $e->errors()]);
            throw $e;
        } catch (\Exception $e) {
            Log::error('Login Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Une erreur est survenue lors de la connexion: ' . $e->getMessage()
            ]);
        }
    }

    public function logout(Request $request)
    {
        try {
            $response = ApiModel::getWithToken('logout');
            Log::info('Logout response', ['response' => $response]);
        } catch (\Exception $e) {
            Log::error('Logout error', ['message' => $e->getMessage()]);
        }

        Auth::logout();
        Session::forget('api_token');
        Session::forget('user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
