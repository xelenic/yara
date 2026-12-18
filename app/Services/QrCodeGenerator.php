<?php

namespace App\Services;

use App\Enums\Gift;
use App\Models\QrCode;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Random\Engine\Secure;
use Random\Randomizer;
use RuntimeException;

/**
 * Creates the unique QR codes for the gift packages, all in one go.
 *
 * Packages without a gift don't get a code here; they all carry the same
 * shared "try again" QR code (QrCode::tryAgainUrl()).
 *
 * Fairness and security:
 * - Codes are 12 random characters (about 60 bits), so they can't be
 *   guessed to claim someone else's gift.
 * - Gifts are given to serial numbers with a cryptographically secure
 *   shuffle, so a serial says nothing about which gift it wins.
 *
 * Each code gets one of its gift's numbered houses at Yara House, the
 * drawer the winner opens; a house is never given to two codes.
 */
class QrCodeGenerator
{
    /** No 0/O or 1/I, so a code is never misread if typed by hand. */
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const CODE_LENGTH = 12;

    public const SERIAL_PREFIX = 'YR-';

    /**
     * @param  array<string, list<int>>  $gifts  Gift value => its house numbers, one code per house.
     * @return int Number of codes created.
     *
     * @throws RuntimeException When codes already exist (they may already be printed).
     * @throws InvalidArgumentException When the gifts or house numbers are invalid.
     */
    public function generate(array $gifts): int
    {
        if (QrCode::query()->exists()) {
            throw new RuntimeException('QR codes have already been generated. Printed codes must never be regenerated.');
        }

        $slots = [];

        foreach ($gifts as $gift => $houses) {
            if (Gift::tryFrom($gift) === null) {
                throw new InvalidArgumentException("Unknown gift [{$gift}].");
            }

            foreach ($houses as $house) {
                if (! is_int($house) || $house < 1 || $house > 65535) {
                    throw new InvalidArgumentException('House numbers must be whole numbers from 1 to 65535.');
                }

                if (isset($slots[$house])) {
                    throw new InvalidArgumentException("House {$house} is given more than once. Each house holds one gift.");
                }

                $slots[$house] = $gift;
            }
        }

        $total = count($slots);

        if ($total < 1) {
            throw new InvalidArgumentException('Enter at least one gift.');
        }

        $randomizer = new Randomizer(new Secure);

        // Shuffle the houses (with their gifts) across the serial numbers.
        $houses = $randomizer->shuffleArray(array_keys($slots));

        $codes = $this->uniqueCodes($randomizer, $total);
        $serialWidth = max(4, strlen((string) $total));
        $now = now();
        $rows = [];

        foreach ($houses as $index => $house) {
            $rows[] = [
                'serial' => self::SERIAL_PREFIX.str_pad((string) ($index + 1), $serialWidth, '0', STR_PAD_LEFT),
                'code' => $codes[$index],
                'gift' => $slots[$house],
                'house_number' => $house,
                'scan_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // All or nothing. The unique serial index also stops two simultaneous
        // runs from both succeeding.
        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                QrCode::query()->insert($chunk);
            }
        });

        return $total;
    }

    /**
     * Reads house numbers as typed by the team, e.g. "4, 23" (spaces optional). Empty means none.
     *
     * @return list<int>
     *
     * @throws InvalidArgumentException When it isn't a comma-separated list of whole numbers.
     */
    public static function parseHouseNumbers(?string $input): array
    {
        $input = trim((string) $input);

        if ($input === '') {
            return [];
        }

        if (preg_match('/^\d+(\s*,\s*\d+)*$/', $input) !== 1) {
            throw new InvalidArgumentException("Can't read house numbers \"{$input}\". Use whole numbers separated by commas, e.g. 4, 23.");
        }

        return array_map(intval(...), preg_split('/\s*,\s*/', $input));
    }

    /**
     * @return list<string>
     */
    private function uniqueCodes(Randomizer $randomizer, int $count): array
    {
        $codes = [];

        while (count($codes) < $count) {
            $codes[$randomizer->getBytesFromString(self::ALPHABET, self::CODE_LENGTH)] = true;
        }

        // Cast back: PHP turns an all-digit array key into an int.
        return array_map(strval(...), array_keys($codes));
    }
}
