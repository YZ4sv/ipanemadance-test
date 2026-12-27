<?php

use Illuminate\Support\Facades\Route;

Route::view('/{any?}', 'spa')->where('any', '^(?!api|admin|master|up|livewire|filament|js|css|fonts|build).*$');
