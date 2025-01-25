<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PointEarn extends Component
{
    public $coin;

    public function __construct($coin = 0)
    {
        $this->coin = $coin;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.point-earn');
    }
}