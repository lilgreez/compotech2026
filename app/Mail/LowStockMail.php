<?php

namespace App\Mail;

use App\Models\MasterPart;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LowStockMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $excelPath;
    public int $criticalCount;
    public int $orderedCount;
    public int $unhandledCount;
    public string $sentAt;
    public array $sampleItems;

    public function __construct(string $excelPath)
    {
        $this->excelPath = $excelPath;
        $this->criticalCount = MasterPart::where('current_stock', '<=', 2)->count();
        $this->orderedCount = MasterPart::where('current_stock', '<=', 2)->where('is_ordered', true)->count();
        $this->unhandledCount = max(0, $this->criticalCount - $this->orderedCount);
        $this->sentAt = now()->format('d M Y, H:i') . ' WIB';
        $this->sampleItems = MasterPart::where('current_stock', '<=', 2)
            ->orderBy('current_stock', 'asc')
            ->orderBy('part_code', 'asc')
            ->limit(5)
            ->get(['part_code', 'name', 'current_stock', 'is_ordered'])
            ->map(fn ($p) => [
                'part_code' => $p->part_code ?: '-',
                'name' => $p->name,
                'current_stock' => (int) $p->current_stock,
                'is_ordered' => (bool) $p->is_ordered,
            ])
            ->all();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[DAS PT. Ina Forma Ultima] Peringatan Stok Kritis Spare Part (' . $this->criticalCount . ' Item) - ' . now()->format('d-m-Y H:i'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.low-stock',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorage($this->excelPath)
                ->as('LessStockMoldParts_' . now()->format('Ymd') . '.xlsx')
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
    }
}
