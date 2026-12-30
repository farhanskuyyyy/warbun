<ul class="workspace-task-list">
    @forelse(\App\Support\WorkspaceTasks::for(auth()->user()) as [$destination, $label, $description, $icon, , $parameters])
        <li>
            <a class="workspace-task" href="{{ route($destination, $parameters ?? []) }}">
                <span class="workspace-task-icon"><x-icon :name="$icon" /></span>
                <span><strong>{{ __($label) }}</strong><span>{{ __($description) }}</span></span>
                <span aria-hidden="true">›</span>
            </a>
        </li>
    @empty
        <li class="panel">{{ __('There are no daily tasks for your access level. Choose Full mode to see your menus.') }}</li>
    @endforelse
</ul>
