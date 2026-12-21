<?php

namespace App\Console\Commands;

use App\Models\BankAccount;
use App\Models\Banner;
use App\Models\Company;
use App\Models\Country;
use App\Models\Setting;
use App\Models\TripImage;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ConvertExistingImagesToWebpCommand extends Command
{
    protected $signature = 'images:convert-webp {--dry-run : Preview images to convert without modifying files or DB} {--delete-originals : Remove old non-WebP files after successful conversion}';

    protected $description = 'Convert existing public images (settings logos, banners, flags, landmarks, trips, companies, banks, avatars) to WebP and update database paths';

    public function handle(ImageUploadService $imageService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $deleteOriginals = (bool) $this->option('delete-originals');
        $converted = 0;

        // 1. Settings logos / story image (stored directly under public/)
        $settingKeys = [
            'site_logo' => 800,
            'site_logo_light' => 800,
            'site_logo_dark' => 800,
            'about_story_image' => 1600,
        ];

        foreach ($settingKeys as $key => $maxWidth) {
            $val = Setting::get($key);
            if (!$val || !$this->isConvertible($val)) {
                continue;
            }
            $abs = public_path($val);
            if (!file_exists($abs)) {
                continue;
            }
            $converted++;
            if ($dryRun) {
                $this->line("[DRY-RUN] setting:{$key} -> {$val}");
                continue;
            }
            $newAbs = $imageService->convertExistingFileToWebp($abs, $maxWidth, 85, $deleteOriginals);
            if ($newAbs) {
                $newRel = preg_replace('/\.(jpe?g|png|gif)$/i', '.webp', $val);
                Setting::set($key, $newRel);
                $this->info("Converted setting:{$key} -> {$newRel}");
            }
        }

        // 2. Public disk model image fields
        $targets = [
            ['model' => Banner::class, 'column' => 'image_path', 'maxWidth' => 1920, 'quality' => 82],
            ['model' => Country::class, 'column' => 'flag', 'maxWidth' => 256, 'quality' => 85],
            ['model' => Country::class, 'column' => 'landmark_image', 'maxWidth' => 1600, 'quality' => 82],
            ['model' => TripImage::class, 'column' => 'image_path', 'maxWidth' => 1600, 'quality' => 82],
            ['model' => Company::class, 'column' => 'logo', 'maxWidth' => 600, 'quality' => 85],
            ['model' => BankAccount::class, 'column' => 'logo_path', 'maxWidth' => 400, 'quality' => 85],
            ['model' => User::class, 'column' => 'profile_photo', 'maxWidth' => 512, 'quality' => 82],
        ];

        foreach ($targets as $target) {
            $modelClass = $target['model'];
            $col = $target['column'];

            $modelClass::whereNotNull($col)->chunkById(100, function ($rows) use ($col, $target, $imageService, $dryRun, $deleteOriginals, &$converted) {
                foreach ($rows as $row) {
                    $path = (string) $row->{$col};
                    if (!$this->isConvertible($path)) {
                        continue;
                    }
                    if (!Storage::disk('public')->exists($path)) {
                        continue;
                    }
                    $abs = Storage::disk('public')->path($path);
                    $converted++;

                    if ($dryRun) {
                        $this->line("[DRY-RUN] " . class_basename($row) . "#{$row->id}.{$col} -> {$path}");
                        continue;
                    }

                    $newAbs = $imageService->convertExistingFileToWebp($abs, $target['maxWidth'], $target['quality'], $deleteOriginals);
                    if ($newAbs) {
                        $newRel = preg_replace('/\.(jpe?g|png|gif)$/i', '.webp', $path);
                        $row->update([$col => $newRel]);
                        $this->info("Converted " . class_basename($row) . "#{$row->id}.{$col} -> {$newRel}");
                    }
                }
            });
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Total convertible images processed: {$converted}");

        return self::SUCCESS;
    }

    private function isConvertible(string $path): bool
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return false;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true);
    }
}
