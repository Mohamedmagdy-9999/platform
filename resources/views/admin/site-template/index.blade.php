@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.site_templates') }}</h1></div>

    @allowed('admin.site-template.store')
    <div class="ad-card">
        <form action="{{ route('admin.site-template.store') }}" method="POST">
            @csrf
            @include('admin.site-template._form', ['template' => null])
            <div class="ad-actions justify-content-end mt-3"><button class="btn btn-primary px-4">{{ trans('main.save') }}</button></div>
        </form>
    </div>
    @endallowed

    <div class="ad-card">
        <div class="table-responsive">
            <table id="file-datatable" class="table text-nowrap w-100">
                <thead>
                    <tr><th>#</th><th>{{ trans('main.arabic_name') }}</th><th>{{ trans('main.english_name') }}</th><th>{{ trans('main.st_type') }}</th><th>{{ trans('main.st_content_language') }}</th><th>{{ trans('main.st_visible') }}</th><th>{{ trans('main.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($templates as $template)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $template->name_ar }}</td>
                            <td>{{ $template->name_en }}</td>
                            <td>{{ trans('main.st_type_' . $template->type) }}</td>
                            <td>{{ strtoupper($template->locale) }}</td>
                            <td><i class="fa {{ $template->is_active ? 'fa-check' : 'fa-minus' }}"></i></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.site-template.preview', $template->id) }}" target="_blank" class="ad-icon-btn" title="{{ trans('main.st_preview') }}"><i class="fa fa-eye"></i></a>
                                    @allowed('admin.site-template.design')
                                        <a href="{{ route('admin.site-template.design', $template->id) }}" class="ad-icon-btn" title="{{ trans('main.st_design') }}"><i class="fa fa-paint-brush"></i></a>
                                    @endallowed
                                    @include('admin.partials.row-actions', ['resource' => 'site-template', 'edit' => route('admin.site-template.edit', $template->id), 'delete' => route('admin.site-template.destroy', $template->id), 'name' => $template->localName()])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
