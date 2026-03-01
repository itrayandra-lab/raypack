<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendLogToSystemJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $logData;
    protected $baseUrl;
    protected $domain;

    /**
     * Create a new job instance.
    */
    public function __construct($logData, $baseUrl, $domain)
    {
        $this->logData = $logData;
        $this->baseUrl = $baseUrl;
        $this->domain = $domain;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Http::timeout(10)
                ->withHeaders([
                    'X-Domain' => $this->domain,
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl . '/api/logs', $this->logData);
        } catch (\Exception $e) {
            // Fallback to local log if remote logging fails
            Log::channel('stack')->log(
                $this->logData['level'] ?? 'info',
                $this->logData['message'] ?? 'Log message',
                $this->logData['context'] ?? []
            );
        }
    }
}
