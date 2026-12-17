@extends('main-layout.index')

@section('content-style')
    <link rel="stylesheet" href="/assets/static/css/enrolment.css?v=1.0.0">
    <style>
        .enrolment-actions .dropdown-toggle {
            min-width: 104px;
            border: 0;
            border-radius: 8px;
            box-shadow: 0 3px 8px rgba(31, 45, 61, .16);
            font-weight: 600;
        }

        .dp-ready-button {
            border: 0;
            border-radius: 8px;
            box-shadow: 0 3px 8px rgba(245, 159, 0, .22);
            font-weight: 600;
        }

        .enrolment-actions .dropdown-toggle::after {
            margin-left: .55rem;
            vertical-align: .12em;
        }

        .enrolment-actions .dropdown-menu {
            min-width: 190px;
            padding: .45rem;
            border: 0;
            border-radius: 10px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .18);
        }

        .enrolment-actions .dropdown-item {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding: .6rem .75rem;
            border-radius: 7px;
            color: #344054;
            font-size: .9rem;
            transition: background-color .15s ease, color .15s ease;
        }

        .enrolment-actions .dropdown-item i {
            width: 1rem;
            color: #667085;
            text-align: center;
        }

        .enrolment-actions .dropdown-item:hover,
        .enrolment-actions .dropdown-item:focus {
            background-color: #eef4ff;
            color: #2457c5;
        }

        .enrolment-actions .dropdown-item:hover i,
        .enrolment-actions .dropdown-item:focus i {
            color: #2457c5;
        }

        .enrolment-actions .dropdown-item.cancel-enrolment {
            color: #d92d20;
        }

        .enrolment-actions .dropdown-item.cancel-enrolment i {
            color: #d92d20;
        }

        .enrolment-actions .dropdown-item.delete-enrolment,
        .enrolment-actions .dropdown-item.delete-enrolment i {
            color: #b42318;
        }

        .enrolment-actions .dropdown-item.cancel-enrolment:hover,
        .enrolment-actions .dropdown-item.cancel-enrolment:focus {
            background-color: #fff1f0;
            color: #b42318;
        }

        .enrolment-actions .dropdown-divider {
            margin: .35rem .4rem;
        }
    </style>
@endsection

