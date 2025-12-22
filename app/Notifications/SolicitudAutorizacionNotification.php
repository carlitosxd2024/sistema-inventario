<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SolicitudAutorizacionNotification extends Notification
{
    use Queueable;

    public $solicitud;

    public function __construct($solicitud)
    {
        $this->solicitud = $solicitud;
    }

    public function via($notifiable)
    {
        return ['database']; // 🔔 campanita
    }

    public function toDatabase($notifiable)
    {
        return [
            'titulo' => 'Nueva solicitud de autorización',
            'mensaje' => 'Se solicitó autorización para editar el ítem: ' . $this->solicitud->item->nombre,
            'solicitud_id' => $this->solicitud->id,
            'item_id' => $this->solicitud->item_id,
            'observacion' => $this->solicitud->observacion,
            'solicitado_por' => $this->solicitud->user->name ?? 'Usuario',
        ];
    }
}
