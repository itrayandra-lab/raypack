<?php

namespace Tests\Feature;

use App\Models\Formula;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FormulaNumberingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('t_formula', function (Blueprint $table) {
            $table->id();
            $table->string('formula_no')->unique();
            $table->string('trial_no');
            $table->string('sequence_no');
            $table->unsignedBigInteger('sample_request_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_crp_and_lca_monthly_sequences_do_not_consume_each_other(): void
    {
        $today = now();
        $dateSegment = $today->format('dmy');

        Formula::insert([
            [
                'formula_no' => "LCA/0007/001/{$dateSegment}",
                'trial_no' => '001',
                'sequence_no' => '7',
                'sample_request_id' => 1,
                'created_at' => $today,
                'updated_at' => $today,
            ],
            [
                'formula_no' => "CRP/0003/001/{$dateSegment}",
                'trial_no' => '001',
                'sequence_no' => '3',
                'sample_request_id' => 2,
                'created_at' => $today,
                'updated_at' => $today,
            ],
        ]);

        $crp = Formula::generateFormulaNumber('CRP', '001');
        $lca = Formula::generateFormulaNumber('LCA', '001');

        $this->assertSame("CRP/0004/001/{$dateSegment}", $crp['formula_no']);
        $this->assertSame("LCA/0008/001/{$dateSegment}", $lca['formula_no']);
    }

    public function test_crp_trial_sequence_advances_only_within_its_own_formula_group(): void
    {
        $today = now();
        $dateSegment = $today->format('dmy');

        Formula::insert([
            [
                'formula_no' => "CRP/0004/001/{$dateSegment}",
                'trial_no' => '001',
                'sequence_no' => '4',
                'sample_request_id' => 15,
                'created_at' => $today,
                'updated_at' => $today,
            ],
            [
                'formula_no' => "CRP/0004/003/{$dateSegment}",
                'trial_no' => '003',
                'sequence_no' => '4',
                'sample_request_id' => 15,
                'created_at' => $today,
                'updated_at' => $today,
            ],
            [
                'formula_no' => "LCA/0004/099/{$dateSegment}",
                'trial_no' => '099',
                'sequence_no' => '4',
                'sample_request_id' => 15,
                'created_at' => $today,
                'updated_at' => $today,
            ],
        ]);

        $formula = new Formula([
            'formula_no' => "CRP/0004/001/{$dateSegment}",
            'trial_no' => '001',
            'sequence_no' => '4',
            'sample_request_id' => 15,
        ]);

        $nextTrial = $formula->generateNextTrial();

        $this->assertSame("CRP/0004/004/{$dateSegment}", $nextTrial['formula_no']);
        $this->assertSame('4', $nextTrial['trial_no']);
    }
}
