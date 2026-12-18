<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The prizes in the lucky draw. Every screen, the admin panel, the
 * generate command and the print export read the prizes from here, so
 * adding or renaming a prize only needs this file (plus its house numbers
 * in config/promo.php "gifts" and its image in public/images/lucky-draw).
 *
 * Yara's prize list (the client's "Gift Numbering" sheet, 25 gifts).
 * Once codes are generated, changing a case's value needs a data
 * migration (the value is stored with every code and claim).
 */
enum Gift: string implements HasColor, HasLabel
{
    case SmartTv = 'smart_tv';
    case GalaxyTab = 'galaxy_tab';
    case SmartBand = 'smart_band';
    case AirFryer = 'air_fryer';
    case WaveBeamEarbuds = 'wave_beam_earbuds';
    case PowerBank = 'power_bank';
    case AppleWatch = 'apple_watch';
    case JblGrip = 'jbl_grip';
    case PartyBox = 'partybox';
    case JblGo = 'jbl_go';
    case SonyHeadphones = 'sony_headphones';

    /** The prize's name, as winners see it and as the team sees it in the admin panel and print files. */
    public function getLabel(): string
    {
        return match ($this) {
            self::SmartTv => '43-inch Smart TV',
            self::GalaxyTab => 'Samsung Galaxy Tab A11 Plus (6GB / 128GB)',
            self::SmartBand => 'Xiaomi Redmi Smart Band 6 Active',
            self::AirFryer => 'Abans Air Fryer',
            self::WaveBeamEarbuds => 'JBL Wave Beam 2 Earbuds',
            self::PowerBank => 'Power Bank',
            self::AppleWatch => 'Apple Watch SE 3',
            self::JblGrip => 'JBL Grip Bluetooth Speaker',
            self::PartyBox => 'JBL PartyBox Encore 2',
            self::JblGo => 'JBL Go 4 Bluetooth Speaker',
            self::SonyHeadphones => 'Sony WH-CH520 Wireless Headphones',
        };
    }

    /**
     * The prize image shown to winners, in public/images/lucky-draw (without extension), e.g. "prize-smart-tv".
     */
    public function prizeImage(): string
    {
        return 'prize-'.$this->optionName();
    }

    /**
     * Option name for app:generate-qr-codes, e.g. "smart-tv".
     */
    public function optionName(): string
    {
        return str_replace('_', '-', $this->value);
    }

    /**
     * The numbered houses at Yara House holding this gift, one code each, unless told otherwise (config promo.gifts).
     *
     * @return list<int>
     */
    public function houseNumbers(): array
    {
        return array_values(array_map(intval(...), (array) config("promo.gifts.{$this->value}", [])));
    }

    public function getColor(): string
    {
        return 'success';
    }
}
