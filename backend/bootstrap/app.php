<?php
use App\Http\MobileOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $m) {
        $m->trustProxies(at: '*');
        $m->alias(['mobile' => MobileOnly::class]);
        $m->redirectGuestsTo(fn (Request $request) => $request->is('petugas', 'petugas/*')
            ? route('petugas.login') : '/panel/login');
        if ($proxies = env('TRUSTED_PROXIES')) $m->trustProxies(at: explode(',', $proxies));
    })
    ->withExceptions(function (Exceptions $e) {
        $e->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $e->render(function (Throwable $error, Request $r) {
            if (!$r->is('api/*')) return null;
            $status = match (true) {
                $error instanceof ValidationException => 422,
                $error instanceof Illuminate\Auth\AuthenticationException => 401,
                $error instanceof HttpExceptionInterface => $error->getStatusCode(),
                default => 500,
            };
            $message = $status === 500 ? 'Layanan belum dapat memproses permintaan.' : ($error->getMessage() ?: 'Permintaan ditolak.');
            return response()->json(['code' => $message === 'FORM_VERSION_STALE' ? $message : 'HTTP_'.$status, 'message' => $message,
                'errors' => $error instanceof ValidationException ? $error->errors() : (object)[], 'request_id' => (string) Illuminate\Support\Str::uuid()], $status);
        });
    })->create();
