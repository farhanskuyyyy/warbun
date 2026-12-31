@if(session('success'))<p role="status" tabindex="-1" data-workspace-success class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-green-900">{{ session('success') }}</p>@endif
@if(session('error'))<p role="alert" tabindex="-1" data-workspace-feedback class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-red-900">{{ session('error') }}</p>@endif
@php($remainingErrors = array_diff_key($errors->getMessages(), array_flip($inlineErrors ?? [])))
@if($remainingErrors)
    <div role="alert" tabindex="-1" data-workspace-feedback class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-red-900">
        <ul>
            @foreach($remainingErrors as $messages)
                @foreach($messages as $error)<li>{{ $error }}</li>@endforeach
            @endforeach
        </ul>
    </div>
@endif
