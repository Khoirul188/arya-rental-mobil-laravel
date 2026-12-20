<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Pemberitahuan internal yang tampil di dashboard (PRD SYS-01). Disimpan di tabel notifications. */
class InternalNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public string $url,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
