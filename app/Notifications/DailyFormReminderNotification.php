<?php

namespace App\Notifications;

use App\Models\DynamicForm;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyFormReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected DynamicForm $form,
        protected string $userDisplayName,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];        // Sin colas => más simple y gratuito
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Recordatorio diario: '.$this->form->name)
            ->greeting('Hola '.$this->userDisplayName.'!')
            ->line('Aún tienes pendiente completar el formulario "'.$this->form->name.'".')
            ->line('Ingresa a la plataforma y registra la información del día.');
    }
}
