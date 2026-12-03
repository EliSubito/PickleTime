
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


if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] != 'Player' && $_SESSION['role'] != 'Manager')) {

    header("Location: index.php");
    exit();
}

$player_id=$_SESSION['user_id'];
$user_role=$_SESSION['role'];


// UPDATE PROFILE

if (isset($_POST['update_profile'])) {

    $first_name=$_POST['first_name'];
    $last_name=$_POST['last_name'];
    $contact=$_POST['contact'];
    $skill_lvl=$_POST['skill_lvl'];
    $prefer=$_POST['prefer'];
    $bio=$_POST['bio'];

    // UPLOAD PROFILE PICTURE
    if ($_FILES['profile_pic']['name'] != '') {

        $destination="uploads/";
        $filename=basename($_FILES['profile_pic']['name']);
        $new_pic=$destination.$filename;

        $allowfile=array('jpg', 'png', 'jpeg', 'gif', 'webp');

        $filetype=pathinfo($new_pic, PATHINFO_EXTENSION);

        if (in_array(strtolower($filetype), $allowfile)) {

            $finalfolder=move_uploaded_file($_FILES['profile_pic']['tmp_name'], $new_pic);

            if ($finalfolder) {

                $sql="UPDATE PROFILES
                SET first_name='$first_name',
                last_name='$last_name',
                contact='$contact',
                skill_lvl='$skill_lvl',
                prefer='$prefer',
                bio='$bio',
                profile_pic='$new_pic'
                WHERE user_id='$player_id'";

                $result=sqlsrv_query($connect, $sql);

                if ($result) {
                    header("Location:player_dashboard.php");
                    exit();
                } else {
                    die(print_r(sqlsrv_errors(), true));
                }

            } else {
                die("Unable to upload picture.");
            }

        } else {
            die("Invalid file type.");
        }

    } else {

        // UPDATE PROFILE WITHOUT CHANGING PICTURE
        $sql="UPDATE PROFILES
        SET first_name='$first_name',
        last_name='$last_name',
        contact='$contact',
        skill_lvl='$skill_lvl',
        prefer='$prefer',
        bio='$bio'
        WHERE user_id='$player_id'";

        $result=sqlsrv_query($connect, $sql);

        if ($result) {
            header("Location:player_dashboard.php");
            exit();
        } else {
            die(print_r(sqlsrv_errors(), true));
        }
    }
}



$sql="SELECT * FROM PROFILES
      WHERE user_id='$player_id'";

$result=sqlsrv_query($connect, $sql);
$profile=sqlsrv_fetch_array($result);

$player_name=$profile['first_name'].' '.$profile['last_name'];
$player_pic=$profile['profile_pic'];
$player_skill=$profile['skill_lvl'];
$player_bio=$profile['bio'];

if ($player_pic=='') {
    $player_pic='images/pickletime_icon.png';
}


$sql2="SELECT CB.receipt_number, CB.book_date, CB.start_time,
CB.end_time, CB.price_total, C.court_name, V.venue_name
FROM COURT_BOOKINGS CB
INNER JOIN COURTS C ON CB.court_id=C.court_id
INNER JOIN VENUES V ON C.venue_id=V.venue_id
WHERE CB.player_id='$player_id'
AND CAST(CB.book_date AS DATE) >= CAST(GETDATE() AS DATE)
ORDER BY CB.book_date ASC";

$result_bookings=sqlsrv_query($connect, $sql2);



$sql4="SELECT CB.receipt_number, CB.book_date, CB.start_time,
CB.end_time, CB.price_total, C.court_name, V.venue_name
FROM COURT_BOOKINGS CB
INNER JOIN COURTS C ON CB.court_id=C.court_id
INNER JOIN VENUES V ON C.venue_id=V.venue_id
WHERE CB.player_id='$player_id'
AND CAST(CB.book_date AS DATE) < CAST(GETDATE() AS DATE)
ORDER BY CB.book_date DESC";

$result_past_bookings=sqlsrv_query($connect, $sql4);



