<?php
/**
 * Générateur de licences autonome
 * 
 * Ce script permet de générer facilement des licences et de les enregistrer
 * directement dans le fichier de licences.
 */

// Configuration de base
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/html; charset=utf-8');

// Paramètres de licence à modifier selon vos besoins
$config = [
    'defaultClient' => 'Client',
    'defaultEmail' => 'client@example.com',
    'defaultExpiry' => 365, // jours
    'licenseFile' => __DIR__ . '/data/licenses.json',
    'prefix' => 'AMELI'
];

// Fonction pour générer une clé de licence
function generateLicenseKey($prefix = 'AMELI') {
    $parts = [];
    
    // Générer 3 parties de 4 caractères
    for ($i = 0; $i < 3; $i++) {
        $part = '';
        for ($j = 0; $j < 4; $j++) {
            $part .= strtoupper(substr('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', mt_rand(0, 35), 1));
        }
        $parts[] = $part;
    }
    
    return $prefix . '-' . implode('-', $parts);
}

// Fonction pour charger les licences existantes
function loadLicenses($licenseFile) {
    // Vérifier si le fichier existe
    if (!file_exists($licenseFile)) {
        // Créer un fichier vide
        $directory = dirname($licenseFile);
        if (!is_dir($directory)) {
            if (!mkdir($directory, 0777, true)) {
                echo "<div class='error'>Erreur: Impossible de créer le répertoire $directory</div>";
                return [];
            }
        }
        file_put_contents($licenseFile, '{}');
        return [];
    }
    
    // Lire le fichier
    $content = file_get_contents($licenseFile);
    if ($content === false) {
        echo "<div class='error'>Erreur: Impossible de lire le fichier $licenseFile</div>";
        return [];
    }
    
    // Décoder le JSON
    $licenses = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "<div class='error'>Erreur JSON: " . json_last_error_msg() . "</div>";
        return [];
    }
    
    return is_array($licenses) ? $licenses : [];
}

// Fonction pour sauvegarder les licences
function saveLicenses($licenses, $licenseFile) {
    // Vérifier si le répertoire existe
    $directory = dirname($licenseFile);
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0777, true)) {
            echo "<div class='error'>Erreur: Impossible de créer le répertoire $directory</div>";
            return false;
        }
    }
    
    // Vérifier si le répertoire est accessible en écriture
    if (!is_writable($directory)) {
        echo "<div class='error'>Erreur: Le répertoire $directory n'est pas accessible en écriture</div>";
        // Essayer de modifier les permissions
        chmod($directory, 0777);
        if (!is_writable($directory)) {
            return false;
        }
    }
    
    // Sauvegarder le fichier
    $json = json_encode($licenses, JSON_PRETTY_PRINT);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "<div class='error'>Erreur d'encodage JSON: " . json_last_error_msg() . "</div>";
        return false;
    }
    
    $result = file_put_contents($licenseFile, $json);
    if ($result === false) {
        echo "<div class='error'>Erreur: Impossible d'écrire dans le fichier $licenseFile</div>";
        return false;
    }
    
    return true;
}

// Fonction pour créer une nouvelle licence
function createLicense($client, $email, $expiryDays, $prefix, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    
    // Générer une clé de licence unique
    $licenseKey = generateLicenseKey($prefix);
    
    // Vérifier si la licence existe déjà
    while (isset($licenses[$licenseKey])) {
        $licenseKey = generateLicenseKey($prefix);
    }
    
    // Créer la nouvelle licence
    $licenses[$licenseKey] = [
        'status' => 'active',
        'client' => $client,
        'email' => $email,
        'created' => date('Y-m-d H:i:s'),
        'expires' => date('Y-m-d H:i:s', strtotime("+$expiryDays days")),
        'domains' => ['*'],
        'ips' => ['*'],
        'last_check' => null,
        'check_count' => 0
    ];
    
    // Sauvegarder les licences
    if (saveLicenses($licenses, $licenseFile)) {
        return [
            'status' => 'success',
            'license' => $licenseKey,
            'message' => 'Licence créée avec succès'
        ];
    } else {
        return [
            'status' => 'error',
            'message' => 'Erreur lors de la création de la licence'
        ];
    }
}

