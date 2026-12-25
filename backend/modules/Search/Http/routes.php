<?php

use Illuminate\Support\Facades\Route;
use Modules\Search\Http\SearchController;

Route::get('public/search', SearchController::class);
