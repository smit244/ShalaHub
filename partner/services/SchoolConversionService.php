<?php
class SchoolConversionService {
    private $conn;
    private $partner_id;
    private $user_id; // Partner User ID for timeline logging

    public function __construct($conn, $partner_id, $user_id) {
        $this->conn = $conn;
        $this->partner_id = $partner_id;
        $this->user_id = $user_id;
    }

    public function convertLead($lead_id, $data) {
        try {
            $this->conn->beginTransaction();

            // 1. Verify Lead belongs to partner and is not already converted
            $stmt = $this->conn->prepare("SELECT * FROM partner_leads WHERE id = ? AND partner_id = ?");
            $stmt->execute([$lead_id, $this->partner_id]);
            $lead = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$lead) {
                throw new Exception("Lead not found.");
            }
            if ($lead['status'] === 'Converted' || $lead['converted_school_id']) {
                throw new Exception("This lead has already been converted.");
            }

            // 2. Duplicate Checks
            $stmtCode = $this->conn->prepare("SELECT id FROM schools WHERE school_code = ?");
            $stmtCode->execute([$data['school_code']]);
            if ($stmtCode->fetch()) {
                throw new Exception("School code already exists.");
            }

            $stmtEmail = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmtEmail->execute([$data['admin_email']]);
            if ($stmtEmail->fetch()) {
                throw new Exception("Admin email already exists in the system.");
            }

            // 3. Create School
            $stmtSchool = $this->conn->prepare("
                INSERT INTO schools (partner_id, school_name, institution_type, school_code, email, phone, address, status, created_at)
                VALUES (?, ?, 'school', ?, ?, ?, ?, 'active', NOW())
            ");
            $stmtSchool->execute([
                $this->partner_id,
                $data['school_name'],
                $data['school_code'],
                $data['admin_email'],
                $data['admin_mobile'],
                $lead['address'] ?? ''
            ]);
            $school_id = $this->conn->lastInsertId();

            // 4. Create School Admin User
            $defaultPassword = password_hash('Password@123', PASSWORD_DEFAULT);
            $stmtUser = $this->conn->prepare("
                INSERT INTO users (school_id, role, name, email, mobile, password, status, created_at)
                VALUES (?, 'school_admin', ?, ?, ?, ?, 'active', NOW())
            ");
            $stmtUser->execute([
                $school_id,
                $lead['principal_name'] ?: ($lead['contact_person'] ?: 'Admin'),
                $data['admin_email'],
                $data['admin_mobile'],
                $defaultPassword
            ]);

            // 5. Create Subscription
            $stmtSub = $this->conn->prepare("
                INSERT INTO subscriptions (school_id, plan_name, student_capacity, start_date, end_date, amount, gateway_name, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmtSub->execute([
                $school_id,
                $data['plan_name'],
                $data['student_capacity'],
                $data['start_date'],
                $data['end_date'],
                $data['amount'],
                $data['gateway_name']
            ]);

            $subscription_id = $this->conn->lastInsertId();

            // 6. Generate Commission (Phase 8 Enterprise Logic)
            // Fetch partner level commission rate
            $stmtLevel = $this->conn->prepare("
                SELECT pl.commission_percent 
                FROM partners p 
                JOIN partner_levels pl ON p.level_id = pl.id 
                WHERE p.id = ?
            ");
            $stmtLevel->execute([$this->partner_id]);
            $level = $stmtLevel->fetch(PDO::FETCH_ASSOC);
            $commission_percent = $level['commission_percent'] ?? 10;
            
            // Fetch Global Commission Settings
            $stmtSettings = $this->conn->prepare("SELECT * FROM partner_commission_settings LIMIT 1");
            $stmtSettings->execute();
            $settings = $stmtSettings->fetch(PDO::FETCH_ASSOC) ?: ['auto_approve' => 0, 'default_tds_percent' => 0.00];

            $gross_amount = ($data['amount'] * $commission_percent) / 100;
            $tax_amount = ($gross_amount * $settings['default_tds_percent']) / 100;
            $net_amount = $gross_amount - $tax_amount;
            
            $commission_status = $settings['auto_approve'] ? 'Approved' : 'Pending';

            $stmtComm = $this->conn->prepare("
                INSERT INTO partner_commissions (partner_id, school_id, lead_id, subscription_id, commission_type, amount, commission_percent, tax_amount, net_amount, status, description)
                VALUES (?, ?, ?, ?, 'Subscription', ?, ?, ?, ?, ?, ?)
            ");
            $desc = "Subscription Commission for " . $data['school_name'];
            $stmtComm->execute([
                $this->partner_id,
                $school_id,
                $lead_id,
                $subscription_id,
                $gross_amount,
                $commission_percent,
                $tax_amount,
                $net_amount,
                $commission_status,
                $desc
            ]);

            // 7. Update Wallet (Only if Auto Approved)
            if ($commission_status === 'Approved') {
                require_once __DIR__ . '/WalletService.php';
                $walletService = new WalletService($this->conn);
                $walletService->logTransaction(
                    $this->partner_id,
                    'Credit',
                    'Commission',
                    $net_amount,
                    $desc,
                    $this->conn->lastInsertId() // commission_id
                );
            }

            // 8. Update Lead Status
            $stmtUpdateLead = $this->conn->prepare("
                UPDATE partner_leads 
                SET status = 'Converted', converted_school_id = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmtUpdateLead->execute([$school_id, $lead_id]);

            // 8.5 Evaluate Partner Level & Gamification (Phase 10 & 11)
            require_once __DIR__ . '/GamificationService.php';
            $gamificationService = new GamificationService($this->conn);
            $gamificationService->evaluatePartner($this->partner_id, $this->user_id);
            $gamificationService->awardPoints($this->partner_id, 'Sale', 500, 'School Conversion', $school_id);

            // 9. Timeline Entry
            $msgStatus = $commission_status === 'Approved' ? 'added to your wallet.' : 'pending approval.';
            $this->logTimeline($lead_id, 'Status Changed', "Lead converted to Customer. School created: {$data['school_name']}. Commission: ₹{$gross_amount}", $this->user_id);

            // Send Email Notifications
            require_once __DIR__ . '/PartnerEmailService.php';
            $emailService = new PartnerEmailService($this->conn);
            $emailService->sendLeadConvertedEmail($this->partner_id, $data['school_name']);
            if ($commission_status === 'Approved') {
                $emailService->sendCommissionApprovedEmail($this->partner_id, $net_amount, $data['school_name']);
            }

            $this->conn->commit();
            return [
                'success' => true, 
                'message' => "Lead converted successfully! School ID: $school_id. Commission ₹$gross_amount is $msgStatus"
            ];

        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function logTimeline($lead_id, $type, $description, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO partner_lead_timeline (lead_id, activity_type, description, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$lead_id, $type, $description, $user_id]);
    }
}
