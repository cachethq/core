<?php

namespace Cachet\View\Components;

use Cachet\Enums\ScheduleStatusEnum;
use Closure;
use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Badge extends Component
{
    public function __construct(public readonly HasLabel&HasColor&HasIcon $status)
    {
        //
    }

    public function render(): View|Closure|string
    {
        return view('cachet::components.badge', [
            'color' => match ($this->status) {
                ScheduleStatusEnum::upcoming => Color::Gray,
                ScheduleStatusEnum::in_progress => Color::Blue,
                default => $this->status->getColor(),
            },
            'label' => $this->status->getLabel(),
            'icon' => $this->status->getIcon(),
        ]);
    }
}
