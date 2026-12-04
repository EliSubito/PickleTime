<?php

session_start();

$serverName="LAPTOP-DPDSNT1N\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"PickleTime",
    "Uid"=>"",
    "PWD"=>""
];

$connect=sqlsrv_connect($serverName, $connectionOptions);


// SEARCH COURTS

if (isset($_GET['location'])) {
    $location=$_GET['location'];
} else {
    $location="";
}

if (isset($_GET['court_name'])) {
    $court_name=$_GET['court_name'];
} else {
    $court_name="";
}

$searched=false;
$count=0;

if ($location != '' || $court_name != '') {
    $searched=true;
}

if ($searched == true) {

    if ($location != '' && $court_name != '') {

        $sql="SELECT c.court_id AS COURTID, c.court_name AS COURTTNAME, c.hourly_rate AS RATE, c.court_pic AS PIC, v.venue_name AS VENUENAME, v.location AS LOCATION
        FROM COURTS c
        INNER JOIN VENUES v ON c.venue_id = v.venue_id
        WHERE v.location = '$location'
        AND (c.court_name LIKE '%$court_name%' OR v.venue_name LIKE '%$court_name%')";

    } else if ($location != '') {

        $sql="SELECT c.court_id AS COURTID, c.court_name AS COURTTNAME, c.hourly_rate AS RATE, c.court_pic AS PIC, v.venue_name AS VENUENAME, v.location AS LOCATION
        FROM COURTS c
        INNER JOIN VENUES v ON c.venue_id = v.venue_id
        WHERE v.location = '$location'";

    } else {

        $sql="SELECT c.court_id AS COURTID, c.court_name AS COURTTNAME, c.hourly_rate AS RATE, c.court_pic AS PIC, v.venue_name AS VENUENAME, v.location AS LOCATION
        FROM COURTS c
        INNER JOIN VENUES v ON c.venue_id = v.venue_id
        WHERE c.court_name LIKE '%$court_name%' OR v.venue_name LIKE '%$court_name%'";

    }

    $results=sqlsrv_query($connect, $sql);

    if ($results == false) {
        die("<pre>" . print_r(sqlsrv_errors(), true) . "</pre>");
    } else {
        if (sqlsrv_has_rows($results)) {
            $count=1;
        }
    }
}


// GREET CARD

$greet_name="";
$greet_pic="images/pickletime_icon.png";
$greet_skill="";
$greet_prefer="";

if (isset($_SESSION['user_id'])) {

    $uid=$_SESSION['user_id'];

    $sql="SELECT first_name AS FNAME, profile_pic AS PIC, skill_lvl AS SKILL, prefer AS PREFER FROM PROFILES WHERE user_id = '$uid'";

    $res_greet=sqlsrv_query($connect, $sql);

    if ($res_greet == false) {
        die("<pre>" . print_r(sqlsrv_errors(), true) . "</pre>");
    } else {

        $row_greet=sqlsrv_fetch_array($res_greet);

        if ($row_greet) {

            $greet_name=$row_greet['FNAME'];
            $greet_skill=$row_greet['SKILL'];

            if ($row_greet['PIC'] != "") {
                $greet_pic=$row_greet['PIC'];
            }

            if ($row_greet['PREFER'] != "") {
                $greet_prefer=$row_greet['PREFER'];
            } else {
                $greet_prefer="Not set";
            }
        }
    }
}

$sql_featured = "SELECT TOP 2 c.court_id AS CID, c.court_name AS CNAME, c.hourly_rate AS RATE, c.court_pic AS CPIC, v.venue_name AS VNAME, v.location AS VLOC 
                 FROM COURTS c 
                 INNER JOIN VENUES v ON c.venue_id = v.venue_id 
                 ORDER BY c.court_id DESC";
$result_featured = sqlsrv_query($connect, $sql_featured);

