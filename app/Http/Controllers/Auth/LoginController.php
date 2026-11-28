<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Show the login form
     */
    public function showLoginForm(Request $request)
    {
        if ($request->filled('redirect')) {
            $target = (string) $request->query('redirect');
            $isSafeRelative = str_starts_with($target, '/')
                && !str_starts_with($target, '//')
                && !str_contains($target, '\\')
                && !in_array(strtok($target, '?'), ['/login', '/logout', '/register'], true);

            if ($isSafeRelative) {
                redirect()->setIntendedUrl(url($target));
            }
        }

        return view('pages.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Map 'password' to 'password_hash' for authentication
        $authCredentials = [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($authCredentials, $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Check if account is active
            if (!$user->is_active) {
                Auth::logout();
                \Log::channel('security')->warning('Inactive account login attempt', [
                    'email' => $credentials['email'],
                    'ip' => $request->ip()
                ]);
                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Please contact support.',
                ]);
            }

            // Log successful login
            \Log::channel('security')->info('User logged in successfully', [
                'user_id' => $user->user_id,
                'email' => $user->email,
                'ip' => $request->ip()
            ]);

            // Update last login
            $user->updateLastLogin();

            // Pull any intended URL so stale/cross-role URLs can never override a role's dashboard
            $intended = $request->session()->pull('url.intended');
            $intendedPath = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '') : '';

            if ($user->isAdmin()) {
                return str_starts_with($intendedPath, '/admin')
                    ? redirect()->to($intended)
                    : redirect()->route('admin.dashboard');
            }

            if ($user->isOrganization()) {
                return str_starts_with($intendedPath, '/organization')
                    ? redirect()->to($intended)
                    : redirect()->route('organization.dashboard');
            }

            // Volunteers default to /volunteer/dashboard unless returning to a volunteer workspace page or event detail
            if (str_starts_with($intendedPath, '/volunteer') || preg_match('#^/events/\d+$#', $intendedPath)) {
                return redirect()->to($intended);
            }

            return redirect()->route('volunteer.dashboard');
        }

        // Log failed login attempt
        \Log::channel('security')->warning('Failed login attempt', [
            'email' => $credentials['email'],
            'ip' => $request->ip()
        ]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out successfully.');
    }
}