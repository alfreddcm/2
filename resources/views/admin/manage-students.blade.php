@extends('admin.sidebar')
@section('title', 'Manage Students')
@section('content')

<div class="sticky-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2>
                <i class="fas fa-user-graduate me-2"></i>
                Manage Students
            </h2>
            <p class="subtitle">View and manage student records across all schools</p>
        </div>
        <div class="page-actions">
            <div class="d-flex gap-2">
                <form method="GET" action="{{ route('admin.manage-students') }}" class="d-flex align-items-center gap-2" id="studentFilterForm">
                    <input type="text" name="search" placeholder="Search students..." class="form-control" value="{{ request('search') }}" 
                           style="width: 200px;" onchange="this.form.submit()" oninput="debounceSubmit()">
                    <select name="school_id" class="form-select" style="width: 150px;" onchange="this.form.submit()">
                        <option value="">All Schools</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->school_id }}" {{ request('school_id') == $school->school_id ? 'selected' : '' }}>
                                {{ $school->name }}
                            </option>
                        @endforeach
                    </select>
                    <select name="teacher_id" class="form-select" style="width: 150px;" onchange="this.form.submit()">
                        <option value="">All Teachers</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ request('teacher_id') == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                    <select name="qr_status" class="form-select" style="width: 120px;" onchange="this.form.submit()">
                        <option value="">QR Status</option>
                        <option value="with_qr" {{ request('qr_status') == 'with_qr' ? 'selected' : '' }}>With QR</option>
                        <option value="without_qr" {{ request('qr_status') == 'without_qr' ? 'selected' : '' }}>Without QR</option>
                    </select>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i>
                    </button>
                    @if(request()->hasAny(['search', 'school_id', 'teacher_id', 'qr_status']))
                        <a href="{{ route('admin.manage-students') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </form>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus me-1"></i>Add Student
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Students Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card text-center shadow-sm h-100 border-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title text-primary mb-0">Total Students</h6>
                        <i class="fas fa-users text-primary"></i>
                    </div>
                    <h2 class="display-4 text-primary">{{ $students->total() }}</h2>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="card text-center shadow-sm h-100 border-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title text-success mb-0">Active Schools</h6>
                        <i class="fas fa-school text-success"></i>
                    </div>
                    <h2 class="display-4 text-success">{{ $schools->count() }}</h2>
                    <small class="text-muted">With students</small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="card text-center shadow-sm h-100 border-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title text-info mb-0">Active Teachers</h6>
                        <i class="fas fa-chalkboard-teacher text-info"></i>
                    </div>
                    <h2 class="display-4 text-info">{{ $teachers->count() }}</h2>
                    <small class="text-muted">Managing students</small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="card text-center shadow-sm h-100 border-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title text-warning mb-0">This Page</h6>
                        <i class="fas fa-eye text-warning"></i>
                    </div>
                    <h2 class="display-4 text-warning">{{ $students->count() }}</h2>
                    <small class="text-muted">Showing now</small>
                </div>
            </div>
        </div>
    </div>


    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Quick Actions</h6>
                            <div id="bulkActions" class="mt-2" style="display: none;">
                                <small class="text-muted">
                                    <span id="selectedCount">0</span> students selected
                                </small>
                                <div class="btn-group btn-group-sm ms-2">
                                    <button type="button" class="btn btn-outline-success" id="bulkGenerateQr">
                                        <i class="fas fa-qrcode me-1"></i>Generate QR
                                    </button>
                                    <button type="button" class="btn btn-outline-info" id="bulkPrintIds">
                                        <i class="fas fa-print me-1"></i>Print IDs
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" id="bulkDelete">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="POST" action="{{ route('admin.students.generateQrs') }}" class="generate-qr-form" id="generateAllQrForm" style="margin: 0;">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-magic me-1"></i>Generate All QR Codes
                                </button>
                            </form>
                            
                            <a href="{{ route('admin.students.printQrs') }}" class="btn btn-outline-secondary" target="_blank">
                                <i class="fas fa-qrcode me-1"></i>Print QR Codes
                            </a>
                            
                            <a href="{{ route('admin.students.downloadQrs') }}" class="btn btn-outline-primary">
                                <i class="fas fa-download me-1"></i>Download QR Codes
                            </a>
                            
                            <a href="{{ route('student.ids.print.all') }}" class="btn btn-outline-success" target="_blank">
                                <i class="fas fa-print me-1"></i>Print All Student IDs
                            </a>
                            
                            <a href="{{ route('admin.students.export') }}" class="btn btn-outline-info">
                                <i class="fas fa-file-excel me-1"></i>Export Data
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Students List -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        Students List
                    </h5>
                    <span class="text-end badge bg-primary">{{ $students->total() }} total students</span>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus me-1"></i>Add Student
                </button>
                </div>

                <div class="card-body p-0">
                    @if($students->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead style="background-color: #5b73e8; color: white;">
                                    <tr>
                                        <th style="width: 40px; border: none;">
                                            <input type="checkbox" id="selectAll" class="form-check-input" title="Select All">
                                        </th>
                                        <th style="width: 80px; text-align: center; border: none;">Photo</th>
                                        <th style="border: none;">Student ID</th>
                                        <th style="border: none;">STUDENT INFO</th>
                                        <th style="border: none;">Contact Person</th>
                                        <th style="border: none;">SCHOOL</th>
                                        <th style="border: none;">QR STATUS</th>
                                        <th style="border: none;">Profile status</th>
                                        <th style="width: 120px; text-align: center; border: none;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($students as $student)
                                    <tr style="border-bottom: 1px solid #e9ecef;">
                                        <td style="vertical-align: middle;">
                                            <input type="checkbox" class="form-check-input student-checkbox" value="{{ $student->id }}" name="selected_students[]">
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            @if($student->picture)
                                                <img src="{{ asset('storage/' . $student->picture) }}" 
                                                     alt="{{ $student->name }}" 
                                                     class="rounded" 
                                                     style="width: 50px; height: 50px; object-fit: cover; border: 2px solid #dee2e6;">
                                            @else
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center mx-auto" 
                                                     style="width: 50px; height: 50px; border: 2px solid #dee2e6;">
                                                    <i class="fas fa-user text-muted"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <strong style="color: #2c3e50;">{{ $student->id_no ?? 'N/A' }}</strong>
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <div>
                                                <strong style="color: #2c3e50;">{{ $student->name }}</strong>
                                                <br>
                                                <small class="text-muted">
                                                     {{ $student->user->section_name ?? 'N/A' }}
                                                    @if($student->age)
                                                        <br>Age: {{ $student->age }}
                                                    @endif
                                                    @if($student->id_no)
                                                        <br>Number: {{ $student->id_no }}
                                                    @endif
                                                </small>
                                            </div>
                                        </td>
                                        <td style="vertical-align: middle;">
                                            @if($student->cp_no)
                                                <div>
                                                    <strong>{{ $student->contact_person_name ?? 'Contact Person' }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $student->cp_no }}</small>
                                                    @if($student->contact_person_relation)
                                                        <br>
                                                        <small class="text-muted">{{ $student->contact_person_relation }}</small>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted">No contact</span>
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <div style="word-wrap: break-word; overflow-wrap: break-word; white-space: normal;">
                                                <strong style="color: #2c3e50;">{{ $student->school->name ?? 'N/A' }}</strong>
                                            </div>
                                        </td>
                                        </td>
                                        <td style="vertical-align: middle; text-align: center;">
                                            @if($student->qr_code)
                                                <div class="d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-eye me-2" style="color: #28a745; cursor: pointer; font-size: 1.2rem;" 
                                                       title="View QR Code" onclick="showQRCode('{{ asset('storage/' . $student->qr_code) }}')"></i>
                                                    <span class="badge bg-success">Available</span>
                                                </div>
                                            @else
                                                <div class="text-center">
                                                    <form action="{{ route('admin.students.generateQr', $student->id) }}" method="POST" class="generate-qr-form d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline-warning btn-sm">
                                                            <i class="fas fa-qrcode me-1"></i>Generate
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle; text-align: center;">
                                            @php
                                                $missingFields = [];
                                                if(!$student->picture) $missingFields[] = 'Photo';
                                                if(!$student->qr_code) $missingFields[] = 'QR';
                                                if(!$student->cp_no) $missingFields[] = 'Contact';
                                                if(!$student->address) $missingFields[] = 'Address';
                                                if(!$student->gender) $missingFields[] = 'Gender';
                                                if(!$student->age) $missingFields[] = 'Age';
                                            @endphp
                                            
                                            @if(count($missingFields) == 0)
                                                <span class="badge bg-success">Complete</span>
                                            @else
                                                <span class="badge bg-warning" title="Missing: {{ implode(', ', $missingFields) }}">
                                                    {{ count($missingFields) }} missing
                                                </span>
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle; text-align: center;">
                                            <div class="dropdown">
                                                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" 
                                                        data-bs-toggle="dropdown" aria-expanded="false">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#infoModal{{ $student->id }}">
                                                            <i class="fas fa-eye text-primary me-2"></i>View Details
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editModal{{ $student->id }}">
                                                            <i class="fas fa-edit text-warning me-2"></i>Edit Student
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('student.id.print', $student->id) }}" target="_blank">
                                                            <i class="fas fa-print text-info me-2"></i>Print ID
                                                        </a>
                                                    </li>
                                                    @if(!$student->qr_code)
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form action="{{ route('admin.students.generateQr', $student->id) }}" method="POST" class="generate-qr-form m-0">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item" style="background: none; border: none; width: 100%; text-align: left;">
                                                                    <i class="fas fa-qrcode text-success me-2"></i>Generate QR Code
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="#" onclick="deleteStudent({{ $student->id }}, '{{ $student->name }}')">
                                                            <i class="fas fa-trash text-danger me-2"></i>Delete Student
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="card-footer">
                            {{ $students->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No students found</h5>
                            <p class="text-muted">Students will appear here once teachers add them to their classes.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student Detail Modals -->
@foreach($students as $student)
<div class="modal fade" id="infoModal{{ $student->id }}" tabindex="-1" aria-labelledby="infoModalLabel{{ $student->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="infoModalLabel{{ $student->id }}">
                    <i class="fas fa-user me-2"></i>Student Information
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        @if($student->picture)
                            <img src="{{ asset('storage/' . $student->picture) }}" alt="Student Picture" 
                                 class="img-fluid rounded-circle mb-3" 
                                 style="width: 150px; height: 150px; object-fit: cover; border: 3px solid #dee2e6;">
                        @else
                            <div class="bg-light rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" 
                                 style="width: 150px; height: 150px; border: 3px solid #dee2e6;">
                                <i class="fas fa-user text-muted" style="font-size: 48px;"></i>
                            </div>
                        @endif
                        
                        <div class="text-center">
                            <h5 class="mb-1">{{ $student->name }}</h5>
                            <span class="badge bg-secondary">{{ $student->id_no }}</span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body p-3">
                                        <h6 class="card-title mb-2">
                                            <i class="fas fa-info-circle me-2"></i>Personal Info
                                        </h6>
                                        <div class="info-item">
                                            <strong>Gender:</strong> 
                                            @if($student->gender == 'M')
                                                <span class="badge bg-info">Male</span>
                                            @elseif($student->gender == 'F')
                                                <span class="badge bg-pink">Female</span>
                                            @else
                                                <span class="badge bg-secondary">{{ $student->gender }}</span>
                                            @endif
                                        </div>
                                        <div class="info-item">
                                            <strong>Age:</strong> 
                                            <span class="badge bg-secondary">{{ $student->age }}</span>
                                        </div>
                                        <div class="info-item">
                                            <strong>School:</strong> 
                                            <span class="badge bg-primary">{{ optional($student->school)->name ?? 'N/A' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body p-3">
                                        <h6 class="card-title mb-2">
                                            <i class="fas fa-phone me-2"></i>Contact Info
                                        </h6>
                                        <div class="info-item">
                                            <strong>Phone:</strong> {{ $student->cp_no }}
                                        </div>
                                        <div class="info-item">
                                            <strong>Address:</strong> {{ $student->address }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body p-3">
                                        <h6 class="card-title mb-2">
                                            <i class="fas fa-users me-2"></i>Emergency Contact
                                        </h6>
                                        <div class="info-item">
                                            <strong>Name:</strong> {{ $student->contact_person_name ?? 'N/A' }}
                                        </div>
                                        <div class="info-item">
                                            <strong>Relationship:</strong> {{ $student->contact_person_relationship ?? 'N/A' }}
                                        </div>
                                        <div class="info-item">
                                            <strong>Contact:</strong> {{ $student->contact_person_contact ?? 'N/A' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body p-3 text-center">
                                        <h6 class="card-title mb-2">
                                            <i class="fas fa-qrcode me-2"></i>QR Code
                                        </h6>
                                        @if($student->qr_code)
                                            <img src="{{ asset('storage/' . $student->qr_code) }}" alt="QR Code" 
                                                 style="width: 120px; height: 120px; border: 2px solid #dee2e6; border-radius: 10px;">
                                        @else
                                            <div class="text-muted">
                                                <i class="fas fa-qrcode fa-3x mb-2"></i>
                                                <div>No QR Code available</div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('student.id.print', $student->id) }}" class="btn btn-outline-info" target="_blank">
                    <i class="fas fa-print me-1"></i>Print ID
                </a>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $student->id }}">
                    <i class="fas fa-edit me-2"></i>Edit Student
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editModal{{ $student->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $student->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.students.update', $student->id) }}">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel{{ $student->id }}">
                        <i class="fas fa-user-edit me-2"></i>Edit Student - {{ $student->name }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_id_no_{{ $student->id }}" class="form-label">Student ID <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_id_no_{{ $student->id }}" name="id_no" value="{{ $student->id_no }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_name_{{ $student->id }}" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name_{{ $student->id }}" name="name" value="{{ $student->name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_gender_{{ $student->id }}" class="form-label">Gender <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_gender_{{ $student->id }}" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="M" {{ $student->gender == 'M' ? 'selected' : '' }}>Male</option>
                                <option value="F" {{ $student->gender == 'F' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_age_{{ $student->id }}" class="form-label">Age <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="edit_age_{{ $student->id }}" name="age" value="{{ $student->age }}" min="1" max="100" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_school_{{ $student->id }}" class="form-label">School</label>
                            <select class="form-select" id="edit_school_{{ $student->id }}" name="school_id">
                                <option value="">Select School</option>
                                @foreach($schools as $school)
                                    <option value="{{ $school->school_id }}" {{ $student->school_id == $school->school_id ? 'selected' : '' }}>
                                        {{ $school->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label for="edit_address_{{ $student->id }}" class="form-label">Address</label>
                            <textarea class="form-control" id="edit_address_{{ $student->id }}" name="address" rows="2">{{ $student->address }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_cp_no_{{ $student->id }}" class="form-label">Contact Number</label>
                            <input type="tel" class="form-control" id="edit_cp_no_{{ $student->id }}" name="cp_no" value="{{ $student->cp_no }}">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_contact_person_name_{{ $student->id }}" class="form-label">Emergency Contact Name</label>
                            <input type="text" class="form-control" id="edit_contact_person_name_{{ $student->id }}" name="contact_person_name" value="{{ $student->contact_person_name }}">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_contact_person_relationship_{{ $student->id }}" class="form-label">Relationship</label>
                            <select class="form-select" id="edit_contact_person_relationship_{{ $student->id }}" name="contact_person_relationship">
                                <option value="">Select Relationship</option>
                                <option value="Parent" {{ $student->contact_person_relationship == 'Parent' ? 'selected' : '' }}>Parent</option>
                                <option value="Guardian" {{ $student->contact_person_relationship == 'Guardian' ? 'selected' : '' }}>Guardian</option>
                                <option value="Sibling" {{ $student->contact_person_relationship == 'Sibling' ? 'selected' : '' }}>Sibling</option>
                                <option value="Relative" {{ $student->contact_person_relationship == 'Relative' ? 'selected' : '' }}>Relative</option>
                                <option value="Other" {{ $student->contact_person_relationship == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_contact_person_contact_{{ $student->id }}" class="form-label">Emergency Contact Number</label>
                            <input type="tel" class="form-control" id="edit_contact_person_contact_{{ $student->id }}" name="contact_person_contact" value="{{ $student->contact_person_contact }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Student
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.students.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addStudentModalLabel">
                        <i class="fas fa-user-plus me-2"></i>Add New Student
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_no" class="form-label">Student ID <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="id_no" name="id_no" required>
                        </div>
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="M">Male</option>
                                <option value="F">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="age" class="form-label">Age <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="age" name="age" min="1" max="100" required>
                        </div>
                        <div class="col-md-4">
                            <label for="school_id" class="form-label">School</label>
                            <select class="form-select" id="school_id" name="school_id">
                                <option value="">Select School</option>
                                @foreach($schools as $school)
                                    <option value="{{ $school->school_id }}">{{ $school->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label for="teacher_id" class="form-label">Teacher</label>
                            <select class="form-select" id="teacher_id" name="user_id">
                                <option value="">Select Teacher</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="cp_no" class="form-label">Contact Number</label>
                            <input type="tel" class="form-control" id="cp_no" name="cp_no">
                        </div>
                        <div class="col-md-6">
                            <label for="contact_person_name" class="form-label">Emergency Contact Name</label>
                            <input type="text" class="form-control" id="contact_person_name" name="contact_person_name">
                        </div>
                        <div class="col-md-6">
                            <label for="contact_person_relationship" class="form-label">Relationship</label>
                            <select class="form-select" id="contact_person_relationship" name="contact_person_relationship">
                                <option value="">Select Relationship</option>
                                <option value="Parent">Parent</option>
                                <option value="Guardian">Guardian</option>
                                <option value="Sibling">Sibling</option>
                                <option value="Relative">Relative</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_person_contact" class="form-label">Emergency Contact Number</label>
                            <input type="tel" class="form-control" id="contact_person_contact" name="contact_person_contact">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Add Student
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
    .bg-pink {
        background-color: #e91e63 !important;
    }
    
    .info-item {
        margin-bottom: 0.5rem;
    }
    
    .generate-qr-form {
        display: inline-block;
    }
</style>

<script>
// QR Generation Loading
document.querySelectorAll('.generate-qr-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    });
});

// Bulk selection functionality
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const studentCheckboxes = document.querySelectorAll('.student-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');

    // Select all functionality
    selectAllCheckbox?.addEventListener('change', function() {
        studentCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateBulkActionsVisibility();
    });

    // Individual checkbox change
    studentCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateSelectAllState();
            updateBulkActionsVisibility();
        });
    });

    function updateSelectAllState() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        const totalBoxes = studentCheckboxes.length;
        
        if (checkedBoxes.length === 0) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = false;
        } else if (checkedBoxes.length === totalBoxes) {
            selectAllCheckbox.indeterminate = false;
            selectAllCheckbox.checked = true;
        } else {
            selectAllCheckbox.indeterminate = true;
            selectAllCheckbox.checked = false;
        }
    }

    function updateBulkActionsVisibility() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length > 0) {
            bulkActions.style.display = 'block';
            selectedCount.textContent = checkedBoxes.length;
        } else {
            bulkActions.style.display = 'none';
        }
    }

    // Bulk action handlers
    document.getElementById('bulkGenerateQr')?.addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length === 0) return;
        
        if (confirm(`Generate QR codes for ${checkedBoxes.length} selected students?`)) {
            const studentIds = Array.from(checkedBoxes).map(cb => cb.value);
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.students.generateQrs") }}';
            
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            studentIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'student_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    });

    document.getElementById('bulkPrintIds')?.addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length === 0) return;
        
        const studentIds = Array.from(checkedBoxes).map(cb => cb.value);
        const url = '{{ route("student.ids.print.all") }}?students=' + studentIds.join(',');
        window.open(url, '_blank');
    });

    document.getElementById('bulkDelete')?.addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length === 0) return;
        
        if (confirm(`Are you sure you want to delete ${checkedBoxes.length} selected students? This action cannot be undone.`)) {
            const studentIds = Array.from(checkedBoxes).map(cb => cb.value);
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.students.bulkDelete") }}';
            
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';
            form.appendChild(methodInput);
            
            studentIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'student_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    });
});
</script>

<!-- Summary by School -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Students by School
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($schools as $school)
                            @php
                                $schoolStudents = $students->where('school_id', $school->school_id);
                                $studentCount = $schoolStudents->count();
                            @endphp
                            <div class="col-md-4 mb-3">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        @if($school->logo)
                                            <img src="{{ asset('storage/' . $school->logo) }}" 
                                                 alt="{{ $school->name }}" 
                                                 class="rounded-circle mb-2" 
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                        @endif
                                        <h6 class="card-title">{{ $school->name }}</h6>
                                        <h3 class="text-primary">{{ $studentCount }}</h3>
                                        <small class="text-muted">students</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        border-radius: 10px;
        border: none;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .card-header {
        border-radius: 10px 10px 0 0 !important;
        border-bottom: 1px solid #e9ecef;
    }
    
    .btn {
        border-radius: 6px;
    }
    
    .table th {
        border-top: none;
        font-weight: 600;
        color: #495057;
    }
    
    .badge {
        font-size: 0.75em;
    }
    
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
    }
    
    .bg-pink {
        background-color: #e91e63 !important;
    }
    
    .form-select {
        border-radius: 6px;
        min-width: 150px;
    }
    
    /* Custom table styling to match the design */
    .table thead th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }
    
    .table tbody td {
        padding: 1rem 0.75rem;
        border-top: none;
    }
    
    .table tbody tr {
        transition: all 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: #f8f9fa;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    /* Dropdown button styling */
    .dropdown-toggle {
        border-radius: 20px;
        padding: 0.375rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .dropdown-toggle::after {
        margin-left: 0.5rem;
    }
    
    .dropdown-menu {
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        border: none;
        min-width: 180px;
    }
    
    .dropdown-item {
        padding: 0.5rem 1rem;
        transition: all 0.2s ease;
    }
    
    .dropdown-item:hover {
        background-color: #f8f9fa;
        transform: translateX(5px);
    }
    
    .dropdown-item button {
        color: inherit;
        text-decoration: none;
    }
    
    .dropdown-item button:hover {
        color: inherit;
        background: none;
    }
</style>

<script>
let debounceTimer;

function debounceSubmit() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function() {
        document.getElementById('studentFilterForm').submit();
    }, 500); // Wait 500ms after user stops typing
}

function showQRCode(qrCodeUrl) {
    // Create modal to show QR code
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">QR Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="${qrCodeUrl}" alt="QR Code" class="img-fluid" style="max-width: 300px;">
                </div>
                <div class="modal-footer">
                    <a href="${qrCodeUrl}" download class="btn btn-primary">Download QR Code</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Remove modal from DOM when hidden
    modal.addEventListener('hidden.bs.modal', function () {
        modal.remove();
    });
}

function deleteStudent(studentId, studentName) {
    if (confirm(`Are you sure you want to delete student "${studentName}"? This action cannot be undone.`)) {
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/students/${studentId}`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}

// Initialize Bootstrap dropdowns and ensure they work properly
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all dropdowns
    var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });

    // Prevent dropdown from closing when clicking on form elements
    document.querySelectorAll('.dropdown-menu form').forEach(function(form) {
        form.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });

// Bulk selection functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap dropdowns
    if (typeof bootstrap !== 'undefined') {
        // Initialize all dropdowns
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
    }
    
    const selectAll = document.getElementById('selectAll');
    const studentCheckboxes = document.querySelectorAll('.student-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');

    // Select all functionality
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            studentCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActions();
        });
    }

    // Individual checkbox functionality
    studentCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkActions);
    });

    function updateBulkActions() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        const count = checkedBoxes.length;
        
        if (count > 0) {
            bulkActions.style.display = 'block';
            selectedCount.textContent = count;
        } else {
            bulkActions.style.display = 'none';
        }
        
        // Update select all checkbox
        if (selectAll) {
            selectAll.indeterminate = count > 0 && count < studentCheckboxes.length;
            selectAll.checked = count === studentCheckboxes.length && count > 0;
        }
    }

    // Bulk actions
    document.getElementById('bulkDelete')?.addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length === 0) return;
        
        if (confirm(`Are you sure you want to delete ${checkedBoxes.length} selected students? This action cannot be undone.`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.students.bulkDelete") }}';
            
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            const methodField = document.createElement('input');
            methodField.type = 'hidden';
            methodField.name = '_method';
            methodField.value = 'DELETE';
            form.appendChild(methodField);
            
            checkedBoxes.forEach(checkbox => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'student_ids[]';
                input.value = checkbox.value;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    });

    document.getElementById('bulkGenerateQr')?.addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkedBoxes.length === 0) return;
        
        if (confirm(`Generate QR codes for ${checkedBoxes.length} selected students?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.students.generateQrs") }}';
            
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            checkedBoxes.forEach(checkbox => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'student_ids[]';
                input.value = checkbox.value;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    });
});
</script>

@endsection
