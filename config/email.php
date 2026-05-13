<?php
/**
 * Configuration Email — GreenBite
 * 
 * Supports TWO modes:
 *   1. RESEND (HTTP API) — for Render/production (SMTP ports are blocked)
 *   2. SMTP (PHPMailer)  — for local development (XAMPP/WAMP)
 * 
 * Set EMAIL_PROVIDER=resend in Render environment variables.
 * Locally it defaults to 'smtp' so your existing setup keeps working.
 */

// ── Choose email provider ─────────────────────────────────────────────────────
// Set to 'resend' on Render, defaults to 'smtp' for local dev
define('EMAIL_PROVIDER', getenv('EMAIL_PROVIDER') ?: 'smtp');

// ── Resend config (production on Render) ──────────────────────────────────────
// Sign up free at https://resend.com — 100 emails/day on free tier
define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');
// Use 'onboarding@resend.dev' for testing, or your verified domain email
define('RESEND_FROM',    getenv('RESEND_FROM')    ?: 'GreenBite <onboarding@resend.dev>');

// ── SMTP config (local dev with PHPMailer) ────────────────────────────────────
define('SMTP_HOST',       getenv('SMTP_HOST')       ?: 'smtp.gmail.com');
define('SMTP_PORT',       (int)(getenv('SMTP_PORT') ?: 465));
define('SMTP_USERNAME',   getenv('SMTP_USERNAME')   ?: '');
define('SMTP_PASSWORD',   getenv('SMTP_PASSWORD')   ?: '');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: getenv('SMTP_USERNAME') ?: '');
define('SMTP_FROM_NAME',  getenv('SMTP_FROM_NAME')  ?: 'GreenBite');
define('SMTP_ENCRYPTION', getenv('SMTP_ENCRYPTION') ?: 'ssl');

// Import PHPMailer (only needed for SMTP mode, but safe to always load)
require_once BASE_PATH . '/vendor/PHPMailer-master/src/Exception.php';
require_once BASE_PATH . '/vendor/PHPMailer-master/src/PHPMailer.php';
require_once BASE_PATH . '/vendor/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoyer un email — route automatiquement vers Resend ou SMTP
 * 
 * @param string $to Email du destinataire
 * @param string $subject Sujet de l'email
 * @param string $body Contenu HTML de l'email
 * @return array ['success' => bool, 'message' => string]
 */
function sendEmail($to, $subject, $body) {
    if (EMAIL_PROVIDER === 'resend') {
        return sendEmailResend($to, $subject, $body);
    }
    return sendEmailSMTP($to, $subject, $body);
}

/**
 * Envoyer via Resend HTTP API (works on Render — no SMTP ports needed)
 */
function sendEmailResend($to, $subject, $body) {
    if (empty(RESEND_API_KEY)) {
        return [
            'success' => false,
            'message' => 'Resend API key non configurée. Ajoutez RESEND_API_KEY dans les variables d\'environnement.'
        ];
    }

    $payload = json_encode([
        'from'    => RESEND_FROM,
        'to'     => [$to],
        'subject' => $subject,
        'html'    => $body,
    ]);

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . RESEND_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        return ['success' => false, 'message' => 'Erreur cURL Resend: ' . $curlErr];
    }

    $result = json_decode($response, true);

    if ($httpCode === 200 && !empty($result['id'])) {
        return ['success' => true, 'message' => 'Email envoyé avec succès via Resend'];
    }

    $errMsg = $result['message'] ?? $result['error'] ?? 'Erreur Resend inconnue';
    return ['success' => false, 'message' => 'Échec Resend (HTTP ' . $httpCode . '): ' . $errMsg];
}

/**
 * Envoyer via SMTP/PHPMailer (local dev — XAMPP/WAMP)
 */
function sendEmailSMTP($to, $subject, $body) {
    if (empty(SMTP_USERNAME)) {
        return [
            'success' => false,
            'message' => 'Configuration SMTP non configurée. Ajoutez SMTP_USERNAME et SMTP_PASSWORD.'
        ];
    }

    $mail = new PHPMailer(true);

    try {
        $mail->SMTPDebug = 0;
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = SMTP_PORT;
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->CharSet = 'UTF-8';

        $mail->send();
        return ['success' => true, 'message' => 'Email envoyé avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Échec de l\'envoi: ' . $mail->ErrorInfo];
    }
}

/**
 * Template HTML pour l'email de réinitialisation de mot de passe
 * 
 * @param string $resetLink Lien de réinitialisation
 * @param string $username Nom d'utilisateur (optionnel)
 * @return string HTML de l'email
 */
function getPasswordResetTemplate($resetLink, $username = '') {
    $greeting = $username ? "Bonjour $username," : "Bonjour,";
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #1B4332 0%, #2d6a4f 100%); padding: 30px; text-align: center; }
            .header h1 { color: white; margin: 0; font-size: 24px; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 8px; margin-top: 20px; }
            .button { display: inline-block; background: #2d6a4f; color: white; padding: 15px 30px; 
                      text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
            .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🌿 NutriGreen</h1>
            </div>
            <div class='content'>
                <p>$greeting</p>
                <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le bouton ci-dessous pour créer un nouveau mot de passe :</p>
                
                <div style='text-align: center;'>
                    <a href='$resetLink' class='button'>Réinitialiser mon mot de passe</a>
                </div>
                
                <div class='warning'>
                    <strong>⚠️ Important :</strong> Ce lien expire dans 1 heure pour des raisons de sécurité.
                </div>
                
                <p>Si le bouton ne fonctionne pas, copiez et collez ce lien dans votre navigateur :</p>
                <p style='word-break: break-all; color: #2d6a4f;'>$resetLink</p>
                
                <p>Si vous n'avez pas demandé cette réinitialisation, ignorez simplement cet email. Votre mot de passe actuel restera inchangé.</p>
            </div>
            <div class='footer'>
                <p>Cet email a été envoyé automatiquement par NutriGreen.</p>
                <p>© " . date('Y') . " NutriGreen - Votre compagnon pour une alimentation durable</p>
            </div>
        </div>
    </body>
    </html>
    ";
}
