<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Call the user
        if (session()->exists('api_token')) {
//            $response = Http::withToken($request->session()->get('api_token'))->get(config('api.url').'/'.config('api.version'));
//            $response=$response->object();
//            if(isset($response->id)) {
//                $user = new User(['id' => $response->id, 'firstName' => $response->firstName, 'lastName' => $response->lastName, 'email' => $response->email]);
//                Auth::setUser($user);
//                dd(Auth::user());
            Auth::login(session('user'));
            return $next($request);
        }
//        }
        return redirect('login');

    }
}
