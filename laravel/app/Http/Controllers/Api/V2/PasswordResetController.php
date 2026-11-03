<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Feature F5 -- password reset by email link (docs/proposed-lessons.md §3).
 *
 * New in the Laravel port; the legacy app had no account-recovery flow at all.
 * It is built to host two deliberate lessons, so almost everything that looks
 * like a bug here is one on purpose. See docs/vulnerabilities.md VULN-93 and
 * VULN-28, and the lab handout docs/host-header-lab.md.
 *
 * The flow is the standard two step:
 *   1. POST /api/v2/password/forgot  {uname}        -> emails a reset link
 *   2. POST /api/v2/password/reset   {token, pwd}   -> sets the new password
 *
 * The mailer is the `log` driver (config/mail.php default), so the message --
 * including the reset link -- is written to storage/logs/laravel.log instead
 * of being sent anywhere. In the lab that log file IS the victim's inbox.
 */
class PasswordResetController extends Controller
{
    /**
     * POST /api/v2/password/forgot
     *
     * Accepts both form-encoded and JSON bodies, like the rest of the surface.
     *
     * ------------------------------------------------------------------------
     * [VULN-93: Host-header injection -> password-reset poisoning] Intentional.
     * CWE-644 · OWASP A05 / A07 · WSTG-CONF.
     *
     * The reset link that gets mailed to the user is assembled from the
     * REQUEST's own Host header, not from the configured APP_URL. An attacker
     * who requests a reset for a victim's account while sending:
     *
     *     Host: evil.attacker.com
     *       -- or --
     *     X-Forwarded-Host: evil.attacker.com
     *
     * causes the victim to receive a genuine reset email from the real bank
     * whose link points at the attacker's server. When the victim clicks it,
     * the single-use (here: reusable, VULN-28) token is delivered straight to
     * the attacker, who replays it against the real /password/reset endpoint.
     * Unauthenticated account takeover with one email the victim trusts.
     *
     * Two header sources are honoured on purpose. getHttpHost() reflects the
     * Host header, and many real deployments additionally trust
     * X-Forwarded-Host from "the proxy" without verifying there is a proxy --
     * so both payloads are given to the student.
     *
     * The fix is to build the URL from a trusted, configured origin:
     *
     *     $url = rtrim(config('app.url'), '/').'/reset?token='.$token;
     *
     * and, at the framework edge, to set a TrustHosts allow-list so
     * getHttpHost() can no longer return an arbitrary attacker value.
     * ------------------------------------------------------------------------
     */
    public function forgot(Request $request)
    {
        $username = (string) $request->input('uname', '');

        $user = User::where('username', $username)->first();

        // The response is deliberately generic and identical whether or not the
        // account exists. That is correct behaviour (it avoids user
        // enumeration) and it also keeps this lesson pure: the token is NOT
        // returned in the body, so the only way to obtain the poisoned link is
        // the mailed email itself -- which is the whole point of the attack.
        if ($user !== null) {
            // [VULN-28: Predictable reset token] Intentional. uniqid() is
            // derived from the server clock in microseconds, so it is guessable
            // within a narrow window; the token also never expires and is never
            // marked used (see the migration). The fix is Laravel's Password
            // broker, which issues a random, hashed, single-use, expiring token.
            $token = uniqid();

            // VULN-93: attacker-controlled host. X-Forwarded-Host wins when
            // present, mirroring a proxy-trusting deployment; otherwise the
            // Host header via getHttpHost(). Neither is validated.
            $host = $request->header('X-Forwarded-Host') ?: $request->getHttpHost();
            $resetUrl = $request->getScheme().'://'.$host.'/reset?token='.$token;

            DB::table('password_resets')->insert([
                'username' => $username,
                'token' => $token,
                'reset_url' => $resetUrl,
                'created_at' => now(),
            ]);

            // Mailed to the account owner. With MAIL_MAILER=log this lands in
            // storage/logs/laravel.log. The poisoned link travels in the body.
            $body = "Hello {$username},\n\n"
                ."A password reset was requested for your PHPVulnBank account.\n"
                ."Click the link below to choose a new password:\n\n"
                ."    {$resetUrl}\n\n"
                ."If you did not request this, you can ignore this email.\n";

            Mail::raw($body, function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Reset your PHPVulnBank password');
            });
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'If that account exists, a reset link has been emailed to it.',
        ]);
    }

    /**
     * POST /api/v2/password/reset   {token, pwd}
     *
     * Consumes a token and sets a new password. The token lookup is bound (this
     * endpoint is not the SQL-injection lesson), but note what is still wrong,
     * all of it VULN-28: the token is never checked for age, is not deleted
     * after use, and so can be replayed indefinitely.
     *
     * Password is stored as unsalted MD5 to stay consistent with VULN-15 and
     * every other write path -- Hash::make() here would desync the login query.
     */
    public function reset(Request $request)
    {
        $token = (string) $request->input('token', '');
        $password = (string) $request->input('pwd', '');

        $row = DB::table('password_resets')->where('token', $token)->first();

        if ($row === null) {
            return response()->json(['status' => 'error', 'message' => 'invalid token'], 400);
        }

        // Bound update -- the reset itself is not an injection sink.
        DB::update(
            'update banktable set password = MD5(?) where username = ?',
            [$password, $row->username]
        );

        return response()->json([
            'status' => 'ok',
            'message' => "password reset for {$row->username}",
        ]);
    }
}
