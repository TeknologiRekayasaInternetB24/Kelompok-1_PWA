<?php

namespace App\Filament\Resources\OrderResource\Pages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\Placeholder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\StockService;
use App\Support\NotaLink;
use App\Support\RentalPeriod;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Transaksi walk-in (PRD §4.4 skenario B, FR-14). Kasir tidak memilih jenis transaksi:
 * barang sewa dan jual boleh dicampur. Saat disimpan, sistem memecahnya per jenis
 * (PRD §4.2: satu order satu jenis) dan mengikat keduanya dengan satu nomor transaksi
 * supaya notanya digabung.
 *
 * Pelanggan membayar di kasir, jadi tidak ada tahap "Menunggu Verifikasi":
 * - sewa → Dibooking + pembayaran tercatat; lanjut KTP lewat QR. KTP cocok + lunas → otomatis Sedang Disewa
 * - beli → langsung Selesai (dibayar dan dibawa pulang)
 * Harga dan total selalu dihitung dari data barang.
 */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Transaksi walk-in';

    protected static ?string $breadcrumb = 'Transaksi walk-in';

    protected static bool $canCreateAnother = false;

    // Pesanan, barang, stok, dan pembayaran tersimpan semua atau tidak sama sekali.
    protected ?bool $hasDatabaseTransactions = true;

    /** @var list<Order> sewa lebih dulu */
    private array $orders = [];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pelanggan')
                ->description('Untuk pelanggan yang datang langsung ke toko. Pesanan online masuk sendiri dari website.')
                ->schema([
                    Select::make('user_id')
                        ->relationship('user', 'name', fn (Builder $query) => $query->role('pelanggan'))
                        ->getOptionLabelFromRecordUsing(fn (User $user) => $user->phone ? "{$user->name} ({$user->phone})" : $user->name)
                        ->searchable(['name', 'phone'])
                        ->preload()
                        ->required()
                        ->helperText('Belum terdaftar? Tambahkan lewat tombol + di samping kolom ini.')
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(255)->label('Nama lengkap (sesuai KTP)'),
                            TextInput::make('phone')->tel()->required()->maxLength(20)->label('Nomor HP / WhatsApp'),
                            Textarea::make('address')->maxLength(500)->label('Alamat domisili'),
                        ])
                        ->createOptionModalHeading('Pelanggan baru')
                        ->createOptionUsing(fn (array $data) => User::create([...$data, 'is_active' => true])->assignRole('pelanggan')->getKey())
                        ->label('Pelanggan'),
                    Textarea::make('status_note')
                        ->rows(2)
                        ->label('Catatan'),
                ])->columns(2),

            Section::make('Jenis Transaksi & Barang')
                ->description('Pilih jenis transaksi terlebih dahulu agar daftar barang sesuai dan tidak bertumpukan.')
                ->schema([
                    ToggleButtons::make('transaction_type')
                        ->label('Jenis Transaksi')
                        ->options([
                            'rental' => 'Sewa Alat',
                            'sale' => 'Beli Barang',
                            'mixed' => 'Campur (Sewa & Beli)',
                        ])
                        ->icons([
                            'rental' => 'heroicon-m-calendar-days',
                            'sale' => 'heroicon-m-shopping-bag',
                            'mixed' => 'heroicon-m-squares-plus',
                        ])
                        ->default('rental')
                        ->inline()
                        ->live()
                        ->dehydrated(false)
                        ->afterStateUpdated(function (Set $set): void {
                            $set('lines', [['item_id' => null, 'qty' => 1]]);
                        }),
                    Repeater::make('lines')
                        ->hiddenLabel()
                        ->schema([
                            Select::make('item_id')
                                ->options(fn (Get $get) => self::itemOptions($get('../../transaction_type')))
                                ->searchable()
                                ->required()
                                ->live()
                                ->columnSpan(3)
                                ->label('Barang'),
                            TextInput::make('qty')
                                ->integer()
                                ->minValue(1)
                                ->default(1)
                                ->required()
                                ->live(onBlur: true)
                                ->label('Qty'),
                        ])
                        ->columns(4)
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->live()
                        ->addActionLabel('Tambah barang'),
                ]),

            Section::make('Tanggal sewa')
                ->visible(fn (Get $get) => self::hasRental($get))
                ->schema([
                    DatePicker::make('start_date')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->minDate(today())
                        ->rule('after_or_equal:today')
                        ->validationMessages(['after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.'])
                        ->default(today())
                        ->live()
                        ->label('Mulai sewa'),
                    DatePicker::make('end_date')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->minDate(fn (Get $get) => $get('start_date') ?: today())
                        ->after('start_date')
                        ->validationMessages(['after' => 'Tanggal selesai harus setelah tanggal mulai.'])
                        ->live()
                        ->label('Selesai sewa'),
                ])->columns(2),

            // PRD §4.4 skenario B: kasir menerima uang langsung, jadi tidak ada tahap verifikasi.
            Section::make('Pembayaran di kasir')
                ->schema([
                    ToggleButtons::make('payment_kind')
                        ->options(['penuh' => 'Bayar penuh'])
                        ->default('penuh')
                        ->inline()
                        ->required()
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => self::hasRental($get))
                        ->helperText('Transaksi walk-in selalu dibayar penuh saat di kasir.')
                        ->label('Nominal'),
                    ToggleButtons::make('payment_method')
                        ->options(['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'])
                        ->icons(['tunai' => 'heroicon-m-banknotes', 'transfer' => 'heroicon-m-building-library', 'qris' => 'heroicon-m-qr-code'])
                        ->default('tunai')
                        ->inline()
                        ->required()
                        ->label('Metode'),
                    Placeholder::make('amount_due')
                        ->label('Diterima kasir sekarang')
                        ->content(fn (Get $get) => self::amountDue($get)),
                ])->columns(3),
        ]);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Simpan transaksi');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $lines = collect($data['lines'] ?? [])
            ->groupBy('item_id')
            ->map(fn (Collection $rows, $itemId) => ['item_id' => (int) $itemId, 'qty' => $rows->sum(fn ($r) => max(1, (int) $r['qty']))])
            ->values();

        // Kunci baris barang selama transaksi supaya dua kasir tidak menjual stok yang sama.
        $items = Item::whereIn('id', $lines->pluck('item_id'))->where('is_active', true)->lockForUpdate()->get()->keyBy('id');
        if ($items->count() !== $lines->count()) {
            $this->fail('Ada barang yang sudah tidak aktif. Muat ulang halaman lalu pilih lagi.');
        }

        $byType = $lines->groupBy(fn ($line) => $items[$line['item_id']]->type);
        $start = $byType->has('rental') ? $data['start_date'] : null;
        $end = $byType->has('rental') ? $data['end_date'] : null;

        $available = app(StockService::class)->availableForItems($items, $start, $end);
        foreach ($lines as $line) {
            if (($available[$line['item_id']] ?? 0) < $line['qty']) {
                $this->fail("Stok {$items[$line['item_id']]->name} tidak mencukupi (tersedia: ".($available[$line['item_id']] ?? 0).').');
            }
        }

        $shared = [
            'source' => 'walkin',
            'user_id' => $data['user_id'],
            'created_by' => auth()->id(),
            'status_note' => $data['status_note'] ?? null,
            'transaction_no' => $byType->count() > 1 ? self::newTransactionNo() : null,
        ];

        foreach (['rental', 'sale'] as $type) {
            if ($byType->has($type)) {
                $this->orders[] = $this->createOrder($type, $byType[$type], $items, $shared + [
                    'start_date' => $type === 'rental' ? $start : null,
                    'end_date' => $type === 'rental' ? $end : null,
                ], false, $data['payment_method']);
            }
        }

        return $this->orders[0];
    }

    /** Satu order per jenis: barang, total dari data barang, pembayaran kasir, stok jual. */
    private function createOrder(string $type, Collection $lines, Collection $items, array $attributes, bool $dp, string $method): Order
    {
        $days = $type === 'rental' ? RentalPeriod::daysBetween($attributes['start_date'], $attributes['end_date']) : 1;
        $total = $lines->sum(fn ($line) => $line['qty'] * (float) $items[$line['item_id']]->price * $days);
        $dpAmount = $dp ? round($total / 2) : 0;

        $order = Order::create($attributes + [
            'type' => $type,
            'status' => $type === 'rental' ? OrderStatus::Dibooking->value : OrderStatus::Selesai->value,
            'subtotal' => $total,
            'discount_amount' => 0,
            'dp_amount' => $dpAmount,
            'total' => $total,
        ]);

        foreach ($lines as $line) {
            $item = $items[$line['item_id']];
            $order->orderItems()->create([
                'item_id' => $item->id,
                'item_name' => $item->name,
                'qty' => $line['qty'],
                'unit_price' => $item->price,
            ]);

            if ($type === 'sale') {
                $item->decrement('stock_total', $line['qty']);
            }
        }

        $order->payments()->create([
            'kind' => $dp ? 'dp' : 'penuh',
            'method' => $method,
            'amount' => $dp ? $dpAmount : $total,
            'status' => $dp ? PaymentStatus::Dp->value : PaymentStatus::Lunas->value,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return $order;
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('index', ['tab' => 'walkin']);
    }

    protected function getCreatedNotification(): ?Notification
    {
        $order = $this->orders[0];
        $numbers = collect($this->orders)->map(fn (Order $o) => ($o->type === 'rental' ? 'sewa ' : 'beli ').$o->order_no)->join(' dan ');
        $hasRental = $order->type === 'rental';
        $whatsapp = NotaLink::whatsappUrl($order->load('user'));

        return Notification::make()
            ->success()
            ->title('Transaksi tersimpan')
            ->body("Pesanan {$numbers}. ".($hasRental
                ? 'Untuk barang sewa, lanjutkan dari menu Aksi: QR Unggah KTP, lalu Cek KTP. Setelah KTP cocok dan lunas, status otomatis Sedang Disewa.'
                : 'Pembayaran tercatat dan stok sudah dikurangi.'))
            ->actions(array_filter([
                Action::make('print')
                    ->label('Cetak nota')
                    ->button()
                    ->url(route('order.nota', $order->order_no), shouldOpenInNewTab: true),
                $whatsapp ? Action::make('whatsapp')
                    ->label('Kirim nota ke WA')
                    ->link()
                    ->url($whatsapp, shouldOpenInNewTab: true) : null,
            ]))
            ->persistent();
    }

    // ------------------------------------------------------------------ helper

    /** Pilihan barang dikelompokkan per jenis, difilter berdasarkan jenis transaksi walk-in. */
    private static function itemOptions(?string $transactionType = null): array
    {
        return Item::where('is_active', true)
            ->when(in_array($transactionType, ['rental', 'sale'], true), fn ($q) => $q->where('type', $transactionType))
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'price'])
            ->groupBy(fn (Item $i) => $i->type === 'rental' ? 'Sewa (tarif per hari)' : 'Jual')
            ->sortKeysDesc()
            ->map(fn (Collection $group) => $group->mapWithKeys(fn (Item $i) => [
                $i->id => $i->name.' (Rp '.number_format((float) $i->price, 0, ',', '.').($i->type === 'rental' ? '/hari)' : ')'),
            ])->all())
            ->all();
    }

    /** @return Collection<int, array{item: Item, qty: int}> baris yang sudah memilih barang */
    private static function selectedLines(Get $get): Collection
    {
        $lines = collect($get('lines') ?? [])->filter(fn ($line) => filled($line['item_id'] ?? null));
        $items = Item::whereIn('id', $lines->pluck('item_id'))->get(['id', 'type', 'price'])->keyBy('id');

        return $lines
            ->filter(fn ($line) => $items->has($line['item_id']))
            ->map(fn ($line) => ['item' => $items[$line['item_id']], 'qty' => max(1, (int) ($line['qty'] ?? 1))])
            ->values();
    }

    private static function hasRental(Get $get): bool
    {
        return self::selectedLines($get)->contains(fn ($line) => $line['item']->type === 'rental');
    }

    /** Yang harus dibayar, dihitung dari harga barang (bukan dari isian form). */
    private static function amountDue(Get $get): HtmlString|string
    {
        $lines = self::selectedLines($get);
        if ($lines->isEmpty()) {
            return 'Tambahkan barang dulu';
        }

        [$rental, $sale] = $lines->partition(fn ($line) => $line['item']->type === 'rental');
        $saleTotal = $sale->sum(fn ($line) => $line['qty'] * (float) $line['item']->price);
        $rupiah = fn (float $v) => e('Rp '.number_format($v, 0, ',', '.'));
        $notes = [];
        $due = $saleTotal;

        if ($rental->isNotEmpty()) {
            if (blank($get('start_date')) || blank($get('end_date'))) {
                return 'Isi tanggal sewa dulu';
            }

            $days = RentalPeriod::daysBetween((string) $get('start_date'), (string) $get('end_date'));
            $rentalTotal = $rental->sum(fn ($line) => $line['qty'] * (float) $line['item']->price * $days);
            $due += $rentalTotal;
            $notes[] = "Sewa {$days} hari: ".$rupiah($rentalTotal).' (Bayar penuh di kasir)';
        }

        if ($sale->isNotEmpty() && $rental->isNotEmpty()) {
            $notes[] = 'Beli: '.$rupiah($saleTotal);
        }

        return new HtmlString('<strong class="text-lg">'.$rupiah($due).'</strong>'
            .($notes ? '<br><span class="text-sm text-gray-500">'.implode('<br>', $notes).'</span>' : ''));
    }

    private static function newTransactionNo(): string
    {
        do {
            $number = 'ADZ-TX-'.strtoupper(Str::random(8));
        } while (Order::where('transaction_no', $number)->exists());

        return $number;
    }

    private function fail(string $message): never
    {
        Notification::make()->title('Transaksi tidak dapat disimpan')->body($message)->danger()->send();
        $this->halt(shouldRollbackDatabaseTransaction: true);
    }
}
