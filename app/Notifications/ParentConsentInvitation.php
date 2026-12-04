<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ParentConsentInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $childId, public string $version) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($notifiable->locale, ['fr', 'en']) ? $notifiable->locale : 'fr';

        return (new MailMessage)->subject('SHARPEFY Academy · '.($locale === 'fr' ? 'Accord parental' : 'Parental consent'))->line($locale === 'fr' ? 'Confirmez l’inscription du compte junior que vous avez créé. Vous restez responsable de son paiement et de son suivi.' : 'Confirm the junior account you created. You remain responsible for payment and supervision.')
            ->action($locale === 'fr' ? 'Confirmer mon accord' : 'Confirm my consent', URL::temporarySignedRoute('academy.parent-consent', now()->addHours(48), ['child' => $this->childId, 'version' => $this->version]));
    }
}
