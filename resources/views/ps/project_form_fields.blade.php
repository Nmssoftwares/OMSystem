<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="text" class="form-control" id="project_name" name="project_name" placeholder=" " value="{{ $project?->project_name }}" required>
            <label class="form-label-joint" for="project_name">Project Name*</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="project_name_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="text" class="form-control" id="project_label" name="project_label" placeholder=" " value="{{ $project?->project_label }}">
            <label class="form-label-joint" for="project_label">Project Code / Label</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="project_label_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <select name="project_type_id" id="project_type_id" class="form-select">
            <option value="">Select Project Type</option>
            @foreach($projectTypes as $type)
                <option value="{{ $type->id }}" @selected($project?->project_type_id == $type->id)>{{ $type->type_name }}</option>
            @endforeach
            </select>
            <label class="form-label-joint" for="project_type_id">Project Type</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="project_type_id_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <select name="status" id="status" class="form-select" required>
                <option value="1" @selected($project === null || $project->status == 1)>Active</option>
                <option value="0" @selected($project !== null && $project->status == 0)>Inactive / On Hold</option>
            </select>
            <label class="form-label-joint" for="status">Status*</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="status_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="text" class="form-control" id="owner_name" name="owner_name" placeholder=" " value="{{ $project?->owner_name }}">
            <label class="form-label-joint" for="owner_name">Client / Owner Name</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="owner_name_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="text" class="form-control" id="owner_label" name="owner_label" placeholder=" " value="{{ $project?->owner_label }}">
            <label class="form-label-joint" for="owner_label">Owner Code / Reference</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="owner_label_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="date" class="form-control" id="start_date" name="start_date" placeholder=" " value="{{ $project?->start_date }}" onkeydown="return false;" onpaste="return false" autocomplete="off">
            <label class="form-label-joint" for="start_date">Start Date</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="start_date_error"></small>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="date" class="form-control" id="end_date" name="end_date" placeholder=" " value="{{ $project?->end_date }}" onkeydown="return false;" onpaste="return false" autocomplete="off">
            <label class="form-label-joint" for="end_date">Estimated End Date</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="end_date_error"></small>
    </div>

    <div class="col-12">
        <div class="input-floating-wrap">
            <textarea class="form-control" id="project_address" name="project_address" rows="2" placeholder=" ">{{ $project?->project_address }}</textarea>
            <label class="form-label-joint" for="project_address">Site Address</label>
        </div>
        <small class="text-danger error ps-err-msg d-block mt-1" id="project_address_error"></small>
    </div>
</div>
