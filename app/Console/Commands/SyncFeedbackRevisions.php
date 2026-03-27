<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SampleDeliveryItem;
use App\Models\Formula;
use App\Models\FeedbackRevision;
use Illuminate\Support\Facades\DB;

class SyncFeedbackRevisions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'feedback:sync-revisions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync historical feedback revisions to t_feedback_revisions table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting sync of historical feedback revisions...');
        
        // Ambil semua feedback items dengan status revision
        $feedbackItems = SampleDeliveryItem::where('status_item', 'revision')
            ->whereNotNull('formula_id')
            ->with('formula.sampleRequest')
            ->get();
        
        $this->info("Found {$feedbackItems->count()} feedback items with revision status");
        
        $synced = 0;
        $skipped = 0;
        
        foreach ($feedbackItems as $feedbackItem) {
            // Cek apakah sudah ada di tabel tracking
            $existingTracking = FeedbackRevision::where('feedback_item_id', $feedbackItem->id)
                ->where('original_formula_id', $feedbackItem->formula_id)
                ->exists();
            
            if ($existingTracking) {
                $this->line("Skipping feedback item #{$feedbackItem->id} - already tracked");
                $skipped++;
                continue;
            }
            
            $originalFormula = $feedbackItem->formula;
            
            if (!$originalFormula || !$originalFormula->sampleRequest) {
                $this->warn("Skipping feedback item #{$feedbackItem->id} - no formula or sample request");
                $skipped++;
                continue;
            }
            
            // Cari trial revisi yang dibuat setelah feedback ini
            // Trial revisi memiliki sample_request_id yang sama dan sequence_no yang sama
            $revisionFormulas = Formula::where('sample_request_id', $originalFormula->sample_request_id)
                ->where('sequence_no', $originalFormula->sequence_no)
                ->where('id', '!=', $originalFormula->id)
                ->where('created_at', '>=', $feedbackItem->feedback_date ?? $feedbackItem->created_at)
                ->orderBy('trial_no', 'asc')
                ->get();
            
            if ($revisionFormulas->isEmpty()) {
                $this->line("No revision formulas found for feedback item #{$feedbackItem->id}");
                continue;
            }
            
            // Ambil trial pertama yang dibuat setelah feedback
            $firstRevision = $revisionFormulas->first();
            
            // Buat record tracking
            FeedbackRevision::create([
                'feedback_item_id' => $feedbackItem->id,
                'original_formula_id' => $originalFormula->id,
                'revision_formula_id' => $firstRevision->id,
                'created_by' => $firstRevision->created_by,
            ]);
            
            $this->info("✓ Synced feedback item #{$feedbackItem->id} → Formula {$firstRevision->formula_no}");
            $synced++;
        }
        
        $this->newLine();
        $this->info("Sync completed!");
        $this->info("Synced: {$synced}");
        $this->info("Skipped: {$skipped}");
        
        return Command::SUCCESS;
    }
}
