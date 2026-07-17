<?php
require_once __DIR__ . '/../../libs/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BulkAdmissionService {
    private $conn;
    private $school_id;

    public function __construct($conn, $school_id) {
        $this->conn = $conn;
        $this->school_id = $school_id;
    }

    private function getColumns() {
        return [
            'Admission Number', 'Roll Number', 'Class', 'Section', 'First Name', 'Middle Name', 'Last Name',
            'Gender', 'Date Of Birth', 'Student Mobile', 'Student Email', 'Address', 'City', 'State', 'Country', 'Pincode',
            'Blood Group', 'Religion', 'Category', 'Caste', 'Nationality', 'Mother Tongue', 'Birth Place', 'Aadhaar Number',
            'Emergency Contact', 'Parent Name', 'Father Name', 'Mother Name', 'Father Mobile', 'Mother Mobile',
            'Guardian Name', 'Guardian Mobile', 'Guardian Relation', 'Transport Required', 'Pickup Address', 'Route',
            'Bus Number', 'Stop Name', 'Previous School', 'Previous Class', 'Admission Date', 'Academic Year', 'Remarks'
        ];
    }

    public function generateTemplate() {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $columns = $this->getColumns();

        // Header Styling
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
        ];

        $colLetter = 'A';
        foreach ($columns as $col) {
            $sheet->setCellValue($colLetter . '1', $col);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            $colLetter++;
        }
        
        $sheet->getStyle('A1:' . chr(64 + count($columns)) . '1')->applyFromArray($headerStyle);
        $sheet->freezePane('A2'); // Freeze first row

        // Dropdowns
        $this->applyDropdown($sheet, 'H', '"Male,Female,Other"'); // Gender
        $this->applyDropdown($sheet, 'Q', '"A+,A-,B+,B-,AB+,AB-,O+,O-"'); // Blood Group
        $this->applyDropdown($sheet, 'AH', '"Yes,No"'); // Transport

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Bulk_Admission_Template.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function applyDropdown($sheet, $col, $list) {
        $validation = $sheet->getCell($col . '2')->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1($list);
        $sheet->setDataValidation($col . '2:' . $col . '5000', $validation);
    }

    public function parseAndValidateFile($filePath) {
        ini_set('memory_limit', '1024M');
        set_time_limit(600);
        
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        
        $highestRow = $sheet->getHighestRow();
        if ($highestRow > 5001) {
            return ['status' => 'error', 'message' => 'Maximum 5000 records allowed.'];
        }

        $highestColumn = $sheet->getHighestColumn();
        $columns = $this->getColumns();
        
        $validRecords = [];
        $invalidRecords = [];
        $existingAdmissionNos = $this->getExistingAdmissionNumbers();

        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, NULL, TRUE, FALSE)[0];
            
            // Skip completely empty rows
            if (empty(array_filter($rowData))) continue;

            $record = [];
            foreach ($columns as $index => $colName) {
                $record[$colName] = $rowData[$index] ?? '';
            }

            // Validation
            $errors = [];
            if (empty($record['Admission Number'])) $errors[] = "Admission Number is required.";
            elseif (in_array($record['Admission Number'], $existingAdmissionNos)) $errors[] = "Admission Number already exists.";
            
            if (empty($record['First Name'])) $errors[] = "First Name is required.";
            if (empty($record['Class'])) $errors[] = "Class is required.";
            if (empty($record['Section'])) $errors[] = "Section is required.";
            if (empty($record['Gender'])) $errors[] = "Gender is required.";
            if (empty($record['Date Of Birth'])) $errors[] = "DOB is required.";
            if (empty($record['Parent Name'])) $errors[] = "Parent Name is required.";
            if (empty($record['Father Mobile']) && empty($record['Mother Mobile'])) $errors[] = "At least one Parent Mobile is required.";

            if (count($errors) > 0) {
                $record['Error'] = implode(" | ", $errors);
                $invalidRecords[] = ['row' => $row, 'data' => $record];
            } else {
                $validRecords[] = ['row' => $row, 'data' => $record];
                $existingAdmissionNos[] = $record['Admission Number']; // prevent duplicate within same sheet
            }
        }

        return [
            'status' => 'success',
            'summary' => [
                'total' => count($validRecords) + count($invalidRecords),
                'valid' => count($validRecords),
                'invalid' => count($invalidRecords)
            ],
            'valid_records' => $validRecords,
            'invalid_records' => $invalidRecords
        ];
    }

    private function getExistingAdmissionNumbers() {
        $stmt = $this->conn->prepare("SELECT admission_no FROM students WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function importValidRecords($records, $fileName, $adminId) {
        ini_set('memory_limit', '1024M');
        set_time_limit(600);
        
        $startTime = microtime(true);
        $successCount = 0;
        
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO students (
                    school_id, admission_no, roll_no, class_id, section_id, 
                    first_name, last_name, gender, dob, mobile, email, 
                    address, blood_group, parent_name, parent_mobile, mother_mobile,
                    status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active'
                )
            ");
            
            $userStmt = $this->conn->prepare("
                INSERT INTO users (school_id, name, email, mobile, password, role, status)
                VALUES (?, ?, ?, ?, ?, ?, 'active')
            ");
            
            $classStmt = $this->conn->prepare("SELECT id FROM classes WHERE class_name = ? AND school_id = ?");
            $sectionStmt = $this->conn->prepare("SELECT id FROM sections WHERE section_name = ? AND class_id = ? AND school_id = ?");

            foreach ($records as $item) {
                $rec = $item['data'];
                $dob = date('Y-m-d', strtotime($rec['Date Of Birth']));
                
                // Get Class ID
                $classStmt->execute([$rec['Class'], $this->school_id]);
                $class_id = $classStmt->fetchColumn();
                
                if (!$class_id) {
                     $this->conn->query("INSERT INTO classes (school_id, class_name) VALUES ({$this->school_id}, " . $this->conn->quote($rec['Class']) . ")");
                     $class_id = $this->conn->lastInsertId();
                }

                // Get Section ID
                $section_id = null;
                if (!empty($rec['Section'])) {
                    $sectionStmt->execute([$rec['Section'], $class_id, $this->school_id]);
                    $section_id = $sectionStmt->fetchColumn();
                    
                    if (!$section_id) {
                         $this->conn->query("INSERT INTO sections (school_id, class_id, section_name) VALUES ({$this->school_id}, {$class_id}, " . $this->conn->quote($rec['Section']) . ")");
                         $section_id = $this->conn->lastInsertId();
                    }
                }

                $stmt->execute([
                    $this->school_id, 
                    $rec['Admission Number'], 
                    $rec['Roll Number'], 
                    $class_id, 
                    $section_id,
                    $rec['First Name'], 
                    $rec['Last Name'], 
                    $rec['Gender'], 
                    $dob, 
                    $rec['Student Mobile'], 
                    $rec['Student Email'], 
                    $rec['Address'], 
                    $rec['Blood Group'], 
                    $rec['Parent Name'],
                    $rec['Father Mobile'],
                    $rec['Mother Mobile']
                ]);
                
                $studentId = $this->conn->lastInsertId();

                // Create Student Login
                $studentPassword = password_hash(date('dmY', strtotime($dob)), PASSWORD_DEFAULT);
                $userStmt->execute([$this->school_id, $rec['First Name'], $rec['Student Email'], $rec['Student Mobile'], $studentPassword, 'student']);

                $successCount++;
            }

            // Log import
            $duration = round(microtime(true) - $startTime);
            $logStmt = $this->conn->prepare("
                INSERT INTO bulk_import_logs (school_id, file_name, total_records, success_count, imported_by, duration_seconds)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $logStmt->execute([$this->school_id, $fileName, count($records), $successCount, $adminId, $duration]);

            $this->conn->commit();
            return ['status' => 'success', 'message' => "$successCount students imported successfully."];
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['status' => 'error', 'message' => 'Import failed: ' . $e->getMessage()];
        }
    }

    public function generateErrorExcel($errors) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'Row');
        $sheet->setCellValue('B1', 'Admission No');
        $sheet->setCellValue('C1', 'Student Name');
        $sheet->setCellValue('D1', 'Reason');
        
        $rowNum = 2;
        foreach ($errors as $error) {
            $sheet->setCellValue('A' . $rowNum, $error['row']);
            $sheet->setCellValue('B' . $rowNum, $error['data']['Admission Number'] ?? '');
            $sheet->setCellValue('C' . $rowNum, $error['data']['First Name'] ?? '');
            $sheet->setCellValue('D' . $rowNum, $error['data']['Error'] ?? '');
            $rowNum++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Import_Errors.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function getImportHistory() {
        $stmt = $this->conn->prepare("SELECT * FROM bulk_import_logs WHERE school_id = ? ORDER BY created_at DESC");
        $stmt->execute([$this->school_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
