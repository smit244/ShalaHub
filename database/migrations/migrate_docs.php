<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $s = $c->query("SELECT id, school_id, doc_passport, doc_passport_date, doc_aadhar, doc_aadhar_date, doc_lc, doc_lc_date, doc_birth, doc_birth_date FROM students");
    $students = $s->fetchAll(PDO::FETCH_ASSOC);

    $migratedCount = 0;

    foreach ($students as $st) {
        $sid = $st['school_id'];
        $uid = $st['id'];

        $docsToMigrate = [
            ['name' => 'Passport Photo', 'file' => $st['doc_passport'], 'date' => $st['doc_passport_date']],
            ['name' => 'Aadhar Card', 'file' => $st['doc_aadhar'], 'date' => $st['doc_aadhar_date']],
            ['name' => 'Leaving Certificate', 'file' => $st['doc_lc'], 'date' => $st['doc_lc_date']],
            ['name' => 'Birth Certificate', 'file' => $st['doc_birth'], 'date' => $st['doc_birth_date']],
        ];

        foreach ($docsToMigrate as $doc) {
            if (!empty($doc['file'])) {
                // Check if already exists
                $check = $c->prepare("SELECT id FROM documents WHERE user_type='student' AND user_id=:uid AND document_name=:dname");
                $check->execute([':uid' => $uid, ':dname' => $doc['name']]);
                if (!$check->fetch()) {
                    // Insert
                    $ins = $c->prepare("INSERT INTO documents (school_id, user_type, user_id, document_name, file_path, expiry_date, verification_status) VALUES (:sid, 'student', :uid, :dname, :fpath, :exp, 'Verified')");
                    // We assume previously uploaded hardcoded docs are verified by default
                    $ins->execute([
                        ':sid' => $sid,
                        ':uid' => $uid,
                        ':dname' => $doc['name'],
                        ':fpath' => $doc['file'],
                        ':exp' => !empty($doc['date']) ? $doc['date'] : null
                    ]);
                    $migratedCount++;
                }
            }
        }
    }
    echo "Migrated $migratedCount documents successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
