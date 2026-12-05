<?php

namespace App\View\Components;

use App\Models\Website;
use Illuminate\View\Component;
use Illuminate\View\View;

class PublicSiteLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?Website $website = null,
    ) {}

    public function render(): View
    {
        return view('layouts.public-site');
    }
}
