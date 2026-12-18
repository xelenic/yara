<?php

namespace App\Filament\Resources\QrCodes\Pages;

use App\Actions\ClearPromoData;
use App\Enums\Gift;
use App\Filament\Resources\QrCodes\QrCodeResource;
use App\Models\Claim;
use App\Models\QrCode;
use App\Models\TryAgainScan;
use App\Services\Print\QrCardRenderer;
use App\Services\QrCodeExporter;
use App\Services\QrCodeGenerator;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use RuntimeException;

class ListQrCodes extends ListRecords
{
    protected static string $resource = QrCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->tryAgainQrAction(),
            $this->generateAction(),
            $this->exportAction(),
            $this->clearAllAction(),
        ];
    }

    /**
     * Deletes every QR code, claim and try-again scan, so codes can be generated again.
     * Needs "DELETE" typed in, because printed codes stop working.
     */
    private function clearAllAction(): Action
    {
        return Action::make('clearAll')
            ->label('Clear all data')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (): bool => QrCode::query()->exists() || Claim::query()->exists() || TryAgainScan::query()->exists())
            ->authorize(fn (): bool => (bool) auth()->user()?->is_admin)
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalIconColor('danger')
            ->modalHeading('Clear all promo data?')
            ->modalDescription(function (): string {
                $counts = app(ClearPromoData::class)->counts();

                return "This permanently deletes {$counts['qr_codes']} QR codes ({$counts['scanned']} already scanned), "
                    ."{$counts['try_again_scans']} try-again card scans "
                    ."and {$counts['claims']} gift claims, including winners' names, phone numbers and NIC numbers. "
                    .'Any QR codes already printed will stop working. This cannot be undone. '
                    .($counts['claims'] > 0 ? 'Download the claims CSV first if you need a record of winners.' : '');
            })
            ->schema([
                TextInput::make('confirmation')
                    ->label('Type DELETE to confirm')
                    ->required()
                    ->in(['DELETE'])
                    ->validationMessages(['in' => 'Type DELETE in capital letters to confirm.'])
                    ->autocomplete(false),
            ])
            ->modalSubmitActionLabel('Delete everything')
            ->action(function (): void {
                $deleted = app(ClearPromoData::class)->handle(auth()->user());

                Notification::make()
                    ->success()
                    ->title('All promo data cleared')
                    ->body("Deleted {$deleted['qr_codes']} QR codes and {$deleted['claims']} claims, and reset the try-again scan count. You can now generate new QR codes.")
                    ->send();
            });
    }

    /**
     * The one shared QR code printed on every package without a gift.
     */
    private function tryAgainQrAction(): Action
    {
        return Action::make('tryAgainQr')
            ->label('Try-again QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading('Shared "try again" QR code')
            ->modalDescription(fn (): string => 'Print this same QR code on every package without a gift. It\'s included in the print ZIP as try-again.svg. '
                .'Scanned '.number_format(TryAgainScan::query()->count()).' times so far ('.number_format(TryAgainScan::countToday()).' today).')
            ->modalContent(fn () => view('filament.qr-code-preview', [
                'url' => QrCode::tryAgainUrl(),
                'svg' => app(QrCodeExporter::class)->svg(QrCode::tryAgainUrl()),
                'note' => QrCode::tryAgainCardText() === null ? null : 'Printed at the bottom right of the card: '.QrCode::tryAgainCardText(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalWidth(Width::Medium);
    }

    /**
     * One-off: creates a unique code for every gift package and assigns the
     * gifts at random. Disappears once codes exist, because printed codes
     * must never change.
     */
    private function generateAction(): Action
    {
        return Action::make('generate')
            ->label('Generate QR codes')
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn (): bool => ! QrCode::query()->exists())
            ->modalHeading('Generate gift QR codes')
            ->modalDescription(fn (): string => 'Creates one unique QR code per gift, for each of its numbered houses at Yara House '
                .'(from Yara\'s gift list, separated by commas). Winners are told their house number on screen. '
                .'Packages without a gift all use the same "try again" QR code, so they don\'t need codes. '
                .'This can only be done once: after printing, codes can never be regenerated.')
            ->modalSubmitActionLabel('Generate')
            ->modalWidth(Width::ThreeExtraLarge)
            ->schema([Grid::make(2)->schema(array_map(
                fn (Gift $gift): TextInput => TextInput::make($gift->value)
                    ->label($gift->getLabel())
                    ->prefix('House')
                    ->placeholder('e.g. 4, 23')
                    ->regex('/^\s*(\d+(\s*,\s*\d+)*)?\s*$/')
                    ->validationMessages(['regex' => 'Use house numbers separated by commas, e.g. 4, 23.'])
                    ->default(implode(', ', $gift->houseNumbers())),
                Gift::cases(),
            ))])
            ->action(function (array $data): void {
                $gifts = [];

                try {
                    foreach (Gift::cases() as $gift) {
                        $gifts[$gift->value] = QrCodeGenerator::parseHouseNumbers($data[$gift->value] ?? null);
                    }

                    $count = app(QrCodeGenerator::class)->generate($gifts);
                } catch (RuntimeException|InvalidArgumentException $e) {
                    Notification::make()->danger()->title('QR codes were not generated')->body($e->getMessage())->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title("{$count} gift QR codes generated")
                    ->body('Next: use "Export for printing" to download the file for your printer.')
                    ->send();
            });
    }

    private function exportAction(): Action
    {
        return Action::make('export')
            ->label('Export for printing')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (): bool => QrCode::query()->exists())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowDownTray)
            ->modalHeading('Export QR codes for printing')
            ->modalDescription(fn (): string => self::exportWarning())
            ->modalSubmitActionLabel('Download ZIP')
            ->action(fn () => redirect()->to(
                URL::temporarySignedRoute('admin.qr-codes.export', now()->addMinutes(5))
            ));
    }

    private static function exportWarning(): string
    {
        $baseUrl = rtrim((string) config('promo.qr_base_url'), '/');

        $message = 'You get a ZIP with print-ready cards on your card artwork: one PDF with all '.QrCode::query()->count().' gift cards '
            .'(one card per gift package), plus one try-again card for every package without a gift. '
            .'It also has the bare QR images and a CSV list. '
            .'Gift codes link to '.$baseUrl.'/r/… and the try-again code to '.$baseUrl.'/try-again. '
            .'Check this is your live website address: it can\'t be changed after printing.';

        if (! QrCardRenderer::templateExists()) {
            $message .= ' WARNING: the card artwork PDF was not found ('.config('promo.card.template').'), '
                .'so the ZIP will only contain bare QR images. Check PROMO_CARD_TEMPLATE.';
        }

        $host = parse_url($baseUrl, PHP_URL_HOST) ?: '';

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test')) {
            $message .= ' WARNING: this is a local development address that won\'t work on customers\' phones. '
                .'Set PROMO_QR_BASE_URL in .env before printing.';
        }

        return $message;
    }
}
