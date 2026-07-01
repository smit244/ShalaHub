<?php
require_once __DIR__ . '/../../config/database.php';

class HostingService {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getSchoolsWithoutHosting() {
        // Get schools that don't have a record in hosting_management
        $stmt = $this->conn->query("
            SELECT id, school_name, school_code 
            FROM schools 
            WHERE id NOT IN (SELECT school_id FROM hosting_management)
            ORDER BY school_name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addHostingToSchool($data) {
        $school_id = $data['school_id'] ?? '';
        $hosting_type = $data['hosting_type'] ?? 'free_subdomain'; // free_subdomain or custom_domain
        $subdomain = strtolower(trim($data['subdomain'] ?? ''));
        $custom_domain = strtolower(trim($data['custom_domain'] ?? ''));

        if (empty($school_id)) {
            throw new Exception("Please select a school.");
        }

        if ($hosting_type === 'free_subdomain' && empty($subdomain)) {
            throw new Exception("Subdomain is required for Free Subdomain hosting.");
        }

        if ($hosting_type === 'custom_domain' && empty($custom_domain)) {
            throw new Exception("Domain is required for Custom Domain hosting.");
        }
        
        $final_subdomain = ($hosting_type === 'free_subdomain') ? $subdomain : null;
        $final_custom = ($hosting_type === 'custom_domain') ? $custom_domain : null;

        try {
            $this->conn->beginTransaction();

            // Verify school exists
            $checkStmt = $this->conn->prepare("SELECT school_name, email FROM schools WHERE id = :id");
            $checkStmt->execute([':id' => $school_id]);
            $school = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$school) {
                throw new Exception("School not found.");
            }
            
            $school_name = $school['school_name'];
            $email = $school['email'];

            // 1. Update schools table with domain info
            $schoolQuery = "UPDATE schools SET subdomain = :sub, custom_domain = :custom WHERE id = :id";
            $schoolStmt = $this->conn->prepare($schoolQuery);
            $schoolStmt->execute([
                ':sub' => $final_subdomain,
                ':custom' => $final_custom,
                ':id' => $school_id
            ]);

            // 2. Create Hosting Management Record
            $dns_status = ($hosting_type === 'free_subdomain') ? 'verified' : 'pending';
            $ssl_status = ($hosting_type === 'free_subdomain') ? 'active' : 'pending';
            $hosting_status = ($hosting_type === 'free_subdomain') ? 'active' : 'pending';
            $deployment_status = 'deployed';
            $initial_log = "[" . date('Y-m-d H:i:s') . "] Initialized hosting configuration for {$school_name}.\n";
            $initial_log .= "[" . date('Y-m-d H:i:s') . "] Hosting Type: {$hosting_type}.\n";
            if ($hosting_type === 'free_subdomain') {
                $initial_log .= "[" . date('Y-m-d H:i:s') . "] Subdomain configured: {$final_subdomain}.schoolos.mandaliyatechnologies.in\n";
                $initial_log .= "[" . date('Y-m-d H:i:s') . "] Auto-provisioned SSL. DNS verified via wildcard.\n";
            } else {
                $initial_log .= "[" . date('Y-m-d H:i:s') . "] Custom domain requested: {$final_custom}\n";
                $initial_log .= "[" . date('Y-m-d H:i:s') . "] Waiting for DNS propagation.\n";
            }

            $hostingQuery = "INSERT INTO hosting_management (school_id, hosting_type, subdomain, custom_domain, ssl_status, hosting_status, dns_status, deployment_status, deployment_logs) VALUES (:sid, :type, :sub, :custom, :ssl, :host_stat, :dns, :dep, :logs)";
            $hostingStmt = $this->conn->prepare($hostingQuery);
            $hostingStmt->execute([
                ':sid' => $school_id,
                ':type' => $hosting_type,
                ':sub' => $final_subdomain,
                ':custom' => $final_custom,
                ':ssl' => $ssl_status,
                ':host_stat' => $hosting_status,
                ':dns' => $dns_status,
                ':dep' => $deployment_status,
                ':logs' => $initial_log
            ]);

            $this->conn->commit();
            
            // Try sending email notification about hosting
            try {
                require_once __DIR__ . '/../../config/smtp.php';
                $subject = "SchoolOS - Hosting Configured";
                $domain_url = ($hosting_type === 'free_subdomain') ? "{$final_subdomain}.schoolos.mandaliyatechnologies.in" : $final_custom;
                $emailBody = "
                    <html>
                    <body style='font-family: Arial, sans-serif;'>
                        <h2>Hello {$school_name},</h2>
                        <p>Your school's hosting has been configured successfully.</p>
                        <p><b>Your Domain:</b> {$domain_url}</p>
                    </body>
                    </html>
                ";
                if(function_exists('sendEmail')) {
                    sendEmail($email, $subject, $emailBody);
                }
            } catch(Exception $e) {
                error_log("HostingService: Email sending failed - " . $e->getMessage());
            }

            return ['success' => true, 'message' => "Hosting configuration applied to '$school_name' successfully."];

        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function getDnsInstructions($domain) {
        // Return standard A and CNAME instructions for custom domains
        $serverIp = $_SERVER['SERVER_ADDR'] ?? '192.168.1.100'; // Defaulting for example
        if ($serverIp === '::1') $serverIp = '127.0.0.1';
        
        return [
            [
                'type' => 'A',
                'host' => '@',
                'value' => $serverIp,
                'status' => 'Pending'
            ],
            [
                'type' => 'CNAME',
                'host' => 'www',
                'value' => $domain,
                'status' => 'Pending'
            ]
        ];
    }
    
    public function getHostingRecords() {
        $stmt = $this->conn->query("
            SELECT h.*, s.school_name, s.email, s.phone 
            FROM hosting_management h 
            JOIN schools s ON h.school_id = s.id 
            ORDER BY h.created_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
