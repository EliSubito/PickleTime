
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

// CHECK COURT ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: find_courts.php");
    exit();
}

$court_id=$_GET['id'];


// COURT AND VENUE INFO

$sql="SELECT C.court_id AS CID, C.court_name AS CNAME,
C.hourly_rate AS RATE, C.court_pic AS CPIC,
C.surface_type AS SURFACE,
V.venue_name AS VNAME, V.location AS VLOC,
V.description AS VDESC, V.house_rules AS RULES,
V.cover_pic AS VPIC, V.contact_info AS CONTACT
FROM COURTS C
INNER JOIN VENUES V ON C.venue_id=V.venue_id
WHERE C.court_id='$court_id'";

$result=sqlsrv_query($connect, $sql);
$row=sqlsrv_fetch_array($result);

if (!$row) {
    echo "Court not found.";
    exit();
}

$cname=$row['CNAME'];
$rate=$row['RATE'];
$cpic=$row['CPIC'];
$surface=$row['SURFACE'];

$vname=$row['VNAME'];
$vloc=$row['VLOC'];
$vdesc=$row['VDESC'];
$rules=$row['RULES'];
$vpic=$row['VPIC'];
$contact=$row['CONTACT'];

if ($cpic=='') {
    $cpic='images/pickletime_icon.png';
}

if ($vpic=='') {
    $vpic='images/pickletime_icon.png';
}


$review_mode=false;
$error_msg="";
$calc_date="";
$calc_start="";
$calc_end="";
$calc_total=0;


// REVIEW BOOKING

if (isset($_POST['review_booking'])) {

    $calc_date=$_POST['book_date'];
    $calc_start=$_POST['start_time'];
    $calc_end=$_POST['end_time'];

    $start=strtotime($calc_start);
    $end=strtotime($calc_end);

    $booking_datetime = strtotime("$calc_date $calc_start");

    if ($calc_date < date('Y-m-d') || $start==false || $end==false) {

        $error_msg="Please select a valid booking date and time.";

    }
    if ($calc_date == date('Y-m-d') && $booking_datetime <= time()) {

        $error_msg="You cannot book a time that has already passed.";

    }
    else {

        // CHECK EXISTING

        $sql_check="SELECT COUNT(*) AS TOTAL
                    FROM COURT_BOOKINGS
                    WHERE court_id='$court_id'
                    AND book_date='$calc_date'
                    AND start_time < '$calc_end'
                    AND end_time > '$calc_start'";

        $result_check=sqlsrv_query($connect, $sql_check);
        $row_check=sqlsrv_fetch_array($result_check);

        // CHECK BLOCKED

        $sql_block="SELECT COUNT(*) AS TOTAL
                    FROM COURT_BLOCKS
                    WHERE court_id='$court_id'
                    AND block_date='$calc_date'
                    AND start_time < '$calc_end'
                    AND end_time > '$calc_start'";

        $result_block=sqlsrv_query($connect, $sql_block);
        $row_block=sqlsrv_fetch_array($result_block);

        // CHECK OPEN PLAY

        $sql_open="SELECT COUNT(*) AS TOTAL
                   FROM OPEN_PLAY_SESSIONS
                   WHERE court_id='$court_id'
                   AND session_date='$calc_date'
                   AND start_time < '$calc_end'
                   AND end_time > '$calc_start'";

        $result_open=sqlsrv_query($connect, $sql_open);
        $row_open=sqlsrv_fetch_array($result_open);

        if (!$row_check || !$row_block || !$row_open) {
            die(print_r(sqlsrv_errors(), true));
        }

        if ($row_check['TOTAL'] > 0) {

            $error_msg="This court is already booked during that time.";

        }
        else if ($row_block['TOTAL'] > 0) {

            $error_msg="This court is unavailable during that time.";

        }
        else if ($row_open['TOTAL'] > 0) {

            $error_msg="An Open Play session is scheduled during that time.";

        }
        else {

            $review_mode=true;

            $hours=($end-$start)/3600;
            $calc_total=$hours*$rate;

        }
    }
}


// CONFIRM 

