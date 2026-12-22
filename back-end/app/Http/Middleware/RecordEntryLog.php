<?php

namespace App\Http\Middleware;

use App\Models\Application;
use App\Services\EntryLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records successful changes so the Chairman and the System Administrator can
 * review who made each entry. Passwords, tokens and uploaded file contents are
 * never stored.
 */
class RecordEntryLog
{
    private const SKIP_ROUTES = ['login.attempt', 'logout', 'password.update', 'locale.switch'];

    private const HIDDEN = [
        '_token', '_method', 'password', 'password_confirmation', 'current_password',
        'remember', 'two_factor_secret',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        $user = $request->user();
        if (! $user) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if (in_array($routeName, self::SKIP_ROUTES, true)) {
            return $response;
        }

        $status = $response->getStatusCode();
        if ($status >= 400) {
            return $response;
        }

        // Failed validation returns to the form with errors and changes nothing.
        if ($request->hasSession() && $request->session()->has('errors')) {
            $errors = $request->session()->get('errors');
            if ($errors && method_exists($errors, 'any') && $errors->any()) {
                return $response;
            }
        }

        if (str_starts_with($routeName, 'corrections.') || str_starts_with($routeName, 'amendments.')) {
            // These actions write their own detailed log with old and new values.
            if ($routeName !== 'corrections.edit') {
                return $response;
            }
        }

        $input = $this->safeInput($request->except(self::HIDDEN));
        $applicationId = $this->applicationId($request);

        $label = $routeName !== ''
            ? ucwords(str_replace(['.', '_', '-'], ' ', $routeName))
            : $request->method() . ' ' . $request->path();

        EntryLogger::write(
            event: strtolower($request->method()) === 'delete' ? 'deleted' : 'entry',
            description: $label . ($applicationId ? ' on application #' . $applicationId : ''),
            user: $user,
            applicationId: $applicationId,
            table: $routeName ?: null,
            new: $input === [] ? null : $input,
        );

        return $response;
    }

    private function safeInput(array $input): array
    {
        $clean = [];
        foreach ($input as $key => $value) {
            if ($value instanceof \Illuminate\Http\UploadedFile) {
                $clean[$key] = $value->getClientOriginalName();
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->safeInput($value);
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $text = $value === null ? null : (string) $value;
                $clean[$key] = $text !== null && mb_strlen($text) > 500 ? mb_substr($text, 0, 500) . '…' : $text;
            }
        }

        return $clean;
    }

    private function applicationId(Request $request): ?int
    {
        $route = $request->route();
        if (! $route) {
            return null;
        }

        $application = $route->parameter('application');
        if ($application instanceof Application) {
            return (int) $application->id;
        }
        if (is_numeric($application)) {
            return (int) $application;
        }

        foreach (['document', 'payment', 'litigation', 'offer', 'input', 'comparable', 'round', 'objection', 'amendment'] as $name) {
            $model = $route->parameter($name);
            if (! is_object($model)) {
                continue;
            }
            if (isset($model->application_id)) {
                return (int) $model->application_id;
            }
            if (method_exists($model, 'round') && $model->round && isset($model->round->application_id)) {
                return (int) $model->round->application_id;
            }
            if (method_exists($model, 'application') && $model->application) {
                return (int) $model->application->id;
            }
        }

        return null;
    }
}
