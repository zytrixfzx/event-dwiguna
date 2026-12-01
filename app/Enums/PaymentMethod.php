<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case QrisDemo = 'qris_demo';
    case EWalletDemo = 'ewallet_demo';
    case BankTransferDemo = 'bank_transfer_demo';

    /**
     * @return array<int, array{value: string, label: string, description: string, icon: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
                'description' => $method->description(),
                'icon' => $method->icon(),
            ],
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::QrisDemo => 'QRIS Demo',
            self::EWalletDemo => 'E-Wallet Demo',
            self::BankTransferDemo => 'Transfer Bank Demo',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::QrisDemo => 'Simulasi pembayaran dengan kode QR contoh. Tidak memindai QR pembayaran sungguhan.',
            self::EWalletDemo => 'Simulasi konfirmasi dari dompet digital contoh. Tidak meminta PIN, password, atau OTP.',
            self::BankTransferDemo => 'Simulasi konfirmasi transfer dari rekening contoh. Tidak mencantumkan rekening atau bank sungguhan.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::QrisDemo => '▦',
            self::EWalletDemo => '◈',
            self::BankTransferDemo => '⇄',
        };
    }
}
