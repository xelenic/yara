<?php

namespace App\Filament\Resources\Claims\Schemas;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

class ClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hand-over')
                    ->description('Update this as the winner is contacted and receives their prize.')
                    ->schema([
                        Toggle::make('is_contacted')
                            ->label('Winner contacted')
                            ->helperText(fn (?Claim $record): ?string => $record?->contacted_at
                                ? 'Marked as contacted on '.$record->contacted_at->format('j M Y, g:i A').'.'
                                : null),
                        Select::make('status')
                            ->options(ClaimStatus::class)
                            ->required(),
                        Textarea::make('notes')
                            ->rows(4)
                            ->placeholder('e.g. Called on 20 Dec, prize couriered to Colombo 05'),
                    ]),
                Section::make('Gift')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reference')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable(),
                        TextEntry::make('gift')
                            ->badge(),
                        TextEntry::make('qrCode.house_number')
                            ->label('Yara House'),
                        TextEntry::make('qrCode.serial')
                            ->label('QR code'),
                        TextEntry::make('created_at')
                            ->label('Claimed at')
                            ->dateTime(),
                    ]),
                Section::make('Winner')
                    ->description('As entered by the winner. Correct any typos here.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->maxLength(20),
                        // Not asked on the lucky draw form; can be added after contacting the winner.
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('nic')
                            ->label('NIC')
                            ->maxLength(12),
                        // Not asked on the lucky draw form; added after contacting the winner.
                        Textarea::make('address')
                            ->label('Delivery address')
                            ->rows(3)
                            ->maxLength(1000)
                            ->placeholder('Where to deliver the prize')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
