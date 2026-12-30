<div class="row g-3">
    @foreach(['name_ar' => 'arabic_name', 'name_en' => 'english_name'] as $field => $label)
        <div class="col-md-3">
            <label class="form-label" for="{{ $field }}">{{ trans('main.' . $label) }}</label>
            <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $template->$field ?? '') }}" required>
        </div>
    @endforeach
    <div class="col-md-3">
        <label class="form-label" for="type">{{ trans('main.st_type') }}</label>
        <select id="type" name="type" class="form-select">
            @foreach(['website', 'app'] as $type)
                <option value="{{ $type }}" @if(old('type', $template->type ?? '') === $type) selected @endif>{{ trans('main.st_type_' . $type) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="locale">{{ trans('main.st_content_language') }}</label>
        <select id="locale" name="locale" class="form-select">
            @foreach(['ar' => 'العربية', 'en' => 'English'] as $code => $name)
                <option value="{{ $code }}" @if(old('locale', $template->locale ?? '') === $code) selected @endif>{{ $name }}</option>
            @endforeach
        </select>
    </div>
</div>
