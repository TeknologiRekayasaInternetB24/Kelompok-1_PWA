<?php

namespace App\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

class ImageField
{
    /**
     * Komponen ganda untuk gambar: Upload File (Drag & Drop, tanpa kompresi) atau Link Eksternal.
     *
     * @param  list<string>  $aspectRatios
     */
    public static function make(
        string $urlField,
        string $directory,
        string $label,
        string $recommendedNote,
        array $aspectRatios = ['4:3', '1:1', '16:9'],
        int $maxSizeKb = 3072,
    ): Group {
        $sourceField = "{$urlField}_source";
        $fileField = "{$urlField}_file";

        return Group::make([
            ToggleButtons::make($sourceField)
                ->label($label)
                ->options([
                    'upload' => 'Upload File (Drag & Drop)',
                    'link' => 'Link Eksternal (URL)',
                ])
                ->icons([
                    'upload' => 'heroicon-m-arrow-up-tray',
                    'link' => 'heroicon-m-link',
                ])
                ->default('upload')
                ->inline()
                ->live()
                ->afterStateHydrated(function (ToggleButtons $component, Get $get) use ($urlField): void {
                    $current = (string) ($get($urlField) ?? '');
                    if ($current !== '' && ! str_starts_with($current, '/storage/')) {
                        $component->state('link');
                    } else {
                        $component->state('upload');
                    }
                }),

            FileUpload::make($fileField)
                ->label('Unggah File Gambar')
                ->disk('public')
                ->directory($directory)
                ->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize($maxSizeKb)
                ->fetchFileInformation(false)
                ->imagePreviewHeight('160')
                ->visible(fn (Get $get): bool => ($get($sourceField) ?? 'upload') === 'upload')
                ->helperText($recommendedNote.' File disimpan apa adanya tanpa kompresi agar kualitas tetap tajam.')
                ->afterStateHydrated(function (FileUpload $component, Get $get) use ($urlField): void {
                    $current = (string) ($get($urlField) ?? '');
                    if (str_starts_with($current, '/storage/')) {
                        $component->state([ltrim(substr($current, strlen('/storage/')), '/')]);
                    }
                }),

            TextInput::make($urlField)
                ->label('Link Eksternal Gambar (HTTPS)')
                ->url()
                ->rule('starts_with:https://')
                ->maxLength(2048)
                ->visible(fn (Get $get): bool => ($get($sourceField) ?? 'upload') === 'link')
                ->helperText('Masukkan tautan gambar HTTPS eksternal (Unsplash, Cloudinary, Imgur, dsb).'),
        ])->columnSpanFull();
    }

    /**
     * Pindahkan hasil upload (jika memilih mode upload) ke $urlField dan bersihkan field bantu.
     */
    public static function resolveUrl(array &$data, string $urlField): void
    {
        $sourceField = "{$urlField}_source";
        $fileField = "{$urlField}_file";
        $source = $data[$sourceField] ?? 'upload';
        $uploaded = $data[$fileField] ?? null;

        if ($source === 'upload') {
            $path = is_array($uploaded) ? reset($uploaded) : $uploaded;
            if (is_string($path) && $path !== '') {
                $data[$urlField] = '/storage/'.ltrim($path, '/');
            } elseif (! str_starts_with((string) ($data[$urlField] ?? ''), '/storage/')) {
                $data[$urlField] = null;
            }
        }

        unset($data[$sourceField], $data[$fileField]);
    }

    /**
     * Siapkan state form untuk halaman Settings (yang tidak memakai Eloquent model langsung).
     */
    public static function hydrateSetting(array $data, string $urlField): array
    {
        $current = (string) ($data[$urlField] ?? '');
        if (str_starts_with($current, '/storage/')) {
            $data["{$urlField}_source"] = 'upload';
            $data["{$urlField}_file"] = ltrim(substr($current, strlen('/storage/')), '/');
        } else {
            $data["{$urlField}_source"] = $current !== '' ? 'link' : 'upload';
            $data["{$urlField}_file"] = null;
        }

        return $data;
    }
}
