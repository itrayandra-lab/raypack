<?php

namespace App\Http\Controllers\Public;

use App\Helpers\FileHelper;
use App\Helpers\ImageCompressionHelper;
use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use Illuminate\Http\Request;

class StabilityShareController extends Controller
{
    /**
     * Kualitas kompresi khusus stabtest (sama dengan sisi admin).
     */
    const COMPRESS_QUALITY = '20';
    /**
     * Halaman publik (tanpa login): lihat + upload file lewat token share.
     */
    public function show(string $token)
    {
        $detail = $this->findDetail($token);
        $header = $detail->stability;
        $files = $detail->files()->orderBy('order')->orderBy('id')->get();

        return view('pages.public.stability_share', compact('detail', 'header', 'files', 'token'));
    }

    /**
     * Upload file dari halaman publik (tanpa login, tanpa hak hapus).
     */
    public function upload(Request $request, string $token)
    {
        $detail = $this->findDetail($token);
        $header = $detail->stability;

        $request->validate([
            'uploader_name' => 'nullable|string|max:100',
            'files'         => 'required|array|min:1',
            'files.*'       => 'file|max:10240|mimes:jpeg,jpg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx',
        ]);

        $order = (int) StabilityDetailFile::where('stability_detail_id', $detail->id)->max('order');
        $uploaderName = $request->input('uploader_name');

        $saved = [];
        foreach ($request->file('files') as $file) {
            try {
                $path = FileHelper::saveFile(
                    $file,
                    "stability/{$header->id}/{$detail->id}",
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
                'stability_header_id' => $header->id,
                'stability_detail_id' => $detail->id,
                'file_path'           => $path,
                'file_name'           => $file->getClientOriginalName(),
                'mime_type'           => $file->getMimeType(),
                'size'                => $file->getSize(),
                'order'               => $order,
                'uploaded_by'         => null,
                'uploaded_name'       => $uploaderName,
                'uploaded_ip'         => $request->ip(),
            ]);

            $saved[] = [
                'id'         => $record->id,
                'file_name'  => $record->file_name,
                'url'        => $record->url,
                'size'       => $record->size,
                'size_human' => $this->humanSize($record->size),
                'uploaded_name' => $record->uploaded_name,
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
     * Proxy kompresi gambar untuk halaman publik (token tetap divalidasi).
     */
    public function compress(Request $request, string $token)
    {
        $this->findDetail($token);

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

    private function findDetail(string $token): StabilityDetail
    {
        $holder = StabilityDetailFile::where('share_token', $token)->firstOrFail();

        return StabilityDetail::with('stability.formula')->findOrFail($holder->stability_detail_id);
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
