@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.subscriptions') }}</h1></div>

    <div class="ad-card">
        <div class="table-responsive">
            <table id="file-datatable" class="table text-nowrap w-100">
                <thead>
                    <tr><th>#</th><th>{{ trans('main.st_member') }}</th><th>{{ trans('main.st_plan') }}</th><th>{{ trans('main.st_price') }}</th><th>{{ trans('main.st_payment_method') }}</th><th>{{ trans('main.st_reference') }}</th><th>{{ trans('main.st_status') }}</th><th>{{ trans('main.st_ends_at') }}</th><th>{{ trans('main.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($subscriptions as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>@if($item->member)<a href="{{ route('admin.member.show', $item->member_id) }}">{{ $item->member->name }}</a>@endif</td>
                            <td>{{ optional($item->plan)->localName() }}</td>
                            <td>{{ number_format($item->price, 2) }}</td>
                            <td>{{ $item->payment_method ? trans('main.st_method_' . $item->payment_method) : '' }}</td>
                            <td>{{ $item->reference }}</td>
                            <td>{{ trans('main.st_state_' . $item->state()) }}</td>
                            <td>{{ optional($item->ends_at)->format('Y-m-d') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    @if($item->receipt)
                                        <a href="{{ route('admin.subscription.receipt', $item->id) }}" target="_blank" class="ad-icon-btn" title="{{ trans('main.st_receipt') }}"><i class="fa fa-file-image-o"></i></a>
                                    @endif
                                    @if($item->status === 'pending')
                                        @allowed('admin.subscription.approve')
                                            <form action="{{ route('admin.subscription.approve', $item->id) }}" method="POST" data-confirm="{{ trans('main.st_approve') }}?">
                                                @csrf
                                                @method('PUT')
                                                <button class="ad-icon-btn" title="{{ trans('main.st_approve') }}"><i class="fa fa-check"></i></button>
                                            </form>
                                        @endallowed
                                        @allowed('admin.subscription.reject')
                                            <form action="{{ route('admin.subscription.reject', $item->id) }}" method="POST" class="d-flex gap-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="note" class="form-control" maxlength="500" placeholder="{{ trans('main.st_note') }}">
                                                <button class="ad-icon-btn ad-icon-btn--danger" title="{{ trans('main.st_reject') }}"><i class="fa fa-times"></i></button>
                                            </form>
                                        @endallowed
                                    @elseif($item->state() === 'active')
                                        @allowed('admin.subscription.cancel')
                                            <form action="{{ route('admin.subscription.cancel', $item->id) }}" method="POST" data-confirm="{{ trans('main.st_cancel_sub') }}?">
                                                @csrf
                                                @method('PUT')
                                                <button class="ad-icon-btn ad-icon-btn--danger" title="{{ trans('main.st_cancel_sub') }}"><i class="fa fa-ban"></i></button>
                                            </form>
                                        @endallowed
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
