<?php

namespace App\Console\Commands;

use App\Enums\Gift;
use App\Models\QrCode;
use App\Services\QrCodeGenerator;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Input\InputOption;

use function Laravel\Prompts\confirm;

/**
 * One option per gift, taken from the Gift enum, e.g.
 * php artisan app:generate-qr-codes --smart-tv=1 --power-bank=3
 * Gifts left out use their quantity in config/promo.php "gifts".
 */
class GenerateQrCodes extends Command
{
    protected $signature = 'app:generate-qr-codes';

    protected $description = 'Generate one unique QR code per gift package for the Christmas promotion';

    protected function configure(): void
    {
        foreach (Gift::cases() as $gift) {
            $this->addOption($gift->optionName(), null, InputOption::VALUE_REQUIRED, "Number of gift packages with a card for: {$gift->getLabel()}");
        }
    }

    public function handle(QrCodeGenerator $generator): int
    {
        $gifts = [];

        foreach (Gift::cases() as $gift) {
            $gifts[$gift->value] = (int) ($this->option($gift->optionName()) ?? $gift->defaultCount());

            $this->components->twoColumnDetail($gift->getLabel(), (string) $gifts[$gift->value]);
        }

        $this->components->twoColumnDetail('Unique gift QR codes', (string) array_sum($gifts));
        $this->components->twoColumnDetail('Gift QR codes link to', rtrim((string) config('promo.qr_base_url'), '/').'/r/…');
        $this->components->twoColumnDetail('Shared "try again" QR links to', QrCode::tryAgainUrl());

        if (! confirm('Generate these codes? This can only be done once.', default: false)) {
            return self::FAILURE;
        }

        try {
            $count = $generator->generate($gifts);
        } catch (RuntimeException|InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("{$count} gift QR codes generated. Download the print file from the admin panel: QR codes → Export for printing.");

        return self::SUCCESS;
    }
}