// Traitement des formulaires
$message = '';
$newLicense = '';
$licensesList = [];

// Charger les licences existantes
$licensesList = loadLicenses($config['licenseFile']);

// Traitement de la création de licence
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $client = isset($_POST['client']) ? $_POST['client'] : $config['defaultClient'];
    $email = isset($_POST['email']) ? $_POST['email'] : $config['defaultEmail'];
    $expiryDays = isset($_POST['expiry']) ? (int)$_POST['expiry'] : $config['defaultExpiry'];
    
    $result = createLicense($client, $email, $expiryDays, $config['prefix'], $config['licenseFile']);
    
    if ($result['status'] === 'success') {
        $message = '<div class="success">Licence créée avec succès: ' . $result['license'] . '</div>';
        $newLicense = $result['license'];
    } else {
        $message = '<div class="error">Erreur: ' . $result['message'] . '</div>';
    }
    
    // Recharger la liste des licences
    $licensesList = loadLicenses($config['licenseFile']);
}

// Affichage de la page
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générateur de Licences</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f9f9f9;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0062af;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background-color: #f5f5f5;
            border-radius: 5px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="email"],
        input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button {
            background-color: #0062af;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background-color: #004c87;
        }
        .success {
            padding: 10px;
            background-color: #d4edda;
            color: #155724;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error {
            padding: 10px;
            background-color: #f8d7da;
            color: #721c24;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .license-card {
            background-color: #e9f7fd;
            border: 1px solid #0062af;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            position: relative;
        }
        .license-card h3 {
            margin-top: 0;
            color: #0062af;
        }
        .license-key {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            padding: 10px;
            background-color: #fff;
            border: 1px dashed #0062af;
            margin: 10px 0;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #0062af;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .copy-btn {
            cursor: pointer;
            color: #0062af;
            font-weight: bold;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-expired {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Générateur de Licences</h1>
        
        <?php echo $message; ?>
        
        <?php if ($newLicense): ?>
        <div class="license-card">
            <h3>Nouvelle Licence Créée</h3>
            <div class="license-key" id="new-license"><?php echo htmlspecialchars($newLicense); ?></div>
            <button onclick="copyToClipboard('new-license')">Copier</button>
        </div>
        <?php endif; ?>
        
        <div class="form-section">
            <h2>Créer une Licence</h2>
            <form method="post" action="">
                <div class="form-group">
                    <label for="client">Nom du Client</label>
                    <input type="text" id="client" name="client" value="<?php echo htmlspecialchars($config['defaultClient']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($config['defaultEmail']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="expiry">Durée de validité (jours)</label>
                    <input type="number" id="expiry" name="expiry" value="<?php echo htmlspecialchars($config['defaultExpiry']); ?>" min="1" required>
                </div>
                
                <button type="submit" name="create">Créer une Licence</button>
            </form>
        </div>
        
        <div class="form-section">
            <h2>Licences Existantes</h2>
            
            <?php if (empty($licensesList)): ?>
                <p>Aucune licence n'a été créée.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Clé de Licence</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Date de Création</th>
                            <th>Date d'Expiration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($licensesList as $key => $license): ?>
                            <tr>
                                <td>
                                    <span class="license-key-text" id="license-<?php echo md5($key); ?>"><?php echo htmlspecialchars($key); ?></span>
                                    <span class="copy-btn" onclick="copyToClipboard('license-<?php echo md5($key); ?>')" title="Copier">📋</span>
                                </td>
                                <td><?php echo htmlspecialchars($license['client']); ?></td>
                                <td>
                                    <?php 
                                        $statusClass = '';
                                        switch ($license['status']) {
                                            case 'active':
                                                $statusClass = 'status-active';
                                                break;
                                            case 'inactive':
                                                $statusClass = 'status-inactive';
                                                break;
                                            case 'expired':
                                                $statusClass = 'status-expired';
                                                break;
                                        }
                                    ?>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($license['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($license['created']); ?></td>
                                <td><?php echo htmlspecialchars($license['expires']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            
            alert('Clé de licence copiée dans le presse-papiers: ' + text);
        }
    </script>
</body>
</html> 