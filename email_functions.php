<?php
// email_functions.php

/**
 * Send confirmation email to user who submitted contact form
 */
function sendContactConfirmationEmail($to_email, $to_name, $subject, $message_id) {
    try {
        $email_subject = "UEP Lost & Found Hub - Contact Form Received";
        
        $email_body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #4a90e2 0%, #9d6bff 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .footer { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
                .ticket-id { background: #e6f7ff; padding: 10px; border-radius: 5px; font-weight: bold; text-align: center; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>UEP Lost & Found Hub</h2>
                    <p>Contact Form Confirmation</p>
                </div>
                <div class='content'>
                    <h3>Hello {$to_name},</h3>
                    <p>Thank you for contacting the UEP Lost & Found Hub. We have received your message and our team will review it shortly.</p>
                    
                    <div class='ticket-id'>
                        Reference ID: CT{$message_id}
                    </div>
                    
                    <p><strong>Here's what happens next:</strong></p>
                    <ul>
                        <li>Our team will review your message within 24-48 hours</li>
                        <li>We'll send you a response to this email address</li>
                        <li>If you marked your message as urgent, it will be prioritized</li>
                    </ul>
                    
                    <p><strong>Need immediate assistance?</strong><br>
                    Contact Campus Security: (123) 456-7890</p>
                    
                    <p>Best regards,<br>
                    <strong>UEP Lost & Found Hub Team</strong></p>
                </div>
                <div class='footer'>
                    <p>This is an automated message. Please do not reply to this email.</p>
                    <p>&copy; " . date('Y') . " University of Example. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // In production, you would use PHPMailer, SwiftMailer, or mail() function
        // For now, we'll simulate sending email
        // mail($to_email, $email_subject, $email_body, $headers);
        
        error_log("Email confirmation sent to: {$to_email} - Ticket ID: CT{$message_id}");
        return true;
        
    } catch (Exception $e) {
        error_log("Error sending confirmation email: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify admin about new urgent contact message
 */
function notifyAdminUrgentContact($message_id, $name, $email, $subject) {
    try {
        $admin_email = "admin@uep.edu.ph"; // Should be from config
        
        $email_subject = "🚨 URGENT: New Contact Message - Ticket CT{$message_id}";
        
        $email_body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .urgent { background-color: #fff0f0; border-left: 5px solid #ff6b6b; padding: 15px; }
                .info { background-color: #f0f8ff; padding: 10px; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='urgent'>
                <h2>🚨 URGENT CONTACT MESSAGE</h2>
                <p>A new urgent contact message requires immediate attention.</p>
            </div>
            
            <div class='info'>
                <p><strong>Ticket ID:</strong> CT{$message_id}</p>
                <p><strong>From:</strong> {$name} ({$email})</p>
                <p><strong>Subject:</strong> {$subject}</p>
                <p><strong>Received:</strong> " . date('Y-m-d H:i:s') . "</p>
            </div>
            
            <p><a href='http://localhost/UepLostandFoundHub/admin_contact.php?id={$message_id}'>View Message in Admin Panel</a></p>
        </body>
        </html>
        ";
        
        // In production: mail($admin_email, $email_subject, $email_body, $headers);
        error_log("Urgent admin notification sent for Ticket CT{$message_id}");
        return true;
        
    } catch (Exception $e) {
        error_log("Error sending urgent admin notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify admin about new regular contact message
 */
function notifyAdminNewContact($message_id, $name, $email, $subject) {
    try {
        $admin_email = "admin@uep.edu.ph";
        
        $email_subject = "New Contact Message - Ticket CT{$message_id}";
        
        $email_body = "
        <h3>New Contact Message Received</h3>
        <p><strong>Ticket ID:</strong> CT{$message_id}</p>
        <p><strong>From:</strong> {$name} ({$email})</p>
        <p><strong>Subject:</strong> {$subject}</p>
        <p><strong>Received:</strong> " . date('Y-m-d H:i:s') . "</p>
        <p><a href='http://localhost/UepLostandFoundHub/admin_contact.php?id={$message_id}'>View Message</a></p>
        ";
        
        // In production: mail($admin_email, $email_subject, $email_body, $headers);
        error_log("Admin notification sent for Ticket CT{$message_id}");
        return true;
        
    } catch (Exception $e) {
        error_log("Error sending admin notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Log activity to database
 */
function logActivity($user_id, $activity_type, $description) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("INSERT INTO activity_log (user_id, activity_type, description, ip_address) VALUES (?, ?, ?, ?)");
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $stmt->bind_param("isss", $user_id, $activity_type, $description, $ip_address);
        $stmt->execute();
        return true;
    } catch (Exception $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}
?>