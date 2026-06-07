<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS chapters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        subject_id INT,
        chapter_no INT,
        title VARCHAR(255),
        status ENUM('pending', 'ongoing', 'completed') DEFAULT 'pending',
        progress INT DEFAULT 0
    )");
    
    $conn->exec("CREATE TABLE IF NOT EXISTS topics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        chapter_id INT,
        title VARCHAR(255),
        status ENUM('pending', 'completed') DEFAULT 'pending'
    )");

    // Only seed if empty
    $count = $conn->query("SELECT COUNT(*) FROM chapters")->fetchColumn();
    if ($count == 0) {
        $subject_id = 1; // Mathematics

        // Chapter 1
        $conn->exec("INSERT INTO chapters (subject_id, chapter_no, title, status, progress) VALUES ($subject_id, 1, 'Real Numbers', 'completed', 100)");
        $ch1 = $conn->lastInsertId();
        $conn->exec("INSERT INTO topics (chapter_id, title, status) VALUES ($ch1, 'Euclid’s Division Lemma', 'completed'), ($ch1, 'The Fundamental Theorem of Arithmetic', 'completed'), ($ch1, 'Revisiting Irrational Numbers', 'completed'), ($ch1, 'Revisiting Rational Numbers and Their Decimal Expansions', 'completed')");

        // Chapter 2
        $conn->exec("INSERT INTO chapters (subject_id, chapter_no, title, status, progress) VALUES ($subject_id, 2, 'Polynomials', 'completed', 100)");
        $ch2 = $conn->lastInsertId();
        $conn->exec("INSERT INTO topics (chapter_id, title, status) VALUES ($ch2, 'Geometrical Meaning of the Zeroes of a Polynomial', 'completed'), ($ch2, 'Relationship between Zeroes and Coefficients of a Polynomial', 'completed'), ($ch2, 'Division Algorithm for Polynomials', 'completed')");

        // Chapter 3
        $conn->exec("INSERT INTO chapters (subject_id, chapter_no, title, status, progress) VALUES ($subject_id, 3, 'Pair of Linear Equations in Two Variables', 'ongoing', 50)");
        $ch3 = $conn->lastInsertId();
        $conn->exec("INSERT INTO topics (chapter_id, title, status) VALUES ($ch3, 'Graphical Method of Solution of a Pair of Linear Equations', 'completed'), ($ch3, 'Algebraic Methods of Solving a Pair of Linear Equations', 'pending'), ($ch3, 'Substitution Method', 'pending'), ($ch3, 'Elimination Method', 'pending')");

        // Chapter 4
        $conn->exec("INSERT INTO chapters (subject_id, chapter_no, title, status, progress) VALUES ($subject_id, 4, 'Quadratic Equations', 'pending', 0)");
        $ch4 = $conn->lastInsertId();
        $conn->exec("INSERT INTO topics (chapter_id, title, status) VALUES ($ch4, 'Quadratic Equations', 'pending'), ($ch4, 'Solution of a Quadratic Equation by Factorisation', 'pending'), ($ch4, 'Solution of a Quadratic Equation by Completing the Square', 'pending'), ($ch4, 'Nature of Roots', 'pending')");

        echo "Seed data inserted successfully.";
    } else {
        echo "Tables already have data.";
    }
}
