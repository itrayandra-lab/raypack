<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Helpers\LogSystemHelper;

class TestLogSystem extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'log:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test connection to Log System Global';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Log System Global Connection...');
        $this->newLine();

        // Test 1: Health Check
        $this->info('Test 1: Health Check');
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-API-Key' => 'erp-a12aff89cb32fec5',
                ])
                ->get('http://localhost:8080/api/health');

            if ($response->successful()) {
                $this->info('✓ Health check successful');
                $this->line('Response: ' . $response->body());
            } else {
                $this->error('✗ Health check failed');
                $this->line('Status: ' . $response->status());
                $this->line('Response: ' . $response->body());
            }
        } catch (\Exception $e) {
            $this->error('✗ Connection failed: ' . $e->getMessage());
        }

        $this->newLine();

        // Test 2: Send Single Log
        $this->info('Test 2: Send Single Log');
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-API-Key' => 'erp-a12aff89cb32fec5',
                    'Content-Type' => 'application/json',
                ])
                ->post('http://localhost:8080/api/logs', [
                    'level' => 'info',
                    'category' => 'test',
                    'message' => 'Test log from ERP Raycorp',
                    'context' => [
                        'test' => true,
                        'timestamp' => now()->toDateTimeString()
                    ]
                ]);

            if ($response->successful()) {
                $this->info('✓ Log sent successfully');
                $this->line('Response: ' . $response->body());
            } else {
                $this->error('✗ Failed to send log');
                $this->line('Status: ' . $response->status());
                $this->line('Response: ' . $response->body());
            }
        } catch (\Exception $e) {
            $this->error('✗ Failed to send log: ' . $e->getMessage());
        }

        $this->newLine();

        // Test 3: Using LogSystemHelper
        $this->info('Test 3: Using LogSystemHelper');
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        
        $result = LogSystemHelper::info('test', 'Test via LogSystemHelper', [
            'command' => 'log:test',
            'timestamp' => now()->toDateTimeString()
        ]);

        if ($result) {
            $this->info('✓ LogSystemHelper sent successfully');
        } else {
            $this->error('✗ LogSystemHelper failed');
        }

        $this->newLine();

        // Test 4: Check local logs
        $this->info('Test 4: Check Local Logs');
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            $this->info('✓ Local log file exists');
            $this->line('Path: ' . $logFile);
            
            // Show last 10 lines
            $lines = file($logFile);
            $lastLines = array_slice($lines, -10);
            
            $this->newLine();
            $this->line('Last 10 lines:');
            foreach ($lastLines as $line) {
                $this->line($line);
            }
        } else {
            $this->warn('⚠ Local log file not found');
        }

        $this->newLine();
        $this->info('Testing completed!');
        
        return Command::SUCCESS;
    }
}
