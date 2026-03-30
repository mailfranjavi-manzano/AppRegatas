<?php

namespace App\Services;

use App\Core\Session;
use App\Core\DB;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

/**
 * MailService — Wrapper sobre PHPMailer con soporte multi-tenant.
 *
 * Cada club puede tener su propia config SMTP guardada en master.clubs.
 * Si no tiene, usa los valores globales de config/mail.php.
 */
class MailService
{
    /**
     * Enviar email de bienvenida al nuevo usuario.
     */
    public static function sendWelcome(string $toEmail, string $toName, string $clubNombre): bool
    {
        $subject = "Bienvenido a {$clubNombre} — AppRegatas";
        $body    = self::welcomeBody($toName, $clubNombre);
        return self::send($toEmail, $toName, $subject, $body);
    }

    /**
     * Enviar enlace de reset de contraseña.
     */
    public static function sendPasswordReset(
        string $toEmail,
        string $toName,
        string $token
    ): bool {
        $resetUrl = APP_URL . '/reset-password/' . $token;
        $subject  = 'Restablecer contraseña — AppRegatas';
        $body     = self::resetBody($toName, $resetUrl);
        return self::send($toEmail, $toName, $subject, $body);
    }

    // -------------------------------------------------------
    // Core send
    // -------------------------------------------------------

    private static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody
    ): bool {
        $cfg = self::getSmtpConfig();
        if (empty($cfg['host'])) {
            // SMTP no configurado → no enviar (sin error)
            error_log("[MailService] SMTP no configurado. Email no enviado a {$toEmail}");
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['user'];
            $mail->Password   = $cfg['pass'];
            $mail->Port       = (int)$cfg['port'];
            $mail->SMTPSecure = match(strtolower($cfg['encryption'] ?? 'tls')) {
                'ssl'  => PHPMailer::ENCRYPTION_SMTPS,
                default => PHPMailer::ENCRYPTION_STARTTLS,
            };
            $mail->CharSet = 'UTF-8';

            $mail->setFrom($cfg['from'], $cfg['from_name'] ?? APP_NAME);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (MailException $e) {
            error_log('[MailService] Error enviando email: ' . $e->getMessage());
            return false;
        }
    }

    // -------------------------------------------------------
    // Configuración SMTP (tenant > global)
    // -------------------------------------------------------

    private static function getSmtpConfig(): array
    {
        $global = require APP_ROOT . '/config/mail.php';

        // Intentar obtener config del tenant activo
        if (Session::clubId()) {
            $stmt = DB::master()->prepare(
                "SELECT smtp_host, smtp_user, smtp_pass, smtp_port, smtp_from, smtp_name FROM clubs WHERE id = ? LIMIT 1"
            );
            $stmt->execute([Session::clubId()]);
            $club = $stmt->fetch();

            if ($club && !empty($club['smtp_host'])) {
                return [
                    'host'       => $club['smtp_host'],
                    'user'       => $club['smtp_user'],
                    'pass'       => $club['smtp_pass'],
                    'port'       => $club['smtp_port'],
                    'from'       => $club['smtp_from'],
                    'from_name'  => $club['smtp_name'] ?? APP_NAME,
                    'encryption' => 'tls',
                ];
            }
        }

        return $global;
    }

    // -------------------------------------------------------
    // Templates
    // -------------------------------------------------------

    private static function welcomeBody(string $name, string $club): string
    {
        $appName = APP_NAME;
        $url     = APP_URL;
        return <<<HTML
        <html><body style="font-family:sans-serif;color:#333;">
          <h2>Bienvenido a {$appName}</h2>
          <p>Hola <strong>{$name}</strong>,</p>
          <p>Tu cuenta ha sido creada en el club <strong>{$club}</strong>.</p>
          <p>Puedes acceder en: <a href="{$url}">{$url}</a></p>
          <p>Tu rol inicial es <strong>Oficial</strong>. El administrador del club puede modificarlo.</p>
          <hr><small>{$appName} &mdash; Gestión de Regatas</small>
        </body></html>
        HTML;
    }

    private static function resetBody(string $name, string $resetUrl): string
    {
        $appName = APP_NAME;
        return <<<HTML
        <html><body style="font-family:sans-serif;color:#333;">
          <h2>Restablecer contraseña</h2>
          <p>Hola <strong>{$name}</strong>,</p>
          <p>Hemos recibido una solicitud para restablecer tu contraseña.</p>
          <p>
            <a href="{$resetUrl}" style="background:#0d6efd;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">
              Restablecer contraseña
            </a>
          </p>
          <p>Este enlace expira en <strong>1 hora</strong>.</p>
          <p>Si no solicitaste este cambio, ignora este mensaje.</p>
          <hr><small>{$appName} &mdash; Gestión de Regatas</small>
        </body></html>
        HTML;
    }
}
