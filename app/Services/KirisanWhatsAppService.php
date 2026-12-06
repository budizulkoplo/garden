<?php

namespace App\Services;

use App\Models\CompanyUnit;
use App\Models\PosPreOrder;
use App\Models\PosSale;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KirisanWhatsAppService
{
    public function sendSaleCreated(PosSale $sale): ?bool
    {
        $sale->loadMissing(['items', 'customer', 'companyUnit']);

        return $this->send(
            $sale->companyUnit,
            $this->saleMessage($sale, 'TRANSAKSI BARU'),
            "pos-sale-{$sale->id}-created"
        );
    }

    public function sendSaleUpdated(PosSale $sale, array $changes, int $auditId): ?bool
    {
        $sale->loadMissing(['items', 'customer', 'companyUnit']);

        return $this->send(
            $sale->companyUnit,
            $this->saleMessage($sale, 'TRANSAKSI DIPERBARUI', $changes),
            "pos-sale-{$sale->id}-updated-{$auditId}"
        );
    }

    public function sendCashierShiftSummary(
        User $cashier,
        CompanyUnit $unit,
        Collection $sales,
        Carbon $shiftStartedAt,
        Carbon $shiftEndedAt,
        string $shiftId
    ): ?bool {
        if ($sales->isEmpty()) {
            return null;
        }

        $lines = [
            'REKAP TRANSAKSI SHIFT',
            "Unit: {$unit->name}",
            "Kasir: {$cashier->name}",
            'Periode: '.$shiftStartedAt->format('d/m/Y H:i').' - '.$shiftEndedAt->format('d/m/Y H:i'),
            '',
            'Jumlah transaksi: '.$sales->count(),
            'Total penjualan: '.$this->money((float) $sales->sum('total')),
            '',
            'Rincian pembayaran:',
        ];

        foreach ($sales->groupBy('payment_method') as $method => $methodSales) {
            $lines[] = '- '.$this->paymentMethodLabel($method).': '.$this->money((float) $methodSales->sum('total'));
        }

        $lines[] = '';
        $lines[] = 'Daftar transaksi:';
        foreach ($sales as $sale) {
            $lines[] = '- '.$sale->invoice_number.' | '.$sale->sale_date->format('H:i').' | '.$this->money((float) $sale->total);
        }

        return $this->send(
            $unit,
            implode("\n", $lines),
            "pos-shift-{$cashier->id}-{$unit->id}-{$shiftId}"
        );
    }

    public function sendPreOrderCreated(PosPreOrder $order): ?bool
    {
        $order->loadMissing(['items', 'customItems', 'companyUnit']);

        return $this->send(
            $order->companyUnit,
            $this->preOrderMessage($order, 'PESANAN BARU'),
            "preorder-{$order->id}-created"
        );
    }

    public function sendPreOrderUpdated(PosPreOrder $order, array $changes, int $auditId): ?bool
    {
        $order->loadMissing(['items', 'customItems', 'companyUnit']);

        return $this->send(
            $order->companyUnit,
            $this->preOrderMessage($order, 'PESANAN DIPERBARUI', $changes),
            "preorder-{$order->id}-updated-{$auditId}"
        );
    }

    public function sendPreOrderStatusChanged(
        PosPreOrder $order,
        string $previousStatus,
        ?string $invoiceNumber = null
    ): ?bool {
        $order->loadMissing(['items', 'customItems', 'companyUnit']);
        $statusLabels = [
            'reserved' => 'Dipesan',
            'confirmed' => 'Dikonfirmasi',
            'ready' => 'Siap diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $message = $this->preOrderMessage($order, 'STATUS PESANAN BERUBAH');
        $message .= "\nStatus: "
            .($statusLabels[$previousStatus] ?? $previousStatus)
            .' → '
            .($statusLabels[$order->status] ?? $order->status);
        if ($invoiceNumber !== null) {
            $message .= "\nTransaksi pelunasan: {$invoiceNumber}";
        }

        return $this->send(
            $order->companyUnit,
            $message,
            "preorder-{$order->id}-status-{$order->status}-{$order->updated_at->timestamp}"
        );
    }

    public function sendDueReminder(
        CompanyUnit $unit,
        Collection $orders,
        string $dueDate,
        int $daysBefore
    ): ?bool {
        $lines = [
            'PENGINGAT JATUH TEMPO H-'.$daysBefore,
            "Unit: {$unit->name}",
            'Tanggal jatuh tempo: '.Carbon::parse($dueDate)->format('d/m/Y'),
            "Jumlah pesanan: {$orders->count()}",
            '',
        ];

        foreach ($orders as $index => $order) {
            $lines[] = ($index + 1).'. '.$order->order_number;
            $lines[] = '   Customer: '.$order->customer_name;
            $lines[] = '   Pengambilan: '.$order->pickup_at->format('d/m/Y H:i');
            $lines[] = '   Sisa pembayaran: '.$this->money($order->balance_due);
            foreach ($this->preOrderItemLines($order) as $itemLine) {
                $lines[] = '   - '.$itemLine;
            }
            $lines[] = '';
        }

        return $this->send(
            $unit,
            implode("\n", $lines),
            "due-{$unit->id}-{$dueDate}-{$daysBefore}"
        );
    }

    private function saleMessage(PosSale $sale, string $title, array $changes = []): string
    {
        $lines = [
            $title,
            "Unit: {$sale->companyUnit->name}",
            "Invoice: {$sale->invoice_number}",
            'Tanggal: '.$sale->sale_date->format('d/m/Y H:i'),
            'Customer: '.($sale->customer?->name ?? 'Umum'),
        ];

        if ($changes !== []) {
            $lines[] = '';
            $lines[] = 'Perubahan:';
            foreach ($changes as $change) {
                $lines[] = sprintf(
                    '- %s: %s → %s',
                    $change['label'] ?? 'Perubahan',
                    $change['from'] ?? '',
                    $change['to'] ?? ''
                );
            }
        } else {
            $lines[] = '';
            $lines[] = 'Rincian:';
            foreach ($sale->items as $item) {
                $lines[] = sprintf(
                    '- %s × %s @ %s = %s',
                    $item->product_name,
                    $this->formatQuantity((float) $item->quantity),
                    $this->money((float) $item->unit_price),
                    $this->money((float) $item->subtotal)
                );
            }
        }

        $lines[] = '';
        $lines[] = 'Total: '.$this->money((float) $sale->total);
        $lines[] = 'Dibayar: '.$this->money((float) $sale->amount_received);
        $lines[] = 'Metode: '.$this->paymentMethodLabel($sale->payment_method);
        if ($sale->notes) {
            $lines[] = 'Catatan: '.$sale->notes;
        }

        return implode("\n", $lines);
    }

    private function preOrderMessage(PosPreOrder $order, string $title, array $changes = []): string
    {
        $lines = [
            $title,
            "Unit: {$order->companyUnit->name}",
            "Nomor pesanan: {$order->order_number}",
            'Customer: '.$order->customer_name,
            'Telepon customer: '.($order->customer_phone ?: '-'),
            'Pengambilan: '.$order->pickup_at->format('d/m/Y H:i'),
        ];

        if ($order->title) {
            $lines[] = 'Nama pesanan: '.$order->title;
        }

        $lines[] = '';
        if ($changes !== []) {
            $lines[] = 'Perubahan:';
            foreach ($changes as $change) {
                $lines[] = sprintf(
                    '- %s: %s → %s',
                    $change['label'] ?? 'Perubahan',
                    $change['from'] ?? '',
                    $change['to'] ?? ''
                );
            }
        } else {
            $lines[] = 'Rincian:';
            foreach ($this->preOrderItemLines($order) as $itemLine) {
                $lines[] = '- '.$itemLine;
            }
        }

        $lines[] = '';
        $lines[] = 'Total: '.$this->money((float) $order->total);
        $lines[] = 'Dibayar: '.$this->money((float) $order->amount_paid);
        $lines[] = 'Sisa: '.$this->money($order->balance_due);
        if ($order->notes) {
            $lines[] = 'Catatan: '.$order->notes;
        }

        return implode("\n", $lines);
    }

    private function preOrderItemLines(PosPreOrder $order): array
    {
        $items = $order->order_type === 'custom' ? $order->customItems : $order->items;

        return $items->map(fn ($item): string => sprintf(
            '%s × %s @ %s = %s',
            $item->name ?? $item->product_name,
            $this->formatQuantity((float) $item->quantity),
            $this->money((float) $item->unit_price),
            $this->money((float) $item->subtotal)
        ))->all();
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 3, ',', '.'), '0'), ',');
    }

    private function paymentMethodLabel(string $method): string
    {
        return [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'card' => 'Kartu',
            'qris' => 'QRIS',
            'ewallet' => 'E-wallet',
        ][$method] ?? $method;
    }

    private function money(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function send(CompanyUnit $unit, string $message, string $idempotencyKey): ?bool
    {
        if (blank($unit->whatsapp_notification_phone)) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $unit->whatsapp_notification_phone);
        if (! $phone) {
            return $this->failed($unit, $idempotencyKey, 'Nomor WhatsApp tujuan tidak valid.');
        }

        $baseUrl = rtrim((string) config('services.kirisan.base_url'), '/');
        $apiToken = (string) config('services.kirisan.api_token');
        $whatsappToken = (string) config('services.kirisan.whatsapp_token');
        if ($baseUrl === '' || $apiToken === '' || $whatsappToken === '') {
            return $this->failed($unit, $idempotencyKey, 'Konfigurasi Kirisan belum lengkap.');
        }

        try {
            $response = Http::withToken($apiToken)
                ->acceptJson()
                ->timeout(15)
                ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                ->post($baseUrl.'/v1/send', [
                    'keys' => [
                        'whatsapp' => ['token' => $whatsappToken],
                    ],
                    'content' => [
                        'whatsapp' => [
                            'message' => [
                                'type' => 'text',
                                'message' => $message,
                            ],
                        ],
                    ],
                    'target' => ['whatsapp' => $phone],
                    'context' => [
                        'behaviour' => [
                            'channel' => 'whatsapp',
                            'mode' => 'sync',
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            $diagnostic = preg_replace(
                ['#\s*\(see https?://[^)]+\)#i', '# for https?://\S+#i'],
                '',
                $exception->getMessage()
            );

            return $this->failed(
                $unit,
                $idempotencyKey,
                'Tidak dapat terhubung ke API Kirisan. '.trim((string) $diagnostic)
            );
        }

        if (
            ! $response->successful()
            || $response->json('status') !== true
            || $response->json('channels.whatsapp.status') !== true
        ) {
            $reason = $response->json('channels.whatsapp.reason')
                ?? $response->json('reason')
                ?? 'API Kirisan menolak pengiriman.';

            return $this->failed($unit, $idempotencyKey, (string) $reason, $response->status());
        }

        Log::info('Kirisan WhatsApp notification accepted.', [
            'company_unit_id' => $unit->id,
            'event_key' => $idempotencyKey,
            'http_status' => $response->status(),
        ]);

        return true;
    }

    private function failed(
        CompanyUnit $unit,
        string $idempotencyKey,
        string $reason,
        ?int $httpStatus = null
    ): false {
        Log::error('Kirisan WhatsApp notification failed.', [
            'company_unit_id' => $unit->id,
            'event_key' => $idempotencyKey,
            'http_status' => $httpStatus,
            'reason' => $reason,
        ]);

        return false;
    }
}
