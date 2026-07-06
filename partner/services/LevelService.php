<?php
class LevelService {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Evaluate partner's level and achievements based on converted schools.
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
            // Find the highest level they qualify for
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
                
                // Optional: Timeline notification for dashboard
            }

            // 2. Evaluate Achievements
            $stmtAch = $this->conn->prepare("SELECT id FROM partner_achievements WHERE target_schools <= ?");
            $stmtAch->execute([$total_schools]);
            $eligible_achievements = $stmtAch->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($eligible_achievements)) {
                $placeholders = implode(',', array_fill(0, count($eligible_achievements), '?'));
                // Check which ones they ALREADY have
                $stmtEarned = $this->conn->prepare("SELECT achievement_id FROM partner_earned_achievements WHERE partner_id = ? AND achievement_id IN ($placeholders)");
                $stmtEarned->execute(array_merge([$partner_id], $eligible_achievements));
                $earned = $stmtEarned->fetchAll(PDO::FETCH_COLUMN);

                $to_award = array_diff($eligible_achievements, $earned);
                
                foreach ($to_award as $ach_id) {
                    $stmtAward = $this->conn->prepare("INSERT INTO partner_earned_achievements (partner_id, achievement_id, created_at) VALUES (?, ?, NOW())");
                    $stmtAward->execute([$partner_id, $ach_id]);
                }
            }

            return true;

        } catch (Exception $e) {
            // Log error silently, gamification failure shouldn't crash the main transaction completely if possible.
            error_log("LevelService Error: " . $e->getMessage());
            return false;
        }
    }
}
