<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    protected $fillable = [
        'user_id',
        'theme',
        'theme_color',
        'theme_gray',
        'theme_gray_level',
        'theme_sidebar_style',
        'theme_navbar_style',
        'theme_density',
        'theme_radius',
        'theme_content_width',
    ];

    protected $casts = [
        'theme_gray_level' => 'integer',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -------------------------------------------------------------------------
    // Defaults (dipanggil saat preferences belum dibuat)
    // -------------------------------------------------------------------------

    /**
     * Kembalikan array nilai default untuk user baru.
     */
    public static function defaults(): array
    {
        return [
            'theme'               => 'default',
            'theme_color'         => 'amber',
            'theme_gray'          => 'slate',
            'theme_gray_level'    => 1,
            'theme_sidebar_style' => 'default',
            'theme_navbar_style'  => 'clean',
            'theme_density'       => 'comfortable',
            'theme_radius'        => 'default',
            'theme_content_width' => 'normal',
        ];
    }
}