if (isset($_POST['book_court'])) {

    $book_date=$_POST['book_date'];
    $start_time=$_POST['start_time'];
    $end_time=$_POST['end_time'];

    $start=strtotime($start_time);
    $end=strtotime($end_time);

    if ($book_date < date('Y-m-d') || $start==false || $end==false || $end <= $start) {

        $error_msg="Invalid booking date or time.";

    }
    else if ($book_date == date('Y-m-d') && strtotime("$book_date $start_time") <= time()) {

    $error_msg="You cannot book a time that has already passed.";

    }
    else {

        // CHECK EXISTING 

        $sql_check="SELECT COUNT(*) AS TOTAL
                    FROM COURT_BOOKINGS
                    WHERE court_id='$court_id'
                    AND book_date='$book_date'
                    AND start_time < '$end_time'
                    AND end_time > '$start_time'";

        $result_check=sqlsrv_query($connect, $sql_check);
        $row_check=sqlsrv_fetch_array($result_check);

        // CHECK BLOCKED

        $sql_block="SELECT COUNT(*) AS TOTAL
                    FROM COURT_BLOCKS
                    WHERE court_id='$court_id'
                    AND block_date='$book_date'
                    AND start_time < '$end_time'
                    AND end_time > '$start_time'";

        $result_block=sqlsrv_query($connect, $sql_block);
        $row_block=sqlsrv_fetch_array($result_block);

        // CHECK OPEN PLAY

        $sql_open="SELECT COUNT(*) AS TOTAL
                   FROM OPEN_PLAY_SESSIONS
                   WHERE court_id='$court_id'
                   AND session_date='$book_date'
                   AND start_time < '$end_time'
                   AND end_time > '$start_time'";

        $result_open=sqlsrv_query($connect, $sql_open);
        $row_open=sqlsrv_fetch_array($result_open);

        if (!$row_check || !$row_block || !$row_open) {
            die(print_r(sqlsrv_errors(), true));
        }

        if ($row_check['TOTAL'] > 0) {

            $error_msg="This court is already booked during that time.";

        }
        else if ($row_block['TOTAL'] > 0) {

            $error_msg="This court is unavailable during that time.";

        }
        else if ($row_open['TOTAL'] > 0) {

            $error_msg="An Open Play session is scheduled during that time.";

        }
        else {

            // CALCULATIONS

            $hours=($end-$start)/3600;
            $total_price=$hours*$rate;


            $random_number = rand(10000,99999);
            $receipt_number = "RCPT-$random_number";

            $sql_book="INSERT INTO COURT_BOOKINGS
            (player_id, court_id, book_date, start_time, end_time,
            price_total, receipt_number)
            VALUES
            ('$player_id', '$court_id', '$book_date', '$start_time',
            '$end_time', '$total_price', '$receipt_number')";

            $result_book=sqlsrv_query($connect, $sql_book);

            if ($result_book) {

                header("Location: player_dashboard.php");
                exit();

            }
            else {
                die(print_r(sqlsrv_errors(), true));
            }
        }
    }

}

?>

<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Book <?php echo htmlspecialchars($cname); ?> - PickleTime</title>

    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="style.css" rel="stylesheet">

</head>

