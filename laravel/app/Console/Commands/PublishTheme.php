<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Copies the frontend team's theme files (libs, assets, media) from ../html
 * into public/theme so Blade pages can use them. html/ stays untouched and
 * remains the design reference. public/theme is not committed; run this
 * after cloning and whenever the frontend team updates html/.
 */
#[Signature('theme:publish {--source= : Path to the html folder (default: ../html)}')]
#[Description('Copy theme assets from the html/ folder into public/theme')]
class PublishTheme extends Command
{
    public function handle(): int
    {
        $source = rtrim($this->option('source') ?: base_path('../html'), '/');
        $target = public_path('theme');

        if (! File::isDirectory($source)) {
            $this->error("Theme folder not found: {$source}");

            return self::FAILURE;
        }

        foreach (['libs', 'assets', 'media'] as $folder) {
            if (! File::isDirectory("{$source}/{$folder}")) {
                $this->warn("Skipping missing folder: {$folder}");

                continue;
            }

            File::deleteDirectory("{$target}/{$folder}");
            File::copyDirectory("{$source}/{$folder}", "{$target}/{$folder}");
            $this->line("Copied {$folder}/");
        }

        $this->info('Theme published to public/theme.');

        return self::SUCCESS;
    }
}
