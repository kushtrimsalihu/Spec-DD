<?php

namespace App\Http\Controllers;

use App\HealthChecks\ProbeRunner;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __construct(private readonly ProbeRunner $runner)
    {
    }

    public function __invoke(): Response
    {
        $lines = [];

        $lines[] = '# HELP app_up 1 if the application process is running.';
        $lines[] = '# TYPE app_up gauge';
        $lines[] = 'app_up 1';

        $lines[] = '# HELP app_probe_up 1 if the probe passed, 0 otherwise.';
        $lines[] = '# TYPE app_probe_up gauge';

        $results = $this->runner->run();

        foreach ($results as $result) {
            $lines[] = sprintf(
                'app_probe_up{probe="%s"} %d',
                $result->name,
                $result->up ? 1 : 0,
            );
        }

        $lines[] = '# HELP app_probe_duration_seconds Duration of the last probe execution.';
        $lines[] = '# TYPE app_probe_duration_seconds gauge';

        foreach ($results as $result) {
            $lines[] = sprintf(
                'app_probe_duration_seconds{probe="%s"} %s',
                $result->name,
                number_format($result->durationSeconds, 6, '.', ''),
            );
        }

        return response(
            implode("\n", $lines)."\n",
            200,
            ['Content-Type' => 'text/plain; version=0.0.4'],
        );
    }
}
