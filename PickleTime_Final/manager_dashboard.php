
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


// ADD VENUE

if (isset($_POST['add_venue'])) {

    $vname=$_POST['venue_name'];
    $vloc=$_POST['location'];
    $vdesc=$_POST['description'];
    $rules=$_POST['house_rules'];
    $contact=$_POST['contact_info'];

    $venue_pic="";

    if ($_FILES['venue_pic']['name'] != "") {

        $filename=basename($_FILES['venue_pic']['name']);
        $filetype=strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $allowfile=array('jpg', 'jpeg', 'png', 'webp');

        if (in_array($filetype, $allowfile)) {

            $current_time = time();

            $filename = "venue_{$current_time}.{$filetype}";
            $venue_pic = "uploads/$filename";

            if (!move_uploaded_file($_FILES['venue_pic']['tmp_name'], $venue_pic)) {
                die("Error uploading venue picture.");
            }

        }
        else {
            die("Invalid venue picture format.");
        }
    }

    $sql="INSERT INTO VENUES
    (manager_id, venue_name, location, description, house_rules, contact_info, cover_pic)
    VALUES
    ('$manager_id', '$vname', '$vloc', '$vdesc', '$rules', '$contact', '$venue_pic')";

    $result=sqlsrv_query($connect, $sql);

    if ($result) {
        header("Location: manager_dashboard.php");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}


// ADD COURT

if (isset($_POST['add_court'])) {

    $venue_id=$_POST['venue_id'];
    $cname=$_POST['court_name'];
    $rate=$_POST['hourly_rate'];
    $surface=$_POST['surface_type'];

    $court_pic="";

    if ($_FILES['court_pic']['name'] != "") {

        $filename=basename($_FILES['court_pic']['name']);
        $filetype=strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $allowfile=array('jpg', 'jpeg', 'png', 'webp');

        if (in_array($filetype, $allowfile)) {

            $current_time = time();

            $filename = "court_{$current_time}.{$filetype}";
            $court_pic = "uploads/$filename";

            if (!move_uploaded_file($_FILES['court_pic']['tmp_name'], $court_pic)) {
                die("Error uploading court picture.");
            }

        }
        else {
            die("Invalid court picture format.");
        }
    }

    $sql="INSERT INTO COURTS
    (venue_id, court_name, hourly_rate, surface_type, court_pic)
    VALUES
    ('$venue_id', '$cname', '$rate', '$surface', '$court_pic')";

    $result=sqlsrv_query($connect, $sql);

    if ($result) {
        header("Location: manager_dashboard.php");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}


// CREATE OPEN PLAY

if (isset($_POST['add_open_play'])) {

    $court_id=$_POST['court_id'];
    $title=$_POST['title'];
    $sdate=$_POST['session_date'];
    $stime=$_POST['start_time'];
    $etime=$_POST['end_time'];
    $max=$_POST['max_slots'];
    $price=$_POST['price_per_slot'];
    $desc=$_POST['description'];
    $skill=$_POST['skill_lvl'];

    $sql="INSERT INTO OPEN_PLAY_SESSIONS
    (court_id, host_id, title, session_date, start_time, end_time, max_slots, price_per_slot, description, skill_lvl)
    VALUES
    ('$court_id', '$manager_id', '$title', '$sdate', '$stime', '$etime', '$max', '$price', '$desc', '$skill')";

    $result=sqlsrv_query($connect, $sql);

    if ($result) {
        header("Location: manager_dashboard.php");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}


// BLOCK COURT SCHEDULE

if (isset($_POST['add_block'])) {

    $court_id=$_POST['court_id'];
    $block_date=$_POST['block_date'];
    $start_time=$_POST['start_time'];
    $end_time=$_POST['end_time'];
    $reason=$_POST['reason'];


    $sql="SELECT c.court_id
          FROM COURTS c
          INNER JOIN VENUES v ON c.venue_id=v.venue_id
          WHERE c.court_id='$court_id'
          AND v.manager_id='$manager_id'";

    $result=sqlsrv_query($connect, $sql);
    $row=sqlsrv_fetch_array($result);

    if ($row) {


        if ($end_time <= $start_time) {

            echo "<script>
                    alert('End time must be later than start time.');
                    window.location.href='manager_dashboard.php';
                  </script>";
            exit();

        }


        // CHECK EXISTING

        $sql="SELECT COUNT(*) AS TOTAL
              FROM COURT_BOOKINGS
              WHERE court_id='$court_id'
              AND book_date='$block_date'
              AND start_time < '$end_time'
              AND end_time > '$start_time'";

        $result=sqlsrv_query($connect, $sql);
        $row=sqlsrv_fetch_array($result);

        if ($row['TOTAL'] > 0) {

            echo "<script>
                    alert('This time already has a court booking.');
                    window.location.href='manager_dashboard.php';
                  </script>";
            exit();

        }


        // CHECK OPEN PLAY

        $sql="SELECT COUNT(*) AS TOTAL
              FROM OPEN_PLAY_SESSIONS
              WHERE court_id='$court_id'
              AND session_date='$block_date'
              AND start_time < '$end_time'
              AND end_time > '$start_time'";

        $result=sqlsrv_query($connect, $sql);
        $row=sqlsrv_fetch_array($result);

        if ($row['TOTAL'] > 0) {

            echo "<script>
                    alert('This time already has an Open Play session.');
                    window.location.href='manager_dashboard.php';
                  </script>";
            exit();

        }


        // CHECK BLOCKS

        $sql="SELECT COUNT(*) AS TOTAL
              FROM COURT_BLOCKS
              WHERE court_id='$court_id'
              AND block_date='$block_date'
              AND start_time < '$end_time'
              AND end_time > '$start_time'";

        $result=sqlsrv_query($connect, $sql);
        $row=sqlsrv_fetch_array($result);

        if ($row['TOTAL'] > 0) {

            echo "<script>
                    alert('This time is already blocked.');
                    window.location.href='manager_dashboard.php';
                  </script>";
            exit();

        }


        // INSERT BLOCK

        $sql="INSERT INTO COURT_BLOCKS
        (court_id, block_date, start_time, end_time, reason)
        VALUES
        ('$court_id', '$block_date', '$start_time', '$end_time', '$reason')";

        $result=sqlsrv_query($connect, $sql);

        if ($result) {

            header("Location: manager_dashboard.php");
            exit();

        }
        else {

            die(print_r(sqlsrv_errors(), true));

        }

    }
    else {

        die("Invalid court selected.");

    }
}


// REMOVE COURT BLOCK

if (isset($_POST['delete_block'])) {

    $block_id=$_POST['block_id'];

    $sql="DELETE FROM COURT_BLOCKS
          WHERE block_id='$block_id'
          AND court_id IN (
              SELECT c.court_id
              FROM COURTS c
              INNER JOIN VENUES v ON c.venue_id=v.venue_id
              WHERE v.manager_id='$manager_id'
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


$sql="SELECT *
FROM VENUES
WHERE manager_id='$manager_id'";

$result_venues=sqlsrv_query($connect, $sql);



$sql="SELECT c.court_id, c.court_name, c.hourly_rate, v.venue_name
FROM COURTS c
INNER JOIN VENUES v ON c.venue_id=v.venue_id
WHERE v.manager_id='$manager_id'";

$result_courts=sqlsrv_query($connect, $sql);



$sql="SELECT o.session_id, o.title, o.session_date, c.court_name
FROM OPEN_PLAY_SESSIONS o
INNER JOIN COURTS c ON o.court_id=c.court_id
WHERE o.host_id='$manager_id'";

$result_openplays=sqlsrv_query($connect, $sql);

$sql="SELECT b.block_id, b.block_date, b.start_time, b.end_time,
       b.reason, c.court_name, v.venue_name
FROM COURT_BLOCKS b
INNER JOIN COURTS c ON b.court_id=c.court_id
INNER JOIN VENUES v ON c.venue_id=v.venue_id
WHERE v.manager_id='$manager_id'
ORDER BY b.block_date ASC";

$result_blocks=sqlsrv_query($connect, $sql);

?>


<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manager Dashboard - PickleTime</title>

    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="style.css" rel="stylesheet">

</head>

<body>

    <!-- NAVBAR -->

    <nav class="navbar navbar-expand-lg custom-navbar navbar-dark">

        <div class="container">

            <a class="navbar-brand" href="index.php">PickleTime Manager</a>

            <div class="ms-auto d-flex">

                <a href="index.php" class="btn btn-outline-light btn-sm me-2" style="border-radius:20px;">Home</a>

                <a href="logout.php" class="btn btn-outline-light btn-sm" style="border-radius:20px;">Log Out</a>

            </div>

        </div>

    </nav>


    <!-- DASHBOARD -->

    <div class="container dashboard-section">

        <h1 class="dashboard-title">Manager Dashboard</h1>

        <div class="row g-4">


            <!-- ADD VENUE -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">Add Venue</div>

                    <div class="dashboard-body">

                        <form method="POST" enctype="multipart/form-data">

                            <div class="mb-2">
                                <input type="text" name="venue_name" class="form-control" placeholder="Venue Name" required>
                            </div>

                            <div class="mb-2">
                                <select name="location" class="form-select" required>
                                    <option value="Imus">Imus</option>
                                    <option value="Dasmariñas">Dasmariñas</option>
                                    <option value="Bacoor">Bacoor</option>
                                    <option value="General Trias">General Trias</option>
                                    <option value="Kawit">Kawit</option>
                                    <option value="Other Cavite Areas">Other Cavite Areas</option>
                                </select>
                            </div>

                            <div class="mb-2">
                                <textarea name="description" class="form-control" placeholder="Description"></textarea>
                            </div>

                            <div class="mb-2">
                                <textarea name="house_rules" class="form-control" placeholder="House Rules (e.g. No outside food)"></textarea>
                            </div>

                            <div class="mb-2">
                                <input type="text" name="contact_info" class="form-control" placeholder="Contact Number">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Venue Cover Picture</label>
                                <input type="file" name="venue_pic" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            </div>

                            <button type="submit" name="add_venue" class="btn-green w-100" style="background:#2D6A4F; color:white; border-radius:25px; padding:10px;">
                                Add Venue
                            </button>

                        </form>

                    </div>

                </div>

            </div>


            <!-- ADD COURT -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">Add Court</div>

                    <div class="dashboard-body">

                        <form method="POST" enctype="multipart/form-data">

                            <div class="mb-2">

                                <select name="venue_id" class="form-select" required>

                                    <?php

                                    while($rows=sqlsrv_fetch_array($result_venues)) {

                                        $venueid=$rows['venue_id'];
                                        $venuename=$rows['venue_name'];

                                        echo '<option value="'.$venueid.'">'.$venuename.'</option>';

                                    }

                                    ?>

                                </select>

                            </div>

                            <div class="mb-2">
                                <input type="text" name="court_name" class="form-control" placeholder="Court Name" required>
                            </div>

                            <div class="mb-2">
                                <input type="number" name="hourly_rate" class="form-control" placeholder="Hourly Rate (₱)" required>
                            </div>

                            <div class="mb-2">
                                <select name="surface_type" class="form-select">
                                    <option value="Indoor">Indoor</option>
                                    <option value="Outdoor">Outdoor</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Court Picture</label>
                                <input type="file" name="court_pic" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            </div>

                            <button type="submit" name="add_court" class="btn-green w-100" style="background:#2D6A4F; color:white; border-radius:25px; padding:10px;">
                                Add Court
                            </button>

                        </form>

                    </div>

                </div>

            </div>


            <!-- CREATE OPEN PLAY -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">Create Open Play</div>

                    <div class="dashboard-body">

                        <form method="POST">

                            <div class="mb-2">

                                <select name="court_id" class="form-select" required>

                                    <?php

                                    $sql="SELECT c.court_id, c.court_name
                                    FROM COURTS c
                                    INNER JOIN VENUES v ON c.venue_id=v.venue_id
                                    WHERE v.manager_id='$manager_id'";

                                    $result=sqlsrv_query($connect, $sql);

                                    while($rows=sqlsrv_fetch_array($result)) {

                                        $court_id=$rows['court_id'];
                                        $courtname=$rows['court_name'];

                                        echo '<option value="'.$court_id.'">'.$courtname.'</option>';

                                    }

                                    ?>

                                </select>

                            </div>

                            <div class="mb-2">
                                <input type="text" name="title" class="form-control" placeholder="Session Title" required>
                            </div>

                            <div class="mb-2">
                                <textarea name="description" class="form-control" placeholder="Session Description"></textarea>
                            </div>

                            <div class="row mb-2">

                                <div class="col-4">
                                    <input type="date" name="session_date" class="form-control" required>
                                </div>

                                <div class="col-4">
                                    <input type="time" name="start_time" class="form-control" required>
                                </div>

                                <div class="col-4">
                                    <input type="time" name="end_time" class="form-control" required>
                                </div>

                            </div>

                            <div class="row mb-2">

                                <div class="col-6">
                                    <input type="number" name="max_slots" class="form-control" placeholder="Max Slots" required>
                                </div>

                                <div class="col-6">
                                    <input type="number" name="price_per_slot" class="form-control" placeholder="Price/Slot" required>
                                </div>

                            </div>

                            <div class="mb-2">

                                <select name="skill_lvl" class="form-select">
                                    <option value="All Levels">All Levels</option>
                                    <option value="Beginner">Beginner</option>
                                    <option value="Intermediate">Intermediate</option>
                                    <option value="Advanced">Advanced</option>
                                </select>

                            </div>

                            <button type="submit" name="add_open_play" class="btn-green w-100" style="background:#2D6A4F; color:white; border-radius:25px; padding:10px;">
                                Create Session
                            </button>

                        </form>

                    </div>

                </div>

            </div>


            <!-- BLOCK COURT SCHEDULE -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">Block Court Schedule</div>

                    <div class="dashboard-body">

                        <form method="POST">

                            <div class="mb-2">

                                <label class="form-label">Select Court</label>

                                <select name="court_id" class="form-select" required>

                                    <?php

                                    $sql="SELECT c.court_id, c.court_name, v.venue_name
                                    FROM COURTS c
                                    INNER JOIN VENUES v ON c.venue_id=v.venue_id
                                    WHERE v.manager_id='$manager_id'";

                                    $result=sqlsrv_query($connect, $sql);

                                    while($rows=sqlsrv_fetch_array($result)) {

                                        $court_id=$rows['court_id'];
                                        $courtname=$rows['court_name'];
                                        $venuename=$rows['venue_name'];

                                        echo '<option value="'.$court_id.'">'.$venuename.' - '.$courtname.'</option>';

                                    }

                                    ?>

                                </select>

                            </div>

                            <div class="mb-2">
                                <label class="form-label">Date</label>
                                <input type="date" name="block_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="row mb-2">

                                <div class="col-6">
                                    <label class="form-label">Start Time</label>
                                    <input type="time" name="start_time" class="form-control" required>
                                </div>

                                <div class="col-6">
                                    <label class="form-label">End Time</label>
                                    <input type="time" name="end_time" class="form-control" required>
                                </div>

                            </div>

                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <input type="text" name="reason" class="form-control" placeholder="e.g. Maintenance, Holiday" required>
                            </div>

                            <button type="submit" name="add_block" class="btn-green w-100" style="background:#2D6A4F; color:white; border-radius:25px; padding:10px;">
                                Block Schedule
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>


        <!-- TABLES -->

        <div class="row mt-4">


            <!-- MY COURTS -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">My Courts</div>

                    <div class="table-responsive">

                        <table class="table table-custom">

                            <thead>
                                <tr>
                                    <th>Court</th>
                                    <th>Venue</th>
                                    <th>Rate</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php

                                $sql="SELECT c.court_id, c.court_name,
                                c.hourly_rate, v.venue_name
                                FROM COURTS c
                                INNER JOIN VENUES v ON c.venue_id=v.venue_id
                                WHERE v.manager_id='$manager_id'";

                                $result=sqlsrv_query($connect, $sql);

                                while($rows=sqlsrv_fetch_array($result)) {

                                    $court_id=$rows['court_id'];
                                    $courtname=$rows['court_name'];
                                    $rate=$rows['hourly_rate'];
                                    $venuename=$rows['venue_name'];

                                    echo '
                                        <tr>
                                            <td>'.$courtname.'</td>
                                            <td>'.$venuename.'</td>
                                            <td>₱'.number_format($rate, 2).'</td>
                                            <td>
                                                <a href="edit_court.php?id='.$court_id.'"
                                                class="btn btn-warning btn-sm">
                                                    Edit
                                                </a>
                                            </td>
                                        </tr>
                                    ';

                                }

                                ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- MY OPEN PLAYS -->

            <div class="col-lg-6">

                <div class="dashboard-card">

                    <div class="dashboard-header">My Open Plays</div>

                    <div class="table-responsive">

                        <table class="table table-custom">

                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Date</th>
                                    <th>Court</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php

                                $sql="SELECT o.session_id, o.title, o.session_date, c.court_name
                                FROM OPEN_PLAY_SESSIONS o
                                INNER JOIN COURTS c ON o.court_id=c.court_id
                                WHERE o.host_id='$manager_id'";

                                $result=sqlsrv_query($connect, $sql);

                                while($rows=sqlsrv_fetch_array($result)) {

                                    $session_id=$rows['session_id'];
                                    $title=$rows['title'];
                                    $date=$rows['session_date'];
                                    $courtname=$rows['court_name'];

                                    echo '
                                        <tr>
                                            <td>'.$title.'</td>
                                            <td>'.date_format($date, 'M d, Y').'</td>
                                            <td>'.$courtname.'</td>
                                            <td>
                                                <a href="edit_open_play.php?id='.$session_id.'"
                                                class="btn btn-sm btn-warning">Edit</a>

                                                <a href="delete_open_play.php?id='.$session_id.'"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm(\'Delete this session?\')">
                                                Delete</a>
                                            </td>
                                        </tr>
                                    ';

                                }

                                ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- BLOCKED SCHEDULES -->

            <div class="col-12 mt-4">

                <div class="dashboard-card">

                    <div class="dashboard-header">Blocked Court Schedules</div>

                    <div class="table-responsive">

                        <table class="table table-custom">

                            <thead>

                                <tr>
                                    <th>Venue</th>
                                    <th>Court</th>
                                    <th>Date</th>
                                    <th>Start</th>
                                    <th>End</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                while($rows=sqlsrv_fetch_array($result_blocks)) {

                                    $block_id=$rows['block_id'];
                                    $venue=$rows['venue_name'];
                                    $court=$rows['court_name'];
                                    $date=$rows['block_date'];
                                    $start=$rows['start_time'];
                                    $end=$rows['end_time'];
                                    $reason=$rows['reason'];

                                    echo '
                                        <tr>
                                            <td>'.$venue.'</td>
                                            <td>'.$court.'</td>
                                            <td>'.date_format($date, 'M d, Y').'</td>
                                            <td>'.date_format($start, 'h:i A').'</td>
                                            <td>'.date_format($end, 'h:i A').'</td>
                                            <td>'.$reason.'</td>
                                            <td>
                                                <form method="POST">
                                                    <input type="hidden" name="block_id" value="'.$block_id.'">
                                                    <button type="submit" name="delete_block" class="btn btn-danger btn-sm">
                                                        Remove
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    ';

                                }

                                ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</body>
</html>
