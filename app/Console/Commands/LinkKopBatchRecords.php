<?php

namespace App\Console\Commands;

use App\Models\KopBatchRecord;
use App\Models\ProductionItem;
use App\Models\ProductionKopBatchRecord;
use Illuminate\Console\Command;

class LinkKopBatchRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:link-kop-batch-records';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Link existing ProductionItems to active KopBatchRecords (backfill)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting backfill: Linking ProductionItems to KopBatchRecords...');

        // Get all 6 active KopBatchRecords keyed by type
        $activeRecords = KopBatchRecord::where('is_active', true)
            ->whereIn('type', [
                'batch_weighing_record',
                'raw_material',
                'packaging',
                'facility_readiness_checklist',
                'packaging_line_inspection',
                'batch_review_record',
            ])
            ->get()
            ->keyBy('type');

        if ($activeRecords->isEmpty()) {
            $this->error('No active KopBatchRecords found. Please seed the database first.');
            return Command::FAILURE;
        }

        $this->info('Active KopBatchRecords found:');
        foreach ($activeRecords as $type => $record) {
            $this->line("  - {$type}: {$record->number} (ID: {$record->id})");
        }

        // Find all ProductionItems without a KopBatchRecord link
        $itemsWithoutLink = ProductionItem::whereDoesntHave('kopBatchRecords')->get();
        $total = $itemsWithoutLink->count();

        if ($total === 0) {
            $this->info('All ProductionItems already have KopBatchRecord links.');
            return Command::SUCCESS;
        }

        $this->info("Found {$total} ProductionItems without links. Creating...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $created = 0;
        foreach ($itemsWithoutLink as $item) {
            ProductionKopBatchRecord::create([
                'production_item_id' => $item->id,
                'weighing_id'        => $activeRecords['batch_weighing_record']?->id,
                'raw_material_id'    => $activeRecords['raw_material']?->id,
                'packaging_id'       => $activeRecords['packaging']?->id,
                'readiness_id'       => $activeRecords['facility_readiness_checklist']?->id,
                'line_inspection_id' => $activeRecords['packaging_line_inspection']?->id,
                'review_id'          => $activeRecords['batch_review_record']?->id,
            ]);
            $created++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done! Created {$created} links for ProductionItems.");

        return Command::SUCCESS;
    }
}
