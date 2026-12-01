<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;

/**
 * The same management page serves two panels: a business's own admin, and
 * the control center managing that business (/super/businesses/{id}/...).
 */
trait RendersInPanel
{
    #[Locked]
    public bool $inControlCenter = false;

    public function mountRendersInPanel(): void
    {
        $this->inControlCenter = request()->routeIs('super.*');
    }

    protected function panel(View $view): View
    {
        return $view->layout($this->inControlCenter ? 'layouts.super' : 'layouts.admin');
    }
}
