<?php

namespace App\Mail;

use App\Models\AlertaConfiguracionGlobal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertaEmailMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $asunto;
    public string $titulo;
    public string $subtitulo;
    public string $grupoNombre;
    public string $grupoClave;
    public array $detalles;
    public ?string $mensajeAdicional;
    public ?string $urlAccion;
    public string $textoBoton;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $asunto,
        string $titulo,
        string $subtitulo,
        string $grupoNombre = 'Notificación',
        string $grupoClave = 'sistema',
        array $detalles = [],
        ?string $mensajeAdicional = null,
        ?string $urlAccion = null,
        string $textoBoton = 'Ver Detalle en el Sistema'
    ) {
        $this->asunto = $asunto;
        $this->titulo = $titulo;
        $this->subtitulo = $subtitulo;
        $this->grupoNombre = $grupoNombre;
        $this->grupoClave = $grupoClave;
        $this->detalles = $detalles;
        $this->mensajeAdicional = $mensajeAdicional;
        $this->urlAccion = $urlAccion;
        $this->textoBoton = $textoBoton;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $ajustes = AlertaConfiguracionGlobal::getAjustes();
        $appName = function_exists('setting')
            ? setting('app_name', config('app.name', 'Sistema Base'))
            : config('app.name', 'Sistema Base');

        $fromEmail = $ajustes->email_remitente ?: config('mail.from.address', 'notificaciones@sistemabase.local');
        $fromName = $ajustes->email_nombre ?: config('mail.from.name', $appName);

        return new Envelope(
            from: new Address($fromEmail, $fromName),
            subject: $this->asunto,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.alerta-email',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
