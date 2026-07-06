<?php
class CertificateService {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Generate a new certificate for a partner
     */
    public function generateCertificate($partner_id, $type, $title, $reference_id = null) {
        try {
            // Check if certificate already exists to prevent duplicates for specific references
            if ($reference_id) {
                $stmtCheck = $this->conn->prepare("SELECT id FROM partner_certificates WHERE partner_id = ? AND type = ? AND reference_id = ?");
                $stmtCheck->execute([$partner_id, $type, $reference_id]);
                if ($stmtCheck->fetchColumn()) {
                    return false; // Already generated
                }
            } elseif ($type === 'Welcome') {
                $stmtCheck = $this->conn->prepare("SELECT id FROM partner_certificates WHERE partner_id = ? AND type = 'Welcome'");
                $stmtCheck->execute([$partner_id]);
                if ($stmtCheck->fetchColumn()) {
                    return false; 
                }
            }

            // Generate unique certificate number: CERT-YYYY-HEX
            $year = date('Y');
            $hex = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
            $cert_number = "CERT-{$year}-{$partner_id}-{$hex}";

            $stmt = $this->conn->prepare("
                INSERT INTO partner_certificates (partner_id, certificate_number, type, title, reference_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$partner_id, $cert_number, $type, $title, $reference_id]);

            return $cert_number;
        } catch (Exception $e) {
            error_log("CertificateService Error: " . $e->getMessage());
            return false;
        }
    }
}
