<?php
require "d:/xammp/htdocs/SchoolOS/config/database.php";

$sqls = [
    "CREATE TABLE IF NOT EXISTS `qb_questions` (
        `id` varchar(36) NOT NULL,
        `school_id` int(11) NOT NULL,
        `board` varchar(50) DEFAULT NULL,
        `medium` varchar(50) DEFAULT NULL,
        `class_id` int(11) DEFAULT NULL,
        `subject_id` int(11) DEFAULT NULL,
        `chapter_id` int(11) DEFAULT NULL,
        `topic_id` int(11) DEFAULT NULL,
        `question_type` enum('MCQ','TrueFalse','FillInBlank','MatchFollowing','VeryShort','Short','Long','CaseStudy','Diagram','Programming') NOT NULL DEFAULT 'MCQ',
        `difficulty_level` enum('Easy','Medium','Hard') DEFAULT 'Medium',
        `bloom_level` enum('Remember','Understand','Apply','Analyze','Evaluate','Create') DEFAULT 'Remember',
        `marks` decimal(5,2) DEFAULT 1.00,
        `expected_time_mins` int(11) DEFAULT 1,
        `content` longtext NOT NULL,
        `explanation` longtext DEFAULT NULL,
        `hints` text DEFAULT NULL,
        `status` enum('Draft','PendingReview','Published','Archived') DEFAULT 'Draft',
        `visibility` enum('Private','SchoolPublic','GlobalPublic') DEFAULT 'Private',
        `created_by` int(11) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        `deleted_at` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_school` (`school_id`),
        KEY `idx_curriculum` (`class_id`, `subject_id`, `chapter_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

    "CREATE TABLE IF NOT EXISTS `qb_mcq_options` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `question_id` varchar(36) NOT NULL,
        `option_text` text NOT NULL,
        `is_correct` tinyint(1) DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `idx_question` (`question_id`),
        CONSTRAINT `fk_mcq_question` FOREIGN KEY (`question_id`) REFERENCES `qb_questions` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

    "CREATE TABLE IF NOT EXISTS `qb_question_attachments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `question_id` varchar(36) NOT NULL,
        `file_path` varchar(255) NOT NULL,
        `file_type` varchar(50) DEFAULT NULL,
        `file_size` int(11) DEFAULT 0,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_question` (`question_id`),
        CONSTRAINT `fk_att_question` FOREIGN KEY (`question_id`) REFERENCES `qb_questions` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

    "CREATE TABLE IF NOT EXISTS `qb_question_tags` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `question_id` varchar(36) NOT NULL,
        `tag_name` varchar(100) NOT NULL,
        `tag_type` enum('Keyword','LearningOutcome','CO','PO') DEFAULT 'Keyword',
        PRIMARY KEY (`id`),
        KEY `idx_question` (`question_id`),
        KEY `idx_tag` (`tag_name`),
        CONSTRAINT `fk_tag_question` FOREIGN KEY (`question_id`) REFERENCES `qb_questions` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

    "CREATE TABLE IF NOT EXISTS `qb_audit_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `question_id` varchar(36) NOT NULL,
        `action` varchar(100) NOT NULL,
        `performed_by` int(11) DEFAULT NULL,
        `old_data` longtext DEFAULT NULL,
        `new_data` longtext DEFAULT NULL,
        `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_question` (`question_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
];

foreach ($sqls as $sql) {
    if ($conn->query($sql)) {
        echo "Success\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
?>
