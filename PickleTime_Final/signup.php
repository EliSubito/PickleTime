<?php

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

$email = $_POST['email'];
$pwd = $_POST['pwd'];
$password_hash = password_hash($pwd, PASSWORD_DEFAULT);
$role = $_POST['role'];
$first_name = $_POST['first_name'];
$last_name = $_POST['last_name'];
$skill_lvl = $_POST['skill_lvl'];
$bio = $_POST['bio'];
$prefer = $_POST['prefer'];
$contact = $_POST['contact'];

if ($role != 'Player' && $role != 'Manager') {

    echo "<script>
            alert('Invalid account role.');
            window.location.href='index.php';
          </script>";
    exit();

}

$sql1 = "INSERT INTO USERS (email, password_hash, role)
         VALUES ('$email', '$password_hash', '$role')";

$result1 = sqlsrv_query($connect, $sql1);

if ($result1) {


    $sql2 = "SELECT user_id AS USERID
             FROM USERS
             WHERE email = '$email'";

    $result2 = sqlsrv_query($connect, $sql2);
    $user_array = sqlsrv_fetch_array($result2);

    $user_id = $user_array['USERID'];

    $targetfilepath = "";

    if ($_FILES['pic']['name'] != "") {

        $destination = "uploads/";
        $filename = basename($_FILES['pic']['name']);
        $targetfilepath = $destination.$filename;

        $allowfile = array('jpg', 'png', 'jpeg');
        $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

        if (in_array(strtolower($filetype), $allowfile)) {

            move_uploaded_file($_FILES['pic']['tmp_name'], $targetfilepath);

        }
        else {
            echo "<script>
            alert('Invalid profile picture format. Please use JPG, PNG, or JPEG.');
            window.location.href='index.php';
            </script>";
            exit();
        }
    }


    $sql3 = "INSERT INTO PROFILES
            (user_id, first_name, last_name, profile_pic, skill_lvl, bio, prefer, contact)
            VALUES
            ('$user_id', '$first_name', '$last_name', '$targetfilepath',
            '$skill_lvl', '$bio', '$prefer', '$contact')";

    $result3 = sqlsrv_query($connect, $sql3);

    if ($result3) {

        header("Location: index.php");
        exit();

    }
    else {
        die(print_r(sqlsrv_errors(), true));
    }

}
else {
    echo "<script>
            alert('This email is already registered. Please log in or use a different email.');
            window.location.href='index.php';
          </script>";
    exit();
}

?>