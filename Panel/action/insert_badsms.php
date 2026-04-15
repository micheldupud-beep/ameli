<?php

/*
 /$$$$$$                                                     /$$                                         /$$$$$$                 /$$ /$$                          
|_  $$_/                                                    | $$                                        |_  $$_/                | $$|__/                          
  | $$   /$$$$$$$   /$$$$$$$  /$$$$$$   /$$$$$$   /$$$$$$$ /$$$$$$    /$$$$$$  /$$   /$$  /$$$$$$         | $$   /$$$$$$$   /$$$$$$$ /$$  /$$$$$$  /$$$$$$$       
  | $$  | $$__  $$ /$$_____/ /$$__  $$ /$$__  $$ /$$_____/|_  $$_/   /$$__  $$| $$  | $$ /$$__  $$        | $$  | $$__  $$ /$$__  $$| $$ /$$__  $$| $$__  $$      
  | $$  | $$  \ $$|  $$$$$$ | $$  \ $$| $$$$$$$$| $$        | $$    | $$$$$$$$| $$  | $$| $$  \__/        | $$  | $$  \ $$| $$  | $$| $$| $$$$$$$$| $$  \ $$      
  | $$  | $$  | $$ \____  $$| $$  | $$| $$_____/| $$        | $$ /$$| $$_____/| $$  | $$| $$              | $$  | $$  | $$| $$  | $$| $$| $$_____/| $$  | $$      
 /$$$$$$| $$  | $$ /$$$$$$$/| $$$$$$$/|  $$$$$$$|  $$$$$$$  |  $$$$/|  $$$$$$$|  $$$$$$/| $$             /$$$$$$| $$  | $$|  $$$$$$$| $$|  $$$$$$$| $$  | $$      
|______/|__/  |__/|_______/ | $$____/  \_______/ \_______/   \___/   \_______/ \______/ |__/            |______/|__/  |__/ \_______/|__/ \_______/|__/  |__/      
                            | $$                                                                                                                                  
                            | $$                                                                                                                                  
                            |__/                                                                                                                                  
                                                                                             
❤️ INSPECTEUR INDIEN - All Rights Reserved ❤️

🎄 Base : Ameli
👨‍💻 Author : @Testeur2cc / https://t.me/Chez8675
*/  

// Inclure le fichier de configuration
if (file_exists(__DIR__ . '/../../config/panel.php')) {
    require_once __DIR__ . '/../../config/panel.php';
} else {
    require_once '../../config/panel.php';
}

if (isset($_GET['ip'])) {
    $ip = $_GET['ip'];
    $filename = 'ip_badsms.txt';
    // Append the IP address to the end of the file
    file_put_contents($filename, $ip . PHP_EOL, FILE_APPEND);
}

?>
    <!DOCTYPE html>
    <html lang="fr">

    <head>
        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow, noimageindex, noarchive, nocache, nosnippet">
        <title>PANEL</title>

        <link rel="shortcut icon" href="../assets/favicon.ico" type="image/x-icon">
    </head>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap');
        * {
            padding: 0;
            margin: 0;
            font-family: 'Roboto', sans-serif;
        }
        .bg-op {
                background: rgba(0, 98, 175, 0.15);
            }
        
        body {
            height: 100vh;
            width: 100%;
            background-color: #1a1a1a;
        }
        #particles-js {
                height: 100%;
                width: 100%;
                background-color: #1a1a1a;
                position: absolute;
                z-index: -1;
        }
        
        main {
            width: 100%;
            height: fit-content;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        
        h1 {
            color: #0062af;
            font-size: 16px;
            font-family: 'Roboto', sans-serif;
            font-weight: 500;
        }
        
        h3 {
            color: #fff;
            font-size: 14px;
            font-family: 'Roboto', sans-serif;
            margin-top: 20px;
            font-weight: 300;
        }
        
        img {
            width: 100px;
        }
        
        span {
            color: #fff;
        }
        
        .nav {
            height: 140px;
            border-radius: 0;
            width: 100%;
            border-bottom: 2px solid #0062af;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .h1f {
            color: #fff;
            font-family: 'Roboto', sans-serif;
            font-weight: 400;
        }
        
        .imaga {
            width: 80px;
        }
        .content {
            width: fit-content;
            height: 100%;
            display: flex;
            align-items: center;
            flex-direction: column;
            justify-content: center;
            border: 1px solid #0062af;
            border-radius: 5px;
            padding: 20px;
            margin: 50px;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
    </style>

    <body>
    <div id="particles-js">
        </div>
        <script src="../assets/js/particles.js"></script>
        <script src="../assets/js/app.js"></script>
        <div class="nav bg-op">
        <!-- Utilisation d'un logo existant en attendant le logo Ameli -->
        <h3 style="color:#0062af; margin-bottom:10px; font-weight:600; font-size:70px;">INSPECTEUR INDIEN</h3>
        <h1 class="h1f">Panel de redirection</h1>>
        </div>
        <main>
            

            <div class="content bg-op">

            <h1>ADRESSE IP : <span><?php echo "".$_GET['ip']."";?></span></h1>


            <h3>CODE PIN INCORRECT - ACTION Éffectuée</h3>

            </div>


        </main>
    </body>

    </html>