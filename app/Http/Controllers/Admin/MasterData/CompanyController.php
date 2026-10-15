<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyImportService;
use App\Traits\ApiResponse;
use App\Helpers\FileHelper;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CompanyController extends Controller
{
    use ApiResponse;

    protected $importService;

    public function __construct(CompanyImportService $importService)
    {
        $this->importService = $importService;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $companies = Company::forDataTable()
                ->with(['bankAccounts.bank:id,bank_name,bank_code']);
            
            return DataTables::of($companies)
                ->addIndexColumn()
                ->addColumn('action', fn($row) => $this->getActionButtons($row))
                ->editColumn('address', fn($row) => $row->short_address)
                ->editColumn('npwp', fn($row) => $row->formatted_npwp)
                ->editColumn('phone', fn($row) => $row->formatted_phone)
                ->editColumn('email', fn($row) => $row->formatted_email)
                ->addColumn('bank_preview', function($row) {
                    $accounts = $row->bankAccounts;
                    if ($accounts->isEmpty()) return '<span class="text-muted">-</span>';

                    $primary = $accounts->firstWhere('is_primary', true) ?? $accounts->first();
                    $bankName = $primary->bank ? $primary->bank->bank_code . ' - ' . $primary->bank->bank_name : '-';
                    $html = '<small><strong>' . e($bankName) . '</strong><br>' . e($primary->account_number) . '</small>';

                    $remaining = $accounts->count() - 1;
                    if ($remaining > 0) {
                        $html .= ' <span class="badge badge-default">+' . $remaining . '</span>';
                    }
                    return $html;
                })
                ->rawColumns(['action', 'bank_preview'])
                ->make(true);
        }

        $page = 'Perusahaan';
        return view('pages.admin.master_data.company.index', compact('page'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCompany($request);
        $data = $this->prepareCompanyData($request, $validated);

        Company::create($data);

        return $this->created('Perusahaan berhasil ditambahkan');
    }

    public function update(Request $request, Company $company)
    {
        $validated = $this->validateCompany($request, $company->id);
        $data = $this->prepareCompanyData($request, $validated, $company);

        $company->update($data);

        return $this->updated('Perusahaan berhasil diperbarui');
    }

    public function destroy(Company $company)
    {
        if ($company->logo_path) {
            FileHelper::deleteFile($company->logo_path);
        }
        if ($company->letterhead_portrait_header) {
            FileHelper::deleteFile($company->letterhead_portrait_header);
        }
        if ($company->letterhead_portrait_footer) {
            FileHelper::deleteFile($company->letterhead_portrait_footer);
        }
        
        $company->delete();

        return $this->deleted('Perusahaan berhasil dihapus');
    }

    public function downloadTemplate()
    {
        return $this->importService->downloadTemplate();
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:5120'
        ]);

        $validation = $this->importService->validateFile($request->file('import_file'));
        
        if (!$validation['valid']) {
            return $this->validationError($validation['message']);
        }

        $result = $this->importService->processImport($request->file('import_file'));

        if ($result['success']) {
            return $this->success($result['message'], $result['data']);
        }

        return $this->error($result['message']);
    }

    public function getImportInstructions()
    {
        return $this->success('Import instructions retrieved', [
            'instructions' => $this->importService->getImportInstructions()
        ]);
    }

    public function show(Company $company)
    {
        return $this->success('Data perusahaan', $company->load('bankAccounts.bank'));
    }

    private function getActionButtons($company)
    {
        $canEdit = auth()->user()->can('edit companies');
        $canDelete = auth()->user()->can('delete companies');

        if (!$canEdit && !$canDelete) {
            return '<span class="text-muted">Tidak ada aksi tersedia</span>';
        }

        $actions = '<div class="btn-group">';
        
if ($canEdit) {
            $actions .= sprintf(
                '<button class="btn btn-warning btn-xs edit-company"
                    data-id="%s">
                    <i class="fa fa-edit"></i>
                </button>',
                $company->id
            );
        }
        
        if ($canDelete) {
            $actions .= sprintf(
                '<form action="%s" method="POST" style="display: inline;">
                    %s
                    %s
                    <button type="submit" class="btn btn-danger btn-xs delete-company">
                        <i class="fa fa-trash"></i>
                    </button>
                </form>',
                route('companies.destroy', $company->id),
                csrf_field(),
                method_field('DELETE')
            );
        }
        
        $actions .= '</div>';
        
        return $actions;
    }

private function validateCompany(Request $request, $companyId = null)
    {
        $codeRule = $companyId
            ? 'required|string|max:10|unique:m_company,code,' . $companyId
            : 'required|string|max:10|unique:m_company,code';

        return $request->validate([
            'nama' => 'required|string|max:255',
            'code' => $codeRule,
            'address' => 'required|string',
            'color' => 'nullable|string|max:7',
            'npwp' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'email_delivery_note' => 'nullable|email|max:255',
            'email_purchase_order' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'letterhead_portrait_header' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'letterhead_portrait_footer' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);
    }

    private function prepareCompanyData(Request $request, array $validated, ?Company $company = null)
    {
        $data = $request->only(['nama', 'code', 'address', 'color', 'npwp', 'phone', 'email', 'email_delivery_note', 'email_purchase_order']);

        if ($request->hasFile('logo')) {
            if ($company && $company->logo_path) {
                FileHelper::deleteFile($company->logo_path);
            }
            
            $data['logo_path'] = FileHelper::saveFile(
                $request->file('logo'), 
                'logos', 
                'company_logo_' . $request->code
            );
        }

        if ($request->hasFile('letterhead_portrait_header')) {
            if ($company && $company->letterhead_portrait_header) {
                FileHelper::deleteFile($company->letterhead_portrait_header);
            }
            
            $data['letterhead_portrait_header'] = FileHelper::saveFile(
                $request->file('letterhead_portrait_header'), 
                'letterheads', 
                'letterhead_header_' . $request->code
            );
        }

        if ($request->hasFile('letterhead_portrait_footer')) {
            if ($company && $company->letterhead_portrait_footer) {
                FileHelper::deleteFile($company->letterhead_portrait_footer);
            }
            
            $data['letterhead_portrait_footer'] = FileHelper::saveFile(
                $request->file('letterhead_portrait_footer'), 
                'letterheads', 
                'letterhead_footer_' . $request->code
            );
        }

        return $data;
    }
}
