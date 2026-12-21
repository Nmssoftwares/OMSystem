<div class="modal fade" id="letterpadModal" tabindex="-1" aria-labelledby="editorTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="letterpadForm" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title" id="editorTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="formNotice"></div>
                @isset($bill)
                    <p class="small text-body-secondary">Changes to this letterpad apply to every bill that uses it.</p>
                @endisset
                <div class="row g-3">
                    @foreach(['name' => 'Name', 'title' => 'Title'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }} *</label>
                            <input class="form-control" id="{{ $field }}" name="{{ $field }}" maxlength="{{ $field === 'name' ? 150 : 255 }}" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    @endforeach
                    <div class="col-12">
                        <label class="form-label" for="address">Address *</label>
                        <textarea class="form-control" name="address" id="address" rows="3" maxlength="16000" required></textarea>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-sm-9">
                        <label class="form-label" for="logo">Logo</label>
                        <input class="form-control" type="file" name="logo" id="logo" accept=".jpg,.jpeg,.png,.webp">
                        <div class="invalid-feedback"></div>
                        <div class="form-text">JPG, PNG or WebP up to 2 MB. Leave blank to keep the current logo.</div>
                    </div>
                    <div class="col-sm-3 align-self-center text-center">
                        <img id="logoSample" class="d-none object-fit-contain" width="100" height="80" alt="Logo preview">
                    </div>
                    @foreach(['mobile_primary' => 'Mobile No. 1', 'mobile_secondary' => 'Mobile No. 2', 'pan_no' => 'PAN No.'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }}{{ $field === 'mobile_primary' ? ' *' : '' }}</label>
                            <input class="form-control" type="{{ $field === 'pan_no' ? 'text' : 'tel' }}" id="{{ $field }}" name="{{ $field }}" maxlength="20" @required($field === 'mobile_primary')>
                            <div class="invalid-feedback"></div>
                        </div>
                    @endforeach
                    <div class="col-md-6">
                        <label class="form-label" for="status">Status *</label>
                        <select class="form-select" name="status" id="status" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save Letterpad</button>
            </div>
        </form>
    </div>
</div>
