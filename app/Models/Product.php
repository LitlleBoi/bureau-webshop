<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_nl',
        'category',
        'description',
        'image',
        'color_images',
        'colors',
        'sizes',
        'tag',
    ];

    protected $casts = [
        'colors' => 'array',
        'sizes' => 'array',
        'color_images' => 'array',
    ];

    /** Varianten (kleur/maat) altijd meeladen: nodig om voorraad te tonen. */
    protected $with = ['variants'];

    /** Map waarin geüploade productafbeeldingen komen (onder public/). */
    public const UPLOAD_DIR = 'uploads/products';

    /** Maakt van een opgeslagen afbeelding (externe URL of geüpload pad) een bruikbare URL. */
    public static function imageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        return preg_match('#^(https?:)?//#i', $path) ? $path : asset($path);
    }

    /** Is dit een door de admin geüploade afbeelding (en dus een bestand op deze server)? */
    public static function isUpload(?string $path): bool
    {
        return $path !== null && str_starts_with($path, self::UPLOAD_DIR . '/');
    }

    /** URL van de hoofdafbeelding. */
    public function imageUrlMain(): string
    {
        return (string) self::imageUrl($this->image);
    }

    /** Afbeelding voor een kleur; valt terug op de hoofdafbeelding als die kleur geen eigen afbeelding heeft. */
    public function imageFor(?string $color): string
    {
        $path = ($color !== null ? ($this->color_images[$color] ?? null) : null) ?: $this->image;
        return (string) self::imageUrl($path);
    }

    /** Afbeelding per kleur (alle kleuren, met de hoofdafbeelding als terugval), voor de productpagina. */
    public function colorImageMap(): array
    {
        $map = [];
        foreach ($this->colors ?? [] as $color) {
            $map[$color] = $this->imageFor($color);
        }
        return $map;
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /** Totale voorraad over alle kleuren en maten. */
    public function totalStock(): int
    {
        return (int) $this->variants->sum('stock');
    }

    /** Beschikbaar zolang er van minstens één kleur/maat voorraad is. */
    public function isClaimable(): bool
    {
        return $this->totalStock() > 0;
    }

    /** Alleen producten waarvan minstens één kleur/maat op voorraad is. */
    public function scopeClaimable($query)
    {
        return $query->whereHas('variants', fn ($q) => $q->where('stock', '>', 0));
    }

    /** De variant voor deze kleur en maat (maat leeg/null voor producten zonder maten). */
    public function variantFor(?string $color, ?string $size): ?ProductVariant
    {
        $size = ($size === null || $size === '') ? null : $size;

        return $this->variants->first(fn ($v) => $v->color === $color && $v->size === $size);
    }

    /** Eerste kleur/maat die nog op voorraad is (voor de standaardselectie). */
    public function firstAvailableVariant(): ?ProductVariant
    {
        return $this->orderedVariants()->first(fn ($v) => $v->stock > 0);
    }

    /** Varianten in de volgorde van de kleuren- en matenlijst. */
    public function orderedVariants()
    {
        $colors = array_flip($this->colors ?? []);
        $sizes = array_flip($this->sizes ?? []);

        return $this->variants->sortBy(fn ($v) => [
            $colors[$v->color] ?? PHP_INT_MAX,
            $v->size === null ? 0 : ($sizes[$v->size] ?? PHP_INT_MAX),
        ])->values();
    }

    /** Voorraad per "kleur|maat", voor de productpagina. */
    public function stockMap(): array
    {
        return $this->variants
            ->mapWithKeys(fn ($v) => [$v->color . '|' . ($v->size ?? '') => $v->stock])
            ->all();
    }

    /**
     * Zorgt dat er precies één variant is per kleur/maat-combinatie.
     * Nieuwe combinaties krijgen $stock als voorraad, verdwenen combinaties worden verwijderd.
     */
    public function syncVariants(int $stock = 0): void
    {
        $colors = $this->colors ?: ['Standaard'];
        $sizes = $this->sizes ?: [null];

        $keep = [];
        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $variant = $this->variants()->firstOrCreate(
                    ['color' => $color, 'size' => $size],
                    ['stock' => $stock]
                );
                $keep[] = $variant->id;
            }
        }

        $this->variants()->whereNotIn('id', $keep)->delete();
        $this->load('variants');
    }
}
