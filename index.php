<?php
session_start();
require 'db.php';

$user_name = $_SESSION['user_name'] ?? '';

// --- RSS Feed Integration for Soccer News ---
$newsItems = [];
$rssUrl = 'https://www.espn.com/espn/rss/soccer';

try {
    $rss = simplexml_load_file($rssUrl, 'SimpleXMLElement', LIBXML_NOCDATA);
    if ($rss !== false) {
        foreach ($rss->channel->item as $item) {
            $newsItems[] = [
                'title' => (string)$item->title,
                'description' => (string)$item->description,
                'url' => (string)$item->link,
                'pubDate' => (string)$item->pubDate
            ];
        }
        // First 5 news for ticker, 3 for main articles
        $tickerNewsItems = array_slice($newsItems, 0, 5);
        $articleNewsItems = array_slice($newsItems, 0, 3);
    }
} catch(Exception $e) {
    $tickerNewsItems = [];
    $articleNewsItems = [];
}

// --- Featured Events ---
$stmt = $pdo->query("SELECT id, name, event_date FROM events ORDER BY event_date ASC LIMIT 6");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Online Stadium Booking - Home</title>
<style>
/* Reset and basics */
body { margin:0; font-family: Arial, sans-serif; background:#f4f4f4; }
header { background:#007bff; color:white; padding:15px 0; text-align:center; }
nav a { color:white; margin:0 15px; text-decoration:none; font-weight:bold; }
nav a:hover { text-decoration: underline; }

/* Hero with ticker */
.hero {
    position: relative;
    height:200px;
    background:#333;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    font-size:36px;
    font-weight:bold;
    text-shadow:2px 2px 5px rgba(0,0,0,0.7);
    overflow:hidden;
    flex-direction: column;
}

/* News ticker inside hero */
.ticker-text {
    width:100%;
    overflow:hidden;
    margin-top:10px;
    background:#ffcc00;
    color:#000;
    font-weight:bold;
    white-space: nowrap;
    padding:5px 0;
}

.ticker-wrapper {
    display:inline-block;
    padding-left:100%; /* start outside of screen */
    animation: tickerScroll 20s linear infinite;
}

.ticker-wrapper:hover { animation-play-state: paused; } /* pause on hover */

.ticker-item { display:inline-block; margin-right:50px; }

.ticker-item a { text-decoration:none; color:#000; }
.ticker-item a:hover { text-decoration:underline; }

@keyframes tickerScroll {
    0% { transform: translateX(0); }
    100% { transform: translateX(-100%); }
}

/* Container */
.container { width:90%; max-width:1200px; margin:20px auto; }

h2 { color:#007bff; margin-bottom:10px; }

/* News & Events Cards */
.news, .events { display:flex; flex-wrap: wrap; gap:20px; }

.news-item, .event-item {
    background:white; padding:15px; border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,0.1); flex:1 1 300px;
}

.news-item h3, .event-item h3 { margin-top:0; }

.btn { display:inline-block; padding:8px 15px; background:#007bff; color:white; border-radius:5px; text-decoration:none; }
.btn:hover { background:#0056b3; }

footer { background:#333; color:white; padding:20px 0; text-align:center; margin-top:40px; }
footer a { color:#ffcc00; text-decoration:none; margin:0 10px; }
footer a:hover { text-decoration: underline; }
</style>
</head>
<body>

<header>
<nav>
    <a href="index.php">Home</a>
    <a href="events.php">Events</a>
    <a href="about.php">About Us</a>
    <a href="contact.php">Contact Us</a>
    <?php if($user_name): ?>
        <a href="dashboard.php">Dashboard (<?= htmlspecialchars($user_name) ?>)</a>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</nav>
</header>

<div class="hero">
    Welcome to Nepal's Online Stadium Booking!
    <div class="ticker-text">
        <div class="ticker-wrapper">
            <?php foreach($tickerNewsItems as $article): ?>
                <span class="ticker-item">
                    <a href="<?= htmlspecialchars($article['url']) ?>" target="_blank"><?= htmlspecialchars($article['title']) ?></a>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="container">

<h2>Latest Football Articles</h2>
<div class="news">
    <?php if(!empty($articleNewsItems)): ?>
        <?php foreach($articleNewsItems as $article): ?>
            <div class="news-item">
                <h3>
                    <a href="<?= htmlspecialchars($article['url']) ?>" target="_blank"><?= htmlspecialchars($article['title']) ?></a>
                </h3>
                <p><?= htmlspecialchars($article['description']) ?></p>
                <small><?= date('d M Y', strtotime($article['pubDate'])) ?></small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No news available at the moment.</p>
    <?php endif; ?>
</div>

<h2>Featured Events</h2>
<div class="events">
    <?php foreach($events as $event): ?>
        <div class="event-item">
            <h3><?= htmlspecialchars($event['name']) ?></h3>
            <p><strong>Date:</strong> <?= htmlspecialchars($event['event_date']) ?></p>
            <!-- Use placeholder for now to avoid 404 -->
            <a class="btn" href="events.php?id=<?= $event['id'] ?>">Book Now</a>
        </div>
    <?php endforeach; ?>
</div>

</div>

<footer>
&copy; <?= date('Y') ?> Online Stadium Booking. All rights reserved.<br>
<a href="index.php">Home</a> | 
<a href="events.php">Events</a> | 
<a href="about.php">About Us</a> | 
<a href="contact.php">Contact Us</a><br>
<span>Video/Photo Demo Section Coming Soon!</span>
</footer>

</body>
</html>
