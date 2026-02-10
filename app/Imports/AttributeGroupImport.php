<?php

namespace App\Imports;

use App\Models\MasterData\AttributeGroup;
use App\Models\MasterData\Attribute;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AttributeGroupImport
{
    protected $errors = [];
    protected $successCount = 0;
    protected $errorCount = 0;
    protected $groupSuccessCount = 0;
    protected $attrSuccessCount = 0;

    public function import($file)
    {
        DB::beginTransaction();
        
        try {
            $spreadsheet = IOFactory::load($file);
            
            $groupSheet = $spreadsheet->getSheet(0);
            $groupRows = $groupSheet->toArray();
            array_shift($groupRows);
            
            $groupMap = [];
            
            foreach ($groupRows as $index => $row) {
                $rowNumber = $index + 2;
                
                if (empty($row[0]) && empty($row[1])) {
                    continue;
                }
                
                $validator = Validator::make([
                    'code' => $row[0],
                    'name' => $row[1],
                    'description' => $row[2] ?? null
                ], [
                    'code' => 'required|string|max:255|unique:m_attribute_group,code|regex:/^[A-Z_]+$/',
                    'name' => 'required|string|max:255',
                    'description' => 'nullable|string'
                ], [
                    'code.regex' => 'Format Code harus huruf besar dan underscore'
                ]);
                
                if ($validator->fails()) {
                    $this->errors[] = "Sheet 1 Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());
                    $this->errorCount++;
                    continue;
                }
                
                try {
                    $group = AttributeGroup::create([
                        'code' => $row[0],
                        'name' => $row[1],
                        'description' => $row[2] ?? null
                    ]);
                    $groupMap[$row[0]] = $group->id;
                    $this->groupSuccessCount++;
                    $this->successCount++;
                } catch (\Exception $e) {
                    $this->errors[] = "Sheet 1 Baris {$rowNumber}: " . $e->getMessage();
                    $this->errorCount++;
                }
            }
            
            if ($spreadsheet->getSheetCount() > 1) {
                $attrSheet = $spreadsheet->getSheet(1);
                $attrRows = $attrSheet->toArray();
                array_shift($attrRows);
                
                foreach ($attrRows as $index => $row) {
                    $rowNumber = $index + 2;
                    
                    if (empty($row[0]) && empty($row[1])) {
                        continue;
                    }
                    
                    $groupCode = $row[0];
                    $groupId = null;
                    
                    if (isset($groupMap[$groupCode])) {
                        $groupId = $groupMap[$groupCode];
                    } else {
                        $existingGroup = AttributeGroup::where('code', $groupCode)->first();
                        if ($existingGroup) {
                            $groupId = $existingGroup->id;
                        }
                    }
                    
                    if (!$groupId) {
                        $this->errors[] = "Sheet 2 Baris {$rowNumber}: Group code '{$groupCode}' tidak ditemukan";
                        $this->errorCount++;
                        continue;
                    }
                    
                    $isActive = strtoupper($row[5] ?? 'TRUE') === 'TRUE' ? 1 : 0;
                    $dataType = strtolower(trim($row[4] ?? 'text'));
                    
                    $validator = Validator::make([
                        'group_id' => $groupId,
                        'code' => $row[1],
                        'name' => $row[2],
                        'description' => $row[3] ?? null,
                        'data_type' => $dataType,
                        'is_active' => $isActive
                    ], [
                        'group_id' => 'required|exists:m_attribute_group,id',
                        'code' => 'required|string|max:255|unique:m_attribute,code|regex:/^[A-Z_]+$/',
                        'name' => 'required|string|max:255',
                        'description' => 'nullable|string',
                        'data_type' => 'required|in:boolean,text,number,option',
                        'is_active' => 'required|boolean'
                    ]);
                    
                    if ($validator->fails()) {
                        $this->errors[] = "Sheet 2 Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());
                        $this->errorCount++;
                        continue;
                    }
                    
                    try {
                        Attribute::create([
                            'group_id' => $groupId,
                            'code' => $row[1],
                            'name' => $row[2],
                            'description' => $row[3] ?? null,
                            'data_type' => $dataType,
                            'is_active' => $isActive
                        ]);
                        $this->attrSuccessCount++;
                        $this->successCount++;
                    } catch (\Exception $e) {
                        $this->errors[] = "Sheet 2 Baris {$rowNumber}: " . $e->getMessage();
                        $this->errorCount++;
                    }
                }
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'successCount' => $this->successCount,
                'errorCount' => $this->errorCount,
                'groupSuccessCount' => $this->groupSuccessCount,
                'attrSuccessCount' => $this->attrSuccessCount,
                'errors' => $this->errors
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Error membaca file: ' . $e->getMessage()
            ];
        }
    }
}
