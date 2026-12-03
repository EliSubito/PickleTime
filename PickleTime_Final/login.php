<?php
session_start();

$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];
$connect=sqlsrv_connect($serverName, $connectionOptions);

$email = $_POST['email'];
$pwd = $_POST['pwd'];

$email = $_POST['email'];

$sql = "SELECT user_id AS USERID, role AS ROLE, password_hash AS PASSWORD
        FROM USERS
        WHERE email = '$email'";

$result = sqlsrv_query($connect, $sql);


if ($result) {
    $user = sqlsrv_fetch_array($result);

    if ($user && password_verify($pwd, $user['PASSWORD'])) {
        $_SESSION['user_id']=$user['USERID'];
        $_SESSION['role']=$user['ROLE'];

        if ($user['ROLE'] == 'Admin') {
            header("Location: admin_dashboard.php");
        }
        else {
            if ($user['ROLE'] == 'Manager') {
                header("Location: manager_dashboard.php");
            }
            else {
                if ($user['ROLE'] == 'Player') {
                    header("Location: player_dashboard.php");
                }
            }
        }

        exit();
    }
    else {
        echo "<script>
                alert('Invalid email or password.');
                window.location.href='index.php';
              </script>";
    }
}
else {
    die(print_r(sqlsrv_errors(), true));
}
?>