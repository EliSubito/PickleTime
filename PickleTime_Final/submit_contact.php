<?php
$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];
$connect=sqlsrv_connect($serverName, $connectionOptions);

$name = $_POST['name'];
$email = $_POST['email'];
$message = $_POST['message'];

$sql = "INSERT INTO CONTACT_MESSAGES (name, email, message) 
        VALUES ('$name', '$email', '$message')";

$result = sqlsrv_query($connect, $sql);

if ($result) {
    echo "<script>alert('Message sent successfully! We will get back to you soon.'); window.location.href='index.php#contact';</script>";
} else {
    echo "<script>alert('Error sending message.'); window.location.href='index.php#contact';</script>";
}
?>