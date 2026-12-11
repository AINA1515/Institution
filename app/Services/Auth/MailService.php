<?php

declare(strict_types=1);

namespace app\Services\Auth;

/**
 * Envoi d'e-mails.
 *
 * Par défaut (transport "log"), les messages sont écrits dans app/log/mail.log :
 * pratique en développement, sans configuration SMTP. En production, on peut
 * basculer sur la fonction mail() via la configuration.
 */
final class MailService
{
    private string $transport;
    private string $from;
    private string $appUrl;
    private string $appName;
    private string $logFile;

    public function __construct(array $config = [], array $appConfig = [])
    {
        $this->transport = (string) ($config['transport'] ?? 'log');
        $this->from = (string) ($config['from'] ?? 'no-reply@ecole.mg');
        $this->appName = (string) ($appConfig['name'] ?? 'Ecole');
        $this->appUrl = rtrim((string) ($appConfig['url'] ?? 'http://localhost:8000'), '/');

        $logFile = $config['log_file'] ?? null;
        if (is_string($logFile) && $logFile !== '') {
            $this->logFile = $logFile;
        } else {
            $this->logFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'mail.log';
        }
    }

    public function sendVerification(string $to, string $token): bool
    {
        $link = $this->url('/verifier-email?token=' . urlencode($token));

        $body = "Bonjour,\n\n"
            . "Merci de créer un compte sur {$this->appName}.\n"
            . "Pour vérifier votre adresse e-mail, cliquez sur ce lien :\n\n"
            . "{$link}\n\n"
            . "Ce lien est valable pendant une durée limitée et ne peut être utilisé qu'une seule fois.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.\n";

        return $this->send($to, 'Vérifiez votre adresse e-mail', $body);
    }

    public function sendEmailChangeVerification(string $to, string $token): bool
    {
        $link = $this->url('/verifier-email?token=' . urlencode($token));

        $body = "Bonjour,\n\n"
            . "Une demande de changement d'adresse e-mail a été faite pour votre compte {$this->appName}.\n"
            . "Pour confirmer la nouvelle adresse, cliquez sur ce lien :\n\n"
            . "{$link}\n\n"
            . "Votre adresse actuelle restera active jusqu'à la confirmation de la nouvelle.\n"
            . "Ce lien est à usage unique et valable pendant une durée limitée.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n";

        return $this->send($to, 'Confirmez votre nouvelle adresse e-mail', $body);
    }

    public function sendPasswordReset(string $to, string $token): bool
    {
        $link = $this->url('/reinitialiser-mot-de-passe?token=' . urlencode($token));

        $body = "Bonjour,\n\n"
            . "Une demande de réinitialisation du mot de passe a été faite pour votre compte.\n"
            . "Pour choisir un nouveau mot de passe, cliquez sur ce lien :\n\n"
            . "{$link}\n\n"
            . "Ce lien est valable pendant une durée limitée et ne peut être utilisé qu'une seule fois.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, aucune action n'est nécessaire.\n";

        return $this->send($to, 'Réinitialisation de votre mot de passe', $body);
    }

    public function sendPasswordChanged(string $to): bool
    {
        $body = "Bonjour,\n\n"
            . "Le mot de passe de votre compte a été modifié.\n"
            . "Toutes vos sessions et jetons précédents ont été invalidés.\n\n"
            . "Si vous n'êtes pas à l'origine de ce changement, contactez immédiatement l'administration.\n";

        return $this->send($to, 'Votre mot de passe a été modifié', $body);
    }

    public function send(string $to, string $subject, string $body): bool
    {
        if ($this->transport === 'mail') {
            $headers = [
                'From: ' . $this->from,
                'Content-Type: text/plain; charset=UTF-8',
                'X-Mailer: PHP/' . phpversion(),
            ];

            return @mail($to, $subject, $body, implode("\r\n", $headers));
        }

        return $this->log($to, $subject, $body);
    }

    private function log(string $to, string $subject, string $body): bool
    {
        $directory = dirname($this->logFile);
        if (is_dir($directory) === false) {
            @mkdir($directory, 0700, true);
        }

        $entry = '[' . gmdate('Y-m-d H:i:s') . " UTC]\n"
            . "To: {$to}\n"
            . "Subject: {$subject}\n\n"
            . $body . "\n"
            . str_repeat('-', 72) . "\n\n";

        $result = @file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);

        if ($result !== false && file_exists($this->logFile)) {
            @chmod($this->logFile, 0600);
        }

        return $result !== false;
    }

    private function url(string $path): string
    {
        return $this->appUrl . '/' . ltrim($path, '/');
    }
}
