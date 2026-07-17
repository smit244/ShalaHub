<?php
require_once __DIR__ . '/../../libs/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BulkTeacherService {
    private $conn;
    private $school_id;

    public function __construct($conn, $school_id) {
        $this->conn = $conn;
        $this->school_id = $school_id;
    }

    private function getColumns() {
        return [
            'Employee ID *', 'Staff Code', 'Joining Date *', 'Designation *', 'Department *', 'Qualification *', 
            'Experience (Years)', 'Employment Type', 'Salary', 'Bank Account Number', 'IFSC Code', 'PAN Number', 
            'UAN Number', 'PF Number', 'ESIC Number', 'First Name *', 'Middle Name', 'Last Name *', 'Gender *', 
            'Date of Birth *', 'Blood Group', 'Marital Status', 'Nationality', 'Religion', 'Category', 
            'Aadhaar Number *', 'Passport Number', 'Mobile Number *', 'Alternate Mobile', 'Email Address *', 
            'Emergency Contact Person', 'Emergency Contact Number', 'Residential Address', 'City', 'State', 
            'Pincode', 'Highest Qualification *', 'University', 'Board', 'Passing Year', 'Percentage / CGPA', 
            'Specialization', 'Assigned Classes', 'Assigned Sections', 'Primary Subject *', 'Secondary Subject', 
            'Class Teacher', 'Reporting To', 'Working Shift', 'Passport Size Photo', 'Aadhaar Card *', 'PAN Card', 
            'Resume / CV', 'Qualification Certificates *', 'Experience Certificates', 'Joining Letter', 
            'Police Verification', 'Medical Fitness Certificate', 'Bank Passbook / Cancelled Cheque', 'Signature', 
            'Other Documents', 'Username', 'Temporary Password', 'Status', 'Notes'
        ];
    }

    public function getImportHistory() {
        $stmt = $this->conn->prepare("SELECT * FROM bulk_import_logs WHERE school_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$this->school_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function generateTemplate() {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/school-admin/uploads/Teacher_Bulk_Import_Template.xlsx';
        
        if (file_exists($filePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Teacher_Bulk_Import_Template.xlsx"');
            header('Cache-Control: max-age=0');
            readfile($filePath);
            exit;
        } else {
            echo "Template file not found. Please contact administrator.";
            exit;
        }
    }

    public function parseAndValidateFile($filePath) {
        ini_set('memory_limit', '1024M');
        set_time_limit(600);
        
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        
        $highestRow = $sheet->getHighestRow();
        if ($highestRow > 50001) {
            return ['status' => 'error', 'message' => 'Maximum 50000 records allowed.'];
        }

        $highestColumn = $sheet->getHighestColumn();
        $columns = $this->getColumns();
        
        $validRecords = [];
        $invalidRecords = [];
        
        $existingEmpIds = $this->getExistingEmployeeIds();
        $existingAadhaars = $this->getExistingAadhaarNumbers();
        $existingEmails = $this->getExistingUserEmails();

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
            
            // Employee ID Validation
            if (empty($record['Employee ID *'])) {
                $errors[] = "Employee ID is required.";
            } elseif (in_array($record['Employee ID *'], $existingEmpIds)) {
                $errors[] = "Employee ID already exists.";
            }

            // First & Last Name
            if (empty($record['First Name *'])) $errors[] = "First Name is required.";
            if (empty($record['Last Name *'])) $errors[] = "Last Name is required.";
            
            // Dates & Enums
            if (empty($record['Joining Date *'])) $errors[] = "Joining Date is required.";
            if (empty($record['Date of Birth *'])) $errors[] = "DOB is required.";
            if (empty($record['Gender *'])) $errors[] = "Gender is required.";

            // Aadhaar Validation
            if (empty($record['Aadhaar Number *'])) {
                $errors[] = "Aadhaar Number is required.";
            } elseif (in_array($record['Aadhaar Number *'], $existingAadhaars)) {
                $errors[] = "Aadhaar Number already exists.";
            }
            
            // Contact Validation
            if (empty($record['Mobile Number *'])) $errors[] = "Mobile Number is required.";
            
            // Email Validation
            if (empty($record['Email Address *'])) {
                $errors[] = "Email Address is required.";
            } elseif (!filter_var($record['Email Address *'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid Email Address.";
            } elseif (in_array($record['Email Address *'], $existingEmails)) {
                $errors[] = "Email already in use by another user.";
            }

            if (count($errors) > 0) {
                $record['Error'] = implode(" | ", $errors);
                $invalidRecords[] = ['row' => $row, 'data' => $record];
            } else {
                $validRecords[] = ['row' => $row, 'data' => $record];
                $existingEmpIds[] = $record['Employee ID *'];
                $existingAadhaars[] = $record['Aadhaar Number *'];
                $existingEmails[] = $record['Email Address *'];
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

    private function getExistingEmployeeIds() {
        $stmt = $this->conn->prepare("SELECT employee_id FROM teachers WHERE school_id = ? AND employee_id IS NOT NULL AND employee_id != ''");
        $stmt->execute([$this->school_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    private function getExistingAadhaarNumbers() {
        $stmt = $this->conn->prepare("SELECT aadhaar_card FROM teachers WHERE school_id = ? AND aadhaar_card IS NOT NULL AND aadhaar_card != ''");
        $stmt->execute([$this->school_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    private function getExistingUserEmails() {
        $stmt = $this->conn->prepare("SELECT email FROM users WHERE school_id = ?");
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
                INSERT INTO teachers (
                    school_id, employee_id, first_name, last_name, gender, dob, mobile, email, address, 
                    qualifications, aadhaar_card, status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )
            ");
            
            $userStmt = $this->conn->prepare("
                INSERT INTO users (school_id, name, email, mobile, password, role, status)
                VALUES (?, ?, ?, ?, ?, 'teacher', 'active')
            ");

            foreach ($records as $item) {
                $rec = $item['data'];
                
                // Parse dates safely (can be Excel format or YYYY-MM-DD or DD/MM/YYYY)
                $dob = $this->formatDate($rec['Date of Birth *']);
                
                $address = $rec['Residential Address'] . ', ' . $rec['City'] . ', ' . $rec['State'] . ' - ' . $rec['Pincode'];
                $status = ($rec['Status'] === 'Inactive') ? 'inactive' : 'active';
                $qualifications = $rec['Highest Qualification *'] . ' (' . $rec['Qualification *'] . ')';

                $stmt->execute([
                    $this->school_id, 
                    $rec['Employee ID *'], 
                    $rec['First Name *'], 
                    $rec['Last Name *'], 
                    $rec['Gender *'], 
                    $dob, 
                    $rec['Mobile Number *'], 
                    $rec['Email Address *'], 
                    trim($address, ', -'),
                    $qualifications, 
                    $rec['Aadhaar Number *'],
                    $status
                ]);
                
                $teacherId = $this->conn->lastInsertId();

                // Create Teacher Login
                // Use Temporary Password if provided, else format DOB as ddmmyyyy
                if (!empty($rec['Temporary Password'])) {
                    $plainPass = $rec['Temporary Password'];
                } else {
                    $plainPass = date('dmY', strtotime($dob));
                }
                
                $teacherPassword = password_hash($plainPass, PASSWORD_DEFAULT);
                $fullName = trim($rec['First Name *'] . ' ' . $rec['Last Name *']);
                
                $userStmt->execute([
                    $this->school_id, 
                    $fullName, 
                    $rec['Email Address *'], 
                    $rec['Mobile Number *'], 
                    $teacherPassword
                ]);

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
            return ['status' => 'success', 'message' => "$successCount teachers imported successfully."];
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['status' => 'error', 'message' => 'Import failed: ' . $e->getMessage()];
        }
    }
    
    private function formatDate($dateString) {
        if (is_numeric($dateString)) {
            // Excel date format
            $unixDate = ($dateString - 25569) * 86400;
            return gmdate("Y-m-d", $unixDate);
        }
        $time = strtotime(str_replace('/', '-', $dateString));
        if ($time !== false) {
            return date('Y-m-d', $time);
        }
        return date('Y-m-d'); // fallback
    }

    public function generateErrorExcel($errors) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'Row');
        $sheet->setCellValue('B1', 'Employee ID');
        $sheet->setCellValue('C1', 'Teacher Name');
        $sheet->setCellValue('D1', 'Reason');
        
        $rowNum = 2;
        foreach ($errors as $error) {
            $data = $error['data'];
            $sheet->setCellValue('A' . $rowNum, $error['row']);
            $sheet->setCellValue('B' . $rowNum, $data['Employee ID *'] ?? '');
            $sheet->setCellValue('C' . $rowNum, ($data['First Name *'] ?? '') . ' ' . ($data['Last Name *'] ?? ''));
            $sheet->setCellValue('D' . $rowNum, $data['Error']);
            $rowNum++;
        }
        
        foreach(range('A','D') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Teacher_Import_Errors.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
