<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_employees')]
#[Description('Lists ERP employees (master data, read-only, sensitive fields excluded). Requires the view employees permission. Search by id, exact name, exact employee_id (nik), exact email, exact join_date, or prefix q on name/nik. Filter by division_id, company_id, division_name (join), company_name (join), and status.')]
#[IsReadOnly]
class ListEmployeesTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'employees';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->employees($user);
    }

    protected function baseQuery(): Builder
    {
        return Employee::query()
            ->select([
                'm_employee.id',
                'm_employee.employee_id',
                'm_employee.salutation',
                'm_employee.name',
                'm_employee.gender',
                'm_employee.division_id',
                'm_employee.company_id',
                'm_employee.email',
                'm_employee.phone',
                'm_employee.join_date',
                'm_employee.end_date',
                'm_employee.education',
                'm_employee.status',
            ])
            ->with([
                'division:id,division_name,code_div',
                'company:id,nama,code',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'employee_id';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'division_id', 'division_id');
        $this->lookup->equal($query, $request, 'company_id', 'company_id');
        $this->lookup->equal($query, $request, 'status', 'status');

        $email = $this->lookup->text($request->get('email'));
        if ($email !== null) {
            $query->where('m_employee.email', $email);
        }

        $joinDate = $this->lookup->text($request->get('join_date'));
        if ($joinDate !== null) {
            $query->whereDate('m_employee.join_date', $joinDate);
        }

        $divisionName = $this->lookup->text($request->get('division_name'));
        if ($divisionName !== null) {
            $query->join('m_division', 'm_employee.division_id', '=', 'm_division.id')
                ->where('m_division.division_name', 'like', $divisionName.'%');
        }

        $companyName = $this->lookup->text($request->get('company_name'));
        if ($companyName !== null) {
            $query->join('m_company', 'm_employee.company_id', '=', 'm_company.id')
                ->where('m_company.nama', 'like', $companyName.'%');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'employee_id' => $row->employee_id,
            'name' => $row->name,
            'salutation' => $row->salutation,
            'gender' => $row->gender,
            'division_id' => $row->division_id,
            'division_name' => $row->division?->division_name,
            'division_code' => $row->division?->code_div,
            'company_id' => $row->company_id,
            'company_name' => $row->company?->nama,
            'company_code' => $row->company?->code,
            'email' => $row->email,
            'phone' => $row->phone,
            'join_date' => $row->join_date?->format('Y-m-d'),
            'end_date' => $row->end_date?->format('Y-m-d'),
            'education' => $row->education,
            'status' => $row->status,
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'company' => ['column' => 'company_id', 'label_table' => 'm_company', 'label_column' => 'nama'],
            'division' => ['column' => 'division_id', 'label_table' => 'm_division', 'label_column' => 'division_name'],
            'status' => ['column' => 'status'],
            'gender' => ['column' => 'gender'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'division_id' => $schema->integer()
                ->description('Filter by division ID (from list_divisions).'),
            'company_id' => $schema->integer()
                ->description('Filter by company ID (from list_companies).'),
            'status' => $schema->string()
                ->description('Filter by exact employee status.'),
            'email' => $schema->string()
                ->description('Exact email match.'),
            'join_date' => $schema->string()
                ->description('Exact join date (YYYY-MM-DD).'),
            'division_name' => $schema->string()
                ->description('Prefix search on division name (join).'),
            'company_name' => $schema->string()
                ->description('Prefix search on company name (join).'),
        ];
    }
}
