<?php

namespace App\Exports;

use App\Models\MasterData\AttributeGroup;
use App\Models\MasterData\Attribute;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class AttributeGroupExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        
        $groupSheet = $spreadsheet->getActiveSheet();
        $groupSheet->setTitle('Attribute Groups');
        
        $groupSheet->setCellValue('A1', 'No');
        $groupSheet->setCellValue('B1', 'Code');
        $groupSheet->setCellValue('C1', 'Name');
        $groupSheet->setCellValue('D1', 'Description');
        $groupSheet->setCellValue('E1', 'Created At');
        $groupSheet->setCellValue('F1', 'Updated At');
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
        ];
        $groupSheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        
        $attributeGroups = AttributeGroup::all();
        $row = 2;
        $no = 1;
        
        foreach ($attributeGroups as $group) {
            $groupSheet->setCellValue('A' . $row, $no);
            $groupSheet->setCellValue('B' . $row, $group->code);
            $groupSheet->setCellValue('C' . $row, $group->name);
            $groupSheet->setCellValue('D' . $row, $group->description ?? '-');
            $groupSheet->setCellValue('E' . $row, $group->created_at ? $group->created_at->format('d/m/Y H:i:s') : '-');
            $groupSheet->setCellValue('F' . $row, $group->updated_at ? $group->updated_at->format('d/m/Y H:i:s') : '-');
            
            $groupSheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            
            $row++;
            $no++;
        }
        
        foreach (range('A', 'F') as $col) {
            $groupSheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $attributeSheet = $spreadsheet->createSheet();
        $attributeSheet->setTitle('Attributes');
        
        $attributeSheet->setCellValue('A1', 'No');
        $attributeSheet->setCellValue('B1', 'Group Code');
        $attributeSheet->setCellValue('C1', 'Group Name');
        $attributeSheet->setCellValue('D1', 'Code');
        $attributeSheet->setCellValue('E1', 'Name');
        $attributeSheet->setCellValue('F1', 'Description');
        $attributeSheet->setCellValue('G1', 'Data Type');
        $attributeSheet->setCellValue('H1', 'Is Active');
        $attributeSheet->setCellValue('I1', 'Created At');
        $attributeSheet->setCellValue('J1', 'Updated At');
        
        $attributeSheet->getStyle('A1:J1')->applyFromArray($headerStyle);
        
        $attributes = Attribute::with('group')->get();
        $attrRow = 2;
        $attrNo = 1;
        
        foreach ($attributes as $attr) {
            $attributeSheet->setCellValue('A' . $attrRow, $attrNo);
            $attributeSheet->setCellValue('B' . $attrRow, $attr->group->code ?? '-');
            $attributeSheet->setCellValue('C' . $attrRow, $attr->group->name ?? '-');
            $attributeSheet->setCellValue('D' . $attrRow, $attr->code);
            $attributeSheet->setCellValue('E' . $attrRow, $attr->name);
            $attributeSheet->setCellValue('F' . $attrRow, $attr->description ?? '-');
            $attributeSheet->setCellValue('G' . $attrRow, $attr->data_type);
            $attributeSheet->setCellValue('H' . $attrRow, $attr->is_active ? 'TRUE' : 'FALSE');
            $attributeSheet->setCellValue('I' . $attrRow, $attr->created_at ? $attr->created_at->format('d/m/Y H:i:s') : '-');
            $attributeSheet->setCellValue('J' . $attrRow, $attr->updated_at ? $attr->updated_at->format('d/m/Y H:i:s') : '-');
            
            $attributeSheet->getStyle('A' . $attrRow . ':J' . $attrRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            
            $attrRow++;
            $attrNo++;
        }
        
        foreach (range('A', 'J') as $col) {
            $attributeSheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $fileName = 'attribute_groups_and_attributes_' . date('Y-m-d_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }
}
