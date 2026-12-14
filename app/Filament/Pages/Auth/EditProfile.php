<?php

namespace App\Filament\Pages\Auth;

use App\Models\Division;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EditProfile extends BaseEditProfile
{
    protected static ?string $title = 'Profil Saya · Pengurus HIMADIRA';

    public static function getLabel(): string
    {
        return 'Profil Saya';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/profile') => 'Profil Saya',
        ];
    }

    public function form(Schema $schema): Schema
    {
        $user = $this->getUser();

        return $schema
            ->components([
                Section::make('Foto & Identitas Pengurus')
                    ->description('Perbarui foto profil, nama tampilan, nomor WhatsApp, dan email akun kepengurusan Anda.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('avatar')
                            ->label('Foto Profil')
                            ->image()
                            ->maxSize(4096)
                            ->avatar()
                            ->imageEditor()
                            ->circleCropper()
                            ->disk('public')
                            ->directory('himadira/portraits')
                            ->helperText('Klik ikon pensil pada foto untuk crop lingkaran (1:1).')
                            ->columnSpanFull(),
                        $this->getNameFormComponent()
                            ->label('Nama Lengkap'),
                        TextInput::make('username')
                            ->label('Username')
                            ->maxLength(60)
                            ->unique(ignoreRecord: true)
                            ->helperText('Digunakan untuk login selain alamat email.'),
                        TextInput::make('nim')
                            ->label('NIM')
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        $this->getEmailFormComponent()
                            ->label('Alamat Email'),
                        TextInput::make('phone')
                            ->label('Nomor WhatsApp / HP')
                            ->tel()
                            ->maxLength(25)
                            ->placeholder('0812xxxxxxxx'),
                        TextInput::make('position')
                            ->label('Jabatan Kepengurusan')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('division_id')
                            ->label('Biro / Departemen')
                            ->options(fn () => Division::orderBy('sort_order')->pluck('name', 'id'))
                            ->disabled()
                            ->dehydrated(false),
                        Placeholder::make('attendance_info')
                            ->label('Tingkat Kehadiran Rapat')
                            ->content(fn () => ($user->attendance_rate ?? 0) . '% pada periode aktif')
                            ->columnSpan(1),
                        Placeholder::make('roles_info')
                            ->label('Hak Akses Role')
                            ->content(fn () => implode(', ', $user->getRoleNames()->all()) ?: 'pengurus')
                            ->columnSpan(1),
                    ]),

                Section::make('Keamanan & Kata Sandi')
                    ->description('Kosongkan kolom kata sandi baru jika tidak ingin mengubah kata sandi saat ini.')
                    ->schema([
                        $this->getPasswordFormComponent()
                            ->label('Kata Sandi Baru'),
                        $this->getPasswordConfirmationFormComponent()
                            ->label('Konfirmasi Kata Sandi Baru'),
                        $this->getCurrentPasswordFormComponent()
                            ->label('Kata Sandi Saat Ini'),
                    ]),
            ]);
    }
}
