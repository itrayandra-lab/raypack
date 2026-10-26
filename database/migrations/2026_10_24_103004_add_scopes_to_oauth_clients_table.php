<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('oauth_clients', 'scopes')) {
            return;
        }

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->text('scopes')->nullable()->after('grant_types');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('oauth_clients', 'scopes')) {
            return;
        }

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->dropColumn('scopes');
        });
    }

    public function getConnection(): ?string
    {
        return $this->connection ?? config('passport.connection');
    }
};
