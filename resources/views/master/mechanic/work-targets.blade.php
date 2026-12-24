<div class="form-group row">
    <div class="col-sm-2 col-form-label">Work Targets</div>
    <div class="col-sm-10">
        <div class="row">
            @foreach(['weekday_target' => 'Mon–Fri (per day)', 'saturday_target' => 'Saturday'] as $field => $label)
                <div class="col-sm-6">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <input type="text" class="form-control" id="{{ $field }}" name="{{ $field }}"
                        value="{{ old($field, $mechanic->$field ?? '') }}" placeholder="HH:MM"
                        pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" aria-describedby="target-help">
                </div>
            @endforeach
        </div>
        <small id="target-help" class="form-text text-muted">
            Enter both daily targets in HH:MM (e.g. 08:30). Use 00:00 for a day off.
            Leave both blank if this employee has no work target.
        </small>
    </div>
</div>