<body>

    <!-- NAVBAR -->

    <nav class="navbar navbar-expand-lg custom-navbar navbar-dark">

        <div class="container">

            <a class="navbar-brand d-flex align-items-center" href="index.php">

                <img src="images/pickletime_icon.png"
                alt="PickleTime Logo"
                class="logo me-2">

                PickleTime

            </a>

            <div class="ms-auto">

                <a href="index.php" class="btn btn-outline-light btn-sm">
                    Back to Home
                </a>

            </div>

        </div>

    </nav>


    <!-- VENUE COVER PHOTO -->

    <div class="details-container">

        <div class="venue-banner">
            <img src="<?php echo htmlspecialchars($vpic); ?>" alt="Venue Cover Picture">
            <div class="venue-overlay">
                <div class="container">
                    <h1><?php echo htmlspecialchars($vname); ?></h1>
                    <p><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($vloc); ?></p>
                </div>
            </div>
        </div>


        <div class="row">

            <!-- VENUE AND COURT -->

            <div class="col-lg-7">

                <!-- VENUE INFORMATION -->

                <div class="info-card">

                    <h1 class="text-dark-green">
                        <?php echo htmlspecialchars($vname); ?>
                    </h1>

                    <h5 class="text-green mb-4">
                        <i class="bi bi-geo-alt"></i>
                        <?php echo htmlspecialchars($vloc); ?>
                    </h5>

                    <h5 class="text-dark-green text-bold">
                        About the Venue
                    </h5>

                    <p class="text-grey">
                        <?php echo nl2br(htmlspecialchars($vdesc)); ?>
                    </p>

                    <hr>

                    <!-- VENUE CONTACT -->

                    <h5 class="text-dark-green text-bold">
                        Contact Information
                    </h5>

                    <p class="text-grey">
                        <?php
                        if ($contact!='') {
                            echo nl2br(htmlspecialchars($contact));
                        }
                        else {
                            echo "No contact information available.";
                        }
                        ?>
                    </p>

                    <hr>

                    <!-- HOUSE RULES -->

                    <h5 class="text-dark-green text-bold">
                        House Rules
                    </h5>

                    <p class="text-grey">
                        <?php
                        if ($rules!='') {
                            echo nl2br(htmlspecialchars($rules));
                        }
                        else {
                            echo "No house rules provided.";
                        }
                        ?>
                    </p>

                </div>


                <!-- COURT -->

                <div class="info-card mt-4">

                    <h2 class="text-dark-green mb-4">
                        Court Information
                    </h2>

                    <!-- COURT PICTURE -->

                    <img src="<?php echo htmlspecialchars($cpic); ?>"
                    alt="Court Picture"
                    class="img-fluid rounded mb-4"
                    >

                    <h3 class="text-dark-green">
                        <?php echo htmlspecialchars($cname); ?>
                    </h3>

                    <hr>

                    <div class="row">

                        <div class="col-6">

                            <p class="text-grey m-0">
                                Surface Type
                            </p>

                            <h6 class="text-dark-green text-bold">
                                <?php
                                if ($surface!='') {
                                    echo htmlspecialchars($surface);
                                }
                                else {
                                    echo "Standard";
                                }
                                ?>
                            </h6>

                        </div>


                        <div class="col-6">

                            <p class="text-grey m-0">
                                Hourly Rate
                            </p>

                            <span class="rate-badge">
                                ₱<?php echo number_format($rate, 2); ?> / hr
                            </span>

                        </div>

                    </div>

                </div>

            </div>


            <!-- BOOKING -->

            <div class="col-lg-5 mt-4 mt-lg-0">

                <div class="booking-card">

                    <h3 class="text-dark-green mb-4">
                        Book this Court
                    </h3>

                    <?php if ($error_msg!="") { ?>

                        <div class="alert alert-danger text-bold">
                            <?php echo htmlspecialchars($error_msg); ?>
                        </div>

                    <?php } ?>


                    <form method="POST" action="court_details.php?id=<?php echo urlencode($court_id); ?>">


                        <!-- SELECT DATE AND TIME -->

                        <?php if (!$review_mode) { ?>

                            <div class="mb-3">

                                <label class="form-label text-dark-green text-bold">
                                    Select Date
                                </label>

                                <input type="date"
                                name="book_date"
                                class="form-control"
                                required
                                min="<?php echo date('Y-m-d'); ?>">

                            </div>


                            <div class="row mb-3">

                                <div class="col-6">

                                    <label class="form-label text-dark-green text-bold">
                                        Start Time
                                    </label>

                                    <input type="time"
                                    name="start_time"
                                    class="form-control"
                                    required>

                                </div>


                                <div class="col-6">

                                    <label class="form-label text-dark-green text-bold">
                                        End Time
                                    </label>

                                    <input type="time"
                                    name="end_time"
                                    class="form-control"
                                    required>

                                </div>

                            </div>


                            <div class="mb-4 mt-3 p-3 bg-white rounded">

                                <h6 class="text-grey m-0">
                                    Hourly Rate:
                                </h6>

                                <h4 class="text-green text-bold m-0">
                                    ₱<?php echo number_format($rate, 2); ?> / hr
                                </h4>

                            </div>


                            <button type="submit"
                            name="review_booking"
                            class="btn-green">

                                Review Booking

                            </button>


                        <?php } else { ?>


                            <!-- BOOKING REVIEW -->

                            <input type="hidden"
                            name="book_date"
                            value="<?php echo htmlspecialchars($calc_date); ?>">

                            <input type="hidden"
                            name="start_time"
                            value="<?php echo htmlspecialchars($calc_start); ?>">

                            <input type="hidden"
                            name="end_time"
                            value="<?php echo htmlspecialchars($calc_end); ?>">


                            <div class="p-3 mb-3 bg-white rounded">

                                <h4 class="text-green text-bold text-center mb-4">
                                    <?php echo htmlspecialchars($cname); ?>
                                </h4>


                                <div class="d-flex justify-content-between mb-2">

                                    <span class="text-grey">
                                        Date:
                                    </span>

                                    <strong class="text-dark-green">
                                        <?php echo htmlspecialchars($calc_date); ?>
                                    </strong>

                                </div>


                                <div class="d-flex justify-content-between mb-2">

                                    <span class="text-grey">
                                        Time:
                                    </span>

                                    <strong class="text-dark-green">
                                        <?php
                                        echo date('h:i A', strtotime($calc_start));
                                        echo " - ";
                                        echo date('h:i A', strtotime($calc_end));
                                        ?>
                                    </strong>

                                </div>


                                <hr>


                                <div class="d-flex justify-content-between align-items-center mt-3">

                                    <span class="text-grey text-bold" >
                                        Total Price:
                                    </span>

                                    <h2 class="text-green text-bold m-0">
                                        ₱<?php echo number_format($calc_total, 2); ?>
                                    </h2>

                                </div>

                            </div>


                            <button type="submit"
                            name="book_court"
                            class="btn-green mb-2">

                                Confirm Booking

                            </button>


                            <a href="court_details.php?id=<?php echo urlencode($court_id); ?>"
                            class="btn btn-outline-secondary w-100 text-bold text-grey">

                                Cancel

                            </a>


                        <?php } ?>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
