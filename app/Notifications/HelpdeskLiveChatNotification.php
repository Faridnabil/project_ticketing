<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class HelpdeskLiveChatNotification extends Notification
{
    use Queueable;

    protected string $senderName;
    protected string $senderRole;
    protected string $referenceCode;
    protected string $questionSnippet;
    protected int $chatId;
    protected ?string $customTitle;

    public function __construct(
        string $senderName,
        string $senderRole,
        string $referenceCode,
        string $questionSnippet,
        int $chatId,
        ?string $customTitle = null
    ) {
        $this->senderName = $senderName;
        $this->senderRole = $senderRole;
        $this->referenceCode = $referenceCode;
        $this->questionSnippet = $questionSnippet;
        $this->chatId = $chatId;
        $this->customTitle = $customTitle;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'helpdesk_live_chat',
            'chat_id' => $this->chatId,
            'reference_code' => $this->referenceCode,
            'name' => $this->customTitle ?: "Keluhan Baru ({$this->referenceCode}) - {$this->senderName} ({$this->senderRole})",
            'body' => $this->questionSnippet,
            'Url' => route('helpdesk.chat.index', ['chat_id' => $this->chatId]),
        ];
    }
}

