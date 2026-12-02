<?php

namespace App\Observers;

use App\Support\PublicPageCache;
use Illuminate\Database\Eloquent\Model;

class PublicSiteObserver
{
    public function saved(Model $model): void
    {
        PublicPageCache::invalidate();
    }

    public function deleted(Model $model): void
    {
        PublicPageCache::invalidate();
    }
}
