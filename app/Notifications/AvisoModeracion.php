<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Aviso para el usuario sobre algo que ha pasado por moderación (se guarda en la base de datos). */
class AvisoModeracion extends Notification
{
    public function __construct(
        private readonly string $icono,
        private readonly string $titulo,
        private readonly string $texto,
        private readonly ?string $url = null,
        private readonly string $tono = 'info',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icono' => $this->icono,
            'titulo' => $this->titulo,
            'texto' => $this->texto,
            'url' => $this->url,
            'tono' => $this->tono,
        ];
    }
}
