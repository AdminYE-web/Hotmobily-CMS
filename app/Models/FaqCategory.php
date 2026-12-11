<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaqCategory extends Model
{
    protected $table = 'faq_category';

    public $timestamps = false;

    public function getSlugAttribute(): string
    {
        return pathinfo($this->url ?? '', PATHINFO_FILENAME);
    }
}
