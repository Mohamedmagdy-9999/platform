@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ $member->name }}</h1></div>

    <div class="ad-card">
        <form action="{{ route('admin.member.update', $member->id) }}" method="POST" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="row g-3">
                @foreach(['name' => 'text', 'email' => 'email', 'phone' => 'text'] as $field => $type)
                    <div class="col-md-3">
                        <label class="form-label" for="{{ $field }}">{{ trans('main.st_' . $field) }}</label>
                        <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $member->$field) }}">
                    </div>
                @endforeach
                <div class="col-md-3">
                    <label class="form-label" for="password">{{ trans('main.st_new_password') }}</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="new-password">
                </div>
            </div>
            @allowed('admin.member.update')
                <div class="ad-actions justify-content-end mt-3"><button class="btn btn-primary px-4">{{ trans('main.save') }}</button></div>
            @endallowed
        </form>
    </div>

    <div class="ad-card">
        <p>
            @if($current)
                <b>{{ $current->plan->localName() }}</b> — {{ trans('main.st_ends_at') }} {{ $current->ends_at->format('Y-m-d') }}
            @else
                {{ trans('main.st_on_free') }}
            @endif
        </p>
        @allowed('admin.member.grant')
            <form action="{{ route('admin.member.grant', $member->id) }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="plan_id">{{ trans('main.st_plan') }}</label>
                    <select id="plan_id" name="plan_id" class="form-select" required>
                        @foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->localName() }} ({{ number_format($plan->price, 0) }})</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="price">{{ trans('main.st_amount_paid') }}</label>
                    <input type="number" step="0.01" min="0" id="price" name="price" class="form-control" value="0" required>
                </div>
                <div class="col-md-4"><button class="btn btn-primary">{{ trans('main.st_grant') }}</button></div>
            </form>
        @endallowed
    </div>

    <div class="ad-card">
        <h5>{{ trans('main.st_projects') }}</h5>
        <ul>
            @foreach($member->projects as $project)
                <li>{{ $project->name }} — {{ trans($project->is_published ? 'main.st_online' : 'main.st_draft') }}</li>
            @endforeach
        </ul>
        <h5>{{ trans('main.subscriptions') }}</h5>
        <ul>
            @foreach($member->subscriptions as $item)
                <li>{{ optional($item->plan)->localName() }} — {{ number_format($item->price, 2) }} — {{ trans('main.st_state_' . $item->state()) }} — {{ $item->created_at->format('Y-m-d') }}</li>
            @endforeach
        </ul>
    </div>
@endsection