@section('content-child')
    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <p class="d-inline-flex gap-1">
                    <a data-bs-toggle="collapse" href="#collapse-filter" aria-expanded="false" aria-controls="collapse-filter">
                        Insert Filter <i class="fa fa-caret-down"></i>
                    </a>
                </p>
                <div class="collapse" id="collapse-filter">
                    <div class="mb-3">
                        <h6 class="mb-1">Data Enrolment</h6>
                        <small class="text-muted">Menyaring data utama Enrolment.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="filter-name">Search</label>
                                <input placeholder="Kode enrolment, nama anak/orang tua, email, telepon" type="text"
                                    class="form-control" id="filter-name" name="filter-name">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-source-data">Parent</label>
                                <select id="filter-source-data" name="filter-source-data" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All</option>
                                    <option value="internal">Internal</option>
                                    <option value="external">External</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-branch">Branch</label>
                                <select id="filter-branch" name="filter-branch" class="form-select" style="width: 100%">
                                    @if (!auth()->check() || auth()->user()->role != 'user')
                                        <option value="all">All Branches</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-level">Level</label>
                                <select id="filter-level" disabled name="filter-level" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All Levels</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-grade">Grade</label>
                                <select id="filter-grade" disabled name="filter-grade" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All Grades</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-ay">Academic Year</label>
                                <select id="filter-ay" name="filter-ay" class="form-select" style="width: 100%">
                                    <option value="all">All Academic Years</option>
                                </select>
                            </div>
                        </div>
                        {{-- <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-enrolment-status">Enrolment Status</label>
                                <select id="filter-enrolment-status" name="filter-enrolment-status"
                                    class="form-select" style="width: 100%">
                                    <option value="all">All enrolments</option>
                                    <option value="active">Active</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div> --}}
                    </div>
                    <hr class="my-3">
                    <div class="mb-3">
                        <h6 class="mb-1">Payment</h6>
                        <small class="text-muted">Filter ini mencari transaksi terkait. Rentang tanggal berlaku untuk semua
                            sumber; tanggal pembayaran digunakan, atau tanggal transaksi dibuat jika tanggal pembayaran
                            kosong.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-data-from">Payment Source</label>
                                <select id="filter-data-from" name="filter-data-from" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All sources</option>
                                    <option value="custom_form">Custom Payment</option>
                                    <option value="web_form">Dashboard</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-start-date">Start transaction date</label>
                                <input type="text" name="filter-start-date" class="form-control date-picker"
                                    id="filter-start-date">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-end-date">End transaction date</label>
                                <input disabled type="text" class="form-control date-picker" id="filter-end-date"
                                    name="filter-end-date">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-regis-place">Place</label>
                                <select id="filter-regis-place" disabled name="filter-regis-place" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All</option>
                                    <option value="Openday">Openday</option>
                                    <option value="Exhibition">Exhibition</option>
                                    <option value="School">School</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-payment-status">Payment Status</label>
                                <select id="filter-payment-status" name="filter-payment-status" class="form-select"
                                    style="width: 100%">
                                    <option value="all">All payment statuses</option>
                                    <option value="PENDING">Pending</option>
                                    <option value="PAID">Paid</option>
                                    <option value="EXPIRED">Expired</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter-dp-status">DP / Other Payment Status</label>
                                <select id="filter-dp-status" name="filter-dp-status" class="form-select"
                                    style="width: 100%">
                                    <option value="all"
                                        {{ request('dp_status') === 'all' || !in_array(request('dp_status'), ['paid', 'pending', 'expired'], true) ? 'selected' : '' }}>
                                        All</option>
                                    <option value="paid" {{ request('dp_status') === 'paid' ? 'selected' : '' }}>Paid
                                    </option>
                                    <option value="pending" {{ request('dp_status') === 'pending' ? 'selected' : '' }}>
                                        Pending</option>
                                    <option value="expired" {{ request('dp_status') === 'expired' ? 'selected' : '' }}>
                                        Expired</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <hr>
                        <div class="col-md-12 d-flex flex-wrap justify-content-center align-items-center gap-2">
                            <button onclick="download()" class="btn btn-sm btn-primary" type="button">
                                <i class="fa fa-download"></i> Export to Excel
                            </button>
                            <form method="POST" action="{{ route('enrolment.google-sheet') }}" id="enrolment-sync-form">
                                @csrf
                                @foreach (['search', 'start_date', 'end_date', 'branch', 'level', 'grade', 'status', 'enrolment_status', 'dp_status', 'source_data', 'data_from', 'regis_place', 'academic_year', 'archive'] as $filter)
                                    <input type="hidden" name="{{ $filter }}" value="">
                                @endforeach
                                <button class="btn btn-sm btn-success" type="submit">
                                    <i class="fa fa-cloud-upload"></i> Sync Google Sheet
                                </button>
                            </form>
                            @if (session('google_sheet_url') || $googleSheetUrl)
                                <a class="btn btn-sm btn-outline-primary"
                                    href="{{ session('google_sheet_url') ?: $googleSheetUrl }}"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-table"></i> Open Google Sheet
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="enrolment-list">
            @include('enrolment._list')
        </div>

        <!-- history/timeline modal -->
        <div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header bg-secondary">
                        <h5 class="modal-title white" id="historyModalLabel">Enrolment History</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="historyContent">Loading...</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                            <span>Close</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="sourceDataModal" tabindex="-1" aria-labelledby="sourceDataModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title" id="sourceDataModalLabel">Edit Source Data</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="source-data-enrolment-id">
                        <div class="form-group mb-0">
                            <label for="source-data-value" class="form-label">Source Data</label>
                            <select id="source-data-value" class="form-select">
                                <option value="internal">Internal</option>
                                <option value="external">External</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="save-source-data-btn">
                            <i class="fa fa-save"></i> Save
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="cancelEnrolmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title">Cancel Enrolment</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="cancel-enrolment-id">
                        <div class="form-group mb-0">
                            <label for="cancel-reason" class="form-label">Alasan pembatalan</label>
                            <textarea id="cancel-reason" class="form-control" rows="4" maxlength="1000"
                                placeholder="Ketik alasan pembatalan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger" id="confirm-cancel-enrolment-btn">
                            Cancel Enrolment
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="deleteEnrolmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title">Delete Enrolment</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="delete-enrolment-id">
                        <p class="mb-0">Apakah Anda yakin ingin menghapus enrolment <strong
                                id="delete-enrolment-name"></strong>? Data yang dihapus tidak dapat dikembalikan.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger" id="confirm-delete-enrolment-btn">
                            <i class="fa fa-trash me-1"></i>Hapus Enrolment
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


