<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Helpers\FileHelper;
use App\Helpers\ImageCompressionHelper;
use App\Http\Controllers\Controller;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'stability_header_id' => 'required|integer|exists:t_stability_headers,id',
            'point_type_weeks'    => 'required|integer',
            'point_type'          => 'nullable|string|max:255',
            'actual_date'         => 'nullable|date',
            'files'               => 'required|array|min:1',
            'files.*'             => 'file|max:10240|mimes:jpeg,jpg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx',
        ]);

        $headerId = (int) $request->input('stability_header_id');
        $pointTypeWeeks = (int) $request->input('point_type_weeks');
        $point = $this->resolvePoint($headerId, $pointTypeWeeks, $request->input('point_type'));
        $point['week'] = $pointTypeWeeks;

        if ($request->filled('actual_date')) {
            $point['actual_date'] = $request->input('actual_date');
        }

        $order = (int) StabilityDetailFile::where('stability_header_id', $headerId)
            ->where('point_type_weeks', $pointTypeWeeks)
            ->max('order');

        $saved = [];
        foreach ($request->file('files') as $file) {
            try {
                $path = FileHelper::saveFile(
                    $file,
                    "stability/{$headerId}/week-{$pointTypeWeeks}",
                    'stabtest'
                );
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan file "' . $file->getClientOriginalName() . '": ' . $e->getMessage(),
                ], 422);
            }

            $order++;
            $mimeType = (string) $file->getMimeType();
            $record = StabilityDetailFile::create([
                'stability_header_id' => $headerId,
                'point_type'          => $point['point_type'],
                'actual_date'         => $point['actual_date'],
                'point_type_weeks'    => $pointTypeWeeks,
                'week'                => $point['week'],
                'file_path'           => $path,
                'file_name'           => $file->getClientOriginalName(),
                'mime_type'           => $mimeType,
                'size'                => $file->getSize(),
                'order'               => $order,
                'print_visible'       => str_starts_with($mimeType, 'image/'),
                'uploaded_by'         => auth()->id(),
            ]);

            $saved[] = $this->filePayload($record);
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
        abort_unless(auth()->user()->can('view stability'), 403);

        $file = StabilityDetailFile::findOrFail($stabilityFile);

        $pointTypeWeeks = $file->point_type_weeks;
        $headerId = $file->stability_header_id;

        $file->delete();

        return response()->json([
            'success'             => true,
            'message'             => 'File berhasil dihapus.',
            'point_type_weeks'    => $pointTypeWeeks,
            'stability_header_id' => $headerId,
        ]);
    }

    /**
     * Perbarui minggu & tanggal observasi sebuah lampiran/file.
     */
    public function update(Request $request, $stabilityFile)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'point_type'       => 'nullable|string|max:255',
            'point_type_weeks' => 'required|integer',
            'actual_date'      => 'nullable|date',
            'files'            => 'nullable|array',
            'files.*'          => 'file|max:10240|mimes:jpeg,jpg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx',
        ]);

        $file = StabilityDetailFile::findOrFail($stabilityFile);

        $headerId = (int) $file->stability_header_id;
        $pointTypeWeeks = (int) $request->input('point_type_weeks');
        $pointType = $request->input('point_type');
        $actualDate = $request->input('actual_date') ?: null;

        $newFiles = $request->file('files');
        $oldId = $file->id;
        $oldWeek = (int) $file->point_type_weeks;

        if (empty($newFiles)) {
            $file->update([
                'point_type'       => $pointType,
                'point_type_weeks' => $pointTypeWeeks,
                'week'             => $pointTypeWeeks,
                'actual_date'      => $actualDate,
            ]);

            return response()->json([
                'success'    => true,
                'message'    => 'Lampiran berhasil diperbarui.',
                'removed_id' => $oldId,
                'old_week'   => $oldWeek,
                'files'      => [],
                'data'       => $this->filePayload($file->fresh()),
            ]);
        }

        $order = (int) StabilityDetailFile::where('stability_header_id', $headerId)
            ->where('point_type_weeks', $pointTypeWeeks)
            ->max('order');

        $token = $file->share_token;
        if ($token) {
            $file->update(['share_token' => null]);
        }
        $saved = [];
        $first = true;
        foreach ($newFiles as $uploaded) {
            try {
                $path = FileHelper::saveFile(
                    $uploaded,
                    "stability/{$headerId}/week-{$pointTypeWeeks}",
                    'stabtest'
                );
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan file "' . $uploaded->getClientOriginalName() . '": ' . $e->getMessage(),
                ], 422);
            }

            $order++;
            $mimeType = (string) $uploaded->getMimeType();
            $record = StabilityDetailFile::create([
                'stability_header_id' => $headerId,
                'point_type'          => $pointType,
                'actual_date'         => $actualDate,
                'point_type_weeks'    => $pointTypeWeeks,
                'week'                => $pointTypeWeeks,
                'file_path'           => $path,
                'file_name'           => $uploaded->getClientOriginalName(),
                'mime_type'           => $mimeType,
                'size'                => $uploaded->getSize(),
                'order'               => $order,
                'share_token'         => ($first && $token) ? $token : null,
                'print_visible'       => str_starts_with($mimeType, 'image/'),
                'uploaded_by'         => auth()->id(),
            ]);

            $first = false;
            $saved[] = $this->filePayload($record);
        }

        $file->delete();

        return response()->json([
            'success'    => true,
            'message'    => count($saved) . ' file berhasil diperbarui.',
            'removed_id' => $oldId,
            'old_week'   => $oldWeek,
            'files'      => $saved,
            'data'       => null,
        ]);
    }

    /**
     * Toggle tampil/tidaknya lampiran pada hasil print.
     */
    public function updatePrintVisible(Request $request, $stabilityFile)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'print_visible' => 'required|boolean',
        ]);

        $file = StabilityDetailFile::findOrFail($stabilityFile);

        if (!$file->is_image) {
            if ($file->print_visible) {
                $file->update(['print_visible' => false]);
            }

            return response()->json([
                'success'       => false,
                'message'       => 'Hanya file gambar yang dapat ditampilkan di print.',
                'print_visible' => false,
            ], 422);
        }

        $file->update(['print_visible' => $request->boolean('print_visible')]);

        return response()->json([
            'success'       => true,
            'print_visible' => (bool) $file->print_visible,
        ]);
    }

    /**
     * Putar gambar yang tersimpan 90 derajat searah jarum jam dan simpan ulang sebagai WebP.
     */
    public function rotateImage(Request $request, $stabilityFile)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $file = StabilityDetailFile::findOrFail($stabilityFile);

        if (!$file->is_image || !$file->file_path) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas bukan gambar atau tidak ada berkas yang tersimpan.',
            ], 422);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($file->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas gambar tidak ditemukan di storage.',
            ], 404);
        }

        $contents = $disk->get($file->file_path);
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

        $disk->put($file->file_path, $webp);

        $file->update([
            'mime_type' => 'image/webp',
            'size'      => strlen($webp),
        ]);

        return response()->json([
            'success' => true,
            'message'   => 'Gambar berhasil diputar dan disimpan ulang.',
            'url'       => $file->url,
            'size'      => $file->size,
            'size_human'=> $file->size_human,
        ]);
    }

    /**
     * Generate (atau ambil ulang) link share publik untuk sebuah detail stabtest.
     */
    public function share(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'stability_header_id' => 'required|integer|exists:t_stability_headers,id',
            'point_type_weeks'    => 'required|integer',
            'point_type'          => 'nullable|string|max:255',
            'actual_date'         => 'nullable|date',
        ]);

        $headerId = (int) $request->input('stability_header_id');
        $pointTypeWeeks = (int) $request->input('point_type_weeks');

        $point = $this->resolvePoint($headerId, $pointTypeWeeks, $request->input('point_type'));
        $point['week'] = $pointTypeWeeks;
        if ($request->filled('actual_date')) {
            $point['actual_date'] = $request->input('actual_date');
        }

        $token = $this->ensureShareToken($headerId, $pointTypeWeeks, $point);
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
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'stability_header_id' => 'required|integer|exists:t_stability_headers,id',
            'point_type_weeks'    => 'required|integer',
        ]);

        StabilityDetailFile::where('stability_header_id', (int) $request->input('stability_header_id'))
            ->where('point_type_weeks', (int) $request->input('point_type_weeks'))
            ->whereNotNull('share_token')
            ->update(['share_token' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Link share berhasil dicabut.',
        ]);
    }

    public function importSources(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $excludeId = (int) $request->input('exclude_id');
        $keyword = trim((string) $request->input('q'));

        $query = StabilityHeader::query()
            ->with(['formula.product.brand'])
            ->withCount('files')
            ->whereHas('files')
            ->when($excludeId, fn ($q) => $q->where('t_stability_headers.id', '!=', $excludeId));

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('t_stability_headers.data_no', 'like', "%{$keyword}%")
                    ->orWhereHas('formula', function ($f) use ($keyword) {
                        $f->where('formula_no', 'like', "%{$keyword}%")
                            ->orWhere('product_name', 'like', "%{$keyword}%")
                            ->orWhereHas('product', function ($p) use ($keyword) {
                                $p->where('name', 'like', "%{$keyword}%")
                                    ->orWhereHas('brand', fn ($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                            });
                    });
            });
        }

        $results = $query->orderByDesc('t_stability_headers.id')->limit(25)->get();

        return response()->json([
            'results' => $results->map(function (StabilityHeader $header) {
                $brand = $header->formula?->product?->brand?->brand_name;
                $product = trim(($brand ? $brand . ' ' : '') . ($header->formula?->product_name ?: '-'));
                $formulaNo = $header->formula?->formula_no ?: '-';
                $dataNo = $header->data_no ?: ('#' . $header->id);

                return [
                    'id' => $header->id,
                    'text' => $dataNo . ' — ' . $formulaNo . ' — ' . $product,
                    'data_no' => $dataNo,
                    'formula_no' => $formulaNo,
                    'product' => $product,
                    'files_count' => $header->files_count,
                ];
            })->values(),
        ]);
    }

    public function importSourceFiles($id)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $source = StabilityHeader::with([
            'files' => fn ($q) => $q->orderBy('point_type_weeks')->orderBy('order')->orderBy('id'),
        ])->findOrFail($id);

        return response()->json([
            'files' => $source->files->map(fn (StabilityDetailFile $file) => $this->filePayload($file))->values(),
        ]);
    }

    public function importFiles(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $request->validate([
            'stability_id' => 'required|integer|exists:t_stability_headers,id',
            'source_stability_id' => 'required|integer|different:stability_id|exists:t_stability_headers,id',
            'file_ids' => 'required|array|min:1',
            'file_ids.*' => 'integer|exists:t_stability_detail_files,id',
        ]);

        $target = StabilityHeader::with([
            'details' => fn ($q) => $q->orderBy('week')->orderBy('actual_date')->orderBy('id'),
        ])->findOrFail($request->input('stability_id'));

        $sourceFiles = StabilityDetailFile::where('stability_header_id', $request->input('source_stability_id'))
            ->whereIn('id', $request->input('file_ids'))
            ->whereNotNull('file_path')
            ->orderBy('point_type_weeks')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        if ($sourceFiles->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada lampiran yang dipilih.',
            ], 422);
        }

        $baseDate = $target->details->first()?->actual_date?->copy()
            ?: ($target->dev_date?->copy() ?: now()->startOfDay());

        $disk = Storage::disk('public');
        $orders = [];
        $created = [];
        $missing = [];
        $copiedPaths = [];

        DB::beginTransaction();

        try {
            foreach ($sourceFiles as $source) {
                if (!$disk->exists($source->file_path)) {
                    $missing[] = $source->file_name ?: basename($source->file_path);
                    continue;
                }

                $weeks = (int) $source->point_type_weeks;
                if ($weeks <= 0) {
                    $weeks = StabilityDetail::pointTypeWeeks((string) $source->point_type);
                }

                if (!array_key_exists($weeks, $orders)) {
                    $orders[$weeks] = (int) StabilityDetailFile::where('stability_header_id', $target->id)
                        ->where('point_type_weeks', $weeks)
                        ->max('order');
                }
                $orders[$weeks]++;

                $extension = pathinfo($source->file_name ?: $source->file_path, PATHINFO_EXTENSION);
                $folder = "stability/{$target->id}/week-{$weeks}";
                $newPath = $folder . '/stabtest_' . Str::random(12) . ($extension ? '.' . strtolower($extension) : '');

                $disk->makeDirectory($folder);
                if (!$disk->copy($source->file_path, $newPath)) {
                    $missing[] = $source->file_name ?: basename($source->file_path);
                    continue;
                }
                $copiedPaths[] = $newPath;

                $targetPoint = $target->details->firstWhere('point_type_weeks', $weeks);
                $actualDate = $targetPoint?->actual_date?->copy()
                    ?: $baseDate->copy()->addDays(max(0, ($weeks - 1) * 7));

                $copy = StabilityDetailFile::create([
                    'stability_header_id' => $target->id,
                    'point_type' => $source->point_type,
                    'actual_date' => $actualDate,
                    'point_type_weeks' => $weeks,
                    'week' => $weeks,
                    'file_path' => $newPath,
                    'file_name' => $source->file_name,
                    'mime_type' => $source->mime_type,
                    'size' => $source->size ?: $disk->size($newPath),
                    'order' => $orders[$weeks],
                    'uploaded_by' => null,
                    'uploaded_name' => $source->uploaded_display_name ?: auth()->user()->name,
                    'print_visible' => $source->is_image,
                ]);

                $created[] = $this->filePayload($copy->fresh());
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($copiedPaths as $path) {
                $disk->delete($path);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimport lampiran: ' . $e->getMessage(),
            ], 500);
        }

        $message = count($created) . ' lampiran berhasil diimport';
        if (!empty($missing)) {
            $message .= '. ' . count($missing) . ' file tidak ditemukan di storage dan dilewati.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'files' => $created,
            'missing' => $missing,
        ]);
    }

    /**
     * Ambil snapshot metadata titik (point_type/actual_date/week) dari detail.
     */
    private function resolvePoint(int $headerId, int $pointTypeWeeks, ?string $fallbackPointType = null): array
    {
        $detail = StabilityDetail::where('stability_id', $headerId)
            ->where('point_type_weeks', $pointTypeWeeks)
            ->orderBy('id')
            ->first();

        return [
            'point_type'       => $fallbackPointType ?: $detail?->point_type,
            'actual_date'      => $detail?->actual_date,
            'point_type_weeks' => $pointTypeWeeks,
            'week'             => $detail?->week,
        ];
    }

    /**
     * Pastikan titik punya token share (baris penampung dengan file_path = null).
     */
    private function ensureShareToken(int $headerId, int $pointTypeWeeks, array $point = []): string
    {
        $existing = StabilityDetailFile::where('stability_header_id', $headerId)
            ->where('point_type_weeks', $pointTypeWeeks)
            ->whereNotNull('share_token')
            ->first();

        if ($existing) {
            $update = [];
            if (empty($existing->point_type) && !empty($point['point_type'])) {
                $update['point_type'] = $point['point_type'];
            }
            if (empty($existing->actual_date) && !empty($point['actual_date'])) {
                $update['actual_date'] = $point['actual_date'];
            }
            if (empty($existing->week)) {
                $update['week'] = $pointTypeWeeks;
            }
            if ($update) {
                $existing->update($update);
            }
            return $existing->share_token;
        }

        do {
            $token = (string) Str::uuid();
        } while (StabilityDetailFile::where('share_token', $token)->exists());

        if (!$point) {
            $point = $this->resolvePoint($headerId, $pointTypeWeeks);
        }
        if (empty($point['week'])) {
            $point['week'] = $pointTypeWeeks;
        }

        StabilityDetailFile::create([
            'stability_header_id' => $headerId,
            'point_type'          => $point['point_type'] ?? null,
            'actual_date'         => $point['actual_date'] ?? null,
            'point_type_weeks'    => $pointTypeWeeks,
            'week'                => $point['week'],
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
        abort_unless(auth()->user()->can('view stability'), 403);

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

    private function filePayload(StabilityDetailFile $record): array
    {
        return [
            'id'               => $record->id,
            'file_name'        => $record->file_name,
            'url'              => $record->url,
            'has_file'         => (bool) $record->file_path,
            'has_token'        => (bool) $record->share_token,
            'print_visible'    => (bool) $record->print_visible,
            'size'             => $record->size,
            'size_human'       => $this->humanSize($record->size),
            'ext'              => $record->ext,
            'is_image'         => $record->is_image,
            'point_type'       => $record->point_type,
            'point_type_weeks' => $record->point_type_weeks,
            'actual_date'      => $record->actual_date ? $record->actual_date->translatedFormat('d M Y') : null,
            'actual_date_raw'  => $record->actual_date ? $record->actual_date->format('Y-m-d') : null,
            'uploaded_name'    => $record->uploaded_display_name,
            'uploaded_at'      => $record->created_at ? $record->created_at->translatedFormat('d M Y H:i') : null,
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
