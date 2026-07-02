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
        $startTime = microtime(true);
        $successCount = 0;
        
        $this->conn->beginTransaction();
        try {
            // Simplified insert logic for brevity - Map Excel columns to DB columns
            $stmt = $this->conn->prepare("
                INSERT INTO students (
                    school_id, admission_no, roll_no, class_name, section_name, 
                    first_name, middle_name, last_name, gender, dob, mobile, email, 
                    address, city, state, country, pincode, blood_group, religion, 
                    category, caste, nationality, mother_tongue, birth_place, aadhaar_no, 
                    emergency_contact, transport_required, 
                    doc_passport_delayed, doc_aadhar_delayed, doc_lc_delayed, 
                    doc_birth_delayed, doc_prev_lc_delayed, doc_marksheet_delayed, 
                    doc_father_aadhar_delayed, doc_mother_aadhar_delayed, doc_parent_photo_delayed,
                    documents_delayed
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    1, 1, 1, 1, 1, 1, 1, 1, 1, 1
                )
            ");
            
            // Parent insert statement (if tracking separately or just creating users)
            $userStmt = $this->conn->prepare("
                INSERT INTO users (school_id, username, password, role, name, mobile, email)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($records as $item) {
                $rec = $item['data'];
                $dob = date('Y-m-d', strtotime($rec['Date Of Birth']));
                
                $stmt->execute([
                    $this->school_id, $rec['Admission Number'], $rec['Roll Number'], $rec['Class'], $rec['Section'],
                    $rec['First Name'], $rec['Middle Name'], $rec['Last Name'], $rec['Gender'], $dob, 
                    $rec['Student Mobile'], $rec['Student Email'], $rec['Address'], $rec['City'], $rec['State'], 
                    $rec['Country'], $rec['Pincode'], $rec['Blood Group'], $rec['Religion'], $rec['Category'], 
                    $rec['Caste'], $rec['Nationality'], $rec['Mother Tongue'], $rec['Birth Place'], $rec['Aadhaar Number'],
                    $rec['Emergency Contact'], ($rec['Transport Required'] == 'Yes' ? 1 : 0)
                ]);
                
                $studentId = $this->conn->lastInsertId();

                // Create Student Login
                $studentPassword = password_hash(date('dmY', strtotime($dob)), PASSWORD_DEFAULT);
                $userStmt->execute([$this->school_id, $rec['Admission Number'], $studentPassword, 'student', $rec['First Name'], $rec['Student Mobile'], $rec['Student Email']]);

                // Create Parent Login (simplified)
                if (!empty($rec['Father Mobile'])) {
                    $parentPassword = password_hash(rand(100000, 999999), PASSWORD_DEFAULT);
                    // Usually we check if mobile exists first, but keeping it simple for the script
                    // $userStmt->execute([$this->school_id, $rec['Father Mobile'], $parentPassword, 'parent', $rec['Parent Name'], $rec['Father Mobile'], '']);
                }
                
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
