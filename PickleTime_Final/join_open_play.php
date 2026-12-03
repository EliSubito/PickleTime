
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

// CHECK IF USER IS PLAYER OR MANAGER
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] != 'Player' && $_SESSION['role'] != 'Manager')) {

    header("Location: index.php");
    exit();
}

$player_id=$_SESSION['user_id'];

// CHECK SESSION ID CODE
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: open_play.php");
    exit();
}

$session_id=$_GET['id'];

// GET SESSION DETAILS CODE
$sql1="SELECT price_per_slot AS PRICE, max_slots AS MAXS
       FROM OPEN_PLAY_SESSIONS
       WHERE session_id='$session_id'";

$result1=sqlsrv_query($connect, $sql1);
$row1=sqlsrv_fetch_array($result1);

if (!$row1) {
    echo "<script>
            alert('Session not found.');
            window.location.href='open_play.php';
          </script>";
    exit();
}

$price=$row1['PRICE'];
$maxs=$row1['MAXS'];

// COUNT RESERVED SLOTS CODE
$sql2="SELECT ISNULL(SUM(slots_booked), 0) AS JOINED
       FROM OPEN_PLAY_PARTICIPANTS
       WHERE session_id='$session_id'";

$result2=sqlsrv_query($connect, $sql2);
$row2=sqlsrv_fetch_array($result2);

$joined=$row2['JOINED'];
$available=$maxs-$joined;

// USER JOINED CODE
$sql3="SELECT COUNT(participant_id) AS ALREADY
       FROM OPEN_PLAY_PARTICIPANTS
       WHERE session_id='$session_id'
       AND player_id='$player_id'";

$result3=sqlsrv_query($connect, $sql3);
$row3=sqlsrv_fetch_array($result3);

$already_joined=$row3['ALREADY'];

// PROCESS JOINED CODE
if (isset($_POST['join_session'])) {

    $slots=$_POST['slots'];

    if (!is_numeric($slots) || $slots < 1 || $slots != (int)$slots) {

        echo "<script>
                alert('Please select a valid number of slots.');
                window.location.href='join_open_play.php?id=$session_id';
              </script>";
        exit();

    }

    // CHECK AGAIN BEFORE SAVING
    if ($already_joined > 0) {

        echo "<script>
                alert('You have already joined this session!');
                window.location.href='open_play.php';
              </script>";
        exit();

    }
    else if ($slots > $available || $available <= 0) {

        echo "<script>
                alert('Not enough available slots.');
                window.location.href='join_open_play.php?id=$session_id';
              </script>";
        exit();

    }
    else {

        // CALCULATE TOTAL PAYMENT
        $total=$price*$slots;

        // JOIN SESSION
        $sql4="INSERT INTO OPEN_PLAY_PARTICIPANTS
               (session_id, player_id, slots_booked, amount_paid)
               VALUES ('$session_id', '$player_id', '$slots', '$total')";

        $result4=sqlsrv_query($connect, $sql4);

        if ($result4) {

            echo "<script>
                    alert('Successfully joined the session!');
                    window.location.href='open_play.php';
                  </script>";
            exit();

        }
        else {
            die(print_r(sqlsrv_errors(), true));
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Join Open Play - PickleTime</title>
    <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">

</head>

<body style="background-color:#F7FAF8;">

    <nav class="navbar navbar-expand-lg custom-navbar navbar-dark">
        <div class="container">

            <a class="navbar-brand" href="index.php">
            <img src="images/pickletime_icon.png"
                alt="PickleTime Logo"
                class="logo me-2">    
                PickleTime
            </a>

            <a href="open_play.php" class="btn btn-outline-light btn-sm"
            style="border-radius:20px;">
                Back
            </a>

        </div>
    </nav>

    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-md-6">

                <div class="dashboard-card p-4">

                    <h3 class="text-dark-green text-center mb-4">
                        Join Open Play
                    </h3>

                    <p>
                        <strong>Price per slot:</strong>
                        ₱<?php echo number_format($price, 2); ?>
                    </p>

                    <p>
                        <strong>Available slots:</strong>
                        <?php echo $available; ?>
                    </p>

                    <?php if ($already_joined > 0) { ?>

                        <div class="alert alert-warning">
                            You have already joined this session.
                        </div>

                    <?php } else if ($available <= 0) { ?>

                        <div class="alert alert-danger">
                            Sorry, this session is already full.
                        </div>

                    <?php } else { ?>

                        <form method="POST">

                            <div class="mb-3">

                                <label class="form-label">
                                    Number of Slots
                                </label>

                                <select name="slots" class="form-select" required>

                                    <?php
                                    for ($i=1; $i<=$available; $i++) {
                                        echo "<option value='$i'>$i slot/s</option>";
                                    }
                                    ?>

                                </select>

                            </div>

                            <p class="text-muted">
                                Total price will depend on the number of slots selected.
                            </p>

                            <button type="submit"
                            name="join_session"
                            class="btn btn-green w-100">

                                Confirm Join

                            </button>

                        </form>

                    <?php } ?>

                </div>

            </div>

        </div>

    </div>

</body>
</html>
