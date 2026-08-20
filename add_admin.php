<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection via PDO
require_once __DIR__ . '/db.php';

// Fetch all admins
$stmt = $pdo->query("SELECT id, email, created_at FROM admins ORDER BY id ASC");
$admins = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management - Grace Home</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- CSS Dependencies -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
        body {
            background-color: #f8fafc;
            overflow-x: hidden;
        }

        /* Top & Side Clearance for Fixed Navbar and Sidebar */
        .admin-main-wrapper {
            margin-top: 95px !important;
            padding: 10px 24px 40px 24px;
            transition: all 0.25s ease-in-out;
            min-height: calc(100vh - 95px);
        }

        @media (min-width: 992px) {
            .admin-main-wrapper {
                margin-left: 260px;
            }
        }

        .card-custom {
            background-color: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .badge-super {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #fff;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-standard {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #fff;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: transform 0.15s ease;
        }

        .btn-action:hover {
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <!-- Include Navigation -->
    <?php include_once __DIR__ . '/adminsidebar.php'; ?>
    <?php if (file_exists(__DIR__ . '/navbar.php')) include_once __DIR__ . '/navbar.php'; ?>

    <!-- Main Content Workspace -->
    <div class="admin-main-wrapper" id="adminMainWrapper">
        <div class="container-fluid p-0">
            
            <!-- Header Section -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Admin Management</h3>
                    <p class="text-muted small mb-0">Create, manage, and audit administrative accounts.</p>
                </div>
                <button class="btn btn-primary px-4 py-2 rounded-3 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                    <i class="fa-solid fa-user-plus me-2"></i>Add New Admin
                </button>
            </div>

            <!-- Table Card -->
            <div class="card card-custom p-4">
                <div class="table-responsive">
                    <table id="adminsTable" class="table table-hover align-middle w-100">
                        <thead>
                            <tr>
                                <th style="width: 70px;">S.NO</th>
                                <th>Email Address</th>
                                <th>Role</th>
                                <th>Date Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $sno = 1;
                            foreach ($admins as $admin): 
                            ?>
                                <tr>
                                    <td class="fw-bold text-secondary"><?= $sno++; ?></td>
                                    <td>
                                        <i class="fa-regular fa-envelope me-2 text-muted"></i>
                                        <?= htmlspecialchars($admin['email']) ?>
                                    </td>
                                    <td>
                                        <?php if ($admin['id'] == 1): ?>
                                            <span class="badge-super"><i class="fa-solid fa-crown me-1"></i> Super Admin</span>
                                        <?php else: ?>
                                            <span class="badge-standard"><i class="fa-solid fa-user-shield me-1"></i> Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y - h:i A', strtotime($admin['created_at'])) ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-info btn-action me-1" onclick="viewAdmin(<?= $admin['id'] ?>, '<?= htmlspecialchars($admin['email']) ?>', '<?= date('M d, Y - h:i A', strtotime($admin['created_at'])) ?>')" title="View Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-primary btn-action me-1" onclick="resendCredentials(<?= $admin['id'] ?>, '<?= htmlspecialchars($admin['email']) ?>')" title="Resend Credentials">
                                            <i class="fa-solid fa-paper-plane"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-warning btn-action me-1" onclick="editAdmin(<?= $admin['id'] ?>, '<?= htmlspecialchars($admin['email']) ?>')" title="Edit Admin">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <?php if ($admin['id'] != 1): ?>
                                            <button class="btn btn-sm btn-outline-danger btn-action" onclick="deleteAdmin(<?= $admin['id'] ?>, '<?= htmlspecialchars($admin['email']) ?>')" title="Delete Admin">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-secondary btn-action" disabled title="Super Admin cannot be deleted">
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal Dialogs -->
    <div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-primary me-2"></i>Add System Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addAdminForm">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body py-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control rounded-3" placeholder="admin@domain.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Temporary Password</label>
                            <input type="password" name="password" class="form-control rounded-3" placeholder="••••••••" required minlength="6">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Create & Send Credentials</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-gear text-warning me-2"></i>Edit Admin Credentials</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editAdminForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="admin_id" id="edit_admin_id">
                    <div class="modal-body py-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" id="edit_email" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">New Password (Leave blank to keep unchanged)</label>
                            <input type="password" name="password" class="form-control rounded-3" placeholder="••••••••">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-white rounded-3 px-4">Save & Notify</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-card text-info me-2"></i>Admin Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-4">
                    <div class="list-group list-group-flush border-0">
                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                            <span class="text-muted">Database ID:</span>
                            <span class="fw-bold" id="view_id"></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                            <span class="text-muted">Email:</span>
                            <span class="fw-semibold" id="view_email"></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                            <span class="text-muted">Account Registered:</span>
                            <span id="view_created"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Libraries -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    $(document).ready(function() {
        $('#adminsTable').DataTable({
            responsive: true,
            pageLength: 10,
            deferRender: true,
            language: { search: "_INPUT_", searchPlaceholder: "Search admins..." }
        });

        $('#addAdminForm').on('submit', function(e) {
            e.preventDefault();
            sendAjaxRequest($(this).serialize());
        });

        $('#editAdminForm').on('submit', function(e) {
            e.preventDefault();
            sendAjaxRequest($(this).serialize());
        });
    });

    function sendAjaxRequest(formData) {
        Swal.fire({
            title: 'Sending Request...',
            text: 'Communicating with database & sending login credentials.',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        $.ajax({
            url: 'processadmin.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Error Sending Email', response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Server Error', 'Could not reach server script: ' + error, 'error');
            }
        });
    }

    function viewAdmin(id, email, created) {
        $('#view_id').text('#' + id);
        $('#view_email').text(email);
        $('#view_created').text(created);
        new bootstrap.Modal('#viewAdminModal').show();
    }

    function editAdmin(id, email) {
        $('#edit_admin_id').val(id);
        $('#edit_email').val(email);
        new bootstrap.Modal('#editAdminModal').show();
    }

    function resendCredentials(id, email) {
        Swal.fire({
            title: 'Resend Credentials?',
            text: `This will generate a fresh secure temporary password for ${email} and send it directly to their email.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Generate & Send Email'
        }).then((result) => {
            if (result.isConfirmed) {
                sendAjaxRequest({ action: 'resend_credentials', admin_id: id });
            }
        });
    }

    function deleteAdmin(id, email) {
        if(id === 1) {
            Swal.fire('Restricted', 'The Primary Super Admin (ID 1) cannot be deleted.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Delete Admin Account?',
            text: `Are you sure you want to remove ${email}? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Yes, Delete'
        }).then((result) => {
            if (result.isConfirmed) {
                sendAjaxRequest({ action: 'delete', admin_id: id });
            }
        });
    }
    </script>
</body>
</html>