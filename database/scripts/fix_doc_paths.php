<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $s = $c->query("SELECT id, file_path FROM documents");
    $docs = $s->fetchAll(PDO::FETCH_ASSOC);

    $updated = 0;
    foreach ($docs as $doc) {
        $path = $doc['file_path'];
        // Check if path contains 'uploads/documents/'
        if (strpos($path, 'uploads/documents/') === 0) {
            $newPath = substr($path, strlen('uploads/documents/'));
            $u = $c->prepare("UPDATE documents SET file_path = :npath WHERE id = :id");
            $u->execute([':npath' => $newPath, ':id' => $doc['id']]);
            $updated++;
        }
        // Also check if it starts with 'uploads/' without documents
        elseif (strpos($path, 'uploads/') === 0) {
            // For example 'uploads/passport_123.png' -> just 'passport_123.png'
            $newPath = basename($path);
            $u = $c->prepare("UPDATE documents SET file_path = :npath WHERE id = :id");
            $u->execute([':npath' => $newPath, ':id' => $doc['id']]);
            $updated++;
        }
    }
    
    echo "Fixed $updated document paths.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
