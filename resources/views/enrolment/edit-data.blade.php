@extends('main-layout.index')

@section('content-style')
    <style>
        .enrolment-edit {
            --edit-green: #14532d;
            --edit-teal: #0f766e;
            --edit-border: #dcebe3;
            --edit-muted: #64748b;
            color: #172a26;
        }

        .edit-hero {
            position: relative;
            overflow: hidden;
            padding: 1.75rem;
            margin-bottom: 1.25rem;
            border: 1px solid #d5e9dd;
            border-radius: 18px;
            background: linear-gradient(120deg, #f7fffa 0%, #edf9f4 60%, #eef8fa 100%);
            box-shadow: 0 12px 30px rgba(20, 83, 45, .06);
        }

        .edit-hero::after {
            content: '';
            position: absolute;
            width: 240px;
            height: 240px;
            right: -65px;
            top: -135px;
            border-radius: 50%;
            background: rgba(15, 118, 110, .08);
            pointer-events: none;
        }

        .edit-hero-content { position: relative; z-index: 1; }
        .edit-eyebrow {
            color: var(--edit-teal);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .edit-title { margin: .4rem 0; color: #143b2b; font-size: 1.55rem; font-weight: 750; }
        .edit-subtitle { max-width: 620px; margin: 0; color: #526b61; }
        .edit-code {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            margin-top: 1rem;
            padding: .38rem .7rem;
            border: 1px solid #cfe7d9;
            border-radius: 8px;
            background: rgba(255, 255, 255, .8);
            color: var(--edit-green);
            font-size: .82rem;
            font-weight: 700;
        }
        .edit-back {
            color: var(--edit-green);
            border: 1px solid #cfe3d6;
            background: #fff;
            white-space: nowrap;
        }
        .edit-back:hover { color: #fff; background: var(--edit-green); border-color: var(--edit-green); }
        .edit-card {
            margin-bottom: 1rem;
            border: 1px solid var(--edit-border);
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .04);
        }
        .edit-card-header {
            display: flex;
            align-items: flex-start;
            gap: .85rem;
            padding: 1.25rem 1.4rem;
            border-bottom: 1px solid #edf3ef;
        }
        .edit-icon {
            display: inline-flex;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: #eaf8ef;
            color: var(--edit-teal);
            font-size: 1rem;
        }
        .edit-card-title { margin: 0 0 .2rem; color: #183c2d; font-size: 1rem; font-weight: 700; }
        .edit-card-description { margin: 0; color: var(--edit-muted); font-size: .83rem; }
        .edit-card-body { padding: 1.4rem; }
        .enrolment-edit .form-label { margin-bottom: .45rem; color: #344b42; font-size: .83rem; font-weight: 700; }
        .enrolment-edit .form-control,
        .enrolment-edit .form-select {
            min-height: 44px;
            border-color: #dbe6df;
            border-radius: 9px;
            background-color: #fcfefd;
            color: #1e332b;
        }
        .enrolment-edit .form-control:focus,
        .enrolment-edit .form-select:focus {
            border-color: #63b58d;
            background-color: #fff;
            box-shadow: 0 0 0 .2rem rgba(34, 139, 94, .12);
        }
        .enrolment-edit .form-control.is-invalid,
        .enrolment-edit .form-select.is-invalid { border-color: #dc3545; }
        .edit-required { color: #d44949; }
        .edit-aside { position: sticky; top: 1rem; }
        .edit-aside .edit-card-body { padding: 1.25rem; }
        .edit-summary-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: .65rem 0;
            border-bottom: 1px solid #edf3ef;
            font-size: .85rem;
        }
        .edit-summary-row:last-child { padding-bottom: 0; border-bottom: 0; }
        .edit-summary-row span { color: var(--edit-muted); }
        .edit-summary-row strong { text-align: right; overflow-wrap: anywhere; }
        .edit-notice {
            display: flex;
            gap: .75rem;
            padding: 1rem;
            border: 1px solid #d6ebe0;
            border-radius: 12px;
            background: #f3fbf6;
            color: #355a46;
            font-size: .84rem;
            line-height: 1.55;
        }
        .edit-notice i { margin-top: .2rem; color: var(--edit-teal); }
        .edit-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
            padding: 1.2rem 1.4rem;
        }
        .edit-save {
            padding: .7rem 1.2rem;
            border-color: var(--edit-green);
            background: var(--edit-green);
            font-weight: 700;
        }
        .edit-save:hover { border-color: #0f3f22; background: #0f3f22; }
        @media (max-width: 575.98px) {
            .edit-hero { padding: 1.25rem; }
            .edit-title { font-size: 1.3rem; }
            .edit-card-header, .edit-card-body, .edit-actions { padding: 1rem; }
            .edit-actions .btn { width: 100%; }
        }
    </style>
@endsection

@section('content-child')
    @php
        $sections = [
            [
                'id' => 'student',
                'title' => 'Student Information',
                'description' => 'Informasi pribadi dan sekolah siswa.',
                'icon' => 'fa-graduation-cap',
                'fields' => [
                    'child_name' => 'Child Name',
                    'child_nick_name' => 'Nickname',
                    'date_of_birth' => 'Date of Birth',
                    'place_of_birth' => 'Place of Birth',
                    'current_school' => 'Current School',
                    'child_sosmed' => 'Social Media',
                    'student_branch' => 'Student Branch',
                    'mhis_portal_username' => 'MHIS Portal Username',
                ],
            ],
            [
                'id' => 'parent',
                'title' => 'Parent Information',
                'description' => 'Informasi kontak orang tua atau wali.',
                'icon' => 'fa-user',
                'fields' => [
                    'parent_name' => 'Parent Name',
                    'relationship' => 'Relationship',
                    'email' => 'Email',
                    'phone_number' => 'Phone Number',
                    'address' => 'Address',
                    'zipcode' => 'Zipcode',
                ],
            ],
            [
                'id' => 'enrolment',
                'title' => 'Enrolment Information',
                'description' => 'Informasi mengenai program dan alasan pendaftaran.',
                'icon' => 'fa-file-text-o',
                'fields' => [
                    'knowledge_about_program' => 'Knowledge About Program',
                    'info_from' => 'Information From',
                    'info_from_message' => 'Info Message',
                    'reason_for_enrolment' => 'Reason for Enrolment',
                    'preferred_program' => 'Preferred Program',
                    'expectation_mhis_impact' => 'Expected Impact',
                    'trust_reason' => 'Trust Reason',
                ],
            ],
            [
                'id' => 'recommender',
                'title' => 'Recommender',
                'description' => 'Informasi pihak yang merekomendasikan, jika ada.',
                'icon' => 'fa-users',
                'fields' => [
                    'recommender_name' => 'Recommender Name',
                    'recommender_phone' => 'Recommender Phone',
                    'recommender_child_name' => 'Recommender Child Name',
                    'recommender_child_class' => 'Recommender Child Class',
                ],
            ],
        ];
        $required = ['parent_name', 'email', 'phone_number', 'child_name'];
        $selects = [
            'is_current_student' => ['Current Student', ['yes' => 'Yes', 'no' => 'No']],
            'already_visit' => ['Already Visited School', ['1' => 'Yes', '0' => 'No']],
            'open_day_visited' => ['Open Day Visited', ['1' => 'Yes', '0' => 'No']],
        ];
    @endphp

    <section class="section enrolment-edit">
        <div class="edit-hero">
            <div class="edit-hero-content d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="edit-eyebrow"><i class="fa fa-pencil-square-o me-1" aria-hidden="true"></i> Enrolment Management</div>
                    <h1 class="edit-title">Edit Enrolment</h1>
                    <p class="edit-subtitle">Perbarui informasi siswa dan orang tua. Data yang sesuai akan disinkronkan ke prospect dan perubahan dicatat dalam history.</p>
                    <div class="edit-code"><i class="fa fa-hashtag" aria-hidden="true"></i> {{ $enrolment->code }}</div>
                </div>
                <a href="{{ route('enrolment.edit', $enrolment) }}" class="btn edit-back"><i class="fa fa-arrow-left me-2" aria-hidden="true"></i>Kembali</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Perubahan belum dapat disimpan.</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('enrolment.update', $enrolment) }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-xl-8">
                    @foreach ($sections as $section)
                        <div class="edit-card" id="{{ $section['id'] }}">
                            <div class="edit-card-header">
                                <span class="edit-icon"><i class="fa {{ $section['icon'] }}" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="edit-card-title">{{ $section['title'] }}</h2>
                                    <p class="edit-card-description">{{ $section['description'] }}</p>
                                </div>
                            </div>
                            <div class="edit-card-body">
                                <div class="row g-3">
                                    @foreach ($section['fields'] as $field => $label)
                                        <div class="col-md-6">
                                            <label class="form-label" for="{{ $field }}">{{ $label }} @if (in_array($field, $required, true))<span class="edit-required" aria-hidden="true">*</span>@endif</label>
                                            <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}"
                                                type="{{ $field === 'date_of_birth' ? 'date' : ($field === 'email' ? 'email' : 'text') }}"
                                                value="{{ old($field, $field === 'date_of_birth' ? optional($enrolment->date_of_birth)->format('Y-m-d') : $enrolment->$field) }}"
                                                {{ in_array($field, $required, true) ? 'required' : '' }}
                                                {{ $field !== 'date_of_birth' ? 'maxlength=255' : '' }}
                                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                            @error($field)<div class="invalid-feedback" id="{{ $field }}-error">{{ $message }}</div>@enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="edit-card">
                        <div class="edit-card-header">
                            <span class="edit-icon"><i class="fa fa-book" aria-hidden="true"></i></span>
                            <div>
                                <h2 class="edit-card-title">Registration Details</h2>
                                <p class="edit-card-description">Grade, tahun ajaran, dan sumber pendaftaran.</p>
                            </div>
                        </div>
                        <div class="edit-card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="grade_id">Grade</label>
                                    <select class="form-select @error('grade_id') is-invalid @enderror" name="grade_id" id="grade_id"
                                        @error('grade_id') aria-invalid="true" aria-describedby="grade_id-error" @enderror>
                                        <option value="" disabled {{ $grades->contains('id', old('grade_id', $enrolment->grade_id)) ? '' : 'selected' }}>Pilih Grade</option>
                                        @foreach ($grades as $grade)
                                            <option value="{{ $grade->id }}" {{ (string) old('grade_id', $enrolment->grade_id) === (string) $grade->id ? 'selected' : '' }}>{{ $grade->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('grade_id')<div class="invalid-feedback" id="grade_id-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="academic_year_id">Tahun Ajaran</label>
                                    <select class="form-select @error('academic_year_id') is-invalid @enderror" name="academic_year_id" id="academic_year_id"
                                        @error('academic_year_id') aria-invalid="true" aria-describedby="academic_year_id-error" @enderror>
                                        <option value="" disabled {{ $academicYears->contains('id', old('academic_year_id', $enrolment->academic_year_id)) ? '' : 'selected' }}>Pilih Tahun Ajaran</option>
                                        @foreach ($academicYears as $academicYear)
                                            <option value="{{ $academicYear->id }}" {{ (string) old('academic_year_id', $enrolment->academic_year_id) === (string) $academicYear->id ? 'selected' : '' }}>{{ $academicYear->name }}</option>
                                        @endforeach
                                    </select>
                                    @if (!$enrolment->academic_year_id && $enrolment->academic_year)
                                        <div class="form-text">Tahun ajaran tersimpan: {{ $enrolment->academic_year }}</div>
                                    @endif
                                    @error('academic_year_id')<div class="invalid-feedback" id="academic_year_id-error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="source_data">Sumber Pendaftaran</label>
                                    <select class="form-select @error('source_data') is-invalid @enderror" name="source_data" id="source_data"
                                        @error('source_data') aria-invalid="true" aria-describedby="source_data-error" @enderror>
                                        <option value="" disabled {{ in_array(old('source_data', $enrolment->source_data), ['internal', 'external'], true) ? '' : 'selected' }}>Pilih Sumber Pendaftaran</option>
                                        @foreach (['internal' => 'Internal', 'external' => 'External'] as $value => $label)
                                            <option value="{{ $value }}" {{ old('source_data', $enrolment->source_data) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('source_data')<div class="invalid-feedback" id="source_data-error">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <p class="edit-card-description mt-3 mb-0">Perubahan ini tidak mengubah invoice atau transaksi yang sudah ada. Grade dan tahun ajaran baru dapat memengaruhi harga pembayaran berikutnya.</p>
                        </div>
                    </div>

                    <div class="edit-card">
                        <div class="edit-card-header">
                            <span class="edit-icon"><i class="fa fa-check-square-o" aria-hidden="true"></i></span>
                            <div>
                                <h2 class="edit-card-title">Student & Visit Status</h2>
                                <p class="edit-card-description">Status siswa dan kunjungan sebelumnya.</p>
                            </div>
                        </div>
                        <div class="edit-card-body">
                            <div class="row g-3">
                                @foreach ($selects as $field => [$label, $options])
                                    @php
                                        $selected = old($field, $enrolment->$field);
                                        if (in_array($field, ['already_visit', 'open_day_visited'], true) && !is_null($selected)) {
                                            $selected = (int) $selected;
                                        }
                                    @endphp
                                    <div class="col-md-6">
                                        <label class="form-label" for="{{ $field }}">{{ $label }} <span class="edit-required" aria-hidden="true">*</span></label>
                                        <select class="form-select @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}" required
                                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                            <option value="" disabled {{ !array_key_exists((string) $selected, $options) ? 'selected' : '' }}>Pilih {{ $label }}</option>
                                            @foreach ($options as $value => $text)
                                                <option value="{{ $value }}" {{ (string) $selected === (string) $value ? 'selected' : '' }}>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                        @error($field)<div class="invalid-feedback" id="{{ $field }}-error">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="edit-card edit-actions">
                        <span class="edit-card-description"><span class="edit-required">*</span> Wajib diisi</span>
                        <button class="btn btn-primary edit-save" type="submit"><i class="fa fa-check me-2" aria-hidden="true"></i>Simpan Perubahan</button>
                    </div>
                </div>
                <div class="col-xl-4">
                    <aside class="edit-aside">
                        <div class="edit-card">
                            <div class="edit-card-header">
                                <span class="edit-icon"><i class="fa fa-info-circle" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="edit-card-title">Ringkasan Enrolment</h2>
                                    <p class="edit-card-description">Informasi pendaftaran saat ini.</p>
                                </div>
                            </div>
                            <div class="edit-card-body">
                                <div class="edit-summary-row"><span>Nama siswa</span><strong>{{ $enrolment->child_name ?: '-' }}</strong></div>
                                <div class="edit-summary-row"><span>Code</span><strong>{{ $enrolment->code }}</strong></div>
                                <div class="edit-summary-row"><span>Branch</span><strong>{{ optional($enrolment->branch)->name ?? '-' }}</strong></div>
                                <div class="edit-summary-row"><span>Level / Grade</span><strong>{{ optional($enrolment->level)->name ?? '-' }} / {{ optional($enrolment->grade)->name ?? '-' }}</strong></div>
                                <div class="edit-summary-row"><span>Tahun ajaran</span><strong>{{ $enrolment->academic_year ?: '-' }}</strong></div>
                            </div>
                        </div>
                        <div class="edit-notice">
                            <i class="fa fa-lock" aria-hidden="true"></i>
                            <div><strong>Data terlindungi</strong><br>Code, prospect, branch, level, dan data invoice tidak dapat diubah di sini.</div>
                        </div>
                    </aside>
                </div>
            </div>
        </form>
    </section>
@endsection
