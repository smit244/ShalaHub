<?php
function sendEmail($to, $subject, $message) {
    // આ બેઝિક PHP mail() ફંક્શન નો ઉપયોગ કરે છે.
    // પ્રોડક્શન માટે PHPMailer વાપરવાની ભલામણ કરવામાં આવે છે.
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: <smitmandaliya24@gmail.com>' . "\r\n"; // આ ઈમેલ એડ્રેસ બદલો

    return mail($to, $subject, $message, $headers);
}
?>
