<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $bookingType,
        public string $status,
        public string $bookingId,
        public ?string $rejectionReason = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = "Статус заявки изменен: {$this->status}";
        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Здравствуйте!')
            ->line("Статус вашей заявки на {$this->bookingType} был изменен на: **{$this->status}**");

        if ($this->status === 'rejected' && $this->rejectionReason) {
            $message->line("Причина отклонения: {$this->rejectionReason}");
        }

        if ($this->status === 'confirmed') {
            $message->line('Ваша заявка была одобрена администратором.');
        }

        $appUrl = rtrim(config('app.url', 'http://localhost'), '/');
        $loginUrl = $appUrl . '/login';
        
        $message->action('Войти в систему', $loginUrl)
            ->line('После входа вы сможете посмотреть детали заявки в личном кабинете.')
            ->line('Спасибо за использование нашего сервиса!');

        return $message;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_type' => $this->bookingType,
            'status' => $this->status,
            'booking_id' => $this->bookingId,
            'rejection_reason' => $this->rejectionReason,
            'message' => "Статус заявки на {$this->bookingType} изменен на: {$this->status}",
        ];
    }
}
