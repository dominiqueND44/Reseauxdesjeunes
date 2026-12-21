<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'lang', 'token', 'unsubscribed_at'];

    protected $casts = ['unsubscribed_at' => 'datetime'];
}
