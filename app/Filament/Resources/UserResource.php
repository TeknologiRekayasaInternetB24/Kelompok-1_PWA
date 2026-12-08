<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';
    protected static string | \UnitEnum | null $navigationGroup = 'Pengguna & Otoritas';
    protected static ?string $navigationLabel = 'Pelanggan & Staf';

    // RBAC: Hanya Owner yang bisa mengelola akun pengguna/admin (Admin dilarang)
    public static function canViewAny(): bool
    {
        return Auth::user()?->can('kelola pengguna') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label('Nama Lengkap'),
                TextInput::make('email')
                    ->email()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->label('Alamat Email (Opsional untuk walk-in)'),
                TextInput::make('phone')
                    ->tel()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true)
                    ->label('Nomor HP / WhatsApp'),
                Select::make('roles')
                    ->relationship('roles', 'name')
                    ->preload()
                    ->label('Peran (RBAC)'),
                TextInput::make('password')
                    ->password()
                    ->dehydrateStateUsing(fn ($state) => !empty($state) ? Hash::make($state) : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $context): bool => $context === 'create')
                    // Sama dengan pendaftaran pelanggan; akun staf justru yang paling perlu kuat
                    ->rule(Password::min(8)->letters()->mixedCase()->numbers()->symbols())
                    ->label('Password'),
                Toggle::make('is_active')
                    ->default(true)
                    ->label('Status Akun Aktif'),
                Textarea::make('address')
                    ->columnSpanFull()
                    ->label('Alamat Domisili'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->weight('bold')
                    ->label('Nama'),
                TextColumn::make('phone')
                    ->searchable()
                    ->label('No. HP'),
                TextColumn::make('email')
                    ->searchable()
                    ->label('Email'),
                TextColumn::make('roles.name')
                    ->badge()
                    ->label('Peran'),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
                TextColumn::make('created_at')
                    ->date('d/m/Y')
                    ->label('Terdaftar'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->relationship('roles', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /** Log perubahan akun: peran & status, tanpa isi password. */
    public static function logSaved(User $user, string $event, array $changed = []): void
    {
        Log::notice($event, [
            'target_user_id' => $user->id,
            'roles' => $user->roles()->pluck('name')->all(),
            'is_active' => $user->is_active,
            'changed' => array_values(array_diff($changed, ['updated_at', 'remember_token'])),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
