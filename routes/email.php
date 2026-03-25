<?php

use Illuminate\Support\Facades\Route;


// Test Email Route
Route::get('/test-email', function() {
    try {
        $emailData = [
            'from' => config('mail.from.address', 'noreply@lunaray.id'),
            'fromName' => config('mail.from.name', 'Luna Ray ERP System'),
            'subject' => 'Test Email - ERP System',
            'body' => '
                <h2>Halo!</h2>
                <p>Ini adalah email testing dari sistem ERP Luna Ray.</p>
                <p><strong>Informasi Testing:</strong></p>
                <ul>
                    <li>Tanggal: ' . now()->format('d/m/Y H:i:s') . '</li>
                    <li>Server: ' . config('app.name') . '</li>
                    <li>Environment: ' . config('app.env') . '</li>
                </ul>
                <p>Jika Anda menerima email ini, berarti konfigurasi email sudah berfungsi dengan baik.</p>
                <p>Terima kasih!</p>
            '
        ];
        
        \Illuminate\Support\Facades\Mail::to('poetraarromadhon56@gmail.com')
            ->send(new \App\Mail\GeneralEmail($emailData));
        
        return response()->json([
            'success' => true,
            'message' => 'Email berhasil dikirim ke poetraarromadhon56@gmail.com',
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal mengirim email',
            'error' => $e->getMessage()
        ], 500);
    }
});