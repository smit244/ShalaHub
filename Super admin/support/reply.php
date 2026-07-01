<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticket_id = $_POST['ticket_id'] ?? 0;
    $message = trim($_POST['message'] ?? '');
    $admin_id = $_SESSION['admin_id'];

    if (empty($message)) {
        $_SESSION['error'] = "Reply message cannot be empty.";
        header("Location: view.php?id=$ticket_id");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        // Ensure ticket is not closed
        $checkQuery = "SELECT status FROM support_tickets WHERE id = :id";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bindParam(':id', $ticket_id);
        $checkStmt->execute();
        $ticket = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($ticket && $ticket['status'] == 'closed') {
            $_SESSION['error'] = "Cannot reply to a closed ticket.";
            header("Location: view.php?id=$ticket_id");
            exit;
        }

        // Insert reply
        $query = "INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) 
                  VALUES (:ticket_id, 'admin', :sender_id, :message)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':ticket_id', $ticket_id);
        $stmt->bindParam(':sender_id', $admin_id);
        $stmt->bindParam(':message', $message);
        $stmt->execute();
        
        // Update ticket status to 'pending' (waiting on school response)
        // or just leave it. Usually, when admin replies, status could go to "pending" or stay "open".
        // Let's update it to 'open' if it was 'pending' ? Actually let's just leave the status or change to pending to signify "waiting on school". 
        // We will just keep it as is, but you can change it if you want.
        
        $_SESSION['success'] = "Reply sent successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to send reply: " . $e->getMessage();
    }
    
    header("Location: view.php?id=$ticket_id");
    exit;
}

header("Location: index.php");
exit;
?>
