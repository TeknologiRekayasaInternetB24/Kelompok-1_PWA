<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Hidden;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Exceptions\OrderFlowException;
use App\Filament\Resources\OrderResource\Pages;
use App\Http\Controllers\KtpLinkController;
use App\Models\Order;
use App\Services\OrderWorkflow;
use App\Support\NotaLink;
use Closure;
use Filament\Forms;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string | \UnitEnum | null $navigationGroup = 'Transaksi & Operasional';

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

    /** Detail pesanan (edit). Form transaksi walk-in ada di Pages\CreateOrder. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data pesanan')
                ->schema([
                    TextInput::make('order_no')
                        ->disabled()
                        ->dehydrated(false)
                        ->label('Nomor Order'),
                    TextInput::make('transaction_no')
                        ->disabled()
                        ->dehydrated(false)
                        ->visible(fn (?Order $record) => filled($record?->transaction_no))
                        ->helperText('Satu transaksi walk-in berisi sewa dan beli; notanya digabung.')
                        ->label('Nomor Transaksi'),
                    Select::make('source')
                        ->options(Order::SOURCES)
                        ->disabled()
                        ->label('Sumber Pesanan'),
                    Select::make('user_id')
                        ->relationship('user', 'name')
                        ->disabled()
                        ->label('Pelanggan'),
                    Select::make('type')
                        ->options(['rental' => 'Sewa', 'sale' => 'Beli'])
                        ->disabled()
                        ->label('Jenis'),
                    DatePicker::make('start_date')
                        ->visible(fn (?Order $record) => $record?->type === 'rental')
                        ->disabled()
                        ->label('Mulai Sewa'),
                    DatePicker::make('end_date')
                        ->visible(fn (?Order $record) => $record?->type === 'rental')
                        ->disabled()
                        ->label('Selesai Sewa'),
                    Select::make('status')
                        ->options(OrderStatus::options())
                        ->disabled()
                        ->helperText('Status diubah melalui tombol aksi di daftar pesanan agar alur tetap valid.')
                        ->label('Status Order'),
                    Placeholder::make('total_display')
                        ->label('Total Transaksi')
                        ->content(fn (?Order $record) => 'Rp '.number_format((float) $record?->total, 0, ',', '.')),
                    Textarea::make('status_note')
                        ->label('Catatan')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Informasi Pembayaran & Bukti Transfer Pelanggan')
                ->schema([
                    Placeholder::make('payment_info_display')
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
                    Placeholder::make('payment_proof_display')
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

            Section::make('Barang')
                ->schema([
                    Repeater::make('orderItems')
                        ->relationship('orderItems')
                        ->disabled()
                        ->schema([
                            TextInput::make('item_name')->label('Barang'),
                            TextInput::make('qty')->label('Qty'),
                            TextInput::make('unit_price')->prefix('Rp')->label('Harga Satuan'),
                        ])
                        ->columns(3)
                        ->label('Item Pesanan'),
                ]),
        ]);
    }

    /** Badge sumber pesanan; dipakai juga di widget dasbor. */
    public static function sourceColumn(): TextColumn
    {
        return TextColumn::make('source')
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
                TextColumn::make('order_no')->searchable()->sortable()->fontFamily('mono')->weight('bold')->label('No. Order'),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i')->sortable()->label('Tgl Pesan'),
                TextColumn::make('user.name')->searchable()->label('Pelanggan'),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'rental' ? 'Sewa' : 'Beli')
                    ->color('gray')
                    ->label('Tipe'),
                self::sourceColumn(),
                TextColumn::make('start_date')->date('d/m/Y')->label('Mulai'),
                TextColumn::make('end_date')->date('d/m/Y')->label('Selesai'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray')
                    ->icon(fn (string $state) => OrderStatus::tryFrom($state)?->icon())
                    ->formatStateUsing(fn (string $state) => OrderStatus::tryFrom($state)?->label() ?? $state)
                    ->label('Status'),
                IconColumn::make('has_proof')
                    ->label('Bukti')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark'),
                TextColumn::make('identityDocument.status')
                    ->label('KTP')
                    ->badge()
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state, Order $record) => $record->identityDocument?->status_label),
                TextColumn::make('total')->money('IDR')->weight('bold')->sortable()->label('Total'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(OrderStatus::options()),
                SelectFilter::make('type')->options(['rental' => 'Sewa', 'sale' => 'Beli']),
                SelectFilter::make('periode_dibuat')
                    ->label('Periode Tanggal Pesan')
                    ->options([
                        'hari_ini' => 'Hari Ini',
                        'minggu_ini' => 'Minggu Ini',
                        'bulan_ini' => 'Bulan Ini',
                        'tahun_ini' => 'Tahun Ini',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'hari_ini' => $query->whereDate('created_at', today()),
                        'minggu_ini' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                        'bulan_ini' => $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
                        'tahun_ini' => $query->whereYear('created_at', now()->year),
                        default => $query,
                    }),
                Filter::make('tanggal_pesanan')
                    ->label('Rentang Tanggal Pesan')
                    ->form([
                        Forms\Components\DatePicker::make('dari')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai')->label('Sampai Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
                // Dipakai tautan antrean di dasbor (CashierQueueWidget).
                Filter::make('ktp_menunggu')
                    ->label('KTP belum dicek')
                    ->query(fn (Builder $query) => $query->whereRelation('identityDocument', 'status', KtpStatus::MenungguCek->value)),
                Filter::make('siap_diambil')
                    ->label('Siap diambil')
                    ->query(fn (Builder $query) => $query->whereIn('status', [OrderStatus::Dibooking->value, OrderStatus::Dibayar->value])),
                Filter::make('harus_kembali')
                    ->label('Harus kembali hari ini / terlambat')
                    ->query(fn (Builder $query) => $query->where('status', OrderStatus::SedangDisewa->value)
                        ->whereDate('end_date', '<=', today())),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::viewProofAction(),
                    self::verifyPaymentAction(),
                    self::ktpLinkAction(),
                    self::uploadKtpManualAction(),
                    self::checkKtpAction(),
                    self::settlementAction(),
                    self::handoverAction(),
                    self::completeSaleAction(),
                    self::returnAction(),
                    self::releaseKtpAction(),
                    self::cancelAction(),
                    self::printNotaAction(),
                    self::sendNotaAction(),
                    EditAction::make()->label('Detail'),
                ])->button()->label('Aksi'),
            ]);
    }

    // ------------------------------------------------------------------ aksi

    public static function viewProofAction(): Action
    {
        return Action::make('view_payment_proof')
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
    public static function verifyPaymentAction(): Action
    {
        return Action::make('verifikasi')
            ->label('Verifikasi Bayar')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Order $record) => $record->status === OrderStatus::MenungguVerifikasi->value)
            ->modalWidth('5xl')
            ->modalHeading(fn (Order $record) => 'Verifikasi Pembayaran Order #'.$record->order_no)
            ->modalDescription('Periksa bukti transfer dan nominal sebelum menyetujui.')
            ->modalContent(fn (Order $record) => view('filament.modals.view-payment-proof', ['order' => $record]))
            ->schema([
                Select::make('action')
                    ->options([
                        'approve' => 'Setujui Pembayaran & Booking (Valid)',
                        'reject' => 'Tolak Pembayaran (Tidak Valid / Belum Masuk)',
                    ])
                    ->default('approve')
                    ->required()
                    ->live()
                    ->label('Keputusan Verifikasi'),
                Textarea::make('note')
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

    /** Cetak nota di toko (PDF, tab baru). */
    public static function printNotaAction(): Action
    {
        return Action::make('print_nota')
            ->label('Cetak Nota')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->url(fn (Order $record) => route('order.nota', $record->order_no))
            ->openUrlInNewTab();
    }

    /** Kirim tautan nota ke WhatsApp pelanggan (bisa dibuka tanpa akun). */
    public static function sendNotaAction(): Action
    {
        return Action::make('send_nota')
            ->label('Kirim Nota ke WA')
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->color('gray')
            ->visible(fn (Order $record) => NotaLink::whatsappUrl($record) !== null)
            ->url(fn (Order $record) => NotaLink::whatsappUrl($record))
            ->openUrlInNewTab();
    }

    /** §4.4 QR unggah KTP di meja kasir: pelanggan walk-in tidak perlu login. */
    public static function ktpLinkAction(): Action
    {
        return Action::make('ktp_link')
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

    /** Unggah foto KTP manual langsung oleh kasir (drag & drop). */
    public static function uploadKtpManualAction(): Action
    {
        return Action::make('upload_ktp_manual')
            ->label('Upload KTP Manual')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('primary')
            ->visible(fn (Order $record) => $record->acceptsKtpUpload())
            ->modalHeading(fn (Order $record) => 'Upload KTP Manual #'.$record->order_no)
            ->modalDescription('Drag & drop foto KTP pelanggan (JPG/PNG, maks. 3 MB). Disimpan terenkripsi di disk privat.')
            ->schema([
                Forms\Components\FileUpload::make('ktp_file')
                    ->label('Foto KTP Pelanggan (Drag & Drop)')
                    ->disk('local')
                    ->directory('private/ktp-temp')
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(3072)
                    ->fetchFileInformation(false)
                    ->imagePreviewHeight('180')
                    ->required(),
                Forms\Components\Toggle::make('verify_now')
                    ->label('Langsung verifikasi KTP cocok dengan asli')
                    ->default(true),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $tempPath = $data['ktp_file'];
                $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($tempPath);
                $uploaded = new \Illuminate\Http\UploadedFile($fullPath, basename($fullPath), mime_content_type($fullPath) ?: 'image/jpeg', null, true);

                app(\App\Services\KtpStorage::class)->store($record, $uploaded);
                \Illuminate\Support\Facades\Storage::disk('local')->delete($tempPath);

                if (! empty($data['verify_now'])) {
                    $wf->verifyKtp($record->fresh(), auth()->user());

                    return $record->fresh()->status === OrderStatus::SedangDisewa->value
                        ? 'KTP diunggah & terverifikasi. Status: Sedang Disewa.'
                        : 'KTP diunggah & terverifikasi.';
                }

                return 'Foto KTP berhasil diunggah. Silakan pilih Cek KTP untuk verifikasi.';
            }));
    }

    /** §4.4 Cross-check KTP yang diunggah pelanggan. */
    public static function checkKtpAction(): Action
    {
        return Action::make('check_ktp')
            ->label('Cek KTP')
            ->icon('heroicon-o-identification')
            ->color('info')
            ->visible(fn (Order $record) => $record->type === 'rental'
                && $record->status === OrderStatus::Dibooking->value
                && $record->identityDocument?->status === KtpStatus::MenungguCek->value)
            ->modalContent(fn (Order $record) => view('filament.modals.view-ktp', ['order' => $record]))
            ->schema([
                Radio::make('decision')
                    ->options(['verify' => 'Cocok dengan KTP asli & pemesan', 'reject' => 'Tidak cocok / buram — minta unggah ulang'])
                    ->default('verify')
                    ->required()
                    ->label('Hasil Pengecekan'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                if ($data['decision'] === 'verify') {
                    $wf->verifyKtp($record, auth()->user());

                    return $record->status === OrderStatus::SedangDisewa->value
                        ? 'KTP terverifikasi. Status: Sedang Disewa, barang boleh diserahkan.'
                        : 'KTP terverifikasi. Catat pelunasan sisa Rp '.number_format($record->remaining_payment, 0, ',', '.').' sebelum barang diserahkan.';
                }

                $wf->rejectKtp($record, auth()->user());

                return 'KTP ditolak. Minta pelanggan mengunggah ulang.';
            }));
    }

    /** Pelunasan sisa DP di toko (wajib sebelum barang keluar). */
    public static function settlementAction(): Action
    {
        return Action::make('pelunasan')
            ->label('Catat Pelunasan')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::Dibooking->value, OrderStatus::SedangDisewa->value], true)
                && $record->remaining_payment > 0)
            ->modalDescription(fn (Order $record) => 'Sisa tagihan: Rp '.number_format($record->remaining_payment, 0, ',', '.'))
            ->schema([
                Select::make('method')
                    ->options(['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'])
                    ->default('tunai')
                    ->required()
                    ->label('Metode Pembayaran'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $wf->recordSettlement($record, auth()->user(), $data['method']);

                return $record->status === OrderStatus::SedangDisewa->value
                    ? 'Pelunasan tercatat. Status: Sedang Disewa, barang boleh diserahkan.'
                    : 'Pelunasan tercatat.'.($record->type === 'rental' && $record->status === OrderStatus::Dibooking->value ? ' Cek KTP pelanggan sebelum barang diserahkan.' : '');
            }));
    }

    /**
     * §4.4 Serah terima manual: Dibooking → Sedang Disewa. Biasanya status sudah berpindah sendiri
     * saat KTP dicek / pelunasan dicatat; tombol ini hanya muncul untuk pesanan lama yang tertinggal.
     */
    public static function handoverAction(): Action
    {
        return Action::make('handover')
            ->label('Serah Terima')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('primary')
            ->visible(fn (Order $record) => $record->type === 'rental' && $record->status === OrderStatus::Dibooking->value
                && $record->identityDocument?->status === KtpStatus::Terverifikasi->value
                && $record->remaining_payment <= 0)
            ->requiresConfirmation()
            ->modalHeading('Serah Terima Alat Camping')
            ->modalDescription('Syarat: KTP sudah terverifikasi dan pembayaran lunas. Status akan menjadi "Sedang Disewa".')
            ->action(fn (Order $record) => self::run(function (OrderWorkflow $wf) use ($record) {
                $wf->handover($record);

                return 'Barang diserahterimakan. Silakan cetak nota.';
            }));
    }

    /** §4.2 Barang jual sudah diambil: Dibayar → Selesai. */
    public static function completeSaleAction(): Action
    {
        return Action::make('complete_sale')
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
    public static function returnAction(): Action
    {
        return Action::make('pengembalian')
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
            ->schema([
                DatePicker::make('returned_date')->required()->label('Tanggal Kembali Aktual'),
                TextInput::make('late_days_info')->disabled()->dehydrated(false)->label('Hari Terlambat (dihitung saat simpan)'),
                TextInput::make('late_fine')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->label('Denda Overtime (otomatis: tarif harian × hari terlambat, bisa dikoreksi)'),
                TextInput::make('fine_note')->label('Catatan Koreksi Denda'),
                Repeater::make('items')
                    ->label('Pemeriksaan Kondisi per Barang')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columns(4)
                    ->schema([
                        Hidden::make('item_id'),
                        TextInput::make('name')->disabled()->dehydrated(false)->label('Barang'),
                        TextInput::make('qty')->numeric()->minValue(0)->required()->label('Qty'),
                        Select::make('condition')
                            ->options(['baik' => 'Baik', 'rusak' => 'Rusak', 'hilang' => 'Hilang'])
                            ->required()
                            ->label('Kondisi'),
                        TextInput::make('fine_amount')->numeric()->minValue(0)->default(0)->prefix('Rp')->label('Denda Rusak/Ganti'),
                    ]),
                Select::make('fine_payment_method')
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

    public static function releaseKtpAction(): Action
    {
        return Action::make('release_ktp')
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

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Order $record) => in_array($record->status, [
                OrderStatus::MenungguVerifikasi->value, OrderStatus::Dibooking->value, OrderStatus::Dibayar->value,
            ], true))
            ->requiresConfirmation()
            ->schema(fn (Order $record) => [
                Textarea::make('note')->required()->label('Alasan Pembatalan (mis. no-show)'),
                Toggle::make('refunded')
                    ->visible($record->total_paid > 0)
                    ->label('Uang Rp '.number_format($record->total_paid, 0, ',', '.').' dikembalikan ke pelanggan')
                    ->helperText('Aktifkan bila uangnya dikembalikan, supaya tidak dihitung sebagai pemasukan. Biarkan mati bila DP hangus.'),
            ])
            ->action(fn (Order $record, array $data) => self::run(function (OrderWorkflow $wf) use ($record, $data) {
                $wf->cancel($record, $data['note'], (bool) ($data['refunded'] ?? false));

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
        return array_values(array_map(fn (array $row) => $row + ['condition' => 'baik', 'fine_amount' => 0], $order->rentedItems()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
