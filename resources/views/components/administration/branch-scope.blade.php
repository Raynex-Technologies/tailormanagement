@php
    $actor = auth()->user();
    $activeBranch = \App\Support\BranchContext::id();
    $branchName = $activeBranch
        ? (request()->attributes->get('studio.active-branch-name') ?? \App\Models\Branch::query()->whereKey($activeBranch)->value('name'))
        : null;
    if ($activeBranch) {
        request()->attributes->set('studio.active-branch-name', $branchName);
    }
    $scope = $branchName ?? ($actor?->isGlobalAdmin() && ! $activeBranch ? __('All branches') : __('No branch selected'));
@endphp

<p {{ $attributes->class('text-sm wrap-anywhere') }} data-active-branch-scope>
    {{ __('Branch scope') }} &middot; {{ $scope }}
</p>
