<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tanda tangan stability test pindah ke tabel sendiri (seperti t_po_signoffs).
     * Data lama di t_stability_headers dipindahkan ke sini sebelum kolomnya dihapus.
     */
    public function up(): void
    {
        Schema::create('t_stability_signoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stability_header_id')->constrained('t_stability_headers')->onDelete('cascade');
            $table->string('role', 30);
            $table->string('title')->nullable()->comment('Jabatan penandatangan');
            $table->enum('sign_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('employee_id')->nullable()->constrained('m_employee')->onDelete('set null');
            $table->string('signed_name')->nullable()->comment('Snapshot nama penandatangan');
            $table->string('verification_code', 100)->nullable()->comment('Kode verifikasi digital signature');
            $table->datetime('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->smallInteger('order')->unsigned()->default(0);
            $table->timestamps();

            $table->unique(['stability_header_id', 'role']);
            $table->index('role');
            $table->index('verification_code');
        });

        // Port data lama dari header (kolom masih ada saat migrasi ini berjalan).
        $roles = [
            'prepared'     => ['id' => 'prepared_by',     'title' => 'prepared_by_title',     'order' => 1],
            'reviewed'     => ['id' => 'reviewed_by',     'title' => 'reviewed_by_title',     'order' => 2],
            'acknowledged' => ['id' => 'acknowledged_by', 'title' => 'acknowledged_by_title', 'order' => 3],
        ];

        $now = now()->toDateTimeString();
        foreach (DB::table('t_stability_headers')->select('*')->cursor() as $h) {
            foreach ($roles as $role => $cfg) {
                $employeeId = $h->{$cfg['id']} ?? null;
                $name = $employeeId
                    ? DB::table('m_employee')->where('id', $employeeId)->value('name')
                    : null;

                DB::table('t_stability_signoffs')->insert([
                    'stability_header_id' => $h->id,
                    'role'                => $role,
                    'title'               => $h->{$cfg['title']} ?? null,
                    'sign_status'         => $employeeId ? 'approved' : 'pending',
                    'employee_id'         => $employeeId,
                    'signed_name'         => $name,
                    'verification_code'   => (string) Str::uuid(),
                    'signed_at'           => $employeeId ? $now : null,
                    'order'               => $cfg['order'],
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('t_stability_signoffs');
    }
};