$sql3="SELECT OPS.session_id, OPS.title, OPS.session_date,
OPS.start_time, C.court_name, V.venue_name,
OPP.slots_booked, OPP.amount_paid
FROM OPEN_PLAY_PARTICIPANTS OPP
INNER JOIN OPEN_PLAY_SESSIONS OPS ON OPP.session_id=OPS.session_id
INNER JOIN COURTS C ON OPS.court_id=C.court_id
INNER JOIN VENUES V ON C.venue_id=V.venue_id
WHERE OPP.player_id='$player_id'
AND CAST(OPS.session_date AS DATE) >= CAST(GETDATE() AS DATE)
ORDER BY OPS.session_date ASC";

$result_openplay=sqlsrv_query($connect, $sql3);



$sql5="SELECT OPS.title, OPS.session_date,
OPS.start_time, C.court_name, V.venue_name,
OPP.slots_booked, OPP.amount_paid
FROM OPEN_PLAY_PARTICIPANTS OPP
INNER JOIN OPEN_PLAY_SESSIONS OPS ON OPP.session_id=OPS.session_id
INNER JOIN COURTS C ON OPS.court_id=C.court_id
INNER JOIN VENUES V ON C.venue_id=V.venue_id
WHERE OPP.player_id='$player_id'
AND CAST(OPS.session_date AS DATE) < CAST(GETDATE() AS DATE)
ORDER BY OPS.session_date DESC";

$result_past_openplay=sqlsrv_query($connect, $sql5);


// LEAVE OPEN PLAY SESSION

