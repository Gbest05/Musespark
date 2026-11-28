<?php
// admin/students.php
$page_title = "Manage Students";
$breadcrumb_active = "Manage Students";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

// 1. Handle GET Delete Action
if ($action === 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        // Delete student (cascade triggers will clean up conversations and chatbot logs)
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Student deleted successfully.');
        header("Location: students.php");
        exit;
    } catch (PDOException $e) {
        set_flash_message('danger', 'Failed to delete student: ' . $e->getMessage());
        header("Location: students.php");
        exit;
    }
}

// 2. Fetch departments for selectors
try {
    $dept_stmt = $pdo->query("SELECT id, name, code FROM departments ORDER BY name ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// 3. Handle POST Edit/Update Student details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['edit_student'])) {
            $id = (int)$_POST['id'];
            $full_name = sanitize_input($_POST['full_name']);
            $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
            $department_id = (int)$_POST['department_id'];
            $enrollment_year = (int)$_POST['enrollment_year'];
            $status = sanitize_input($_POST['status']);

            if ($id <= 0 || empty($full_name) || empty($email) || $department_id <= 0) {
                $error = "Full Name, Email and Department are required.";
            } else {
                // Handle image upload
                $profile_pic = null;
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['profile_pic']['tmp_name'];
                    $file_name = $_FILES['profile_pic']['name'];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];

                    if (in_array($ext, $allowed)) {
                        $new_name = 'student_' . $id . '_' . time() . '.' . $ext;
                        $dest = '../assets/uploads/' . $new_name;
                        if (move_uploaded_file($file_tmp, $dest)) {
                            $profile_pic = $new_name;
                        }
                    } else {
                        $error = "Invalid file type. Allowed formats: JPG, JPEG, PNG, GIF.";
                    }
                }

                if (empty($error)) {
                    try {
                        if ($profile_pic !== null) {
                            $stmt = $pdo->prepare("UPDATE students SET full_name = ?, email = ?, department_id = ?, enrollment_year = ?, status = ?, profile_pic = ? WHERE id = ?");
                            $stmt->execute([$full_name, $email, $department_id, $enrollment_year, $status, $profile_pic, $id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE students SET full_name = ?, email = ?, department_id = ?, enrollment_year = ?, status = ? WHERE id = ?");
                            $stmt->execute([$full_name, $email, $department_id, $enrollment_year, $status, $id]);
                        }
                        set_flash_message('success', 'Student details updated successfully.');
                        header("Location: students.php");
                        exit;
                    } catch (PDOException $e) {
                        $error = "Failed to update: " . $e->getMessage();
                    }
                }
            }
        } elseif (isset($_POST['update_status'])) {
            // Quick status update from list
            $student_id = (int)$_POST['student_id'];
            $new_status = sanitize_input($_POST['status']);

            if ($student_id > 0 && in_array($new_status, ['active', 'suspended', 'inactive'])) {
                try {
                    $stmt = $pdo->prepare("UPDATE students SET status = ? WHERE id = ? LIMIT 1");
                    $stmt->execute([$new_status, $student_id]);
                    set_flash_message('success', 'Student status updated successfully.');
                    header("Location: students.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch single student for Edit view
$edit_student = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $sel_stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
        $sel_stmt->execute([$id]);
        $edit_student = $sel_stmt->fetch();
        if (!$edit_student) {
            $error = "Student not found.";
            $action = 'list';
        }
    } catch (PDOException $e) {
        $error = "Database error.";
        $action = 'list';
    }
}

// Fetch all students for listing
try {
    $stmt = $pdo->query("SELECT s.*, d.name AS dept_name, d.code AS dept_code 
                         FROM students s 
                         JOIN departments d ON s.department_id = d.id 
                         ORDER BY s.student_number ASC");
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-user-graduate text-teal me-2" style="color:#0F766E;"></i>Manage Students</h2>
        <p class="text-secondary small mb-0">Browse student core records, update details, or upload profile pictures.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action !== 'list'): ?>
            <a href="students.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- EDIT VIEW -->
<?php if ($action === 'edit' && $edit_student): ?>
    <div class="glass-card p-4">
        <h4>Edit Student Profile</h4>
        <p class="text-secondary small mb-4">Modify enrollment details and upload/change the student photo.</p>
        
        <form action="students.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_student" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_student['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6 text-center border-end pb-3">
                    <label class="form-label text-secondary small fw-bold d-block">CURRENT PHOTO</label>
                    <?php if (!empty($edit_student['profile_pic']) && file_exists('../assets/uploads/' . $edit_student['profile_pic'])): ?>
                        <img src="../assets/uploads/<?php echo $edit_student['profile_pic']; ?>" class="rounded-circle shadow-sm mb-3" width="120" height="120" alt="Student pic">
                    <?php else: ?>
                        <div class="bg-teal text-white rounded-circle shadow-sm d-flex align-items-center justify-content-center mx-auto mb-3" style="width:120px; height:120px; font-size:3rem; background-color:#0F766E;">
                            <?php echo strtoupper(substr($edit_student['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3 px-4">
                        <label class="form-label text-secondary small fw-bold">UPLOAD NEW PHOTO</label>
                        <input class="form-control form-control-sm rounded-3" type="file" name="profile_pic" accept="image/*">
                        <small class="text-muted text-secondary" style="font-size:0.75rem;">Supported: JPG, PNG, GIF</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">STUDENT NUMBER</label>
                            <input type="text" class="form-control rounded-3" value="<?php echo sanitize_html($edit_student['student_number']); ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                            <input type="text" class="form-control rounded-3" name="full_name" value="<?php echo sanitize_html($edit_student['full_name']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">UNIVERSITY EMAIL</label>
                            <input type="email" class="form-control rounded-3" name="email" value="<?php echo sanitize_html($edit_student['email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">DEPARTMENT</label>
                            <select class="form-select rounded-3" name="department_id" required>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo ($edit_student['department_id'] == $dept['id'])?'selected':''; ?>><?php echo sanitize_html($dept['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">ENROLLMENT YEAR</label>
                            <input type="number" class="form-control rounded-3" name="enrollment_year" value="<?php echo $edit_student['enrollment_year']; ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-secondary small fw-bold">PORTAL STATUS</label>
                            <select class="form-select rounded-3" name="status" required>
                                <option value="active" <?php echo ($edit_student['status'] === 'active')?'selected':''; ?>>Active</option>
                                <option value="suspended" <?php echo ($edit_student['status'] === 'suspended')?'selected':''; ?>>Suspended</option>
                                <option value="inactive" <?php echo ($edit_student['status'] === 'inactive')?'selected':''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary-custom px-5">Save Modifications</button>
                </div>
            </div>
        </form>
    </div>

<!-- LIST VIEW -->
<?php else: ?>
    <div class="glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Registered Student Core</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Filter by Name or Student ID...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Photo</th>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>University Email</th>
                        <th>Department</th>
                        <th>Enrollment</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="8" class="text-center text-secondary py-4">No registered students found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $stu): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($stu['profile_pic']) && file_exists('../assets/uploads/' . $stu['profile_pic'])): ?>
                                        <img src="../assets/uploads/<?php echo $stu['profile_pic']; ?>" class="rounded-circle shadow-sm border" width="36" height="36" alt="Student Avatar">
                                    <?php else: ?>
                                        <div class="bg-teal text-white rounded-circle d-flex align-items-center justify-content-center border" style="width:36px; height:36px; font-weight:bold; background-color:#0F766E; font-size:0.85rem;">
                                            <?php echo strtoupper(substr($stu['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong class="text-dark"><?php echo sanitize_html($stu['student_number']); ?></strong></td>
                                <td><span class="fw-semibold text-dark"><?php echo sanitize_html($stu['full_name']); ?></span></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($stu['email']); ?></span></td>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($stu['dept_code']); ?></span></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($stu['enrollment_year']); ?></span></td>
                                <td>
                                    <?php if ($stu['status'] === 'active'): ?>
                                        <span class="badge bg-success rounded-pill">Active</span>
                                    <?php elseif ($stu['status'] === 'suspended'): ?>
                                        <span class="badge bg-danger rounded-pill">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-pill">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2 align-items-center">
                                        <a href="students.php?action=edit&id=<?php echo $stu['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit details / upload picture"><i class="fas fa-user-pen"></i></a>
                                        <a href="students.php?action=delete&id=<?php echo $stu['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this student registration? This will clear all their conversations.');" class="btn btn-sm btn-outline-danger" title="Delete Student"><i class="fas fa-trash-can"></i></a>
                                        
                                        <!-- Quick Status Switch -->
                                        <form action="students.php" method="POST" class="d-inline-block">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="student_id" value="<?php echo $stu['id']; ?>">
                                            <select class="form-select form-select-sm rounded-3 py-1" name="status" style="width: 110px;" onchange="this.form.submit()">
                                                <option value="active" <?php echo ($stu['status'] === 'active')?'selected':''; ?>>Active</option>
                                                <option value="suspended" <?php echo ($stu['status'] === 'suspended')?'selected':''; ?>>Suspend</option>
                                                <option value="inactive" <?php echo ($stu['status'] === 'inactive')?'selected':''; ?>>Inactive</option>
                                            </select>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once 'includes/footer.php';
?>
