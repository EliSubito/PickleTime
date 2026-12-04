
<?php
session_start();

$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];
$connect=sqlsrv_connect($serverName, $connectionOptions);

$sql = "SELECT o.session_id AS SID, o.title AS TITLE, o.session_date AS SDATE,
        o.start_time AS STIME, o.price_per_slot AS PRICE, o.max_slots AS MAXS,
        c.court_name AS CNAME, v.venue_name AS VNAME, v.location AS VLOC,
        (ISNULL((SELECT SUM(slots_booked)
         FROM OPEN_PLAY_PARTICIPANTS
         WHERE session_id = o.session_id), 0)) AS JOINED
        FROM OPEN_PLAY_SESSIONS o
        INNER JOIN COURTS c ON o.court_id = c.court_id
        INNER JOIN VENUES v ON c.venue_id = v.venue_id
        ORDER BY o.session_date ASC";

$result = sqlsrv_query($connect, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Open Play - PickleTime</title>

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
                <a href="index.php" class="btn btn-outline-light btn-sm">Back to Home</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h1 class="dashboard-title text-center mb-5">Open Play Sessions</h1>
        <div class="row g-4">
            <?php while($row = sqlsrv_fetch_array($result)) { 
                $sid = $row['SID']; $title = $row['TITLE']; $sdate = date_format($row['SDATE'], 'M d, Y'); $stime = date_format($row['STIME'], 'h:i A'); $price = $row['PRICE']; $maxs = $row['MAXS']; $joined = $row['JOINED']; $cname = $row['CNAME']; $vname = $row['VNAME']; $vloc = $row['VLOC'];
                
                if($joined >= $maxs) { $btn_text = "Session Full"; $btn_class = "btn-secondary"; $btn_disabled = "disabled"; } 
                else { $btn_text = "Join Session"; $btn_class = "btn-green"; $btn_disabled = ""; }
                
                $sql_players = "SELECT p.first_name AS FNAME, opp.slots_booked AS SLOTS FROM OPEN_PLAY_PARTICIPANTS opp INNER JOIN PROFILES p ON opp.player_id = p.user_id WHERE opp.session_id = '$sid'";
                $result_players = sqlsrv_query($connect, $sql_players);
                $player_list = "";

                if($result_players) {
                    while($player = sqlsrv_fetch_array($result_players)) {

                        $player_list = $player_list . "<li>" . htmlspecialchars($player['FNAME']) . " (" . $player['SLOTS'] . " slot/s)</li>";

                    }

                    if($player_list == "") {
                        $player_list = "<li>No one yet. Be the first!</li>";
                    }
                }
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card h-100">
                    <div class="open-play-card-header"><?php echo htmlspecialchars($title); ?></div>
                    <div class="dashboard-body d-flex flex-column">
                        <h5 class="text-dark-green text-bold"><?php echo htmlspecialchars($cname); ?></h5>
                        <p class="text-grey mb-3"><?php echo htmlspecialchars($vname); ?> - <?php echo htmlspecialchars($vloc); ?></p>
                        <p class="mb-1"><strong>Date:</strong> <?php echo $sdate; ?></p>
                        <p class="mb-1"><strong>Time:</strong> <?php echo $stime; ?></p>
                        <p class="mb-1"><strong>Price:</strong> ₱<?php echo $price; ?></p>
                        <p class="mb-4"><strong>Slots:</strong> <?php echo $joined; ?> / <?php echo $maxs; ?> filled</p>
                        <hr>
                        <p class="text-dark-green text-bold mb-1">Who's playing:</p>
                        <ul class="roster-list mb-4" style="flex-grow: 1;"><?php echo $player_list; ?></ul>
                        <a href="join_open_play.php?id=<?php echo $sid; ?>" class="btn <?php echo $btn_class; ?> w-100 <?php echo $btn_disabled; ?> mt-auto"><?php echo $btn_text; ?></a>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</body>
</html>
