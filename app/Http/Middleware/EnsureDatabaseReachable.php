<?php

namespace App\Http\Middleware;

use App\Installer\Support\InstallerState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDatabaseReachable
{
    public function __construct(
        protected InstallerState $installerState,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        if ($this->isMysqlReachable()) {
            return $next($request);
        }

        return response($this->unavailableMessage(), 503)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    protected function shouldSkip(Request $request): bool
    {
        if ($request->is('up')) {
            return true;
        }

        if (config('database.default') !== 'mysql') {
            return true;
        }

        if (! $this->installerState->isInstalled()) {
            return true;
        }

        return $this->installerState->isInstallerRequest($request);
    }

    protected function isMysqlReachable(): bool
    {
        $host = (string) config('database.connections.mysql.host', '127.0.0.1');
        $port = (int) config('database.connections.mysql.port', 3306);

        if ($host === 'localhost') {
            $host = '127.0.0.1';
        }

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($host, $port, $errno, $errstr, 2.0);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }

    protected function unavailableMessage(): string
    {
        $host = e((string) config('database.connections.mysql.host', '127.0.0.1'));
        $port = e((string) config('database.connections.mysql.port', '3306'));
        $database = e((string) config('database.connections.mysql.database', ''));

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database unavailable</title>
</head>
<body style="font-family: system-ui, sans-serif; line-height: 1.5; max-width: 36rem; margin: 3rem auto; padding: 0 1rem; color: #1e293b;">
    <h1 style="font-size: 1.5rem;">Database unavailable</h1>
    <p>MySQL is not reachable at <strong>{$host}:{$port}</strong> (database <code>{$database}</code>).</p>
    <p>Start MySQL or MariaDB on this machine, create the database if needed, then reload.</p>
    <p style="color: #64748b; font-size: 0.875rem;">Credentials are configured in your <code>.env</code> file.</p>
</body>
</html>
HTML;
    }
}