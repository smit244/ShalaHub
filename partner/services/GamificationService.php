<?php
class GamificationService {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Award points to a partner for an action (Lead, Demo, Sale)
     */
    public function awardPoints($partner_id, $action, $points, $description = null, $reference_id = null) {
        try {
            if ($points <= 0) return false;

            // Log points in ledger
            $stmtLedger = $this->conn->prepare("INSERT INTO partner_points_ledger (partner_id, action, points, description, reference_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmtLedger->execute([$partner_id, $action, $points, $description, $reference_id]);

            // Update scores
            $stmtScore = $this->conn->prepare("
                INSERT INTO partner_scores (partner_id, total_points, monthly_points, yearly_points) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                total_points = total_points + VALUES(total_points),
                monthly_points = monthly_points + VALUES(monthly_points),
                yearly_points = yearly_points + VALUES(yearly_points)
            ");
            $stmtScore->execute([$partner_id, $points, $points, $points]);

            return true;
        } catch (Exception $e) {
            error_log("GamificationService Error (awardPoints): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Evaluate partner's level, achievements, and physical/cash rewards based on converted schools.
     */
    public function evaluatePartner($partner_id, $admin_id = null) {
        try {
            // Count total active schools sold by this partner
            $stmtCount = $this->conn->prepare("SELECT COUNT(*) FROM schools WHERE partner_id = ? AND status = 'active'");
            $stmtCount->execute([$partner_id]);
            $total_schools = (int)$stmtCount->fetchColumn();

            // Fetch Partner's current state
            $stmtPartner = $this->conn->prepare("SELECT p.level_id, pl.target_schools as current_target FROM partners p JOIN partner_levels pl ON p.level_id = pl.id WHERE p.id = ?");
            $stmtPartner->execute([$partner_id]);
            $partner = $stmtPartner->fetch(PDO::FETCH_ASSOC);
            
            if (!$partner) return false;
            
            $current_level_id = $partner['level_id'];

            // 1. Evaluate Level Promotion
            $stmtLevels = $this->conn->prepare("SELECT * FROM partner_levels WHERE target_schools <= ? ORDER BY target_schools DESC LIMIT 1");
            $stmtLevels->execute([$total_schools]);
            $eligible_level = $stmtLevels->fetch(PDO::FETCH_ASSOC);

            if ($eligible_level && $eligible_level['id'] != $current_level_id) {
                // Partner has leveled up!
                $new_level_id = $eligible_level['id'];
                
                // Update partner level
                $stmtUpdate = $this->conn->prepare("UPDATE partners SET level_id = ? WHERE id = ?");
                $stmtUpdate->execute([$new_level_id, $partner_id]);
                
                // Log in history
                $reason = "Auto-promoted for reaching $total_schools schools.";
                $stmtHist = $this->conn->prepare("INSERT INTO partner_level_history (partner_id, old_level_id, new_level_id, reason, approved_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmtHist->execute([$partner_id, $current_level_id, $new_level_id, $reason, $admin_id]);

                // Phase 12: Generate Promotion Certificate
                require_once __DIR__ . '/CertificateService.php';
                $certService = new CertificateService($this->conn);
                $certService->generateCertificate($partner_id, 'Promotion', $eligible_level['name'] . ' Partner', $new_level_id);
            }

            // 2. Evaluate Achievements
            $stmtAch = $this->conn->prepare("SELECT id FROM partner_achievements WHERE target_schools <= ?");
            $stmtAch->execute([$total_schools]);
            $eligible_achievements = $stmtAch->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($eligible_achievements)) {
                $placeholders = implode(',', array_fill(0, count($eligible_achievements), '?'));
                $stmtEarned = $this->conn->prepare("SELECT achievement_id FROM partner_earned_achievements WHERE partner_id = ? AND achievement_id IN ($placeholders)");
                $stmtEarned->execute(array_merge([$partner_id], $eligible_achievements));
                $earned = $stmtEarned->fetchAll(PDO::FETCH_COLUMN);

                $to_award = array_diff($eligible_achievements, $earned);
                
                foreach ($to_award as $ach_id) {
                    $stmtAward = $this->conn->prepare("INSERT INTO partner_earned_achievements (partner_id, achievement_id, created_at) VALUES (?, ?, NOW())");
                    $stmtAward->execute([$partner_id, $ach_id]);

                    // Phase 12: Generate Achievement Certificate
                    $stmtAchName = $this->conn->prepare("SELECT name FROM partner_achievements WHERE id = ?");
                    $stmtAchName->execute([$ach_id]);
                    $ach_name = $stmtAchName->fetchColumn();
                    if ($ach_name) {
                        if (!isset($certService)) {
                            require_once __DIR__ . '/CertificateService.php';
                            $certService = new CertificateService($this->conn);
                        }
                        $certService->generateCertificate($partner_id, 'Achievement', $ach_name, $ach_id);
                    }
                }
            }

            // 3. Evaluate Enterprise Rewards (Phase 11)
            $stmtRewards = $this->conn->prepare("SELECT id, reward_type, reward_value FROM reward_configurations WHERE is_active = 1 AND milestone_target <= ?");
            $stmtRewards->execute([$total_schools]);
            $eligible_rewards = $stmtRewards->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($eligible_rewards)) {
                $reward_ids = array_column($eligible_rewards, 'id');
                $placeholders = implode(',', array_fill(0, count($reward_ids), '?'));
                $stmtEarnedR = $this->conn->prepare("SELECT reward_id FROM partner_rewards_history WHERE partner_id = ? AND reward_id IN ($placeholders)");
                $stmtEarnedR->execute(array_merge([$partner_id], $reward_ids));
                $earnedR = $stmtEarnedR->fetchAll(PDO::FETCH_COLUMN);

                foreach ($eligible_rewards as $reward) {
                    if (!in_array($reward['id'], $earnedR)) {
                        // Issue Reward as Pending for manual approval by Super Admin
                        $stmtIssue = $this->conn->prepare("INSERT INTO partner_rewards_history (partner_id, reward_id, status, created_at) VALUES (?, ?, 'Pending', NOW())");
                        $stmtIssue->execute([$partner_id, $reward['id']]);
                    }
                }
            }

            return true;

        } catch (Exception $e) {
            error_log("GamificationService Error (evaluatePartner): " . $e->getMessage());
            return false;
        }
    }
}
