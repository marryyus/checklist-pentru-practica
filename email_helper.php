<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

function trimiteEmailContNou($toEmail, $toName, $plainPassword) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';   
        $mail->SMTPAuth   = true;
        $mail->Username   = '';   
        $mail->Password   = ''; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('', 'F&B Checklist');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(false); 
        $mail->Subject = 'Cont nou F&B Checklist';
        $body  = "Salut, $toName,\n\n";
        $body .= "Ți-am creat un cont în aplicația F&B Checklist.\n";
        $body .= "Datele tale de conectare sunt:\n";
        $body .= "Email: $toEmail\n";
        $body .= "Parola: $plainPassword\n\n";
        $body .= "Te poți conecta aici: \n";
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
