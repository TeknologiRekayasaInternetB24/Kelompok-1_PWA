<?php

namespace App\Filament;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Hapus data inventaris lewat persetujuan owner. Siapa boleh apa diputuskan InventoryPolicy:
 * admin melihat "Ajukan hapus", owner melihat "Setujui hapus" / "Tolak hapus".
 */
class DeleteApproval
{
    /** Untuk tabel dan halaman edit. */
    public static function actions(): array
    {
        return [
            Action::make('request_delete')
                ->label('Ajukan hapus')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->authorize('requestDelete')
                ->requiresConfirmation()
                ->modalHeading('Ajukan penghapusan ke owner?')
                ->modalDescription('Data baru terhapus setelah owner menyetujui. Sampai saat itu data tetap tampil di situs.')
                ->modalSubmitActionLabel('Ajukan')
                ->action(function (Model $record): void {
                    $record->forceFill(['delete_requested_by' => auth()->id(), 'delete_requested_at' => now()])->save();
                    Log::notice('data.delete_requested', ['model' => class_basename($record), 'id' => $record->getKey()]);
                    Notification::make()->title('Pengajuan hapus dikirim ke owner')->success()->send();
                }),
            Action::make('reject_delete')
                ->label('Tolak hapus')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                // Bukan izin `delete`: kategori yang sudah berisi barang tetap harus bisa ditolak.
                ->authorize(fn () => auth()->user()->can('hapus inventaris'))
                ->visible(fn (Model $record) => $record->delete_requested_at !== null)
                ->requiresConfirmation()
                ->modalHeading('Tolak pengajuan hapus?')
                ->modalSubmitActionLabel('Tolak')
                ->action(function (Model $record): void {
                    $record->forceFill(['delete_requested_by' => null, 'delete_requested_at' => null])->save();
                    Log::notice('data.delete_rejected', ['model' => class_basename($record), 'id' => $record->getKey()]);
                    Notification::make()->title('Pengajuan hapus ditolak')->success()->send();
                }),
            DeleteAction::make()
                ->label(fn (Model $record) => $record->delete_requested_at ? 'Setujui hapus' : 'Hapus'),
        ];
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('delete_requested_at')
            ->label('Pengajuan hapus')
            ->badge()
            ->color('danger')
            ->formatStateUsing(fn (Model $record) => 'Diajukan '.($record->deleteRequester?->name ?? 'staf'))
            ->placeholder('-');
    }

    public static function filter(): Filter
    {
        return Filter::make('menunggu_hapus')
            ->label('Menunggu persetujuan hapus')
            ->query(fn (Builder $query) => $query->whereNotNull('delete_requested_at'));
    }

    /** Angka di menu untuk owner: jumlah pengajuan yang menunggu. */
    public static function badge(string $model): ?string
    {
        if (! auth()->user()?->can('hapus inventaris')) {
            return null;
        }

        $count = $model::whereNotNull('delete_requested_at')->count();

        return $count > 0 ? (string) $count : null;
    }
}
