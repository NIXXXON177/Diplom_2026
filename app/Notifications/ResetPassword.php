<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPassword extends BaseResetPassword
{
    /**
     * Построить сообщение для отправки по email
     */
    public function toMail($notifiable)
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Восстановление пароля - ТРЦ Европейский')
            ->greeting('Здравствуйте!')
            ->line('Вы получили это письмо, потому что мы получили запрос на восстановление пароля для вашей учётной записи.')
            ->action('Восстановить пароль', $url)
            ->line('Ссылка для восстановления пароля действительна в течение 60 минут.')
            ->line('Если вы не запрашивали восстановление пароля, просто проигнорируйте это письмо.')
            ->salutation('С уважением, команда ТРЦ «Европейский»');
    }
}
