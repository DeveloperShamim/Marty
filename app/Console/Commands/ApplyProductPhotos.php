<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;

/**
 * Sets the main photo of products from database/data/ghorerbazar-photos.json ({"Product name": "uploads/..."}),
 * using pictures stored on this server. Only the main picture changes: names, prices and stock stay.
 * Safe to run again. Finally lists the products whose main picture is still a remote (http) link.
 */
class ApplyProductPhotos extends Command
{
    protected $signature = 'ghorer:apply-photos {--file=database/data/ghorerbazar-photos.json}';

    protected $description = 'Set products\' main photos from a name => local path list';

    public function handle(): int
    {
        $map = json_decode((string) @file_get_contents(base_path($this->option('file'))), true) ?: [];

        foreach ($map as $name => $path) {
            if (! is_file(public_path($path))) {
                $this->warn("missing file: {$path}");
                continue;
            }
            $product = Product::where('name', $name)->first();
            if (! $product) {
                $this->warn("no product named: {$name}");
                continue;
            }
            $image = $product->images()->orderByDesc('is_primary')->orderBy('position')->first();
            if ($image) {
                $image->update(['path' => $path]);
            } else {
                ProductImage::create(['product_id' => $product->id, 'path' => $path, 'alt' => $name, 'is_primary' => true, 'position' => 0]);
            }
            $this->info("set: {$name} -> {$path}");
        }

        $remote = Product::whereHas('images', fn ($q) => $q->where('is_primary', true)->where('path', 'like', 'http%'))
            ->orderBy('name')->pluck('name');
        $this->line("Products whose main photo is still a remote link: {$remote->count()}");
        foreach ($remote as $n) {
            $this->line(" - {$n}");
        }

        return self::SUCCESS;
    }
}
