<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative">
                <form id="editUserForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <h1 class="section-title mt-0 mb-3 fw-bold text-dark" style="font-size: 15px;">
                        <i class="bi bi-person-fill text-primary me-1" aria-hidden="true"></i> Edit Account Information
                    </h1>

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="first_name" name="first_name" placeholder=" " value="{{ old('first_name', $user->first_name) }}" required>
                                <label for="first_name" class="form-label-joint">First Name*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="first_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="last_name" name="last_name" placeholder=" " value="{{ old('last_name', $user->last_name) }}">
                                <label for="last_name" class="form-label-joint">Last Name</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="last_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="email" class="form-control" id="email" name="email" placeholder=" " value="{{ old('email', $user->email) }}" required>
                                <label for="email" class="form-label-joint">Email ID (Login ID)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="email_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="12" placeholder=" " value="{{ old('phone', $user->contact_no ?? $user->phone) }}" required>
                                <label for="phone" class="form-label-joint">Contact Number*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="phone_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="gender" id="gender" class="form-select">
                                    <option value="">Select Gender</option>
                                    <option value="1" {{ $user->gender == 1 ? 'selected' : '' }}>Male</option>
                                    <option value="2" {{ $user->gender == 2 ? 'selected' : '' }}>Female</option>
                                    <option value="3" {{ $user->gender == 3 ? 'selected' : '' }}>Other</option>
                                </select>
                                <label for="gender" class="form-label-joint">Gender</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="gender_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="role" id="role" class="form-select" required>
                                    <option value="3" {{ $user->role == 3 ? 'selected' : '' }}>User</option>
                                    <option value="2" {{ $user->role == 2 ? 'selected' : '' }}>Admin</option>
                                </select>
                                <label for="role" class="form-label-joint">User Role*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="role_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="password" class="form-control edit-password-input" id="password" name="password" placeholder=" " aria-describedby="editPasswordHint">
                                <label for="password" class="form-label-joint">New Password</label>
                                <button type="button" class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 text-secondary" id="togglePasswordBtn" title="Show/Hide Password" aria-label="Show or hide password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="password_error"></small>
                            <small class="text-muted mt-1 d-block" id="editPasswordHint">Leave blank to keep current</small>
                        </div>
                    </div>

                    @if(isset($groupedModules) && $groupedModules->isNotEmpty())
                    <div class="section-title mt-4 mb-3 fw-bold text-dark d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 15px;">
                        <h2 class="mb-0 fw-bold" style="font-size: inherit;">
                            <i class="bi bi-grid-3x3-gap-fill text-primary me-1" aria-hidden="true"></i> 2. Manage Assigned Modules (Optional)
                        </h2>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="toggleAllModulesBtn">Select All</button>
                    </div>

                    <div class="row g-4 mb-3">
                        @foreach($groupedModules as $groupName => $modulesList)
                        <div class="col-md-4">
                            <div class="card border shadow-none h-100 um-mod-group" style="border-radius: 8px; background: #fafbfe;">
                                <div class="card-header bg-light py-2 px-3 fw-bold small text-dark border-bottom d-flex align-items-center justify-content-between gap-2 text-break">
                                    {{ $loop->iteration }}. {{ $groupName }}
                                    <input class="form-check-input group-select-all m-0 flex-shrink-0" type="checkbox" title="Select all in {{ $groupName }}" aria-label="Select all in {{ $groupName }}">
                                </div>
                                <div class="card-body p-3 d-flex flex-column gap-2">
                                    @foreach($modulesList as $module)
                                    @php
                                        $isChecked = in_array($module->id, $userModules ?? []);
                                    @endphp
                                    <label class="um-mod-item p-2 border rounded d-flex align-items-center justify-content-between gap-2 bg-white mb-1 {{ $isChecked ? 'checked' : '' }}" for="gridCheck{{ $module->id }}" style="cursor: pointer;">
                                        <span class="form-check-label small fw-medium text-dark text-break">
                                            <i class="{{ $module->icon ?: 'bi bi-app' }} text-primary me-1" aria-hidden="true"></i> {{ $module->name }}
                                        </span>
                                        <input class="form-check-input module-checkbox m-0 flex-shrink-0" type="checkbox" id="gridCheck{{ $module->id }}" value="{{ $module->id }}" name="modules[]" @checked($isChecked)>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('um.users.index') }}" class="btn btn-danger px-4 py-2 text-uppercase" style="border-radius: 6px; font-weight: 600; font-size: 13px;">Cancel</a>
                        <button type="submit" class="btn px-5 py-2 text-uppercase" id="updateBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                            <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
