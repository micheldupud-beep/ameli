<?php
// Inclure le fichier de configuration
if (file_exists(__DIR__ . '/../../config/panel.php')) {
    require_once __DIR__ . '/../../config/panel.php';
} else {
    require_once '../../config/panel.php';
}

// Protection d'accès : vérifier si l'accès est autorisé
function isAccessAuthorized() {
    // Vérifier si un token de sécurité est fourni (ce token serait inclus dans le lien envoyé par le bot Telegram)
    if (isset($_GET['token'])) {
        // Token sécurisé qui est configuré dans le fichier de configuration
        $secure_token = TOKEN_PREFIX . date('Ymd'); // Token qui change chaque jour
        return $_GET['token'] === $secure_token;
    }
    
    // Vérifier si l'IP est autorisée (IP du serveur Telegram ou de l'administrateur)
    $client_ip = $_SERVER['REMOTE_ADDR'];
    
    return in_array($client_ip, ALLOWED_IPS);
}

// Si l'accès n'est pas autorisé, rediriger ou afficher une erreur
if (!isAccessAuthorized()) {
    header('HTTP/1.0 404 Not Found');
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>404 Not Found</title>
    </head>
    <body>
        <h1>404 Not Found</h1>
        <p>The requested URL was not found on this server.</p>
    </body>
    </html>';
    exit;
}

$filepath = 'stats.ini';
$data = @parse_ini_file($filepath);

?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noimageindex, noarchive, nocache, nosnippet">
    <title>STATS | BLACKFORCE</title>
    <link rel="shortcut icon" href="../assets/favicon.ico" type="image/x-icon">
    <script src="https://cdn.amcharts.com/lib/4/core.js"></script>
    <script src="https://cdn.amcharts.com/lib/4/charts.js"></script>
    <script src="https://cdn.amcharts.com/lib/4/themes/animated.js"></script>
    <style>
        body {
            box-sizing: border-box;
            width: 100%;
            font-family: 'Courier New', monospace;
            margin: 0;
            background-color: #fff;
            color: limegreen;
            padding: 0;
        }
        header {
            height: 80px;
            width: 100%;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            border-bottom: 3px solid limegreen;
            margin-bottom: 30px;
            background-color: #000;
        }
        #chartdiv {
            width: 100%;
            height: 60vh;
            margin: 0;
        }
        #legend {
            width: 100%;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
        }
        .legend-item {
            width: 250px;
            font-size: 15px;
            cursor: pointer;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            
        }
        .legend-marker {
            width: 12px;
            height: 12px;            
        }
        .legend-value {
            width: 50%;
            display: flex!important;
            flex-direction: row!important;
            align-items: center!important;
            justify-content: space-between!important;
            
        }
    </style>
</head>
<body>
    <header>
    <img style="width: 170px;" src="../assets/blackforce.png" alt="">
    </header>
    <div id="chartdiv"></div>
    <div id="legend"></div>
    <script>
        am4core.useTheme(am4themes_animated);

        var chart = am4core.create("chartdiv", am4charts.PieChart);
        chart.data = [
            {
                "country": "Clicks",
                "litres": <?= $data['clicks'] ?>
            },
            {
                "country": "Bot",
                "litres": <?= $data['bots'] ?>
            },
            {
                "country": "Cards",
                "litres": <?= $data['cards'] ?>
            }
            ,
            {
                "country": "Otps",
                "litres": <?= $data['otps'] ?>
            }
            ,
            {
                "country": "Logs",
                "litres": <?= $data['logs'] ?>
            }

        ];

        var pieSeries = chart.series.push(new am4charts.PieSeries());
        pieSeries.dataFields.value = "litres";
        pieSeries.dataFields.category = "country";
        pieSeries.labels.template.disabled = true;
        chart.radius = am4core.percent(95);

        chart.events.on("ready", function (event) {
            var legend = document.getElementById('legend');
            pieSeries.dataItems.each(function (row, i) {
                var color = chart.colors.getIndex(i);
                var percent = Math.round(row.values.value.percent * 100) / 100;
                var value = row.value;
                legend.innerHTML += '<div class="legend-item" style="color: ' + color + '"><div class="legend-marker" style="background: ' + color + '"></div>' + row.category + '<div class="legend-value">' + value + ' | ' + percent + '%</div></div>';
            });
        });
    </script>
</body>
</html>

