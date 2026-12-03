<?php
session_start();

$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];
$connect=sqlsrv_connect($serverName, $connectionOptions);

// CHECK ADMIN ACCOUNT

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
else {
    if ($_SESSION['role'] != 'Admin') {
        header("Location: index.php");
        exit();
    }
}

// GET CONTACT MESSAGES

$sql = "SELECT * FROM CONTACT_MESSAGES ORDER BY date_sent DESC";
$result = sqlsrv_query($connect, $sql);

if ($result == false) {
    die(print_r(sqlsrv_errors(), true));
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PickleTime Admin</title>

    <!-- GOOGLE FONTS -->        <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">


        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet"
            integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
            crossorigin="anonymous">



        <link href="style.css" rel="stylesheet">
</head>

<body class="bg-light">

    <!-- NAVBAR -->

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">

            <a class="navbar-brand fw-bold" href="admin_dashboard.php">
                PickleTime Admin
            </a>

            <a href="logout.php" class="btn btn-outline-light">
                Log Out
            </a>

        </div>
    </nav>

    <!-- DASHBOARD -->

    <div class="container py-5">

        <h2 class="fw-bold mb-2">Admin Dashboard</h2>

        <p class="text-muted mb-4">
            Manage and review contact messages.
        </p>

        <!-- CONTACT MESSAGES -->

        <div class="card shadow-sm">

            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Contact Messages</h5>
            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Message</th>
                                <th>Date Sent</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php
                                if (sqlsrv_has_rows($result)) {
                                    while ($row=sqlsrv_fetch_array($result)) {
                                        echo "<tr>";
                                        echo "<td>".$row['name']."</td>";
                                        echo "<td>".$row['email']."</td>";
                                        echo "<td>".$row['message']."</td>";

                                        echo "<td>";
                                        if ($row['date_sent'] != NULL) {
                                            echo date_format($row['date_sent'], 'M d, Y h:i A');
                                        }
                                        echo "</td>";

                                        echo "</tr>";
                                    }
                                }
                                else {
                                    echo "<tr>";
                                    echo "<td colspan='4' class='text-center text-muted py-4'>No contact messages yet.</td>";
                                    echo "</tr>";
                                }
                            ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

    </div>

</body>
</html>