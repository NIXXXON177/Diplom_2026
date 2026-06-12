<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MediaStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $status,
        public string $mediaId,
        public string $filename = 'медиафайл',
        public ?string $rejectionReason = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $statusText = match($this->status) {
            'approved' => 'одобрен',
            'rejected' => 'отклонен',
            default => $this->status,
        };

        $subject = "Медиафайл {$statusText}";
        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Здравствуйте!')
            ->line("Ваш медиафайл **{$this->filename}** был {$statusText} администратором.");

        if ($this->status === 'rejected' && $this->rejectionReason) {
            $message->line("Причина отклонения: {$this->rejectionReason}");
        }

        if ($this->status === 'approved') {
            $message->line('Теперь вы можете использовать этот файл при создании заявок на размещение рекламы.');
        }

        $appUrl = rtrim(config('app.url', 'http://localhost'), '/');
        $loginUrl = $appUrl . '/login';
        $message->action('Войти в систему', $loginUrl)
            ->line('После входа вы сможете посмотреть свои медиафайлы в разделе "Заявки на рекламу".')
            ->line('Спасибо за использование нашего сервиса!');

        return $message;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'status' => $this->status,
            'media_id' => $this->mediaId,
            'filename' => $this->filename,
            'rejection_reason' => $this->rejectionReason,
            'message' => "Медиафайл {$this->filename} был {$this->status}",
        ];
    }
}
