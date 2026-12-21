<?php
/**
 * Professional email validation and helper utilities
 */

/**
 * Validates email syntax. Ownership is confirmed by the verification link.
 * 
 * @param string $email The email to validate
 * @param string &$errorMsg Output parameter for user-friendly error message
 * @return bool True if valid, false otherwise
 */
function validateEmailProfessional($email, &$errorMsg)
{
    $email = trim($email);
    if ($email === '' || strlen($email) > 254 || strpos($email, ' ') !== false) {
        $errorMsg = 'Please enter a valid email address.';
        return false;
    }

    $parts = explode('@', $email);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        $errorMsg = 'Please enter a valid email address.';
        return false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Please enter a valid email address.';
        return false;
    }

    return true;
}

/**
 * Logs the verification email locally and attempts to send via PHP mail.
 * 
 * @param string $email The destination email address
 * @param string $token The verification token
 * @return bool True if successful
 */
function sendVerificationEmailLocal($email, $token)
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/frontend/signup.php'));
    $verifyUrl = $protocol . '://' . $host . rtrim($scriptDirectory, '/') . '/verify.php?token=' . urlencode($token);

    $subject = "Verify Your Account - Nepal Tour and Travel";
    $message = "Hello,\n\nThank you for signing up at Nepal Tour and Travel.\n\n";
    $message .= "Please click the link below to verify your email address and activate your account:\n";
    $message .= $verifyUrl . "\n\n";
    $message .= "Best regards,\nNepal Tour and Travel Team";

    $headers = "From: no-reply@nepaltravel.com\r\n";
    $headers .= "Reply-To: no-reply@nepaltravel.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Log to file for easy local recovery and verification testing
    $logDir = __DIR__;
    $logFile = $logDir . '/verification_emails.log';
    
    $logContent = "================================================\n";
    $logContent .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $logContent .= "To: " . $email . "\n";
    $logContent .= "Subject: " . $subject . "\n";
    $logContent .= "Message:\n" . $message . "\n";
    $logContent .= "================================================\n\n";

    if (file_put_contents($logFile, $logContent, FILE_APPEND | LOCK_EX) === false) {
        error_log('Unable to write verification email log.');
    }

    return mail($email, $subject, $message, $headers);
}

/**
 * Logs the password reset request locally and attempts to send via PHP mail.
 */
function sendPasswordResetEmailLocal($email, $token)
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $resetUrl = $protocol . '://' . $host . '/Major-project/frontend/reset_password.php?token=' . urlencode($token);

    $subject = 'Reset Your Password - Nepal Tour and Travel';
    $message = "Hello,\n\nWe received a request to reset the password for your Nepal Tour and Travel account.\n\n";
    $message .= "Use the link below to choose a new password:\n" . $resetUrl . "\n\n";
    $message .= "If you did not request this, you can ignore this email.\n\nBest regards,\nNepal Tour and Travel Team";

    $headers = "From: no-reply@nepaltravel.com\r\n";
    $headers .= "Reply-To: no-reply@nepaltravel.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $logDir = __DIR__;
    $logFile = $logDir . '/password_reset_emails.log';
    $logContent = "================================================\n";
    $logContent .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $logContent .= "To: " . $email . "\n";
    $logContent .= "Subject: " . $subject . "\n";
    $logContent .= "Reset link: " . $resetUrl . "\n";
    $logContent .= "================================================\n\n";

    file_put_contents($logFile, $logContent, FILE_APPEND);
    @mail($email, $subject, $message, $headers);

    return true;
}
