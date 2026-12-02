
<?php

require_once __DIR__ . '/app/includes/mailer.php';

$recipient = 'jannamaebarcena@gmail.com';

$sent = send_email(
    $recipient,
    'JDDJR Test User',
    'JDDJR Connect - Email Test',
    '
        <h2>Hello!</h2>
        <p>This is a test email from JDDJR Connect.</p>
        <p>Your Gmail email notification setup is working!</p>
    '
);

if ($sent) {
    echo "SUCCESS! Email sent. Please check your inbox.";
} else {
    echo "FAILED! Please check your Gmail and SMTP configuration.";
}