if (isset($_GET['leave']) && is_numeric($_GET['leave'])) {

    $session_id=$_GET['leave'];

    $sql_leave="DELETE FROM OPEN_PLAY_PARTICIPANTS
                WHERE session_id='$session_id'
                AND player_id='$player_id'";

    $result_leave=sqlsrv_query($connect, $sql_leave);

    if ($result_leave) {

        echo "<script>
                alert('You have left the session.');
                window.location.href='player_dashboard.php';
              </script>";
        exit();

    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}

?>

<!DOCTYPE html>
<html>
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Dashboard | PickleTime</title>

    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg custom-navbar navbar-dark">

    <div class="container">
        <img src="images/pickletime_icon.png" alt="PickleTime Logo" class="logo me-2">

        <a class="navbar-brand fw-bold" href="index.php">
            PickleTime
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.php#courts">Find Courts</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="open_play.php">Open Play</a>
                </li>

                <?php

                if ($user_role == 'Manager') {

                    echo '
                    <li class="nav-item">
                        <a class="nav-link" href="manager_dashboard.php">
                            Manager Dashboard
                        </a>
                    </li>
                    ';

                }

                ?>

                <li class="nav-item">
                    <a class="nav-link active" href="player_dashboard.php">My Dashboard</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="logout.php">Logout</a>
                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- DASHBOARD -->

<div class="container py-5">

    <h1 class="dashboard-title">My Dashboard</h1>


    <!-- PROFILE SECTION -->

    <div class="dashboard-card mb-4">

        <div class="dashboard-body">

            <div class="row align-items-center">

                <div class="col-md-3 text-center">

                    <img src="<?php echo htmlspecialchars($player_pic); ?>"
                    alt="Profile Picture"
                    class="rounded-circle mb-3"
                    width="150"
                    height="150"
                    style="object-fit:cover;">

                    <h5 class="fw-bold">
                        <?php echo htmlspecialchars($player_name); ?>
                    </h5>

                    <p class="text-muted">
                        <?php
                            if ($player_skill != '') {
                                echo $player_skill;
                            }
                            ?>
                    </p>

                </div>


                <div class="col-md-9">

                    <h5 class="fw-bold">My Profile</h5>

                    <p>
                        <?php echo $player_bio; ?>
                    </p>

                    <p>
                        <strong>Contact Number:</strong>
                        <?php echo $profile['contact']; ?>
                    </p>

                    <p>
                        <strong>Preferred Sports:</strong>
                        <?php
                        if ($profile['prefer'] != '') {
                            echo $profile['prefer'];
                        } else {
                            echo "Not specified";
                        }
                        ?>
                    </p>

                    <hr>

                    <!-- EDIT PROFILE FORM -->

                    <form method="POST" enctype="multipart/form-data">

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">First Name</label>

                                <input type="text"
                                name="first_name"
                                class="form-control"
                                value="<?php
                                        if ($profile['first_name'] != '') {
                                            echo $profile['first_name'];
                                        }
                                        ?>"
                                required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Last Name</label>

                                <input type="text"
                                name="last_name"
                                class="form-control"
                                value="<?php
                                        if ($profile['last_name'] != '') {
                                            echo $profile['last_name'];
                                        }
                                        ?>"
                                required>

                            </div>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">Contact Number</label>

                            <input type="text"
                            name="contact"
                            class="form-control"
                            value="<?php
                                        if ($profile['contact'] != '') {
                                            echo $profile['contact'];
                                        }
                                        ?>"
                            placeholder="Enter contact number">

                        </div>


                        <div class="mb-3">

                            <label class="form-label">Skill Level</label>

                            <select name="skill_lvl" class="form-select" required>

                                <option value="Beginner"
                                <?php if ($player_skill=='Beginner') echo 'selected'; ?>>
                                    Beginner
                                </option>

                                <option value="Intermediate"
                                <?php if ($player_skill=='Intermediate') echo 'selected'; ?>>
                                    Intermediate
                                </option>

                                <option value="Advanced"
                                <?php if ($player_skill=='Advanced') echo 'selected'; ?>>
                                    Advanced
                                </option>

                            </select>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">Preferred Sports</label>

                            <input type="text"
                            name="prefer"
                            class="form-control"
                            value="<?php
                                        if ($profile['prefer'] != '') {
                                            echo $profile['prefer'];
                                        }
                                        ?>"
                            placeholder="e.g. Pickleball, Badminton, Tennis">

                        </div>


                        <div class="mb-3">

                            <label class="form-label">Bio</label>

                            <textarea name="bio"
                            class="form-control"
                            rows="3"
                            placeholder="Write something about yourself..."><?php
                                        if ($profile['bio'] != '') {
                                            echo $profile['bio'];
                                        }
                                        ?></textarea>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">Change Profile Picture</label>

                            <input type="file"
                            name="profile_pic"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.gif,.webp">

                            <small class="text-muted">
                                JPG, JPEG, PNG, GIF, or WEBP
                            </small>

                        </div>


                        <button type="submit" name="update_profile" class="btn-green">
                            Update Profile

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>



    <!-- UPCOMING COURT BOOKINGS -->

    <div class="dashboard-card mb-4">

        <div class="dashboard-body">

            <div class="dashboard-header">Upcoming Court Bookings</div>

            <div class="table-responsive">

                <table class="table table-custom">

                    <thead>
                        <tr>
                            <th>Receipt Number</th>
                            <th>Court</th>
                            <th>Venue</th>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Total Price</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php

                        if ($result_bookings && sqlsrv_has_rows($result_bookings)) {

                            while($rows=sqlsrv_fetch_array($result_bookings)) {

                                $receipt=$rows['receipt_number'];
                                $court=$rows['court_name'];
                                $venue=$rows['venue_name'];
                                $date=$rows['book_date']->format('M d, Y');
                                $start=$rows['start_time']->format('h:i A');
                                $end=$rows['end_time']->format('h:i A');
                                $price=$rows['price_total'];

                                echo '
                                <tr>
                                    <td>'.htmlspecialchars($receipt).'</td>
                                    <td>'.htmlspecialchars($court).'</td>
                                    <td>'.htmlspecialchars($venue).'</td>
                                    <td>'.$date.'</td>
                                    <td>'.$start.'</td>
                                    <td>'.$end.'</td>
                                    <td>₱'.number_format($price, 2).'</td>
                                </tr>
                                ';

                            }

                        } else {

                            echo '
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No upcoming court bookings.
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



    <!-- UPCOMING OPEN PLAY SESSIONS -->

    <div class="dashboard-card mb-4">

        <div class="dashboard-body">

            <div class="dashboard-header">Upcoming Open Play Sessions</div>

            <div class="table-responsive">

                <table class="table table-custom">

                    <thead>
                        <tr>
                            <th>Session</th>
                            <th>Venue</th>
                            <th>Court</th>
                            <th>Date</th>
                            <th>Slots</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php

                        if ($result_openplay && sqlsrv_has_rows($result_openplay)) {

                            while($rows=sqlsrv_fetch_array($result_openplay)) {

                                $session_id=$rows['session_id'];
                                $title=$rows['title'];
                                $venue=$rows['venue_name'];
                                $court=$rows['court_name'];
                                $date=$rows['session_date']->format('M d, Y');
                                $slots=$rows['slots_booked'];
                                $amount=$rows['amount_paid'];

                                echo '
                                <tr>
                                    <td>'.htmlspecialchars($title).'</td>
                                    <td>'.htmlspecialchars($venue).'</td>
                                    <td>'.htmlspecialchars($court).'</td>
                                    <td>'.$date.'</td>
                                    <td>'.$slots.'</td>
                                    <td>₱'.number_format($amount, 2).'</td>
                                    <td>
                                        <a href="leave_open_play.php?id=..." class="btn btn-sm btn-outline-danger">Leave</a>
                                    </td>
                                </tr>
                                ';

                            }

                        } else {

                            echo '
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No upcoming Open Play sessions.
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



    <!-- PAST COURT BOOKINGS -->

    <div class="dashboard-card mb-4">

        <div class="dashboard-body">

            <div class="dashboard-header">Past Court Bookings</div>

            <div class="table-responsive">

                <table class="table table-custom">

                    <thead>
                        <tr>
                            <th>Receipt Number</th>
                            <th>Court</th>
                            <th>Venue</th>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Total Price</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php

                        if ($result_past_bookings && sqlsrv_has_rows($result_past_bookings)) {

                            while($rows=sqlsrv_fetch_array($result_past_bookings)) {

                                $receipt=$rows['receipt_number'];
                                $court=$rows['court_name'];
                                $venue=$rows['venue_name'];
                                $date=$rows['book_date']->format('M d, Y');
                                $start=$rows['start_time']->format('h:i A');
                                $end=$rows['end_time']->format('h:i A');
                                $price=$rows['price_total'];

                                echo '
                                <tr>
                                    <td>'.htmlspecialchars($receipt).'</td>
                                    <td>'.htmlspecialchars($court).'</td>
                                    <td>'.htmlspecialchars($venue).'</td>
                                    <td>'.$date.'</td>
                                    <td>'.$start.'</td>
                                    <td>'.$end.'</td>
                                    <td>₱'.number_format($price, 2).'</td>
                                </tr>
                                ';

                            }

                        } else {

                            echo '
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No past court bookings.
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



    <!-- PAST OPEN PLAY ACTIVITY -->

    <div class="dashboard-card mb-4">

        <div class="dashboard-body">

            <div class="dashboard-header">Past Open Plays</div>

            <div class="table-responsive">

                <table class="table table-custom">

                    <thead>
                        <tr>
                            <th>Session</th>
                            <th>Venue</th>
                            <th>Court</th>
                            <th>Date</th>
                            <th>Slots</th>
                            <th>Amount Paid</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php

                        if ($result_past_openplay && sqlsrv_has_rows($result_past_openplay)) {

                            while($rows=sqlsrv_fetch_array($result_past_openplay)) {

                                $title=$rows['title'];
                                $venue=$rows['venue_name'];
                                $court=$rows['court_name'];
                                $date=$rows['session_date']->format('M d, Y');
                                $slots=$rows['slots_booked'];
                                $amount=$rows['amount_paid'];

                                echo '
                                <tr>
                                    <td>'.htmlspecialchars($title).'</td>
                                    <td>'.htmlspecialchars($venue).'</td>
                                    <td>'.htmlspecialchars($court).'</td>
                                    <td>'.$date.'</td>
                                    <td>'.$slots.'</td>
                                    <td>₱'.number_format($amount, 2).'</td>
                                </tr>
                                ';

                            }

                        } else {

                            echo '
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No past Open Play activity.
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


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
