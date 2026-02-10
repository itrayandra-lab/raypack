<?php

namespace App\Exports;

use App\Models\MasterData\AttributeGroup;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;

class AttributeGroupTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        
        $groupSheet = $spreadsheet->getActiveSheet();
        $groupSheet->setTitle('Attribute Groups');
        
        $groupHeaders = ['Code', 'Name', 'Description'];
        $groupSheet->fromArray($groupHeaders, null, 'A1');
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '28a745']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
        ];
        $groupSheet->getStyle('A1:C1')->applyFromArray($headerStyle);
        
        foreach (range('A', 'C') as $col) {
            $groupSheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $namedRange = new NamedRange(
            'GroupCodes',
            $groupSheet,
            '$A$2:$A$500'
        );
        $spreadsheet->addNamedRange($namedRange);
        
        $attributeSheet = $spreadsheet->createSheet();
        $attributeSheet->setTitle('Attributes');
        
        $attrHeaders = ['Group Code', 'Code', 'Name', 'Description', 'Data Type', 'Is Active'];
        $attributeSheet->fromArray($attrHeaders, null, 'A1');
        
        $attributeSheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        
        foreach (range('A', 'F') as $col) {
            $attributeSheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        for ($row = 2; $row <= 500; $row++) {
            $validation = $attributeSheet->getCell('A' . $row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(false);
            $validation->setShowDropDown(true);
            $validation->setFormula1('GroupCodes');
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Invalid Group Code');
            $validation->setError('Please select a valid group code from Sheet 1');
        }
        
        $dataTypeList = '"boolean,text,number,option"';
        for ($row = 2; $row <= 500; $row++) {
            $validation = $attributeSheet->getCell('E' . $row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(false);
            $validation->setShowDropDown(true);
            $validation->setFormula1($dataTypeList);
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Invalid Data Type');
            $validation->setError('Please select: boolean, text, number, or option');
        }
        
        $activeList = '"TRUE,FALSE"';
        for ($row = 2; $row <= 500; $row++) {
            $validation = $attributeSheet->getCell('F' . $row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(false);
            $validation->setShowDropDown(true);
            $validation->setFormula1($activeList);
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Invalid Status');
            $validation->setError('Please select TRUE or FALSE');
        }
        
        $fileName = 'template_attribute_groups_and_attributes.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }
}
