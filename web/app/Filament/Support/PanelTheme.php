<?php

namespace App\Filament\Support;

use Filament\Support\Colors\Color;

/** Look shared by both panels. The matching CSS is in filament/panel-theme.blade.php. */
final class PanelTheme
{
    /**
     * Sky with the working shades one step darker, so buttons are the logo's blue with
     * readable white text. (Filament falls back to a pale cyan button for plain Sky.)
     *
     * @return array<int, string>
     */
    public static function blue(): array
    {
        $sky = Color::Sky;

        return array_replace($sky, [500 => $sky[600], 600 => $sky[700], 700 => $sky[800], 800 => $sky[900], 900 => $sky[950]]);
    }
}
