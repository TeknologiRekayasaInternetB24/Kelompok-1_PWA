<?php

namespace App\Filament\Resources;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Exceptions\OrderFlowException;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Item;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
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

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Data Pemesan & Transaksi (Walk-in / Online)')
                ->schema([
                    Forms\Components\TextInput::make('order_no')
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn('edit')
                        ->label('Nomor Order'),
                    Forms\Components\Select::make('source')
                        ->options(['online' => 'Online Booking', 'walkin' => 'Walk-in Toko'])
                        ->default('walkin')
                        ->required()
                        ->disabledOn('edit')
                        ->label('Sumber Pesanan'),
                    Forms\Components\Select::make('user_id')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->disabledOn('edit')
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
                        ->default(OrderStatus::MenungguVerifikasi->value)
                        ->required()
                        ->disabledOn('edit')
                        ->helperText(fn (string $operation) => $operation === 'edit'
                            ? 'Status diubah melalui tombol aksi di daftar pesanan agar alur tetap valid.'
                            : 'Walk-in yang sudah dibayar: pilih Dibooking (sewa) / Dibayar (beli).')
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

            Forms\Components\Section::make('Daftar Barang (Snapshot)')
                ->schema([
                    Forms\Components\Repeater::make('orderItems')
                        ->relationship('orderItems')
                        ->disabledOn('edit')
                        ->schema([
                            Forms\Components\Select::make('item_id')
                                ->label('Barang')
                                ->options(fn () => Item::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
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
                                ->label('Qty'),
                            Forms\Components\TextInput::make('unit_price')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->required()
                                ->helperText('Sewa: tarif per hari')
                                ->label('Harga Satuan'),
                        ])
                        ->columns(4)
                        ->minItems(1)
                        ->label('Item Pesanan'),
                ]),
        ]);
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
                Tables\Columns\TextColumn::make('source')->badge()->formatStateUsing(fn ($state) => strtoupper($state))->label('Sumber'),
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
