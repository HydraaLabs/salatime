<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'category', 'thumbnail', 'excerpt',
        'content', 'meta_title', 'meta_description', 'status', 'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (BlogPost $post) {
            if (empty($post->slug)) {
                $post->slug = static::uniqueSlug($post->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i    = 1;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function translations()
    {
        return $this->hasMany(BlogPostTranslation::class);
    }

    /** Posts readable in $locale (English is the source language). */
    public function scopeInLocale($query, string $locale)
    {
        return $locale === 'en'
            ? $query
            : $query->whereHas('translations', fn ($q) => $q->where('locale', $locale));
    }

    /** Overlay the $locale translation on the English fields (in memory only). */
    public function localize(string $locale): static
    {
        if ($locale === 'en') {
            return $this;
        }

        $translation = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();

        if ($translation) {
            foreach (['title', 'excerpt', 'content', 'meta_title', 'meta_description'] as $field) {
                $this->setAttribute($field, $translation->{$field});
            }
            $this->setAttribute('category', config("blog.ui.$locale.categories.{$this->category}", $this->category));
        }

        return $this;
    }

    /** Locales this post can be read in, English first. */
    public function availableLocales(): array
    {
        $translated = $this->relationLoaded('translations')
            ? $this->translations->pluck('locale')->all()
            : $this->translations()->pluck('locale')->all();

        return array_values(array_filter(
            array_keys(config('blog.locales')),
            fn ($locale) => $locale === 'en' || in_array($locale, $translated, true)
        ));
    }
}
