<?php
require 'd:\xammp\htdocs\SchoolOS\libs\vendor\autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Teacher Data Entry');

// Define the sections and headers
$sections = [
    [
        'name' => 'EMPLOYMENT DETAILS',
        'color' => '1E40AF', // Blue
        'headers' => [
            'Employee ID *', 'Staff Code', 'Joining Date *', 'Designation *', 'Department *', 'Qualification *', 
            'Experience (Years)', 'Employment Type', 'Salary', 'Bank Account Number', 'IFSC Code', 'PAN Number', 
            'UAN Number', 'PF Number', 'ESIC Number'
        ]
    ],
    [
        'name' => 'PERSONAL DETAILS',
        'color' => '06B6D4', // Cyan
        'headers' => [
            'First Name *', 'Middle Name', 'Last Name *', 'Gender *', 'Date of Birth *', 'Blood Group', 
            'Marital Status', 'Nationality', 'Religion', 'Category', 'Aadhaar Number *', 'Passport Number'
        ]
    ],
    [
        'name' => 'CONTACT DETAILS',
        'color' => '6D28D9', // Purple
        'headers' => [
            'Mobile Number *', 'Alternate Mobile', 'Email Address *', 'Emergency Contact Person', 'Emergency Contact Number', 
            'Residential Address', 'City', 'State', 'Pincode'
        ]
    ],
    [
        'name' => 'ACADEMIC DETAILS',
        'color' => '047857', // Green
        'headers' => [
            'Highest Qualification *', 'University', 'Board', 'Passing Year', 'Percentage / CGPA', 'Specialization'
        ]
    ],
    [
        'name' => 'SCHOOL ASSIGNMENT',
        'color' => 'B45309', // Orange
        'headers' => [
            'Assigned Classes', 'Assigned Sections', 'Primary Subject *', 'Secondary Subject', 'Class Teacher', 'Reporting To', 'Working Shift'
        ]
    ],
    [
        'name' => 'DOCUMENTS & COMPLIANCE',
        'color' => '475569', // Gray
        'headers' => [
            'Passport Size Photo', 'Aadhaar Card *', 'PAN Card', 'Resume / CV', 'Qualification Certificates *', 
            'Experience Certificates', 'Joining Letter', 'Police Verification', 'Medical Fitness Certificate', 
            'Bank Passbook / Cancelled Cheque', 'Signature', 'Other Documents'
        ]
    ],
    [
        'name' => 'SYSTEM DETAILS',
        'color' => 'BE123C', // Rose
        'headers' => [
            'Username', 'Temporary Password', 'Status', 'Notes'
        ]
    ]
];

$colIndex = 1;
$headerStyles = [];

foreach ($sections as $section) {
    foreach ($section['headers'] as $header) {
        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
        $sheet->setCellValue($colLetter . '1', $header);
        
        // Add styling info
        $headerStyles[$colLetter] = $section['color'];
        
        $colIndex++;
    }
}

$lastColIndex = $colIndex - 1;
$lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

// Apply styles to headers
foreach ($headerStyles as $colLetter => $color) {
    $sheet->getStyle($colLetter . '1')->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['argb' => 'FFFFFFFF'],
            'size' => 11
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FF' . $color]
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
            'wrapText' => true
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FFFFFFFF']
            ]
        ]
    ]);
    
    // Set auto width
    $sheet->getColumnDimension($colLetter)->setAutoSize(true);
}

// Set row height for header
$sheet->getRowDimension(1)->setRowHeight(30);

// Freeze pane
$sheet->freezePane('A2');

// Auto filter
$sheet->setAutoFilter('A1:' . $lastColLetter . '1');

// Setup Data Validation Sheet
$validationSheet = $spreadsheet->createSheet();
$validationSheet->setTitle('ValidationData');
$validationSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN); // Hide this sheet

$lists = [
    'Gender' => ['Male', 'Female', 'Other'],
    'Designation' => ['Principal', 'Vice Principal', 'Head Teacher', 'Senior Teacher', 'Assistant Teacher', 'Subject Teacher', 'Sports Teacher', 'Music Teacher', 'Art Teacher', 'Computer Teacher', 'Librarian', 'Lab Assistant'],
    'Department' => ['Administration', 'Science', 'Mathematics', 'English', 'Gujarati', 'Hindi', 'Social Science', 'Computer', 'Sports', 'Arts', 'Music', 'Library'],
    'Employment Type' => ['Full Time', 'Part Time', 'Contract', 'Visiting'],
    'Marital Status' => ['Single', 'Married', 'Divorced', 'Widowed'],
    'Blood Group' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
    'Status' => ['Active', 'Inactive'],
    'Class Teacher' => ['Yes', 'No']
];

$vCol = 1;
$listCoordinates = [];

foreach ($lists as $name => $items) {
    $vColLetter = Coordinate::stringFromColumnIndex($vCol);
    $validationSheet->setCellValue($vColLetter . '1', $name);
    $r = 2;
    foreach ($items as $item) {
        $validationSheet->setCellValue($vColLetter . $r, $item);
        $r++;
    }
    // define coordinate string for validation (e.g. 'ValidationData!$A$2:$A$4')
    $listCoordinates[$name] = "'ValidationData'!$" . $vColLetter . "$2:$" . $vColLetter . "$" . ($r - 1);
    $vCol++;
}

// Function to apply validation to a column
function applyValidation($sheet, $colLetter, $formula) {
    $validation = $sheet->getCell($colLetter . '2')->getDataValidation();
    $validation->setType(DataValidation::TYPE_LIST)
        ->setErrorStyle(DataValidation::STYLE_STOP)
        ->setAllowBlank(true)
        ->setShowInputMessage(true)
        ->setShowErrorMessage(true)
        ->setShowDropDown(true)
        ->setErrorTitle('Input error')
        ->setError('Value is not in list.')
        ->setPromptTitle('Pick from list')
        ->setPrompt('Please pick a value from the drop-down list.')
        ->setFormula1($formula);
    $validation->setSqref($colLetter . '2:' . $colLetter . '50000');
}

// Find column letters and apply validation
for ($c = 1; $c <= $lastColIndex; $c++) {
    $colLetter = Coordinate::stringFromColumnIndex($c);
    $headerValue = $sheet->getCell($colLetter . '1')->getValue();
    $headerName = str_replace(' *', '', $headerValue);
    
    if (isset($listCoordinates[$headerName])) {
        applyValidation($sheet, $colLetter, $listCoordinates[$headerName]);
    }
}

$spreadsheet->setActiveSheetIndex(0);

// Save file
$writer = new Xlsx($spreadsheet);
$path = 'd:\xammp\htdocs\SchoolOS\school-admin\uploads\Teacher_Bulk_Import_Template.xlsx';
if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0777, true);
}
$writer->save($path);
echo "Template saved successfully at: " . $path . "\n";
?>
