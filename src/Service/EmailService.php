<?php
// src/Service/EmailService.php
namespace App\Service;

use App\Entity\User;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        private UrlGeneratorInterface $router
    ) {}

    /**
     * Envoie l'email de confirmation d'inscription
     */
    public function sendConfirmationEmail(User $user): void
    {
        $token = $user->getEmailVerificationToken();

        if (!$token) {
            throw new \RuntimeException('Token de verification email manquant.');
        }

        $url = $this->router->generate(
            'app_verify_email',
            ['token' => $token],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $html = $this->twig->render('emails/confirmation.html.twig', [
            'user' => $user,
            'verificationUrl' => $url,
        ]);

        $email = (new Email())
            ->from('noreply@symhome.local')
            ->to($user->getEmail())
            ->subject('🔐 Confirmez votre compte SymHome')
            ->html($html);

        $this->mailer->send($email);
    }

public function sendResetPasswordEmail(object $user, string $token): void
{
    $url = $this->router->generate(
        'app_reset_password',
        ['token' => $token],
        UrlGeneratorInterface::ABSOLUTE_URL
    );

    $html = $this->twig->render('emails/reset_password.html.twig', [
        'user' => $user,
        'resetUrl' => $url,
    ]);

    $email = (new Email())
        ->from('noreply@symhome.local')
        ->to($user->getEmail())
        ->subject(' Réinitialisation de votre mot de passe SymHome')
        ->html($html);

    $this->mailer->send($email);
}



}
