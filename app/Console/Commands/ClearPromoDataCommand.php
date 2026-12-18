<?php

namespace App\Console\Commands;

use App\Actions\ClearPromoData;
use Illuminate\Console\Command;

use function Laravel\Prompts\text;

class ClearPromoDataCommand extends Command
{
    protected $signature = 'app:clear-promo-data
        {--force : Skip the confirmation (for scripts)}';

    protected $description = 'Delete every QR code, gift claim and try-again scan, so codes can be generated again';

    public function handle(ClearPromoData $clear): int
    {
        $counts = $clear->counts();

        if ($counts['qr_codes'] === 0 && $counts['claims'] === 0 && $counts['try_again_scans'] === 0) {
            $this->components->info('There is no promo data to clear.');

            return self::SUCCESS;
        }

        $this->components->warn('This permanently deletes all promo data. Printed QR codes will stop working.');
        $this->components->twoColumnDetail('QR codes', "{$counts['qr_codes']} ({$counts['scanned']} scanned)");
        $this->components->twoColumnDetail('Gift claims (winner details)', (string) $counts['claims']);
        $this->components->twoColumnDetail('Try-again card scans', (string) $counts['try_again_scans']);

        if (! $this->option('force')) {
            $answer = text('Type DELETE to confirm', required: true);

            if ($answer !== 'DELETE') {
                $this->components->error('Nothing was deleted.');

                return self::FAILURE;
            }
        }

        $deleted = $clear->handle(via: 'console');

        $this->components->info("Deleted {$deleted['qr_codes']} QR codes and {$deleted['claims']} claims, and reset the try-again scan count.");

        return self::SUCCESS;
    }
}
