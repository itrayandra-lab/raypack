<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Dikirim saat review formulasi CRP berubah, supaya daftar dan jumlah review di layar RnD ikut ter-update. */
class FormulaReviewUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $pendingCount)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('crp-reviews')];
    }

    public function broadcastAs(): string
    {
        return 'crp-review.updated';
    }

    public function broadcastWith(): array
    {
        return ['pending_count' => $this->pendingCount];
    }
}
