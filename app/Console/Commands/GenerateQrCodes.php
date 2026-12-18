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
 * One option per gift, taken from the Gift enum, listing its Yara House
 * numbers (one code per house), e.g.
 * php artisan app:generate-qr-codes --smart-tv=17 --galaxy-tab=4,23
 * Gifts left out use their houses in config/promo.php "gifts".
 */
class GenerateQrCodes extends Command
{
    protected $signature = 'app:generate-qr-codes';

    protected $description = 'Generate one unique QR code per gift package for the Christmas promotion';

    protected function configure(): void
    {
        foreach (Gift::cases() as $gift) {
            $this->addOption($gift->optionName(), null, InputOption::VALUE_REQUIRED, "Yara House numbers for: {$gift->getLabel()}, e.g. 4,23");
        }
    }

    public function handle(QrCodeGenerator $generator): int
    {
        $gifts = [];

        foreach (Gift::cases() as $gift) {
            $option = $this->option($gift->optionName());

            try {
                $gifts[$gift->value] = $option === null ? $gift->houseNumbers() : QrCodeGenerator::parseHouseNumbers($option);
            } catch (InvalidArgumentException $e) {
                $this->components->error("--{$gift->optionName()}: {$e->getMessage()}");

                return self::FAILURE;
            }

            $this->components->twoColumnDetail($gift->getLabel(), 'House '.(implode(', ', $gifts[$gift->value]) ?: '-'));
        }

        $this->components->twoColumnDetail('Unique gift QR codes', (string) array_sum(array_map(count(...), $gifts)));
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
