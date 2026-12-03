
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

$player_id = $_SESSION['user_id'];


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: player_dashboard.php");
    exit();
}

$session_id = $_GET['id'];


$sql = "DELETE FROM OPEN_PLAY_PARTICIPANTS
        WHERE session_id = '$session_id'
        AND player_id = '$player_id'";

$result = sqlsrv_query($connect, $sql);

if ($result) {

    echo "<script>
            alert('You have left the session.');
            window.location.href='player_dashboard.php';
          </script>";
    exit();

}
else {
    die(print_r(sqlsrv_errors(), true));
}

?>
