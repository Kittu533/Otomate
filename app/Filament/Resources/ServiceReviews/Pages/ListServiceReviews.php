<?php

namespace App\Filament\Resources\ServiceReviews\Pages;

use App\Filament\Resources\ServiceReviews\ServiceReviewResource;
use Filament\Resources\Pages\ListRecords;

class ListServiceReviews extends ListRecords
{
    protected static string $resource = ServiceReviewResource::class;
}
