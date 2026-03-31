<?php

namespace App\Http\Controllers\Admin\AI;

use App\Http\Controllers\Controller;
use App\Models\CustomAi;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CustomAiController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);

        if ($request->ajax()) {
            return DataTables::of(CustomAi::query())
                ->addIndexColumn()
                ->addColumn('status', fn($row) => $row->is_active
                    ? '<span class="label label-success">Aktif</span>'
                    : '<span class="label label-default">Nonaktif</span>')
                ->addColumn('prompt_preview', fn($row) =>
                    '<span title="' . e($row->prompt) . '">' . e(mb_substr($row->prompt, 0, 80)) . '...</span>')
                ->addColumn('action', function ($row) {
                    return '
                        <a href="' . route('custom-ai.edit', $row->id) . '" class="btn btn-warning btn-xs">
                            <i class="fa fa-pencil"></i> Edit
                        </a>
                        <button class="btn btn-danger btn-xs btn-delete" data-id="' . $row->id . '" data-modul="' . e($row->modul) . '">
                            <i class="fa fa-trash"></i> Hapus
                        </button>';
                })
                ->rawColumns(['status', 'prompt_preview', 'action'])
                ->make(true);
        }

        $page = 'AI ERP - Custom Prompt';
        return view('pages.admin.ai.custom_ai.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);
        $page = 'Tambah AI Prompt';
        return view('pages.admin.ai.custom_ai.create', compact('page'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);

        $request->validate([
            'modul'  => 'required|string|max:255|unique:custom_ai,modul',
            'prompt' => 'required|string',
        ]);

        CustomAi::create([
            'modul'     => $request->modul,
            'prompt'    => $request->prompt,
            'brain'     => $request->brain,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('custom-ai.index')->with('success', 'AI Prompt berhasil ditambahkan.');
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);
        $customAi = CustomAi::findOrFail($id);
        $page = 'Edit AI Prompt';
        return view('pages.admin.ai.custom_ai.edit', compact('page', 'customAi'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);

        $customAi = CustomAi::findOrFail($id);

        $request->validate([
            'modul'  => 'required|string|max:255|unique:custom_ai,modul,' . $id,
            'prompt' => 'required|string',
        ]);

        $customAi->update([
            'modul'     => $request->modul,
            'prompt'    => $request->prompt,
            'brain'     => $request->brain,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('custom-ai.index')->with('success', 'AI Prompt berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('manage ai prompts'), 403);
        $customAi = CustomAi::findOrFail($id);
        $customAi->delete();
        return response()->json(['success' => true, 'message' => 'AI Prompt ' . $customAi->modul . ' berhasil dihapus.']);
    }
}
