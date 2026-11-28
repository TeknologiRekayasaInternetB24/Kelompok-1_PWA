<?php

namespace App\Filament\Resources;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Exceptions\OrderFlowException;
use App\Filament\Resources\OrderResource\Pages;
use App\Http\Controllers\KtpLinkController;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use App\Support\RentalPeriod;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Kelola pesanan (PRD §4.3–4.5). Status TIDAK diedit bebas: semua perubahan lewat aksi
 * yang memanggil OrderWorkflow sehingga transisi, stok, pembayaran, dan KTP selalu konsisten.
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Transaksi & Operasional';

    protected static ?string $navigationLabel = 'Kelola Pesanan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    /** Walk-in punya pintu sendiri di sidebar, terpisah dari daftar pesanan. */
    public static function getNavigationItems(): array
    {
        $base = static::getRouteBaseName();
        [$orders] = parent::getNavigationItems();

        return [
            $orders->isActiveWhen(fn () => request()->routeIs("{$base}.*") && ! request()->routeIs("{$base}.create")),
            NavigationItem::make('Transaksi walk-in')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-building-storefront')
                ->sort(($orders->getSort() ?? 0) + 1)
                ->isActiveWhen(fn () => request()->routeIs("{$base}.create"))
                ->url(static::getUrl('create')),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(fn (string $operation) => $operation === 'create' ? 'Pelanggan & jenis transaksi' : 'Data pesanan')
                ->description(fn (string $operation) => $operation === 'create'
                    ? 'Untuk pelanggan yang datang langsung ke toko. Pesanan online masuk sendiri dari website.'
                    : null)
                ->schema([
                    Forms\Components\TextInput::make('order_no')
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn('edit')
                        ->label('Nomor Order'),
                    Forms\Components\Select::make('source')
                        ->options(Order::SOURCES)
                        ->disabled()
                        ->visibleOn('edit')
                        ->label('Sumber Pesanan'),
                    Forms\Components\Select::make('user_id')
                        ->relationship('user', 'name', fn (Builder $query) => $query->role('pelanggan'))
                        ->getOptionLabelFromRecordUsing(fn (User $user) => $user->phone ? "{$user->name} ({$user->phone})" : $user->name)
                        ->searchable(['name', 'phone'])
                        ->preload()
                        ->required()
                        ->disabledOn('edit')
                        ->helperText(fn (string $operation) => $operation === 'create' ? 'Belum terdaftar? Tambahkan lewat tombol + di samping kolom ini.' : null)
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name')->required()->maxLength(255)->label('Nama lengkap (sesuai KTP)'),
                            Forms\Components\TextInput::make('phone')->tel()->required()->maxLength(20)->label('Nomor HP / WhatsApp'),
                            Forms\Components\Textarea::make('address')->maxLength(500)->label('Alamat domisili'),
                        ])
                        ->createOptionModalHeading('Pelanggan baru')
                        ->createOptionUsing(fn (array $data) => User::create([...$data, 'is_active' => true])->assignRole('pelanggan')->getKey())
                        ->label('Pelanggan'),
                    Forms\Components\Select::make('type')
                        ->options(['rental' => 'Persewaan (Rental)', 'sale' => 'Penjualan (Sale)'])
                        ->required()
                        ->live()
                        ->disabledOn('edit')
                        ->label('Tipe Transaksi'),
                    Forms\Components\DatePicker::make('start_date')
                        ->required(fn (Get $get) => $get('type') === 'rental')
                        ->visible(fn (Get $get) => $get('type') === 'rental')
                        ->disabledOn('edit')
                        ->label('Mulai Sewa'),
                    Forms\Components\DatePicker::make('end_date')
                        ->required(fn (Get $get) => $get('type') === 'rental')
                        ->after('start_date')
                        ->visible(fn (Get $get) => $get('type') === 'rental')
                        ->disabledOn('edit')
                        ->label('Selesai Sewa'),
                    Forms\Components\Select::make('status')
                        ->options(OrderStatus::options())
                        ->disabled()
                        ->visibleOn('edit')
                        ->helperText('Status diubah melalui tombol aksi di daftar pesanan agar alur tetap valid.')
                        ->label('Status Order'),
                    Forms\Components\Placeholder::make('total_display')
                        ->label('Total Transaksi')
                        ->visibleOn('edit')
                        ->content(fn (?Order $record) => 'Rp '.number_format((float) $record?->total, 0, ',', '.')),
                    Forms\Components\Textarea::make('status_note')
                        ->label('Catatan')
                        ->columnSpanFull(),
                ])->columns(2),

            Forms\Components\Section::make('Informasi Pembayaran & Bukti Transfer Pelanggan')
                ->visibleOn('edit')
                ->schema([
                    Forms\Components\Placeholder::make('payment_info_display')
                        ->label('Rincian Pembayaran')
                        ->content(function (?Order $record) {
                            $payment = $record?->payments()->latest()->first();
                            if (! $payment) {
                                return 'Belum ada pembayaran yang dicatat.';
                            }

                            return new HtmlString(
                                "<div class='text-sm space-y-1.5'>"
                                .'<div><strong>Jenis Bayar:</strong> '.e($payment->kind_label).' ('.e($payment->method_label).')</div>'
                                .'<div><strong>Nominal:</strong> Rp '.number_format((float) $payment->amount, 0, ',', '.').'</div>'
                                .'<div><strong>Status:</strong> '.e($payment->status_label).'</div>'
                                .'<div><strong>Sisa Tagihan:</strong> Rp '.number_format($record->remaining_payment, 0, ',', '.').'</div>'
                                .'</div>'
                            );
                        }),
                    Forms\Components\Placeholder::make('payment_proof_display')
                        ->label('Bukti Pembayaran Pelanggan')
                        ->content(function (?Order $record) {
                            $payment = $record?->payments()->whereNotNull('proof_path')->latest()->first();
                            if (! $payment) {
                                return new HtmlString("<span class='text-gray-500 italic'>Tidak ada file bukti pembayaran (misal transaksi tunai walk-in).</span>");
                            }

                            $url = e(route('admin.view-proof', $payment->id));

                            return new HtmlString(str_ends_with(strtolower($payment->proof_path), '.pdf')
                                ? "<a href='{$url}' target='_blank' rel='noopener' class='inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold'>Buka File Bukti PDF &rarr;</a>"
                                : "<a href='{$url}' target='_blank' rel='noopener' class='inline-block'><img src='{$url}' alt='Bukti Transfer' class='max-h-56 rounded-xl border-2 border-gray-200 object-contain'></a>");
                        }),
                ])->columns(2),

            Forms\Components\Section::make('Barang')
                ->schema([
                    Forms\Components\Repeater::make('orderItems')
                        ->relationship('orderItems')
                        ->disabledOn('edit')
                        ->schema([
                            Forms\Components\Select::make('item_id')
                                ->label('Barang')
                                ->options(fn (Get $get) => Item::where('is_active', true)
                                    ->when($get('../../type'), fn ($q, $type) => $q->where('type', $type))
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (?string $state, Set $set) {
                                    $item = $state ? Item::find($state) : null;
                                    $set('item_name', $item?->name);
                                    $set('unit_price', $item?->price);
                                }),
                            Forms\Components\TextInput::make('item_name')
                                ->required()
                                ->label('Nama di Nota'),
                            Forms\Components\TextInput::make('qty')
                                ->numeric()
                                ->minValue(1)
                                ->default(1)
                                ->required()
                                ->live(onBlur: true)
                                ->label('Qty'),
                            // Harga selalu dari data barang (PRD §9 A06); diisi server saat simpan.
                            Forms\Components\TextInput::make('unit_price')
                                ->numeric()
                                ->prefix('Rp')
                                ->disabled()
                                ->dehydrated(false)
                                ->helperText('Sewa: tarif per hari')
                                ->label('Harga Satuan'),
                        ])
                        ->mutateRelationshipDataBeforeCreateUsing(function (array $data) {
                            $item = Item::findOrFail($data['item_id']);

                            return [...$data, 'unit_price' => $item->price, 'item_name' => $data['item_name'] ?: $item->name];
                        })
                        ->columns(4)
                        ->minItems(1)
                        ->addActionLabel('Tambah barang')
                        ->label('Item Pesanan'),
                ]),

            // PRD §4.4 skenario B: kasir menerima uang langsung, jadi tidak ada tahap verifikasi.
            Forms\Components\Section::make('Pembayaran di kasir')
                ->visibleOn('create')
                ->schema([
                    Forms\Components\ToggleButtons::make('payment_kind')
                        ->options(['penuh' => 'Bayar penuh', 'dp' => 'DP 50%'])
                        ->default('penuh')
                        ->inline()
                        ->required()
                        ->live()
                        ->visible(fn (Get $get) => $get('type') === 'rental')
                        ->label('Nominal'),
                    Forms\Components\ToggleButtons::make('payment_method')
                        ->options(['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'])
                        ->icons(['tunai' => 'heroicon-m-banknotes', 'transfer' => 'heroicon-m-building-library', 'qris' => 'heroicon-m-qr-code'])
                        ->default('tunai')
                        ->inline()
                        ->required()
                        ->label('Metode'),
                    Forms\Components\Placeholder::make('amount_due')
                        ->label('Diterima kasir sekarang')
                        ->content(fn (Get $get) => self::walkinAmountDue($get)),
                ])->columns(3),
        ]);
    }

    /** Yang harus dibayar, dihitung dari harga barang (bukan dari isian form). */
    private static function walkinAmountDue(Get $get): HtmlString|string
    {
        $lines = collect($get('orderItems') ?? [])->filter(fn ($line) => filled($line['item_id'] ?? null));
        if ($lines->isEmpty()) {
            return 'Tambahkan barang dulu';
        }

        $rental = $get('type') === 'rental';
        if ($rental && (blank($get('start_date')) || blank($get('end_date')))) {
            return 'Isi tanggal sewa dulu';
        }

        $days = $rental ? RentalPeriod::daysBetween((string) $get('start_date'), (string) $get('end_date')) : 1;
        $prices = Item::whereIn('id', $lines->pluck('item_id'))->pluck('price', 'id');
        $total = $lines->sum(fn ($line) => max(1, (int) ($line['qty'] ?? 1)) * (float) ($prices[$line['item_id']] ?? 0) * $days);
        $rupiah = fn (float $v) => e('Rp '.number_format($v, 0, ',', '.'));

        if ($rental && $get('payment_kind') === 'dp') {
            return new HtmlString('<strong class="text-lg">'.$rupiah(round($total / 2)).'</strong><br><span class="text-sm text-gray-500">DP dari total '.$rupiah($total).'. Sisanya dilunasi sebelum serah terima.</span>');
        }

        return new HtmlString('<strong class="text-lg">'.$rupiah($total).'</strong>'.($rental ? '<br><span class="text-sm text-gray-500">'.$days.' hari sewa</span>' : ''));
    }

    /** Badge sumber pesanan; dipakai juga di widget dasbor. */
    public static function sourceColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('source')
            ->badge()
            ->formatStateUsing(fn (?string $state) => Order::SOURCES[$state] ?? $state)
            ->icon(fn (?string $state) => $state === 'walkin' ? 'heroicon-m-building-storefront' : 'heroicon-m-globe-alt')
            ->color('gray')
            ->label('Sumber');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['user:id,name,phone', 'identityDocument', 'payments'])
                ->withExists(['payments as has_proof' => fn ($q) => $q->whereNotNull('proof_path')]))
            ->columns([
                Tables\Columns\TextColumn::make('order_no')->searchable()->sortable()->fontFamily('mono')->weight('bold')->label('No. Order'),
                Tables\Columns\TextColumn::make('user.name')->searchable()->label('Pelanggan'),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'rental' ? 'Sewa' : 'Beli')
                    ->color('gray')
                    ->label('Tipe'),
                self::sourceColumn(),
                Tables\Columns\TextColumn::make('start_date')->date('d/m/Y')->label('Mulai'),
                Tables\Columns\TextColumn::make('end_date')->date('d/m/Y')->label('Selesai'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray')
                    ->icon(fn (string $state) => OrderStatus::tryFrom($state)?->icon())
                    ->formatStateUsing(fn (string $state) => OrderStatus::tryFrom($state)?->label() ?? $state)
                    ->label('Status'),
                Tables\Columns\IconColumn::make('has_proof')
                    ->label('Bukti')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark'),
                Tables\Columns\TextColumn::make('identityDocument.status')
                    ->label('KTP')
                    ->badge()
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state, Order $record) => $record->identityDocument?->status_label),
                Tables\Columns\TextColumn::make('total')->money('IDR')->weight('bold')->label('Total'),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d/m/Y H:i')->toggleable(isToggledHiddenByDefault: true)->label('Dibuat'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(OrderStatus::options()),
                Tables\Filters\SelectFilter::make('type')->options(['rental' => 'Sewa', 'sale' => 'Beli']),
                // Dipakai tautan antrean di dasbor (CashierQueueWidget).
                Tables\Filters\Filter::make('ktp_menunggu')
                    ->label('KTP belum dicek')
                    ->query(fn (Builder $query) => $query->whereRelation('identityDocument', 'status', KtpStatus::MenungguCek->value)),
                Tables\Filters\Filter::make('siap_diambil')
                    ->label('Siap diambil')
                    ->query(fn (Builder $query) => $query->whereIn('status', [OrderStatus::Dibooking->value, OrderStatus::Dibayar->value])),
                Tables\Filters\Filter::make('harus_kembali')
                    ->label('Harus kembali hari ini / terlambat')
                    ->query(fn (Builder $query) => $query->where('status', OrderStatus::SedangDisewa->value)
                        ->whereDate('end_date', '<=', today())),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    self::viewProofAction(),
                    self::verifyPaymentAction(),
                    self::ktpLinkAction(),
                    self::checkKtpAction(),
                    self::settlementAction(),
                    self::handoverAction(),
                    self::completeSaleAction(),
                    self::returnAction(),
                    self::releaseKtpAction(),
                    self::cancelAction(),
                    Tables\Actions\Action::make('print_nota')
                        ->label('Nota PDF')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->url(fn (Order $record) => route('order.nota', $record->order_no))
                        ->openUrlInNewTab(),
                    Tables\Actions\EditAction::make()->label('Detail'),
                ])->button()->label('Aksi'),
            ]);
    }

    // ------------------------------------------------------------------ aksi

    public static function viewProofAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('view_payment_proof')
            ->label('Bukti Bayar')
            ->icon('heroicon-o-eye')
            ->color('warning')
            ->visible(fn (Order $record) => (bool) $record->has_proof)
            ->modalWidth('4xl')
            ->modalHeading(fn (Order $record) => 'Bukti Pembayaran Order #'.$record->order_no)
            ->modalContent(fn (Order $record) => view('filament.modals.view-payment-proof', ['order' => $record]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /** §4.3 Setujui → Dibooking/Dibayar, Tolak → Ditolak (stok dilepas). */
    public static function verifyPaymentAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('verifikasi')
            ->label('Verifikasi Bayar')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Order $record) => $record->status === OrderStatus::MenungguVerifikasi->value)
            ->modalWidth('5xl')
            ->modalHeading(fn (Order $record) => 'Verifikasi Pembayaran Order #'.$record->order_no)
            ->modalDescription('Periksa bukti transfer dan nominal sebelum menyetujui.')
            ->modalContent(fn (Order $record) => view('filament.modals.view-payment-proof', ['order' => $record]))
            ->form([
                Forms\Components\Select::make('action')
                    ->options([
                        'approve' => 'Setujui Pembayaran & Booking (Valid)',
                        'reject' => 'Tolak Pembayaran (Tidak Valid / Belum Masuk)',
                    ])
                    ->default('approve')
                    ->required()
                    ->live()
                    ->label('Keputusan Verifikasi'),
                Forms\Components\Textarea::make('note')
                    ->label('Alasan Penolakan')
                    ->required(fn (Get $get) => $get('action') === 'reject')
                    ->visible(fn (Get $get) => $get('action') === 'reject'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                if ($data['action'] === 'approve') {
                    $wf->approvePayment($record, auth()->user());

                    return 'Pembayaran diverifikasi. Status: '.OrderStatus::from($record->status)->label().'.';
                }

                $wf->rejectPayment($record, auth()->user(), $data['note'] ?? null);

                return 'Pesanan ditolak dan stok dilepas.';
            }));
    }

    /** §4.4 QR unggah KTP di meja kasir: pelanggan walk-in tidak perlu login. */
    public static function ktpLinkAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('ktp_link')
            ->label('QR Unggah KTP')
            ->icon('heroicon-o-qr-code')
            ->color('gray')
            ->visible(fn (Order $record) => $record->acceptsKtpUpload())
            ->modalWidth('md')
            ->modalHeading(fn (Order $record) => 'Unggah KTP untuk #'.$record->order_no)
            ->modalContent(fn (Order $record) => view('filament.modals.ktp-link', [
                'url' => KtpLinkController::urlFor($record),
                'orderNo' => $record->order_no,
                'minutes' => KtpLinkController::VALID_MINUTES,
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /** §4.4 Cross-check KTP yang diunggah pelanggan. */
    public static function checkKtpAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('check_ktp')
            ->label('Cek KTP')
            ->icon('heroicon-o-identification')
            ->color('info')
            ->visible(fn (Order $record) => $record->type === 'rental'
                && $record->status === OrderStatus::Dibooking->value
                && $record->identityDocument?->status === KtpStatus::MenungguCek->value)
            ->modalContent(fn (Order $record) => view('filament.modals.view-ktp', ['order' => $record]))
            ->form([
                Forms\Components\Radio::make('decision')
                    ->options(['verify' => 'Cocok dengan KTP asli & pemesan', 'reject' => 'Tidak cocok / buram — minta unggah ulang'])
                    ->default('verify')
                    ->required()
                    ->label('Hasil Pengecekan'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                if ($data['decision'] === 'verify') {
                    $wf->verifyKtp($record, auth()->user());

                    return 'KTP terverifikasi.';
                }

                $wf->rejectKtp($record, auth()->user());

                return 'KTP ditolak. Minta pelanggan mengunggah ulang.';
            }));
    }

    /** Pelunasan sisa DP di toko (wajib sebelum serah terima). */
    public static function settlementAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('pelunasan')
            ->label('Catat Pelunasan')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::Dibooking->value, OrderStatus::SedangDisewa->value], true)
                && $record->remaining_payment > 0)
            ->modalDescription(fn (Order $record) => 'Sisa tagihan: Rp '.number_format($record->remaining_payment, 0, ',', '.'))
            ->form([
                Forms\Components\Select::make('method')
                    ->options(['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'])
                    ->default('tunai')
                    ->required()
                    ->label('Metode Pembayaran'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $wf->recordSettlement($record, auth()->user(), $data['method']);

                return 'Pelunasan tercatat.';
            }));
    }

    /** §4.4 Serah terima: Dibooking → Sedang Disewa (syarat: KTP terverifikasi & lunas). */
    public static function handoverAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('handover')
            ->label('Serah Terima')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('primary')
            ->visible(fn (Order $record) => $record->type === 'rental' && $record->status === OrderStatus::Dibooking->value)
            ->requiresConfirmation()
            ->modalHeading('Serah Terima Alat Camping')
            ->modalDescription('Syarat: KTP sudah terverifikasi dan pembayaran lunas. Status akan menjadi "Sedang Disewa".')
            ->action(fn (Order $record) => self::run(function (OrderWorkflow $wf) use ($record) {
                $wf->handover($record);

                return 'Barang diserahterimakan. Silakan cetak nota.';
            }));
    }

    /** §4.2 Barang jual sudah diambil: Dibayar → Selesai. */
    public static function completeSaleAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('complete_sale')
            ->label('Barang Diambil')
            ->icon('heroicon-o-shopping-bag')
            ->color('success')
            ->visible(fn (Order $record) => $record->type === 'sale' && $record->status === OrderStatus::Dibayar->value)
            ->requiresConfirmation()
            ->action(fn (Order $record) => self::run(function (OrderWorkflow $wf) use ($record) {
                $wf->completeSale($record);

                return 'Pesanan pembelian selesai.';
            }));
    }

    /** §4.5 Pengembalian: kondisi per item, denda overtime otomatis, denda kerusakan, kehilangan. */
    public static function returnAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('pengembalian')
            ->label('Proses Kembali')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->visible(fn (Order $record) => $record->type === 'rental' && $record->status === OrderStatus::SedangDisewa->value)
            ->modalWidth('4xl')
            ->fillForm(function (Order $record) {
                [$lateDays, $fine] = app(OrderWorkflow::class)->lateFineFor($record, today()->toDateString());

                return [
                    'returned_date' => today()->toDateString(),
                    'late_days_info' => $lateDays,
                    'late_fine' => $fine,
                    'fine_payment_method' => 'tunai',
                    'items' => self::returnRows($record),
                ];
            })
            ->form([
                Forms\Components\DatePicker::make('returned_date')->required()->label('Tanggal Kembali Aktual'),
                Forms\Components\TextInput::make('late_days_info')->disabled()->dehydrated(false)->label('Hari Terlambat (dihitung saat simpan)'),
                Forms\Components\TextInput::make('late_fine')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->label('Denda Overtime (otomatis: tarif harian × hari terlambat, bisa dikoreksi)'),
                Forms\Components\TextInput::make('fine_note')->label('Catatan Koreksi Denda'),
                Forms\Components\Repeater::make('items')
                    ->label('Pemeriksaan Kondisi per Barang')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columns(4)
                    ->schema([
                        Forms\Components\Hidden::make('item_id'),
                        Forms\Components\TextInput::make('name')->disabled()->dehydrated(false)->label('Barang'),
                        Forms\Components\TextInput::make('qty')->numeric()->minValue(0)->required()->label('Qty'),
                        Forms\Components\Select::make('condition')
                            ->options(['baik' => 'Baik', 'rusak' => 'Rusak', 'hilang' => 'Hilang'])
                            ->required()
                            ->label('Kondisi'),
                        Forms\Components\TextInput::make('fine_amount')->numeric()->minValue(0)->default(0)->prefix('Rp')->label('Denda Rusak/Ganti'),
                    ]),
                Forms\Components\Select::make('fine_payment_method')
                    ->options(['tunai' => 'Tunai di Toko', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'])
                    ->required()
                    ->label('Metode Bayar Denda (tercatat sebagai pemasukan)'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $wf->processReturn($record, auth()->user(), $data);

                return $record->status_note
                    ? 'Order selesai dengan catatan: barang hilang & KTP ditahan.'
                    : 'Order selesai. Stok kembali tersedia dan file KTP dihapus permanen.';
            }));
    }

    public static function releaseKtpAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('release_ktp')
            ->label('Kembalikan & Hapus KTP')
            ->icon('heroicon-o-lock-open')
            ->color('warning')
            ->visible(fn (Order $record) => $record->identityDocument?->status === KtpStatus::Ditahan->value)
            ->requiresConfirmation()
            ->modalDescription('Gunakan setelah kewajiban atas barang hilang diselesaikan. File KTP akan dihapus permanen.')
            ->action(fn (Order $record) => self::run(function (OrderWorkflow $wf) use ($record) {
                $wf->releaseHeldKtp($record);

                return 'KTP dilepas dan dihapus.';
            }));
    }

    public static function cancelAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Order $record) => in_array($record->status, [
                OrderStatus::MenungguVerifikasi->value, OrderStatus::Dibooking->value, OrderStatus::Dibayar->value,
            ], true))
            ->requiresConfirmation()
            ->form([Forms\Components\Textarea::make('note')->required()->label('Alasan Pembatalan (mis. no-show)')])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $wf->cancel($record, $data['note']);

                return 'Pesanan dibatalkan.';
            }));
    }

    // ------------------------------------------------------------------ helper

    /** Jalankan aksi workflow dan tampilkan hasilnya sebagai notifikasi. */
    private static function run(Closure $callback): void
    {
        try {
            $message = $callback(app(OrderWorkflow::class));
            Notification::make()->title($message)->success()->send();
        } catch (OrderFlowException $e) {
            Notification::make()->title('Aksi ditolak')->body($e->getMessage())->danger()->send();
        }
    }

    /** Baris pemeriksaan pengembalian; paket dipecah ke komponennya. */
    private static function returnRows(Order $order): array
    {
        $order->loadMissing('orderItems.item', 'orderItems.bundle.bundleItems.item');
        $rows = [];

        foreach ($order->orderItems as $line) {
            if ($line->item_id) {
                $rows[$line->item_id] ??= ['item_id' => $line->item_id, 'name' => $line->item?->name ?? $line->item_name, 'qty' => 0, 'condition' => 'baik', 'fine_amount' => 0];
                $rows[$line->item_id]['qty'] += $line->qty;
            }

            foreach ($line->bundle?->bundleItems ?? [] as $bi) {
                $rows[$bi->item_id] ??= ['item_id' => $bi->item_id, 'name' => $bi->item?->name, 'qty' => 0, 'condition' => 'baik', 'fine_amount' => 0];
                $rows[$bi->item_id]['qty'] += $line->qty * $bi->qty;
            }
        }

        return array_values($rows);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
