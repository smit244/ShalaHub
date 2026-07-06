<?php
class WalletService {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Credit or Debit the partner wallet and log the transaction.
     * 
     * @param int $partner_id
     * @param string $type 'Credit' or 'Debit'
     * @param string $transaction_type 'Commission', 'Withdrawal', 'Adjustment', etc.
     * @param float $amount The amount to add or remove
     * @param string $description Reason for transaction
     * @param int|null $reference_id ID linking to commission or withdrawal
     * @return float New balance
     */
    public function logTransaction($partner_id, $type, $transaction_type, $amount, $description, $reference_id = null) {
        // We assume this is called inside a DB transaction by the controller
        $amount = abs((float)$amount); // Ensure amount is positive
        
        // 1. Lock the partner row for update to prevent race conditions
        $stmtLock = $this->conn->prepare("SELECT wallet_balance FROM partners WHERE id = ? FOR UPDATE");
        $stmtLock->execute([$partner_id]);
        $partner = $stmtLock->fetch(PDO::FETCH_ASSOC);
        
        if (!$partner) {
            throw new Exception("Partner not found.");
        }
        
        $current_balance = (float)$partner['wallet_balance'];
        
        // 2. Calculate new balance
        if ($type === 'Credit') {
            $new_balance = $current_balance + $amount;
        } else if ($type === 'Debit') {
            if ($current_balance < $amount && $transaction_type === 'Withdrawal') {
                throw new Exception("Insufficient wallet balance.");
            }
            $new_balance = $current_balance - $amount;
        } else {
            throw new Exception("Invalid transaction type (must be Credit or Debit).");
        }
        
        // 3. Update Partner Wallet
        $stmtUpdate = $this->conn->prepare("UPDATE partners SET wallet_balance = ? WHERE id = ?");
        $stmtUpdate->execute([$new_balance, $partner_id]);
        
        // 4. Insert Immutable Ledger Record
        $stmtLog = $this->conn->prepare("
            INSERT INTO partner_wallet_transactions 
            (partner_id, type, transaction_type, reference_id, amount, balance_after, description, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtLog->execute([
            $partner_id,
            $type,
            $transaction_type,
            $reference_id,
            $amount,
            $new_balance,
            $description
        ]);
        
        return $new_balance;
    }
}