@section('content-script')
    @php
        $initialFilters = request()->only(['search', 'start_date', 'end_date', 'branch', 'level', 'grade', 'status', 'dp_status', 'source_data', 'data_from', 'regis_place', 'academic_year']);
    @endphp
    <script src="/assets/extensions/moment/moment.js"></script>
    <script>
        let branches = [];
        let levels = [];
        let typingTimer;
        const initialFilters = @json($initialFilters);
        let restoringFilters = true;
        $(document).ready(function() {
            $('#enrolment-sync-form').on('submit', function() {
                const filters = enrolmentFilters();
                Object.keys(filters).forEach(function(key) {
                    $('#enrolment-sync-form [name="' + key + '"]').val(filters[key] || '');
                });
            });
            $('#filter-name').val(initialFilters.search || '');
            $('#filter-start-date').val(initialFilters.start_date || '');
            $('#filter-end-date').val(initialFilters.end_date || '').prop('disabled', !initialFilters.start_date);
            $('#filter-payment-status').val(initialFilters.status || 'all');
            $('#filter-dp-status').val(initialFilters.dp_status || 'all');
            $('#filter-source-data').val(initialFilters.source_data || 'all');
            $('#filter-data-from').val(initialFilters.data_from || 'all');
            $('#filter-regis-place').val(initialFilters.regis_place || 'all')
                .prop('disabled', initialFilters.data_from !== 'custom_form');
            $('#filter-branch').on('change', function() {
                let branchVal = $(this).val();
                if (branchVal == "all") {
                    $('#filter-level').attr('disabled', true);
                    $('#filter-level').val('all').trigger('change');
                    $('#filter-grade').attr('disabled', true);
                    $('#filter-grade').val('all').trigger('change');
                    return;
                }
                $('#filter-level').attr('disabled', false);
                const branch = branches.find((b) => b.id == branchVal);
                $("#filter-level").empty();
                $("#filter-level").append(`
                    <option value="all">All Levels</option>  
                `);
                levels = branch.levels;
                branch.levels.forEach((val) => {
                    $("#filter-level").append(`
                        <option value="${val.id}">${val.name}</option>    
                    `);
                });
                $("#filter-level").val("all").trigger('change');
            })

            $("#filter-level").on("change", function() {
                let levelVal = $(this).val()
                if (levelVal == "all") {
                    $("#filter-grade").attr("disabled", true);
                    $("#filter-grade").val("all").trigger('change');
                    return;
                }

                $("#filter-grade").attr("disabled", false);

                let levelId = $(this).val();
                const level = levels.find((l) => l.id == levelId);
                $("#filter-grade").empty();
                $("#filter-grade").append(`
                    <option value="all">All grades</option>  
                `);
                level.grades.forEach((val) => {
                    $("#filter-grade").append(`
                        <option value="${val.id}">${val.name}</option>    
                    `);
                });
                $("#filter-grade").val("all").trigger('change');
            });

            $('#filter-name').on('keyup', function() {
                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    loadEnrolments()
                }, 400);
            });

            $('#filter-level, #filter-branch, #filter-grade, #filter-payment-status, #filter-enrolment-status, #filter-dp-status, #filter-source-data, #filter-ay, #filter-archive')
                .on('change keyup', function() {
                    if (!restoringFilters) {
                        loadEnrolments();
                    }
                });

            $("#filter-data-from").on("change", function() {
                let value = $(this).val();

                if (value != "custom_form") {
                    $("#filter-regis-place").prop('disabled', true);
                    $("#filter-regis-place").val('all').trigger('change');
                    return;
                }

                $("#filter-regis-place").prop('disabled', false);
                $("#filter-regis-place").val('all').trigger('change');

                loadEnrolments();
            });

            $('#filter-regis-place').on('change', function() {
                loadEnrolments();
            });

            $("#filter-start-date").on("changeDate", function() {
                let value = $(this).val();

                if (value == "") {
                    $("#filter-end-date").prop('disabled', true);
                    $("#filter-end-date").val('');
                    return;
                }

                let startDate = moment(value, "DD MMMM YYYY").format("YYYY-MM-DD");

                $("#filter-end-date").prop('disabled', false);
                $("#filter-end-date").val('');
                $("#filter-end-date").datepicker("setStartDate", new Date(startDate));
                loadEnrolments();
            });
            $("#filter-end-date").on("changeDate", function() {
                loadEnrolments();
            });

            $(document).on('click', '#enrolment-list .pagination a', function(e) {
                e.preventDefault();
                const url = $(this).attr('href');
                loadEnrolments(url);
            });

            $('#enrolment-list').on('click', '.view-history', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                $('#historyContent').html('Loading...');
                $('#historyModal').modal('show');

                $.get(`/enrolment/${id}/history`, function(html) {
                    $('#historyContent').html(html);
                }).fail(function() {
                    $('#historyContent').html(
                        '<div class="text-danger">Unable to load history.</div>');
                });
            });

            $('#enrolment-list').on('click', '.edit-source-data', function() {
                const enrolmentId = $(this).data('id');
                const sourceData = ($(this).data('source') || 'external').toString().toLowerCase();

                $('#source-data-enrolment-id').val(enrolmentId);
                $('#source-data-value').val(sourceData === 'internal' ? 'internal' : 'external');
                $('#sourceDataModal').modal('show');
            });

            $('#enrolment-list').on('click', '.copy-enrolment-code', function() {
                const code = $(this).data('code').toString();
                const showCopyResult = function(success) {
                    toastify(
                        success ? 'Success' : 'Error',
                        success ? 'Kode enrolment berhasil disalin' :
                        'Kode enrolment gagal disalin',
                        success ? 'success' : 'error'
                    );
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code)
                        .then(function() {
                            showCopyResult(true);
                        })
                        .catch(function() {
                            const temporaryInput = document.createElement('textarea');
                            temporaryInput.value = code;
                            temporaryInput.style.position = 'fixed';
                            temporaryInput.style.opacity = '0';
                            document.body.appendChild(temporaryInput);
                            temporaryInput.select();
                            const copied = document.execCommand('copy');
                            temporaryInput.remove();
                            showCopyResult(copied);
                        });
                    return;
                }

                const temporaryInput = document.createElement('textarea');
                temporaryInput.value = code;
                temporaryInput.style.position = 'fixed';
                temporaryInput.style.opacity = '0';
                document.body.appendChild(temporaryInput);
                temporaryInput.select();
                const copied = document.execCommand('copy');
                temporaryInput.remove();
                showCopyResult(copied);
            });

            $('#enrolment-list').on('click', '.cancel-enrolment', function(e) {
                e.preventDefault();
                $('#cancel-enrolment-id').val($(this).data('id'));
                $('#cancel-reason').val('');
                $('#cancelEnrolmentModal').modal('show');
            });

            $('#enrolment-list').on('click', '.delete-enrolment', function(e) {
                e.preventDefault();
                $('#delete-enrolment-id').val($(this).data('id'));
                $('#delete-enrolment-name').text($(this).data('name'));
                $('#deleteEnrolmentModal').modal('show');
            });

            $('#confirm-delete-enrolment-btn').on('click', function() {
                const id = $('#delete-enrolment-id').val();

                $.ajax({
                    url: `/enrolment/${id}`,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function() {
                        $('#deleteEnrolmentModal').modal('hide');
                        loadEnrolments();
                        toastify('success', 'Enrolment deleted successfully', 'success');
                    },
                    error: function(err) {
                        toastify(
                            'Error',
                            err?.responseJSON?.message ?? 'Failed to delete enrolment',
                            'error'
                        );
                    }
                });
            });

            $('#confirm-cancel-enrolment-btn').on('click', function() {
                const id = $('#cancel-enrolment-id').val();
                const reason = $('#cancel-reason').val().trim();

                if (!reason) {
                    toastify('Error', 'Alasan pembatalan wajib diisi', 'error');
                    return;
                }

                $.ajax({
                    url: `/enrolment/${id}/cancel`,
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        reason: reason
                    },
                    success: function() {
                        $('#cancelEnrolmentModal').modal('hide');
                        loadEnrolments();
                        toastify('success', 'Enrolment cancelled successfully', 'success');
                    },
                    error: function(err) {
                        toastify(
                            'Error',
                            err?.responseJSON?.message ?? 'Failed to cancel enrolment',
                            'error'
                        );
                    }
                });
            });

            $('#save-source-data-btn').on('click', function() {
                const enrolmentId = $('#source-data-enrolment-id').val();
                const sourceData = $('#source-data-value').val();

                if (!enrolmentId) {
                    toastify('Error', 'Enrolment ID not found', 'error');
                    return;
                }

                $.ajax({
                    url: `/enrolment/${enrolmentId}/source-data`,
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        source_data: sourceData
                    },
                    success: function() {
                        $('#sourceDataModal').modal('hide');
                        loadEnrolments();
                        toastify('success', 'Source data updated successfully', 'success');
                    },
                    error: function(err) {
                        toastify(
                            'Error',
                            err?.responseJSON?.message ?? 'Failed to update source data',
                            'error'
                        );
                    }
                });
            });
            getBranch();
            academicYear();
        });


        function getBranch() {
            blockUI();
            ajax(
                null,
                `/branch/get`,
                "GET",
                function(json) {
                    branches = json;
                    branches.forEach((val) => {
                        $("#filter-branch").append(`
                            <option value="${val.id}">${val.name}</option>
                        `);
                    });
                    if (initialFilters.branch && $('#filter-branch option').filter(function() {
                            return this.value === initialFilters.branch;
                        }).length) {
                        $('#filter-branch').val(initialFilters.branch);
                    }
                    $("#filter-branch").trigger("change");
                    if (initialFilters.level && $('#filter-level option').filter(function() {
                            return this.value === initialFilters.level;
                        }).length) {
                        $('#filter-level').val(initialFilters.level).trigger('change');
                    }
                    if (initialFilters.grade) {
                        $('#filter-grade').val(initialFilters.grade);
                    }
                    restoringFilters = false;
                },
                function(err) {
                    toastify(
                        "Error",
                        err?.responseJSON?.message ?? "Please try again later",
                        "error"
                    );
                    restoringFilters = false;
                }
            );
        }

        function academicYear() {
            blockUI();
            ajax(
                null,
                `/setting/year/get`,
                "GET",
                function(json) {
                    json.forEach((val) => {
                        $("#filter-ay").append(`
                            <option value="${val.id}">${val.name}</option>
                        `);
                    });
                    if (initialFilters.academic_year) {
                        $('#filter-ay').val(initialFilters.academic_year);
                    }
                },
                function(err) {
                    toastify(
                        "Error",
                        err?.responseJSON?.message ?? "Please try again later",
                        "error"
                    );
                }
            );
        }

        function enrolmentFilters() {
            return {
                search: $('#filter-name').val(),
                start_date: $('#filter-start-date').val(),
                end_date: $('#filter-end-date').val(),
                branch: $('#filter-branch').val(),
                level: $('#filter-level').val(),
                grade: $('#filter-grade').val(),
                status: $('#filter-payment-status').val(),
                enrolment_status: $('#filter-enrolment-status').val(),
                dp_status: $('#filter-dp-status').val(),
                source_data: $('#filter-source-data').val(),
                data_from: $('#filter-data-from').val(),
                regis_place: $('#filter-regis-place').val(),
                academic_year: $('#filter-ay').val(),
                archive: $('#filter-archive').val(),
            };

        }

        function download() {
            let queryString = new URLSearchParams(enrolmentFilters()).toString();
            window.location.href = `/enrolment/export?${queryString}`;
        }

        function loadEnrolments(url = "/enrolment") {
            const data = {
                search: $('#filter-name').val(),
                start_date: $('#filter-start-date').val(),
                end_date: $('#filter-end-date').val(),
                branch: $('#filter-branch').val(),
                academic_year: $('#filter-ay').val(),
                level: $('#filter-level').val(),
                grade: $('#filter-grade').val(),
                status: $('#filter-payment-status').val(),
                enrolment_status: $('#filter-enrolment-status').val(),
                dp_status: $('#filter-dp-status').val(),
                source_data: $('#filter-source-data').val(),
                data_from: $('#filter-data-from').val(),
                regis_place: $('#filter-regis-place').val(),
                archive: $('#filter-archive').val(),
            };

            $.ajax({
                url: url,
                data: data,
                type: "GET",
                success: function(html) {
                    $('#enrolment-list').html(html);
                }
            });
        }
    </script>
@endsection
