<?php

namespace App\Mail;

use App\Models\ConfiguracionJunta;
use App\Models\Recibo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ReciboPagoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Recibo $recibo,
        public readonly ?ConfiguracionJunta $junta = null
    ) {
        $this->recibo->loadMissing('pago.planilla.medidor.user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Recibo Interno de Recaudación {$this->recibo->numero_recibo} — JAAP Kawsay Yaku",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recibo-pago',
            with: [
                'recibo' => $this->recibo,
                'pago' => $this->recibo->pago,
                'planilla' => $this->recibo->pago->planilla,
                'medidor' => $this->recibo->pago->planilla->medidor,
                'socio' => $this->recibo->pago->planilla->medidor->user,
                'junta' => $this->junta,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! Storage::disk('public')->exists($this->recibo->pdf_path)) {
            return [];
        }

        $contenido = Storage::disk('public')->get($this->recibo->pdf_path);

        return [
            Attachment::fromData(fn () => $contenido, "{$this->recibo->numero_recibo}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
