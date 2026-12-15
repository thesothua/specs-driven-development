<?php

declare(strict_types=1);

namespace App\Livewire\AuditLogs;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class ViewAuditLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public string $actionFilter = '';

    public string $storeFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AuditLog::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStoreFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        $query = AuditLog::query()->with(['actor', 'store']);

        if (! $actor->isOwner()) {
            $assignedStoreIds = $actor->stores()->pluck('stores.id')->all();
            $query->whereIn('store_id', $assignedStoreIds);
        }

        if ($this->storeFilter !== '' && is_numeric($this->storeFilter)) {
            $requestedStoreId = (int) $this->storeFilter;

            if (! $actor->isOwner() && ! $actor->hasStoreAccess($requestedStoreId)) {
                abort(403);
            }

            $query->where('store_id', $requestedStoreId);
        }

        if ($this->actionFilter !== '') {
            $query->where('action', $this->actionFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('action', 'like', $term)
                    ->orWhereHas('actor', static function ($actorQuery) use ($term): void {
                        $actorQuery->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
            });
        }

        $filterableStores = $actor->isOwner()
            ? Store::query()->orderBy('name')->get()
            : $actor->stores()->orderBy('name')->get();

        return view('livewire.audit-logs.view-audit-logs', [
            'auditLogs' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15),
            'actions' => AuditAction::cases(),
            'filterableStores' => $filterableStores,
        ]);
    }
}
