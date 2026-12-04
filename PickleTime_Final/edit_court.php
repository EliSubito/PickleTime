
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

$court_id=$_GET['id'];


$sql="SELECT c.court_id, c.court_name, c.hourly_rate,
c.surface_type, c.court_pic, c.venue_id
FROM COURTS c
INNER JOIN VENUES v ON c.venue_id=v.venue_id
WHERE c.court_id='$court_id'
AND v.manager_id='$manager_id'";

$result=sqlsrv_query($connect, $sql);
$row=sqlsrv_fetch_array($result);

if (!$row) {
    die("Court not found or you do not have permission to edit it.");
}


$cname=$row['court_name'];
$rate=$row['hourly_rate'];
$surface=$row['surface_type'];
$court_pic=$row['court_pic'];
$venue_id=$row['venue_id'];

// UPDATE COURT

if (isset($_POST['update_court'])) {

    $cname=$_POST['court_name'];
    $rate=$_POST['hourly_rate'];
    $surface=$_POST['surface_type'];

    $new_pic=$court_pic;

    if ($_FILES['court_pic']['name'] != "") {

        $filename=basename($_FILES['court_pic']['name']);
        $filetype=strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $allowfile=array('jpg', 'jpeg', 'png', 'webp');

        if (in_array($filetype, $allowfile)) {

            $random_number = rand(100,999);
            $current_time = time();

            $filename = "court_$current_time" . "_$random_number.$filetype";
            $new_pic = "uploads/$filename";

            if (!move_uploaded_file($_FILES['court_pic']['tmp_name'], $new_pic)) {
                die("Error uploading court picture.");
            }

        }
        else {
            die("Invalid court picture format.");
        }

    }


    $sql="UPDATE COURTS
    SET court_name='$cname',
    hourly_rate='$rate',
    surface_type='$surface',
    court_pic='$new_pic'
    WHERE court_id='$court_id'
    AND venue_id IN (
        SELECT venue_id
        FROM VENUES
        WHERE manager_id='$manager_id'
    )";

    $result=sqlsrv_query($connect, $sql);

    if ($result) {

        header("Location: manager_dashboard.php");
        exit();

    }
    else {
        die(print_r(sqlsrv_errors(), true));
    }

}

?>

<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Court - PickleTime</title>

    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">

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
            <div class="col-lg-6">
                <div class="dashboard-card">
                    <div class="dashboard-header">Edit Court</div>
                    <div class="dashboard-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Court Name</label>
                                <input type="text" name="court_name" class="form-control" value="<?php echo htmlspecialchars($cname); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Hourly Rate (₱)</label>
                                <input type="number" name="hourly_rate" class="form-control" value="<?php echo htmlspecialchars($rate); ?>" min="0" step="0.01" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Surface Type</label>
                                <select name="surface_type" class="form-select">
                                    <option value="Indoor" <?php if ($surface=='Indoor') echo 'selected'; ?>>Indoor</option>
                                    <option value="Outdoor" <?php if ($surface=='Outdoor') echo 'selected'; ?>>Outdoor</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Current Court Picture</label>
                                <img src="<?php 
                                        if ($court_pic != '') {
                                            echo $court_pic;
                                        } else {
                                            echo 'images/pickletime_icon.png';
                                        }
                                        ?>" class="img-fluid rounded mb-3" style="width:100%; max-height:250px; object-fit:cover;">
                                <label class="form-label">Replace Picture (Optional)</label>
                                <input type="file" name="court_pic" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <button type="submit" name="update_court" class="btn-green">Save Changes</button>
                            <a href="manager_dashboard.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
