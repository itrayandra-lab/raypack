<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Helpers\FileHelper;
use App\Helpers\ImageCompressionHelper;
use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StabilityFileController extends Controller
{
    /**
     * Kualitas kompresi khusus stabtest (tidak mengikuti env).
     */
    const COMPRESS_QUALITY = '20';

    /**
     * Upload (AJAX) file hasil kompres untuk sebuah detail stabtest.
     */
    public function upload(Request $request)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $request->validate([
            'stability_detail_id' => 'required|integer|exists:t_stability_details,id',
            'files'               => 'required|array|min:1',
            'files.*'             => 'file|max:10240|mimes:jpeg,jpg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx',
        ]);

        $detail = StabilityDetail::findOrFail((int) $request->input('stability_detail_id'));

        $order = (int) StabilityDetailFile::where('stability_detail_id', $detail->id)->max('order');

        $saved = [];
        foreach ($request->file('files') as $file) {
            try {
                $path = FileHelper::saveFile(
                    $file,
                    "stability/{$detail->stability_id}/{$detail->id}",
                    'stabtest'
                );
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan file "' . $file->getClientOriginalName() . '": ' . $e->getMessage(),
                ], 422);
            }

            $order++;
            $record = StabilityDetailFile::create([
                'stability_header_id' => $detail->stability_id,
                'stability_detail_id' => $detail->id,
                'file_path'           => $path,
                'file_name'           => $file->getClientOriginalName(),
                'mime_type'           => $file->getMimeType(),
                'size'                => $file->getSize(),
                'order'               => $order,
                'uploaded_by'         => auth()->id(),
            ]);

            $saved[] = [
                'id'         => $record->id,
                'file_name'  => $record->file_name,
                'url'        => $record->url,
                'size'       => $record->size,
                'size_human' => $this->humanSize($record->size),
                'uploaded_name' => auth()->user()->name,
                'uploaded_at'   => $record->created_at ? $record->created_at->format('d/m/Y H:i') : null,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($saved) . ' file berhasil diunggah.',
            'files'   => $saved,
        ]);
    }

    /**
     * Hapus file hasil stabtest.
     */
    public function destroy($stabilityFile)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $file = StabilityDetailFile::findOrFail($stabilityFile);

        $detailId = $file->stability_detail_id;
        $headerId = $file->stability_header_id;

        $file->delete();

        return response()->json([
            'success'             => true,
            'message'             => 'File berhasil dihapus.',
            'stability_detail_id' => $detailId,
            'stability_header_id' => $headerId,
        ]);
    }

    /**
     * Generate (atau ambil ulang) link share publik untuk sebuah detail stabtest.
     */
    public function share(Request $request)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $request->validate([
            'stability_detail_id' => 'required|integer|exists:t_stability_details,id',
        ]);

        $detail = StabilityDetail::findOrFail((int) $request->input('stability_detail_id'));
        $token = $this->ensureShareToken($detail);
        $url = route('public.stability.share', $token);

        return response()->json([
            'success' => true,
            'token'   => $token,
            'url'     => $url,
            'qr'      => qr_generate_data_uri($url, [
                'size'       => 400,
                'ecc'        => 'M',
                'logo_ratio' => 0.2,
            ]),
        ]);
    }

    /**
     * Cabut link share publik sebuah detail stabtest.
     */
    public function revokeShare(Request $request)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $request->validate([
            'stability_detail_id' => 'required|integer|exists:t_stability_details,id',
        ]);

        StabilityDetailFile::where('stability_detail_id', (int) $request->input('stability_detail_id'))
            ->whereNotNull('share_token')
            ->update(['share_token' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Link share berhasil dicabut.',
        ]);
    }

    /**
     * Pastikan detail punya token share (baris penampung dengan file_path = null).
     */
    private function ensureShareToken(StabilityDetail $detail): string
    {
        $existing = StabilityDetailFile::where('stability_detail_id', $detail->id)
            ->whereNotNull('share_token')
            ->first();

        if ($existing) {
            return $existing->share_token;
        }

        do {
            $token = (string) Str::uuid();
        } while (StabilityDetailFile::where('share_token', $token)->exists());

        StabilityDetailFile::create([
            'stability_header_id' => $detail->stability_id,
            'stability_detail_id' => $detail->id,
            'share_token'         => $token,
            'file_path'           => null,
            'order'               => 0,
        ]);

        return $token;
    }

    /**
     * Proxy kompresi gambar ke layanan eksternal (API key tetap di server).
     */
    public function compressImage(Request $request)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $request->validate([
            'file' => 'required|file|mimes:jpeg,jpg,png,webp,gif|max:10240',
        ]);

        $result = ImageCompressionHelper::compress($request->file('file'), self::COMPRESS_QUALITY);

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], $result['status']);
        }

        return response($result['body'])
            ->header('Content-Type', $result['content_type'])
            ->header('Cache-Control', 'no-store');
    }

    private function humanSize($bytes): string
    {
        $bytes = (int) $bytes;
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), $i > 0 ? 1 : 0) . ' ' . $units[$i];
    }
}
