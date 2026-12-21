<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a form that is submitted twice (double click, refresh after POST, back + resubmit).
 *
 * The admin layout adds a random hidden "_form_token" to every POST form when the page loads.
 * A token is remembered only after the request succeeded, so a form that failed validation
 * can be corrected and sent again.
 */
class PreventDuplicateSubmission
{
    private const KEY = 'admin_used_form_tokens';
    private const KEEP = 100;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('_form_token');
        if ($request->isMethod('GET') || !is_string($token) || $token === '' || strlen($token) > 64) {
            return $next($request);
        }

        $used = (array) $request->session()->get(self::KEY, []);
        if (in_array($token, $used, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This form was already submitted.'], 409);
            }

            return redirect()->back()->with('info', 'This form was already submitted, so it was not processed again.');
        }

        $response = $next($request);

        // remember the token unless the request failed validation (redirect back with errors) or errored
        $failed = $response->getStatusCode() >= 400
            || ($response->isRedirection() && $request->session()->has('errors'));
        if (!$failed) {
            $used[] = $token;
            $request->session()->put(self::KEY, array_slice($used, -self::KEEP));
        }

        return $response;
    }
}
