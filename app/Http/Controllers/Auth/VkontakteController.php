<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * VK ID authentication (OAuth 2.1 + PKCE, id.vk.ru).
 *
 * The legacy oauth.vk.com flow (socialiteproviders/vkontakte) returns
 * "Security Error" for apps registered in the new VK ID dashboard, so we
 * implement the Authorization Code + PKCE flow manually.
 */
class VkontakteController extends Controller
{
    private const AUTHORIZE_URL = 'https://id.vk.ru/authorize';

    private const TOKEN_URL = 'https://id.vk.ru/oauth2/auth';

    private const USER_INFO_URL = 'https://id.vk.ru/oauth2/user_info';

    /**
     * Redirect the user to the VK ID authorization page.
     */
    public function redirect(Request $request): SymfonyRedirect
    {
        $codeVerifier = Str::random(64);
        $state = Str::random(40);

        $request->session()->put('vkid_code_verifier', $codeVerifier);
        $request->session()->put('vkid_state', $state);

        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.vkontakte.client_id'),
            'redirect_uri' => config('services.vkontakte.redirect'),
            'scope' => 'email',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect()->away(self::AUTHORIZE_URL.'?'.$query);
    }

    /**
     * Handle the callback from VK ID.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->fail();
        }

        $code = (string) $request->query('code');
        $state = (string) $request->query('state');
        $deviceId = (string) $request->query('device_id');

        $expectedState = $request->session()->pull('vkid_state');
        $codeVerifier = $request->session()->pull('vkid_code_verifier');

        if (! $code || ! $codeVerifier || ! hash_equals((string) $expectedState, $state)) {
            return $this->fail();
        }

        try {
            $tokenResponse = Http::asForm()->post(self::TOKEN_URL, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $codeVerifier,
                'client_id' => config('services.vkontakte.client_id'),
                'device_id' => $deviceId,
                'redirect_uri' => config('services.vkontakte.redirect'),
                'state' => $state,
            ]);

            if ($tokenResponse->failed() || ! $tokenResponse->json('access_token')) {
                return $this->fail();
            }

            $accessToken = $tokenResponse->json('access_token');

            $infoResponse = Http::asForm()
                ->post(self::USER_INFO_URL.'?client_id='.config('services.vkontakte.client_id'), [
                    'access_token' => $accessToken,
                ]);

            $vk = $infoResponse->json('user');

            if (! is_array($vk) || empty($vk['user_id'])) {
                return $this->fail();
            }
        } catch (Throwable $e) {
            return $this->fail();
        }

        $user = $this->resolveUser($vk);

        Auth::login($user, remember: true);

        return to_route('dashboard');
    }

    /**
     * Find or create a local user from VK ID profile data.
     *
     * @param  array<string, mixed>  $vk
     */
    private function resolveUser(array $vk): User
    {
        $vkId = (string) $vk['user_id'];
        $email = $vk['email'] ?? null;
        $name = trim(($vk['first_name'] ?? '').' '.($vk['last_name'] ?? '')) ?: 'Пользователь VK';
        $avatar = $vk['avatar'] ?? null;

        $user = User::where('provider', 'vkontakte')
            ->where('provider_id', $vkId)
            ->first();

        if (! $user && $email) {
            $user = User::where('email', $email)->first();
        }

        if ($user) {
            $user->forceFill([
                'provider' => 'vkontakte',
                'provider_id' => $vkId,
                'avatar' => $user->avatar ?: $avatar,
            ])->save();

            return $user;
        }

        return User::create([
            'name' => $name,
            'email' => $email ?: 'vk_'.$vkId.'@vk.local',
            'password' => null,
            'role' => User::ROLE_PARTICIPANT,
            'provider' => 'vkontakte',
            'provider_id' => $vkId,
            'avatar' => $avatar,
        ]);
    }

    private function fail(): RedirectResponse
    {
        return redirect()->route('login')
            ->withErrors(['email' => 'Не удалось войти через VK. Попробуйте ещё раз.']);
    }
}
