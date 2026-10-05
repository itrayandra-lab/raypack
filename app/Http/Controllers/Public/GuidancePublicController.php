<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guidance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Fpdf\GuidancePrintFpdf;

class GuidancePublicController extends Controller
{
    public function show($token)
    {
        $guidance = Guidance::with(['brand', 'product', 'customer'])
            ->where('token', $token)
            ->firstOrFail();

        $page = 'Guidance Kemasan - ' . $guidance->doc_number;
        return view('pages.public.guidance.show', compact('page', 'guidance'));
    }

    public function update(Request $request, $token)
    {
        $guidance = Guidance::where('token', $token)->firstOrFail();

        $data = [];

        if ($request->has('primary_packaging')) {
            $data['primary_packaging'] = $request->primary_packaging;
        }
        if ($request->has('secondary_packaging')) {
            $data['secondary_packaging'] = $request->secondary_packaging;
        }
        if ($request->has('marking_design')) {
            $data['marking_design'] = $request->marking_design;
        }
        if ($request->has('additional_notes')) {
            $data['additional_notes'] = $request->additional_notes;
        }
        if ($request->has('signatures')) {
            $data['signatures'] = $request->signatures;
        }

        if (!empty($data)) {
            $guidance->update($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil disimpan.',
        ]);
    }

    public function uploadImage(Request $request, $token)
    {
        $guidance = Guidance::where('token', $token)->firstOrFail();

        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg|max:5120',
            'section' => 'required|string',
            'index' => 'nullable|integer',
        ]);

        $file = $request->file('file');
        $section = $request->section;
        $index = $request->index;

        $folder = 'guidance/' . $guidance->id . '/' . $section;
        if ($index !== null) {
            $folder .= '/' . $index;
        }

        $path = $file->store($folder, 'public');

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => asset('storage/' . $path),
        ]);
    }

    public function printPdf($token)
    {
        $guidance = Guidance::with(['brand', 'product'])
            ->where('token', $token)
            ->firstOrFail();

        $pdf = new GuidancePrintFpdf($guidance);
        return $pdf->build();
    }
}
