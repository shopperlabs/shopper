<div>
    @if ($this->deleteAction->isVisible())
        {{ $this->deleteAction }}
    @endif

    <x-filament-actions::modals />
</div>
