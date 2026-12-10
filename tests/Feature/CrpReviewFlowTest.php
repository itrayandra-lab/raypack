<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Formula;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrpReviewFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_crp_trial_and_review_follow_the_agreed_flow(): void
    {
        $user = User::role(['Super Admin', 'IT Raycorp'])->firstOrFail();
        $this->actingAs($user)->withoutMiddleware(ValidateCsrfToken::class);

        $lab = Formula::where('formula_no', 'like', 'LCA/%')
            ->whereNotNull('sample_request_id')
            ->where('is_customer_request_price', false)
            ->orderByDesc('id')
            ->firstOrFail();
        $lastCrpSeq = Formula::where('is_customer_request_price', true)->orderByDesc('id')->value('sequence_no');

        // 1. Trial Baru dari formula LCA dengan CRP aktif.
        $this->postJson(route('formulas.create-trial', $lab->id), ['is_customer_request_price' => 1])->assertOk();
        $crp = Formula::where('is_customer_request_price', true)->orderByDesc('id')->firstOrFail();
        $this->assertSame($lab->id, $crp->source_formula_id);
        $this->assertNull($crp->sample_request_id);
        $this->assertSame(
            'CRP/' . str_pad((string) (int) $lastCrpSeq, 4, '0', STR_PAD_LEFT) . '/' . Formula::formatTrialSegment($lab->trial_no) . '/' . now()->format('dmy'),
            $crp->formula_no
        );

        // 2. HPP mengajukan review ke RnD.
        $this->postJson(route('formulas-crp.review-request', $crp->id))->assertOk();
        $feedback = Feedback::where('formula_id', $crp->id)->where('decision', Feedback::DECISION_PENDING)->firstOrFail();

        // 3. RnD ACC review formulasi CRP.
        $this->postJson(route('formulas-crp.review', $feedback->id), ['decision' => 'accepted'])->assertOk();
        $this->assertSame(Feedback::DECISION_ACCEPTED, $feedback->fresh()->decision);
    }

    public function test_rnd_revision_then_hpp_resubmits_and_rnd_accepts(): void
    {
        $user = User::role(['Super Admin', 'IT Raycorp'])->firstOrFail();
        $this->actingAs($user)->withoutMiddleware(ValidateCsrfToken::class);
        $crp = $this->makeCrpFromLab();

        $this->postJson(route('formulas-crp.review-request', $crp->id))->assertOk();
        $first = Feedback::where('formula_id', $crp->id)->where('decision', Feedback::DECISION_PENDING)->firstOrFail();

        // RnD minta revisi: catatan wajib diisi.
        $this->postJson(route('formulas-crp.review', $first->id), ['decision' => 'revision'])->assertStatus(422);
        $this->postJson(route('formulas-crp.review', $first->id), ['decision' => 'revision', 'note' => 'Viskositas terlalu tinggi'])->assertOk();
        $first->refresh();
        $this->assertSame(Feedback::DECISION_REVISION, $first->decision);
        $this->assertSame('Viskositas terlalu tinggi', $first->note);

        // Review yang sudah diproses tidak bisa diproses lagi.
        $this->postJson(route('formulas-crp.review', $first->id), ['decision' => 'accepted'])->assertStatus(422);

        // HPP mengajukan ulang setelah revisi, lalu RnD ACC.
        $this->postJson(route('formulas-crp.review-request', $crp->id))->assertOk();
        $second = Feedback::where('formula_id', $crp->id)->where('decision', Feedback::DECISION_PENDING)->firstOrFail();
        $this->assertNotSame($first->id, $second->id);
        $this->postJson(route('formulas-crp.review', $second->id), ['decision' => 'accepted'])->assertOk();
        $this->assertSame(Feedback::DECISION_ACCEPTED, $second->fresh()->decision);
    }

    public function test_customer_quotation_feedback_is_also_saved_to_t_feedback(): void
    {
        // Item yang belum disetujui dan quotation yang belum di-ACC, supaya feedback diterima.
        $item = DB::table('t_quotation_items as qi')
            ->join('t_quotations as q', 'q.id', '=', 'qi.quotation_id')
            ->where('q.status', '!=', 'approved')
            ->where('qi.status', '!=', 'disetujui')
            ->select('qi.*')
            ->firstOrFail();
        $quotation = (object) ['id' => $item->quotation_id];
        $token = 'test-token-' . uniqid();
        DB::table('t_quotations')->where('id', $quotation->id)->update(['share_token' => $token]);

        $this->post(route('public.quotation.feedback', ['token' => $token, 'item' => $item->id]), [
            'decision' => 'revisi',
            'feedback_name' => 'Budi',
            'feedback_note' => 'Harga terlalu tinggi',
        ])->assertRedirect();

        $this->assertDatabaseHas('t_feedback', [
            'type' => Feedback::TYPE_QUOTATION_ITEM,
            'quotation_id' => $quotation->id,
            'quotation_item_id' => $item->id,
            'decision' => Feedback::DECISION_REVISION,
            'note' => 'Harga terlalu tinggi',
            'reviewer_name' => 'Budi',
        ]);
    }

    public function test_user_without_review_permission_is_forbidden(): void
    {
        $admin = User::role(['Super Admin', 'IT Raycorp'])->firstOrFail();
        $this->actingAs($admin)->withoutMiddleware(ValidateCsrfToken::class);
        $crp = $this->makeCrpFromLab();

        $user = User::factory()->create();
        $this->actingAs($user)->withoutMiddleware(ValidateCsrfToken::class);

        $this->postJson(route('formulas-crp.review-request', $crp->id))->assertForbidden();
        $this->assertFalse(Feedback::where('formula_id', $crp->id)->exists());
    }

    /** Membuat formula CRP dari formula LCA lewat Trial Baru (memakai user Super Admin yang sudah login). */
    private function makeCrpFromLab(): Formula
    {
        $lab = Formula::where('formula_no', 'like', 'LCA/%')
            ->whereNotNull('sample_request_id')
            ->where('is_customer_request_price', false)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->postJson(route('formulas.create-trial', $lab->id), ['is_customer_request_price' => 1])->assertOk();

        return Formula::where('is_customer_request_price', true)->orderByDesc('id')->firstOrFail();
    }
}
