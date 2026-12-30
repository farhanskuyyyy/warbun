<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\TelegramOperationDraft;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TelegramOperationDetails
{
    private const HELP = [
        'pos' => 'Contoh: /pos tunai 20000 IND-001:2,TEH-001:1. Gunakan pas untuk nominal sesuai total, atau 0 untuk utang penuh. Tambahkan #ID pelanggan di akhir untuk utang.',
        'utang' => 'Contoh: /utang #41 25000 Kekurangan pembayaran. Gunakan #ID pelanggan atau nomor HP, dan nominal tanpa pemisah.',
        'bayarutang' => 'Contoh: /bayarutang #41 10000 transfer. Ganti nominal dengan lunas untuk pelunasan penuh.',
    ];

    public function prepare(string $operation, string $input): array
    {
        return match ($operation) {
            'pos' => $this->sale($input),
            'utang' => $this->newDebt($input),
            'bayarutang' => $this->repayment($input),
        };
    }

    public function save(TelegramOperationDraft $draft): int
    {
        $payload = $draft->payload + ['request_key' => 'tg-'.$draft->id];

        return match ($draft->operation) {
            'pos' => app(SaleService::class)->process($payload)->id,
            'utang' => app(DebtService::class)->debit($payload['customer_id'], Money::cents($payload['amount']), $payload['reason'])->id,
            'bayarutang' => app(PaymentService::class)->receive($payload)->id,
        };
    }

    public function lookup(string $operation, string $input): string
    {
        if (mb_strlen($input) < 2 || mb_strlen($input) > 80) {
            return $operation === 'produk' ? 'Contoh: /produk gula' : 'Contoh: /pelanggan Sari';
        }

        $term = '%'.$input.'%';
        if ($operation === 'produk') {
            $matches = Product::where('is_active', true)->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term);
            })->orderBy('name')->limit(5)->get()
                ->map(fn (Product $product) => $product->sku.' · '.Str::limit($product->name, 80)
                    .' · Stok '.$product->current_stock.' · '.Money::format($product->selling_price));

            return $matches->isEmpty() ? 'Produk tidak ditemukan.' : $matches->implode("\n");
        }

        $matches = Customer::where('is_active', true)->where(function ($query) use ($term) {
            $query->where('name', 'like', $term)->orWhere('phone', 'like', $term);
        })->orderBy('name')->limit(5)->get()->map($this->customerLabel(...));

        return $matches->isEmpty() ? 'Pelanggan tidak ditemukan.' : $matches->implode("\n");
    }

    private function sale(string $input): array
    {
        if (! preg_match('/^(\w+)\s+([0-9]{1,12}|pas)\s+(\S+)(?:\s+(#?[0-9]{1,20}))?$/Di', $input, $parts)) {
            $this->invalid(self::HELP['pos']);
        }

        $method = $this->method($parts[1], allowDebt: true);
        $customer = isset($parts[4]) ? $this->customer($parts[4]) : null;
        if ($method === 'debt' && ! $customer) {
            $this->invalid('Pembayaran utang memerlukan #ID pelanggan atau nomor HP di akhir perintah.');
        }

        $items = $prices = $lines = [];
        $total = 0;
        $entries = explode(',', $parts[3]);
        if (count($entries) > 20) {
            $this->invalid('Maksimal 20 jenis produk per transaksi Telegram.');
        }
        foreach ($entries as $entry) {
            if (! preg_match('/^([A-Za-z0-9_.-]{1,64}):([1-9][0-9]{0,5})$/D', $entry, $pair) || (int) $pair[2] > 100000) {
                $this->invalid(self::HELP['pos']);
            }
            $product = Product::where('sku', $pair[1])->where('is_active', true)->first();
            if (! $product || isset($prices[$product->id])) {
                $this->invalid("SKU {$pair[1]} tidak aktif, tidak ditemukan, atau ditulis lebih dari sekali.");
            }

            $quantity = (int) $pair[2];
            if ($quantity > $product->current_stock) {
                $this->invalid("Stok {$product->sku} kurang. Tersedia {$product->current_stock}.");
            }
            $line = Money::multiply(Money::cents($product->selling_price), $quantity);
            $total += $line;
            $items[] = ['product_id' => $product->id, 'quantity' => $quantity];
            $prices[$product->id] = $product->selling_price;
            $lines[] = $quantity.' × '.Str::limit($product->name, 80).' · '.$this->format($line);
        }

        $paid = strtolower($parts[2]) === 'pas' ? $total : Money::cents($parts[2]);
        $credit = $method === 'debt';
        if (($credit && $paid >= $total) || (! $credit && $paid < $total) || $total <= 0) {
            $this->invalid('Cek nominal bayar. Untuk utang penuh gunakan 0, untuk bayar penuh gunakan pas.');
        }

        $difference = $credit ? 'Sisa utang '.$this->format($total - $paid) : 'Kembalian '.$this->format($paid - $total);

        return [
            ['items' => $items, 'expected_prices' => $prices, 'payment_method' => $method,
                'paid_amount' => Money::decimal($paid), 'customer_id' => $customer?->id],
            "Penjualan POS · Langsung\n".implode("\n", $lines)."\nTotal ".$this->format($total)
                ."\n".trans('status.'.$method, locale: 'id').' · Bayar '.$this->format($paid)."\n".$difference
                .($customer ? "\n".$this->customerLabel($customer) : ''),
        ];
    }

    private function newDebt(string $input): array
    {
        if (! preg_match('/^(#?[0-9]{1,20})\s+([0-9]{1,12})\s+(.+)$/suD', $input, $parts) || mb_strlen($parts[3]) > 255) {
            $this->invalid(self::HELP['utang']);
        }

        $customer = $this->customer($parts[1]);
        $amount = Money::cents($parts[2]);
        if ($amount <= 0) {
            $this->invalid('Nominal utang harus lebih dari nol.');
        }

        return [
            ['customer_id' => $customer->id, 'amount' => Money::decimal($amount), 'reason' => $parts[3]],
            "Utang baru\n".$this->customerLabel($customer)."\nNominal ".$this->format($amount)."\nCatatan ".$parts[3],
        ];
    }

    private function repayment(string $input): array
    {
        if (! preg_match('/^(#?[0-9]{1,20})\s+([0-9]{1,12}|lunas)\s+(\w+)$/Di', $input, $parts)) {
            $this->invalid(self::HELP['bayarutang']);
        }

        $customer = $this->customer($parts[1]);
        $balance = Money::cents($customer->outstanding_balance);
        $amount = strtolower($parts[2]) === 'lunas' ? $balance : Money::cents($parts[2]);
        if ($amount <= 0 || $amount > $balance) {
            $this->invalid('Nominal harus lebih dari nol dan tidak boleh melebihi saldo utang.');
        }
        $method = $this->method($parts[3]);

        return [
            ['customer_id' => $customer->id, 'amount' => Money::decimal($amount), 'method' => $method,
                'expected_outstanding' => Money::decimal($balance)],
            ($amount === $balance ? 'Pelunasan utang' : 'Cicilan utang')."\n".$this->customerLabel($customer)
                ."\nBayar ".$this->format($amount).' via '.trans('status.'.$method, locale: 'id')
                ."\nSisa ".$this->format($balance - $amount),
        ];
    }

    private function customer(string $key): Customer
    {
        $field = str_starts_with($key, '#') ? 'id' : 'phone';
        $customer = Customer::where($field, ltrim($key, '#'))->where('is_active', true)->first();
        if (! $customer) {
            $this->invalid('Pelanggan aktif tidak ditemukan. Periksa #ID atau nomor HP di Warbun.');
        }

        return $customer;
    }

    private function customerLabel(Customer $customer): string
    {
        return "Pelanggan #{$customer->id} · ".Str::limit($customer->name, 80);
    }

    private function method(string $input, bool $allowDebt = false): string
    {
        $method = match (strtolower($input)) {
            'tunai', 'cash' => 'cash',
            'transfer', 'ewallet', 'qr' => strtolower($input),
            'utang', 'debt' => $allowDebt ? 'debt' : null,
            default => null,
        };
        if (! $method) {
            $this->invalid('Metode yang tersedia: tunai, transfer, ewallet, qr'.($allowDebt ? ', atau utang.' : '.'));
        }

        return $method;
    }

    private function format(int $cents): string
    {
        return Money::format(Money::decimal($cents));
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['transaction' => $message]);
    }
}
