
<?php

session_start();

$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];

$connect=sqlsrv_connect($serverName, $connectionOptions);

if ($connect==false) {
    die(print_r(sqlsrv_errors(), true));
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Manager') {
    header("Location: index.php");
    exit();
}

$manager_id=$_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manager_dashboard.php");
    exit();
}

$session_id=$_GET['id'];

$sql="SELECT *
FROM OPEN_PLAY_SESSIONS
WHERE session_id='$session_id'
AND host_id='$manager_id'";

$result=sqlsrv_query($connect, $sql);
$rows=sqlsrv_fetch_array($result);

if (!$rows) {
    header("Location: manager_dashboard.php");
    exit();
}

if (isset($_POST['update_open_play'])) {

    $title=$_POST['title'];
    $description=$_POST['description'];
    $session_date=$_POST['session_date'];
    $start_time=$_POST['start_time'];
    $end_time=$_POST['end_time'];
    $max_slots=$_POST['max_slots'];
    $price_per_slot=$_POST['price_per_slot'];
    $skill_lvl=$_POST['skill_lvl'];

    $sql="UPDATE OPEN_PLAY_SESSIONS
    SET title='$title',
        description='$description',
        session_date='$session_date',
        start_time='$start_time',
        end_time='$end_time',
        max_slots='$max_slots',
        price_per_slot='$price_per_slot',
        skill_lvl='$skill_lvl'
    WHERE session_id='$session_id'
    AND host_id='$manager_id'";

    $result=sqlsrv_query($connect, $sql);

    if ($result) {
        echo "<script>
        alert('Open Play updated successfully!');
        window.location='manager_dashboard.php';
        </script>";
    } else {
        echo "<pre>";
        print_r(sqlsrv_errors());
        echo "</pre>";
    }

}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Open Play</title>

    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">


    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet"
            integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
            crossorigin="anonymous">
    <link href="style.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg custom-navbar navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/pickletime_icon.png" class="logo me-2">
                PickleTime
            </a>
            <div class="ms-auto">
                <a href="manager_dashboard.php" class="btn btn-outline-light btn-sm">Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="dashboard-card">
                    <div class="dashboard-header">Edit Open Play</div>
                    <div class="dashboard-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label text-dark-green text-bold">Session Title</label>
                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($rows['title']); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-dark-green text-bold">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($rows['description']); ?></textarea>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label text-dark-green text-bold">Date</label>
                                    <input type="date" name="session_date" class="form-control" value="<?php echo $rows['session_date']->format('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-dark-green text-bold">Start Time</label>
                                    <input type="time" name="start_time" class="form-control" value="<?php echo substr($rows['start_time']->format('H:i:s'), 0, 5); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-dark-green text-bold">End Time</label>
                                    <input type="time" name="end_time" class="form-control" value="<?php echo substr($rows['end_time']->format('H:i:s'), 0, 5); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-4">
                                <div class="col-6">
                                    <label class="form-label text-dark-green text-bold">Max Slots</label>
                                    <input type="number" name="max_slots" class="form-control" value="<?php echo $rows['max_slots']; ?>" min="1" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-dark-green text-bold">Price Per Slot (₱)</label>
                                    <input type="number" name="price_per_slot" class="form-control" value="<?php echo $rows['price_per_slot']; ?>" min="0" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-dark-green text-bold">Skill Level Required</label>
                                <select name="skill_lvl" class="form-select">
                                    <option value="All Levels" <?php if($rows['skill_lvl']=='All Levels') echo 'selected'; ?>>All Levels</option>
                                    <option value="Beginner" <?php if($rows['skill_lvl']=='Beginner') echo 'selected'; ?>>Beginner</option>
                                    <option value="Intermediate" <?php if($rows['skill_lvl']=='Intermediate') echo 'selected'; ?>>Intermediate</option>
                                    <option value="Advanced" <?php if($rows['skill_lvl']=='Advanced') echo 'selected'; ?>>Advanced</option>
                                </select>
                            </div>
                            <button type="submit" name="update_open_play" class="btn-green">Save Changes</button>
                            <a href="manager_dashboard.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
