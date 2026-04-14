<?php
// includes/email.php
// Basic email notification system

/**
 * Send booking confirmation email
 */
function sendBookingConfirmationEmail(string $email, array $booking): bool {
    $subject = "SmartSeat - Booking Confirmation Required";
    $message = "
    <html>
    <head>
        <title>SmartSeat Booking Confirmation</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #4f7fff; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .booking-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .btn { display: inline-block; background: #4f7fff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🏢 SmartSeat</h1>
                <p>Booking Confirmation Required</p>
            </div>
            <div class='content'>
                <p>Hello {$booking['employee_name']},</p>
                <p>You have requested to book a seat. Please confirm your booking within 15 minutes:</p>
                
                <div class='booking-details'>
                    <h3>Booking Details:</h3>
                    <p><strong>Seat:</strong> {$booking['seat_label']}</p>
                    <p><strong>Zone:</strong> {$booking['floor_zone']}</p>
                    <p><strong>Date:</strong> " . date('F j, Y', strtotime($booking['date'])) . "</p>
                    <p><strong>Expires:</strong> " . date('g:i A', strtotime($booking['expires_at'])) . "</p>
                </div>
                
                <p style='text-align: center; margin: 20px 0;'>
                    <a href='" . getBaseUrl() . "/api/confirm-booking.php?token={$booking['confirmation_token']}' class='btn'>
                        Confirm Booking
                    </a>
                </p>
                
                <p><small>If you didn't request this booking, you can safely ignore this email.</small></p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 SmartSeat. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($email, $subject, $message);
}

/**
 * Send booking confirmed email
 */
function sendBookingConfirmedEmail(string $email, array $booking): bool {
    $subject = "SmartSeat - Booking Confirmed";
    $message = "
    <html>
    <head>
        <title>SmartSeat Booking Confirmed</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #22d3a0; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .booking-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🏢 SmartSeat</h1>
                <p>Booking Confirmed!</p>
            </div>
            <div class='content'>
                <p>Hello {$booking['employee_name']},</p>
                <p>Your seat booking has been confirmed:</p>
                
                <div class='booking-details'>
                    <h3>Confirmed Booking:</h3>
                    <p><strong>Seat:</strong> {$booking['seat_label']}</p>
                    <p><strong>Zone:</strong> {$booking['floor_zone']}</p>
                    <p><strong>Date:</strong> " . date('F j, Y', strtotime($booking['date'])) . "</p>
                    <p><strong>Status:</strong> ✅ Confirmed</p>
                </div>
                
                <p>Please arrive on time and enjoy your workspace!</p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 SmartSeat. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($email, $subject, $message);
}

/**
 * Send password reset email
 */
function sendPasswordResetEmail(string $email, string $token): bool {
    $subject = "SmartSeat - Password Reset";
    $resetLink = getBaseUrl() . "/reset-password.html?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>SmartSeat Password Reset</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f59e0b; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .btn { display: inline-block; background: #f59e0b; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🏢 SmartSeat</h1>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <p>Hello,</p>
                <p>You requested to reset your password. Click the link below to reset it:</p>
                
                <p style='text-align: center; margin: 20px 0;'>
                    <a href='{$resetLink}' class='btn'>Reset Password</a>
                </p>
                
                <p><strong>Important:</strong></p>
                <ul>
                    <li>This link will expire in 1 hour</li>
                    <li>If you didn't request this, please ignore this email</li>
                    <li>For security, never share this link with anyone</li>
                </ul>
            </div>
            <div class='footer'>
                <p>&copy; 2025 SmartSeat. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($email, $subject, $message);
}

/**
 * Generic email sender
 */
function sendEmail(string $to, string $subject, string $message): bool {
    // For demo purposes, we'll log the email instead of actually sending
    // In production, you would use PHPMailer, SendGrid, or similar service
    
    $logFile = __DIR__ . '/../logs/email.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'to' => $to,
        'subject' => $subject,
        'message' => $message
    ];
    
    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    
    // In production, replace this with actual email sending:
    // $headers = "MIME-Version: 1.0" . "\r\n";
    // $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    // $headers .= 'From: noreply@smartseat.com' . "\r\n";
    // return mail($to, $subject, $message, $headers);
    
    return true; // For demo purposes, always return true
}

/**
 * Get base URL for the application
 */
function getBaseUrl(): string {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return "$protocol://$host";
}