?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>PickleTime</title>

        <!-- GOOGLE FONTS -->
        <link href="https://fonts.googleapis.com/css2?family=Righteous&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- BOOTSTRAP -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet"
            integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
            crossorigin="anonymous">
        <!-- (for icons) -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

        <link href="style.css" rel="stylesheet">
    </head>

    <body>
        <!-- NAVBAR -->
         <header class="sticky-top">
            <nav class="navbar navbar-expand-lg custom-navbar navbar-dark">
                <div class="container">
                    <!-- TITLE PART OF NAVBAR -->
                    <a class="navbar-brand d-flex align-items-center" href="#home">
                    <img src="images/pickletime_icon.png"
                    alt="PickleTime Logo"
                    class="logo me-2">
                    PickleTime
                    </a>

                    <!-- NAVBAR WHEN MOBILE USED -->
                     <button class="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#navbar-items"
                        aria-controls="navbar-items"
                        aria-expanded="false"
                        aria-label="Toggle navigation">

                        <span class="navbar-toggler-icon"></span>
                    </button>



                    <!-- NAVBAR LINKS -->
                    <div class="collapse navbar-collapse" id="navbar-items">

                        <ul class="navbar-nav ms-auto">

                            <li class="nav-item">
                                <a class="nav-link" href="#courts">Courts</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#open-play">Open Play</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#about">About</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#how">How It Works</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#contact">Contact</a>
                            </li>

                            
                            <?php if (isset($_SESSION['user_id'])) { ?>
                                <!-- IF LOGGED IN IS MANAGER -->
                                
                                <!-- MANAGER DASHBOARD LINK -->

                                <?php if ($_SESSION['role'] == 'Manager') { ?>

                                    <li class="nav-item">
                                        <a class="nav-link" href="manager_dashboard.php">
                                            Manager Dashboard
                                        </a>
                                    </li>

                                <?php } ?>


                                <!-- GENERAL DASHBOARD LINK -->

                                <li class="nav-item">
                                    <a class="nav-link" href="player_dashboard.php">
                                        My Dashboard
                                    </a>
                                </li>


                                <!-- LOGOUT -->

                                <li class="nav-item">
                                    <a class="nav-link" href="logout.php">
                                        Log Out
                                    </a>
                                </li>

                            <?php } else { ?>
                                
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#login-modal">Log In</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#signup-modal">Sign Up</a>
                                </li>

                            <?php } ?>

                        </ul>

                    </div>

                </div>
            </nav>
        </header>

        <section class="introduction" id="home">
            
            <div class="container hero-container">
                <?php if (isset($_SESSION['user_id'])) { ?>
                    <!-- GREETING CARD -->
                    <div class="greeting-wrapper">
                        <div class="greeting-card">
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?php echo $greet_pic; ?>" class="greeting-pic">
                                <div>
                                    <h3 class="greeting-name">
                                        Hi, <?php echo htmlspecialchars($greet_name); ?>!
                                    </h3>
                                    <span class="greeting-skill"><?php echo $greet_skill; ?> Player</span>
                                </div>
                            </div>
                            <p class="greeting-prefer">
                                <strong>Preferred Sports:</strong> <?php echo $greet_prefer; ?>
                            </p>
                            <a href="#courts" class="btn signup-btn w-100">Find a Court</a>
                        </div>
                    </div>
                <?php } ?>

                <!-- HERO TEXT -->
                <div class="intro">
                    <div class="intro-quote">
                        <h1>Your Game.</h1>
                        <h1>Your Court.</h1>
                        <h1>Your Time.</h1>
                    </div>

                    <h2>It's PickleTime!</h2>

                    <p>
                        Discover pickleball courts 
                        within Cavite area, book your next game, and 
                        join open play sessions. Your next match starts here!
                    </p>

                    <div class="intro-btn">
                        <?php if (!isset($_SESSION['user_id'])) { ?>
                            <button type="button" class="btn signup-btn" data-bs-toggle="modal" data-bs-target="#signup-modal">
                                Sign Up Now
                            </button>
                            <button type="button" class="btn login-btn" data-bs-toggle="modal" data-bs-target="#login-modal">
                                Log In
                            </button>
                        <?php } ?>
                    </div>
                </div>
            </div>

        </section>


        <main class="main">

            <!-- COURTS -->
            <section class="courts-section">
                <div class="container-fluid">

                    <div class="row g-4">

                        <!-- FEATURED -->

                        <div class="col-lg-6">
                            <div class="featured" id="courts">
                                <h1>Featured Courts</h1>
                                <div class="row g-4 mt-2">

                                    <?php 
                                    while($f = sqlsrv_fetch_array($result_featured)) {
                                        $fcid = $f['CID'];
                                        $fcname = $f['CNAME'];
                                        $frate = $f['RATE'];
                                        $fpic = $f['CPIC'];
                                        $fvname = $f['VNAME'];
                                        $fvloc = $f['VLOC'];

                                        if ($fpic == '') { 
                                            $fpic = 'images/pickletime_icon.png'; 
                                        }

                                        echo '
                                        <div class="col-md-6">
                                            <div class="court-card">
                                                <img src="'.$fpic.'" class="court-card-img" alt="Court Image">
                                                <div class="court-card-body">
                                                    <h5>'.$fcname.'</h5>
                                                    <p>'.$fvname.' - '.$fvloc.'</p>
                                                    <p><strong>₱'.$frate.' / hour</strong></p>
                                                    <a href="court_details.php?id='.$fcid.'" class="btn court-view-btn w-100 mt-2">
                                                        View Court
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        ';
                                    }
                                    ?>

                                </div>
                            </div>
                        </div>

                        <!-- FIND COURTS -->

                        <div class="col-lg-6">

                            <div class="find-court" id="find-courts">
                                <div class="find-container">

                                    <div class="find-text">

                                        <h1>Find Your Court</h1>

                                        <p>
                                            Discover pickleball courts around Cavite
                                            and find your next place to play.
                                        </p>

                                    </div>

                                    <!-- SEARCHBAR -->

                                    <div class="search-container">

                                        <form class="court-search" method="GET" action="index.php#courts">

                                            <div class="row g-3 align-items-end">

                                                <!-- AVAILABLE LOCS -->

                                                <div class="col-md-4">

                                                    <label for="location" class="form-label">
                                                        Location
                                                    </label>

                                                    <select class="form-select" id="location" name="location">

                                                    <option value="" <?php if($location == '') echo 'selected'; ?>>
                                                        All Cavite
                                                    </option>

                                                        <option value="Imus" <?php if($location=='Imus') 
                                                            echo 'selected'; ?>>
                                                            Imus
                                                        </option>

                                                        <option value="Dasmariñas" <?php if($location=='Dasmariñas') 
                                                            echo 'selected'; ?>>
                                                            Dasmariñas
                                                        </option>

                                                        <option value="Bacoor" <?php if($location=='Bacoor') 
                                                            echo 'selected'; ?>>
                                                            Bacoor
                                                        </option>

                                                        <option value="General Trias" <?php if($location=='General Trias') 
                                                            echo 'selected'; ?>>
                                                            General Trias
                                                        </option>

                                                        <option value="Kawit" <?php if($location=='Kawit') 
                                                            echo 'selected'; ?>>
                                                            Kawit
                                                        </option>

                                                        <option value="Other Cavite Areas" <?php if($location=='Other Cavite Areas') 
                                                            echo 'selected'; ?>>
                                                            Other Cavite Areas
                                                        </option>

                                                    </select>

                                                </div>

                                                <!-- SEARCHING FOR LOCS -->

                                                <div class="col-md-4">

                                                    <label for="court-name" class="form-label">
                                                        Court Name
                                                    </label>

                                                    <input type="search"
                                                        class="form-control"
                                                        id="court-name"
                                                        name="court_name"
                                                        placeholder="Enter court or venue name"
                                                        value="<?php echo $court_name; ?>">

                                                </div>

                                                <div class="col-md-4">

                                                    <button type="submit" class="btn search-btn w-100">
                                                        <i class="bi bi-search"></i> Search Courts
                                                    </button>

                                                </div>

                                                <!-- SEARCH RESULTS -->

                                                <div class="court-results">


                                                    <div class="row g-4">

                                                        <?php

                                                        if (!$searched) {

                                                        ?>

                                                            <div class="col-12">

                                                                <div class="no-results">

                                                                    <i class="bi bi-geo-alt"></i>

                                                                    <h5>Find Your Next Court</h5>

                                                                    <p>
                                                                        Select a location or enter a court name
                                                                        to discover available venues.
                                                                    </p>

                                                                </div>

                                                            </div>

                                                        <?php

                                                        } elseif ($count == 0) {

                                                        ?>

                                                            <div class="col-12">

                                                                <div class="no-results">

                                                                    <i class="bi bi-geo-alt"></i>

                                                                    <h5>No Courts Found</h5>

                                                                    <p>
                                                                        No courts matched your search.
                                                                        Try another location or court name.
                                                                    </p>

                                                                </div>

                                                            </div>

                                                        <?php

                                                        } else {

                                                            while($rows = sqlsrv_fetch_array($results)) {

                                                                $courtid=$rows['COURTID'];
                                                                $cname=$rows['COURTTNAME'];
                                                                $rate=$rows['RATE'];
                                                                $pic=$rows['PIC'];
                                                                $vname=$rows['VENUENAME'];
                                                                $loc=$rows['LOCATION'];

                                                                if ($pic == '') {
                                                                    $pic='images/pickletime_icon.png';
                                                                }

                                                                echo '

                                                                <div class="col-md-6 col-lg-4">

                                                                    <div class="court-card">

                                                                        <img src="'.$pic.'" class="court-card-img" alt="Court Image">

                                                                        <div class="court-card-body">

                                                                            <h5>'.$cname.'</h5>

                                                                            <p>'.$vname.' - '.$loc.'</p>

                                                                            <p><strong>₱'.$rate.' / hour</strong></p>

                                                                            <a href="court_details.php?id='.$courtid.'" class="btn court-view-btn">
                                                                                View Court
                                                                            </a>

                                                                        </div>

                                                                    </div>

                                                                </div>

                                                                ';

                                                            }

                                                        }

                                                        ?>

                                                    </div>

                                                </div>

                                            </div>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>
            </section>

            <!-- OPEN PLAY -->
            <section class="open-play" id="open-play">

                <div class="open-play-container">
                    <div class="open-play-text">
                        <h1>Open Play</h1>

                        <p>
                            Looking for someone to play with?
                            Join open play sessions and enjoy the game
                            with other pickleball enthusiasts!
                        </p>
                    </div>

                    <div class="open-play-content">

                        <div class="open-play-info">

                            <h2>Find Your Next Game!</h2>

                            <p>
                                Explore available open play sessions,
                                meet new players, and enjoy friendly matches
                                at your preferred courts.
                            </p>

                            <?php
                            if (isset($_SESSION['user_id'])) {
                            ?>

                                <a href="open_play.php" class="btn open-play-btn">
                                    Explore Open Play
                                </a>

                            <?php
                            } else {
                            ?>

                                <a href="#home" class="btn open-play-btn">
                                    Explore Open Play
                                </a>

                            <?php
                            }
                            ?>

                        </div>

                        <div class="open-play-img">

                            <img src="images\openplay.jpg"
                                alt="Players enjoying a pickleball game">

                        </div>

                    </div>
                </div>

                

            </section>

            <!-- ABOUT -->

            <section class="about" id="about">
                <div class="about-container">

                    <div class="about-text">

                        <h1>About PickleTime</h1>

                        <p>
                            PickleTime makes discovering and booking pickleball
                            courts easier. Whether you're looking for a private
                            court or an open play session, our platform helps
                            you find opportunities to enjoy the game.
                        </p>

                    </div>

                </div>
            </section>

            <!-- HOW IT WORKS -->
            <section class="how" id="how">

                <div class="how-container">

                    <div class="how-text">

                        <h1>How It Works</h1>

                        <p>
                            Getting your next pickleball game started is simple!
                        </p>

                    </div>

                    <h1>For Players</h1>

                    <div class="row g-4 how-card-row">


                        <div class="col-md-4">

                            <div class="how-card">

                                <h2>1</h2>

                                <h4>Find a Court</h4>

                                <p>
                                    Browse available courts and discover
                                    venues near your preferred location.
                                </p>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="how-card">

                                <h2>2</h2>

                                <h4>Book or Join</h4>

                                <p>
                                    Reserve a private court or join an
                                    available open play session.
                                </p>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="how-card">

                                <h2>3</h2>

                                <h4>Enjoy the Game</h4>

                                <p>
                                    Get ready to play, meet other players,
                                    and enjoy your pickleball experience.
                                </p>

                            </div>

                        </div>

                    </div>

                    <h1>For Managers</h1>

                        <div class="row g-4">


                            <div class="col-md-4">

                                <div class="how-card">

                                    <h2>1</h2>

                                    <h4>List Your Court</h4>

                                    <p>
                                        Register your venue and showcase your courts
                                        to players searching for places to play nearby.
                                    </p>

                                </div>

                            </div>


                            <div class="col-md-4">

                                <div class="how-card">

                                    <h2>2</h2>

                                    <h4>Manage Bookings</h4>

                                    <p>
                                        Set availability, approve reservations, and
                                        oversee your schedule from a single dashboard.
                                    </p>

                                </div>

                            </div>

                            <div class="col-md-4">

                                <div class="how-card">

                                    <h2>3</h2>

                                    <h4>Grow Your Business</h4>

                                    <p>
                                        Reach more players, track your performance,
                                        and maximize revenue for your facility.
                                    </p>

                                </div>

                            </div>

                        </div>

                </div>

            </section>

        </main>

        <footer class="footer">
            <!-- CONTACT US -->
             <section class="contact" id="contact">

                <div class="contact-container">

                    <div class="contact-text">

                        <h1>Contact Us</h1>

                        <p>
                            Have any questions or need assistance?
                            We'd be happy to hear from you!
                        </p>

                    </div>

                    <div class="contact-form-container">

                        <form action="submit_contact.php" method="POST">

                            <div class="mb-3">

                                <label class="form-label">Name</label>

                                <input type="text"
                                    name="name"
                                    class="form-control"
                                    placeholder="Enter your name"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">Email</label>

                                <input type="email"
                                    name="email"
                                    class="form-control"
                                    placeholder="Enter your email"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">Message</label>

                                <textarea class="form-control"
                                    name="message"
                                    rows="5"
                                    placeholder="Write your message here"
                                    required></textarea>

                            </div>

                            <button type="submit" class="btn contact-btn">
                                Send Message
                            </button>

                        </form>

                    </div>

                </div>

            </section>
        </footer>


        <!-- MODALS FOR SIGNIN/LOGIN -->

        <!-- SIGN UP MODAL -->
        <div class="modal fade" id="signup-modal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Create an Account</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="signup.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="pwd" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Skill Level</label>
                                <select name="skill_lvl" class="form-select">
                                    <option value="Beginner">Beginner</option>
                                    <option value="Intermediate">Intermediate</option>
                                    <option value="Advanced">Advanced</option>
                                    <option value="Pro">Pro</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Short Bio</label>
                                <textarea name="bio" class="form-control" rows="2"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Preferred Sports</label>
                                <input type="text" name="prefer" class="form-control" placeholder="e.g., Pickleball, Tennis">
                            </div>

                            <div class="mb-3">
                                <label for="contact" class="form-label">Contact Number</label>
                                <input type="text" class="form-control" name="contact" id="contact"
                                    placeholder="Enter your contact number">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">I am a:</label>
                                <select name="role" class="form-select" required>
                                    <option value="Player">Player</option>
                                    <option value="Manager">Manager / Venue Owner</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Profile Picture</label>
                                <input type="file" name="pic" class="form-control" accept="image/*">
                            </div>

                            <button type="submit" class="btn signup-btn w-100">
                                Create Account
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- LOG IN MODAL -->
        <div class="modal fade" id="login-modal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Welcome Back!</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="login.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="pwd" class="form-control" required> <!-- Changed to pwd -->
                            </div>

                            <button type="submit" class="btn signup-btn w-100">
                                Log In
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>


        <!-- BOOTSTRAP JS -->

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
            crossorigin="anonymous"></script>
    </body>
</html>