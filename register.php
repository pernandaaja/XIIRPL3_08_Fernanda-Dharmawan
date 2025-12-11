<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $department_id = $_POST['department_id'];
    
    // Validasi input
    if (empty($username) || empty($password) || empty($department_id)) {
        $error = "Semua field harus diisi!";
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM tbuser WHERE username = ?");
        if (!$stmt) {
            $error = "Error preparing statement: " . $conn->error;
        } else {
            $stmt->bind_param("s", $username);
            if (!$stmt->execute()) {
                $error = "Error executing statement: " . $stmt->error;
            } else {
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = "Username sudah digunakan!";
                } else {
                    // Insert new user
                    $role = 'user'; // Default role for new registrations
                    $insert = $conn->prepare("INSERT INTO tbuser (username, password, department_id, role) VALUES (?, ?, ?, ?)");
                    if (!$insert) {
                        $error = "Error preparing insert: " . $conn->error;
                    } else {
                        $insert->bind_param("ssis", $username, $password, $department_id, $role);
                        if ($insert->execute()) {
                            $success = "Registrasi berhasil! Silahkan login.";
                            header("Location: login.php");
                             exit();
                        } else {
                            $error = "Error inserting user: " . $insert->error . " (" . $conn->errno . ")";
                        }
                    }
                }
            }
        }
    }
}

// Get departments for dropdown
$departments = array();
$result = $conn->query("SELECT id, nama_dept FROM tbdepartment ORDER BY nama_dept");
while ($row = $result->fetch_assoc()) {
    $departments[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Conformity CAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="text-center">Register</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select" id="department" name="department_id" required>
                                    <option value="">Pilih Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['nama_dept']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Register</button>
                            </div>
                        </form>
                        <div class="text-center mt-3">
                            <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
