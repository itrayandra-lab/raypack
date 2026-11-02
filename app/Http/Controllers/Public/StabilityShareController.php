<?php

namespace App\Http\Controllers\Public;

use App\Helpers\FileHelper;
use App\Helpers\ImageCompressionHelper;
use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        $ctx = $this->resolveToken($token);
        $header = $ctx['header'];
        $files = StabilityDetailFile::with('uploadedBy')
            ->where('stability_header_id', $header->id)
            ->where('point_type_weeks', $ctx['point_type_weeks'])
            ->whereNotNull('file_path')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $detail = (object) ['point_type' => $ctx['point_type']];
        $hasFile = $files->isNotEmpty();

        return view('pages.public.stability_share', compact('detail', 'header', 'files', 'token', 'hasFile'));
    }

    /**
     * Upload file dari halaman publik (tanpa login, tanpa hak hapus).
     */
    public function upload(Request $request, string $token)
    {
        $ctx = $this->resolveToken($token);
        $header = $ctx['header'];
        $holder = $ctx['holder'];

        $alreadyUploaded = StabilityDetailFile::where('stability_header_id', $header->id)
            ->where('point_type_weeks', $ctx['point_type_weeks'])
            ->whereNotNull('file_path')
            ->exists();

        if ($alreadyUploaded) {
            return response()->json([
                'success' => false,
                'message' => 'File untuk periode ini sudah ada. Link ini hanya untuk satu kali upload.',
            ], 422);
        }

        $request->validate([
            'uploader_name' => 'nullable|string|max:100',
            'files'         => 'required|array|min:1',
            'files.*'       => 'file|max:10240|mimes:jpeg,jpg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx',
        ]);

        $file = $request->file('files')[0];

        try {
            $path = FileHelper::saveFile(
                $file,
                "stability/{$header->id}/week-{$ctx['point_type_weeks']}",
                'stabtest'
            );
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan file "' . $file->getClientOriginalName() . '": ' . $e->getMessage(),
            ], 422);
        }

        $holder->update([
            'point_type'    => $holder->point_type ?: $ctx['point_type'],
            'actual_date'   => $holder->actual_date ?: $ctx['actual_date'],
            'week'          => $holder->week ?: $ctx['week'],
            'file_path'     => $path,
            'file_name'     => $file->getClientOriginalName(),
            'mime_type'     => $file->getMimeType(),
            'size'          => $file->getSize(),
            'print_visible' => str_starts_with((string) $file->getMimeType(), 'image/'),
            'uploaded_by'   => null,
            'uploaded_name' => $request->input('uploader_name'),
            'uploaded_ip'   => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => '1 file berhasil diunggah.',
            'files'   => [[
                'id'            => $holder->id,
                'file_name'     => $holder->file_name,
                'url'           => $holder->url,
                'size'          => $holder->size,
                'size_human'    => $this->humanSize($holder->size),
                'uploaded_name' => $holder->uploaded_name,
                'uploaded_at'   => $holder->created_at ? $holder->created_at->format('d/m/Y H:i') : null,
            ]],
        ]);
    }

    /**
     * Proxy kompresi gambar untuk halaman publik (token tetap divalidasi).
     */
    public function compress(Request $request, string $token)
    {
        $this->resolveToken($token);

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

    /**
     * Putar gambar yang tersimpan 90 derajat searah jarum jam dan simpan ulang sebagai WebP (halaman publik).
     */
    public function rotateImage(Request $request, string $token)
    {
        $ctx = $this->resolveToken($token);
        $holder = $ctx['holder'];

        if (!$holder->is_image || !$holder->file_path) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas bukan gambar atau tidak ada berkas yang tersimpan.',
            ], 422);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($holder->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas gambar tidak ditemukan di storage.',
            ], 404);
        }

        $contents = $disk->get($holder->file_path);
        $src = imagecreatefromstring($contents);
        if (!$src) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas gambar.',
            ], 422);
        }

        $rotated = imagerotate($src, 90, 0);
        if (!$rotated) {
            imagedestroy($src);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memutar gambar.',
            ], 422);
        }

        ob_start();
        $ok = imagewebp($rotated, null, 85);
        $webp = ob_get_clean();
        imagedestroy($src);
        imagedestroy($rotated);

        if (!$ok || $webp === false || $webp === '') {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghasilkan gambar hasil rotasi.',
            ], 422);
        }

        $disk->put($holder->file_path, $webp);

        $holder->update([
            'mime_type' => 'image/webp',
            'size'      => strlen($webp),
        ]);

        return response()->json([
            'success' => true,
            'message'   => 'Gambar berhasil diputar dan disimpan ulang.',
            'url'       => $holder->url,
            'size'      => $holder->size,
            'size_human'=> $holder->size_human,
        ]);
    }

    private function resolveToken(string $token): array
    {
        $holder = StabilityDetailFile::where('share_token', $token)->firstOrFail();
        $header = StabilityHeader::with('formula')->findOrFail($holder->stability_header_id);

        $detail = StabilityDetail::where('stability_id', $header->id)
            ->where('point_type_weeks', $holder->point_type_weeks)
            ->orderBy('id')
            ->first();

        return [
            'holder'           => $holder,
            'header'           => $header,
            'point_type'       => $holder->point_type ?: ($detail?->point_type ?: '-'),
            'actual_date'      => $holder->actual_date ?: $detail?->actual_date,
            'week'             => $holder->week ?: ($detail?->week ?: $holder->point_type_weeks),
            'point_type_weeks' => $holder->point_type_weeks,
        ];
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
