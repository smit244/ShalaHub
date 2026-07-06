<?php
/**
 * AnalyticsService - Enterprise Analytics & Reports Module
 * Handles complex aggregations and data formatting for Partner and Super Admin Dashboards.
 */

class AnalyticsService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * ==========================================
     * PARTNER ANALYTICS
     * ==========================================
     */

    public function getPartnerWidgets($partner_id, $date_start = null, $date_end = null) {
        $dateFilter = "";
        $params = [':partner_id' => $partner_id];
        
        if ($date_start && $date_end) {
            $dateFilter = " AND created_at BETWEEN :start AND :end";
            $params[':start'] = $date_start . ' 00:00:00';
            $params[':end'] = $date_end . ' 23:59:59';
        }

        // 1. Leads Stats
        $stmt = $this->pdo->prepare("SELECT 
            COUNT(id) as total_leads,
            SUM(CASE WHEN status IN ('Demo Scheduled', 'Demo Completed', 'Proposal Sent', 'Negotiation', 'Won') THEN 1 ELSE 0 END) as qualified_leads,
            SUM(CASE WHEN status = 'Demo Scheduled' THEN 1 ELSE 0 END) as demo_scheduled,
            SUM(CASE WHEN status = 'Demo Completed' THEN 1 ELSE 0 END) as demo_completed,
            SUM(CASE WHEN status = 'Won' THEN 1 ELSE 0 END) as won_leads
            FROM partner_leads 
            WHERE partner_id = :partner_id $dateFilter");
        $stmt->execute($params);
        $leadStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Revenue & Commission
        $stmt = $this->pdo->prepare("SELECT 
            IFNULL(SUM(net_amount), 0) as commission_earned
            FROM partner_commissions 
            WHERE partner_id = :partner_id AND status = 'Approved' $dateFilter");
        $stmt->execute($params);
        $commissionStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // 3. Wallet Balance
        $stmt = $this->pdo->prepare("SELECT wallet_balance FROM partners WHERE id = :partner_id");
        $stmt->execute([':partner_id' => $partner_id]);
        $wallet = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_leads' => $leadStats['total_leads'] ?? 0,
            'qualified_leads' => $leadStats['qualified_leads'] ?? 0,
            'demo_scheduled' => $leadStats['demo_scheduled'] ?? 0,
            'demo_completed' => $leadStats['demo_completed'] ?? 0,
            'won_leads' => $leadStats['won_leads'] ?? 0,
            'conversion_rate' => ($leadStats['total_leads'] > 0) ? round(($leadStats['won_leads'] / $leadStats['total_leads']) * 100, 1) : 0,
            'commission_earned' => $commissionStats['commission_earned'],
            'wallet_balance' => $wallet['wallet_balance'] ?? 0
        ];
    }

    public function getPartnerLeadFunnel($partner_id, $date_start = null, $date_end = null) {
        $dateFilter = "";
        $params = [':partner_id' => $partner_id];
        
        if ($date_start && $date_end) {
            $dateFilter = " AND created_at BETWEEN :start AND :end";
            $params[':start'] = $date_start . ' 00:00:00';
            $params[':end'] = $date_end . ' 23:59:59';
        }

        $stmt = $this->pdo->prepare("SELECT status, COUNT(*) as count 
            FROM partner_leads 
            WHERE partner_id = :partner_id $dateFilter 
            GROUP BY status
            ORDER BY FIELD(status, 'New', 'Contacted', 'Interested', 'Demo Scheduled', 'Demo Completed', 'Proposal Sent', 'Negotiation', 'Won', 'Lost', 'Inactive', 'Waiting')");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnerSalesTrend($partner_id, $months = 6) {
        $stmt = $this->pdo->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%b %Y') as month,
                COUNT(id) as total_sales
            FROM partner_leads
            WHERE partner_id = :partner_id 
              AND status = 'Won'
              AND created_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY created_at ASC
        ");
        $stmt->bindValue(':partner_id', $partner_id, PDO::PARAM_INT);
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnerCommissionTrend($partner_id, $months = 6) {
        $stmt = $this->pdo->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%b %Y') as month,
                SUM(net_amount) as total_commission
            FROM partner_commissions
            WHERE partner_id = :partner_id 
              AND status = 'Approved'
              AND created_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY created_at ASC
        ");
        $stmt->bindValue(':partner_id', $partner_id, PDO::PARAM_INT);
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ==========================================
     * SUPER ADMIN ANALYTICS
     * ==========================================
     */

    public function getSuperAdminWidgets($date_start = null, $date_end = null) {
        $dateFilterPartners = "";
        $dateFilterCommissions = "";
        $paramsPartners = [];
        $paramsCommissions = [];
        
        if ($date_start && $date_end) {
            $dateFilterPartners = " WHERE created_at BETWEEN :start AND :end";
            $dateFilterCommissions = " AND created_at BETWEEN :start AND :end";
            $paramsPartners[':start'] = $date_start . ' 00:00:00';
            $paramsPartners[':end'] = $date_end . ' 23:59:59';
            $paramsCommissions = $paramsPartners;
        }

        // 1. Partners Stats
        $stmt = $this->pdo->prepare("SELECT 
            COUNT(id) as total_partners,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_partners,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_partners
            FROM partners $dateFilterPartners");
        $stmt->execute($paramsPartners);
        $partnerStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Schools Added
        $stmt = $this->pdo->prepare("SELECT COUNT(id) as total_schools FROM schools WHERE partner_id IS NOT NULL");
        $stmt->execute();
        $schoolStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // 3. Commission Paid
        $stmt = $this->pdo->prepare("SELECT IFNULL(SUM(net_amount), 0) as commission_paid FROM partner_commissions WHERE status = 'Paid' $dateFilterCommissions");
        $stmt->execute($paramsCommissions);
        $commissionStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // 4. Revenue Generated (Approximated from leads 'Won')
        $stmt = $this->pdo->prepare("SELECT COUNT(id) as won_leads FROM partner_leads WHERE status = 'Won'");
        $stmt->execute();
        $revenueStats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_partners' => $partnerStats['total_partners'] ?? 0,
            'active_partners' => $partnerStats['active_partners'] ?? 0,
            'pending_partners' => $partnerStats['pending_partners'] ?? 0,
            'total_schools' => $schoolStats['total_schools'] ?? 0,
            'commission_paid' => $commissionStats['commission_paid'],
            'won_leads' => $revenueStats['won_leads'] ?? 0
        ];
    }

    public function getSuperAdminPartnerGrowth($months = 12) {
        $stmt = $this->pdo->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%b %Y') as month,
                COUNT(id) as new_partners
            FROM partners
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY created_at ASC
        ");
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSuperAdminTopPartners($limit = 5) {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.company_name, 
                p.partner_id as code,
                COUNT(l.id) as won_leads
            FROM partners p
            LEFT JOIN partner_leads l ON p.id = l.partner_id AND l.status = 'Won'
            WHERE p.status = 'active'
            GROUP BY p.id
            ORDER BY won_leads DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSuperAdminRevenueCommissionTrend($months = 6) {
        // Since we don't have a direct "revenue" field strictly tracked in a single table, 
        // we'll track commission approved vs commission paid as a proxy for financial trend, 
        // or we could track leads Won over time. We will track Total Commission Paid.
        $stmt = $this->pdo->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%b %Y') as month,
                SUM(CASE WHEN status IN ('Approved', 'Paid') THEN net_amount ELSE 0 END) as approved_commission,
                SUM(CASE WHEN status = 'Paid' THEN net_amount ELSE 0 END) as paid_commission
            FROM partner_commissions
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY created_at ASC
        ");
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
