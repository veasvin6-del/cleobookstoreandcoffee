<?php
session_start();
include "db.php";

// Check user session and role
$user = $_SESSION['user'] ?? null;
if(!$user || $user['role'] !== 'Admin'){
    die('Access denied');
}

// Handle adding a branch
if(isset($_POST['add_branch'])){
    $name = trim($_POST['branch_name']);
    if($name){
        $stmt = $conn->prepare("INSERT INTO branches (branch_name, status) VALUES (?, 1)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
}

// Handle deleting a branch
if(isset($_POST['delete_branch'])){
    $id = intval($_POST['branch_id']);
    $stmt = $conn->prepare("DELETE FROM branches WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// Handle editing a branch
if(isset($_POST['edit_branch'])){
    $id = intval($_POST['branch_id']);
    $name = trim($_POST['branch_name']);
    if($name){
        $stmt = $conn->prepare("UPDATE branches SET branch_name=? WHERE id=?");
        $stmt->bind_param("si", $name, $id);
        $stmt->execute();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
}

// Handle AJAX toggle status
if(isset($_POST['toggle_status'])){
    $id = intval($_POST['branch_id']);
    $stmt = $conn->prepare("UPDATE branches SET status = 1 - status WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Return new status
    $res = $conn->query("SELECT status FROM branches WHERE id=$id");
    $row = $res->fetch_assoc();
    echo $row['status'] ? 'Open' : 'Closed';
    exit;
}

// Fetch branches
$branches = $conn->query("SELECT * FROM branches ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Branches</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: #f0f2f5;
    font-family: 'Segoe UI', Tahoma, sans-serif;
}

.container {
    margin-top: 50px;
}

h2 {
    font-weight: 600;
    color: #343a40;
    margin-bottom: 30px;
}

.card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.05);
}

.table-responsive {
    margin-top: 20px;
}

table {
    border-radius: 12px;
    overflow: hidden;
}

table th {
    background: linear-gradient(90deg, #4e73df, #224abe);
    color: #fff;
    font-weight: 600;
    text-align: center;
}

table td {
    vertical-align: middle;
}

.btn-add {
    background: linear-gradient(90deg, #1cc88a, #17a673);
    color: #fff;
    font-weight: 500;
    border-radius: 8px;
    transition: 0.3s;
}
.btn-add:hover { background: linear-gradient(90deg, #17a673, #13855c); }

.btn-edit {
    background: linear-gradient(90deg, #f6c23e, #dda20a);
    color: #212529;
    font-weight: 500;
    border-radius: 8px;
    transition: 0.3s;
}
.btn-edit:hover { background: linear-gradient(90deg, #dda20a, #b37b00); }

.btn-delete {
    background: linear-gradient(90deg, #e74a3b, #c4302b);
    color: #fff;
    font-weight: 500;
    border-radius: 8px;
    transition: 0.3s;
}
.btn-delete:hover { background: linear-gradient(90deg, #c4302b, #9f2520); }

.btn-status {
    min-width: 90px;
    font-weight: 500;
    border-radius: 8px;
    transition: 0.3s;
}

.btn-status.btn-success:hover { background: #13855c; }
.btn-status.btn-secondary:hover { background: #5a6268; }

.modal-content {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.modal-header {
    background: #4e73df;
    color: #fff;
    font-weight: 600;
    border-bottom: none;
}

.modal-footer button {
    min-width: 100px;
    border-radius: 8px;
}

input.form-control {
    border-radius: 8px;
    border: 1px solid #ced4da;
    padding: 10px 12px;
}
input.form-control:focus {
    box-shadow: 0 0 5px rgba(78, 115, 223, 0.5);
    border-color: #4e73df;
}
.header-container {
    display: flex;
    justify-content: center;  /* center horizontally */
    margin-bottom: 30px;
}

.header {
    display: flex;
    align-items: center;      /* vertically align logo + title */
    gap: 10px;                /* space between logo and title */
}

.logo {
    width: 100px;             /* adjust as needed */
    height: auto;
}

.title {
    font-size: 28px;
    font-weight: 700;
    color: #343a40;
}

</style>

</head>
<body>

<div class="header-container">
    <div class="header">
        <img src="logo.png" alt="Logo" class="logo">
        <span class="title">Your Branches</span>
    </div>
</div>
    <!-- Add Branch Form -->
    <form method="post" class="row g-2 mb-4">
        <div class="col-auto">
            <input type="text" name="branch_name" class="form-control" placeholder="New Branch Name" required>
        </div>
        <div class="col-auto">
            <button type="submit" name="add_branch" class="btn btn-add">Add Branch</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle shadow-sm rounded">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($b = $branches->fetch_assoc()){ ?>
                <tr id="branchRow<?= $b['id'] ?>">
                    <td><?= htmlspecialchars($b['id']) ?></td>
                    <td><?= htmlspecialchars($b['branch_name']) ?></td>
                    <td>
                        <button class="btn btn-status <?= $b['status'] ? 'btn-success' : 'btn-secondary' ?>" 
                                onclick="toggleStatus(<?= $b['id'] ?>)" id="statusBtn<?= $b['id'] ?>">
                            <?= $b['status'] ? 'Open' : 'Closed' ?>
                        </button>
                    </td>
                    <td>
                        <!-- Edit Button -->
                        <button type="button" class="btn btn-edit btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $b['id'] ?>">Edit</button>

                        <!-- Delete Button -->
                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this branch?');">
                            <input type="hidden" name="branch_id" value="<?= $b['id'] ?>">
                            <button type="submit" name="delete_branch" class="btn btn-delete btn-sm">Delete</button>
                        </form>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?= $b['id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $b['id'] ?>" aria-hidden="true">
                          <div class="modal-dialog">
                            <div class="modal-content">
                              <form method="post">
                                <div class="modal-header">
                                  <h5 class="modal-title" id="editModalLabel<?= $b['id'] ?>">Edit Branch</h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                  <input type="hidden" name="branch_id" value="<?= $b['id'] ?>">
                                  <input type="text" name="branch_name" class="form-control" value="<?= htmlspecialchars($b['branch_name']) ?>" required>
                                </div>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                  <button type="submit" name="edit_branch" class="btn btn-edit">Save Changes</button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>

                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// AJAX toggle status
function toggleStatus(id){
    fetch("", {
        method: "POST",
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'toggle_status=1&branch_id='+id
    })
    .then(response => response.text())
    .then(status => {
        let btn = document.getElementById('statusBtn'+id);
        btn.textContent = status;
        if(status === 'Open'){
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-success');
        } else {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-secondary');
        }
    })
    .catch(err => alert('Error toggling status'));
}
</script>

</body>
</html>
