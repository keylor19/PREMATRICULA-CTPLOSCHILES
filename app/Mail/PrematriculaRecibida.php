<?php

namespace App\Mail;

use App\Models\Prematricula;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Se envía por la cola para que guardar una matrícula no espere al SMTP y
 * para que un fallo pasajero (o el límite por minuto de Office 365) se
 * reintente en vez de perderse. Requiere `php artisan queue:work` (ver README).
 */
class PrematriculaRecibida extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $tries = 3;

    /** Segundos de espera antes del 2.º y del 3.er intento. */
    public $backoff = [60, 300];

    public function __construct(
        public Prematricula $prematricula,
        public ?string $rutaPdf = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Matrícula recibida — ' . $this->prematricula->codigo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.prematricula-recibida',
        );
    }

    public function attachments(): array
    {
        if (!$this->rutaPdf) {
            return [];
        }

        // Si la boleta no llegó a guardarse, se envía el correo igual (sin
        // adjunto) en vez de fallar entero: la boleta se puede descargar
        // desde el sistema.
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($this->rutaPdf)) {
            Log::warning('Correo de la matrícula ' . $this->prematricula->codigo . ' enviado sin PDF: no existe ' . $this->rutaPdf);
            return [];
        }

        return [
            Attachment::fromStorageDisk('local', $this->rutaPdf)
                ->as('Matricula-' . $this->prematricula->codigo . '.pdf')
                ->withMime('application/pdf'),
        ];
    }

    /**
     * Agotados los reintentos, queda en el log para saber a qué matrícula
     * hay que reenviarle el correo.
     */
    public function failed(Throwable $e): void
    {
        Log::error('No se pudo enviar el correo de la matrícula ' . $this->prematricula->codigo, [
            'error' => $e->getMessage(),
        ]);
    }
}
