<div class="row g-3">
    @foreach(['name_ar' => 'arabic_name', 'name_en' => 'english_name'] as $field => $label)
        <div class="col-md-6">
            <label class="form-label" for="{{ $field }}">{{ trans('main.' . $label) }}</label>
            <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $plan->$field ?? '') }}" required>
        </div>
    @endforeach
    @foreach(['desc_ar' => 'st_desc_ar', 'desc_en' => 'st_desc_en'] as $field => $label)
        <div class="col-md-6">
            <label class="form-label" for="{{ $field }}">{{ trans('main.' . $label) }}</label>
            <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $plan->$field ?? '') }}">
        </div>
    @endforeach
    @foreach(['price' => ['st_price', 0], 'period_days' => ['st_period_days', 30], 'max_projects' => ['st_max_projects', 1], 'max_pages' => ['st_max_pages', 5]] as $field => [$label, $default])
        <div class="col-md-3">
            <label class="form-label" for="{{ $field }}">{{ trans('main.' . $label) }}</label>
            <input type="number" min="0" step="{{ $field === 'price' ? '0.01' : '1' }}" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $plan->$field ?? $default) }}" required>
        </div>
    @endforeach
    <div class="col-12 d-flex gap-4">
        <label class="form-check"><input type="checkbox" class="form-check-input" name="allow_apk" value="1" @if(old('allow_apk', $plan->allow_apk ?? false)) checked @endif> {{ trans('main.st_allow_apk') }}</label>
        <label class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @if(old('is_active', $plan->is_active ?? true)) checked @endif> {{ trans('main.st_visible') }}</label>
    </div>
</div>
<div class="ad-actions justify-content-end mt-3">
    <button type="submit" class="btn btn-primary px-4">{{ trans('main.save') }}</button>
</div>
