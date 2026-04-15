<?php
/**
 * Panneau d'administration des licences
 * 
 * Interface pour gérer les licences à distance
 * ATTENTION : Ce script doit être protégé par un mot de passe et idéalement par HTTPS
 */

// Activer l'affichage des erreurs pour faciliter le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Vérification de la session d'authentification
session_start();
$isLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Initialiser ou régénérer le jeton CSRF si nécessaire
if (!isset($_SESSION['csrf_token']) || isset($_POST['create_license'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Configuration
define('ADMIN_PASSWORD', 'admin123456'); // Doit être identique à celui dans verify.php
define('LICENSE_FILE', __DIR__ . '/data/licenses.json'); // Chemin direct vers le fichier de licences
define('LICENSE_PREFIX', 'AMELI'); // Préfixe pour les licences

// Initialiser le fichier de licences si nécessaire
function initLicenseFile() {
    $licenseFile = LICENSE_FILE;
    $directory = dirname($licenseFile);
    
    // Créer le répertoire s'il n'existe pas
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0777, true)) {
            echo "Erreur: Impossible de créer le répertoire $directory";
            return false;
        }
    }
    
    // Créer le fichier s'il n'existe pas
    if (!file_exists($licenseFile)) {
        if (file_put_contents($licenseFile, '{}') === false) {
            echo "Erreur: Impossible de créer le fichier $licenseFile";
            return false;
        }
    }
    
    return true;
}

// Initialiser le fichier au démarrage
initLicenseFile();

// Traitement de la connexion
if (isset($_POST['login']) && isset($_POST['password'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Mot de passe incorrect';
    }
}

// Traitement de la déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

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
                return ['status' => 'error', 'message' => "Erreur: Impossible de créer le répertoire $directory"];
            }
        }
        file_put_contents($licenseFile, '{}');
        return [];
    }
    
    // Lire le fichier
    $content = file_get_contents($licenseFile);
    if ($content === false) {
        return ['status' => 'error', 'message' => "Erreur: Impossible de lire le fichier $licenseFile"];
    }
    
    // Si le fichier est vide, retourner un tableau vide
    if (trim($content) === '' || trim($content) === '{}') {
        return [];
    }
    
    // Décoder le JSON
    $licenses = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Tentative de réparation en cas d'erreur d'encodage
        $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');
        $licenses = json_decode($content, true);
        
        // Si toujours une erreur, créer un nouveau fichier
        if (json_last_error() !== JSON_ERROR_NONE) {
            file_put_contents($licenseFile, '{}');
            return [];
        }
    }
    
    return is_array($licenses) ? $licenses : [];
}

// Fonction pour sauvegarder les licences
function saveLicenses($licenses, $licenseFile) {
    // Vérifier si le répertoire existe
    $directory = dirname($licenseFile);
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0777, true)) {
            return ['status' => 'error', 'message' => "Erreur: Impossible de créer le répertoire $directory"];
        }
    }
    
    // Vérifier si le répertoire est accessible en écriture
    if (!is_writable($directory)) {
        // Essayer de modifier les permissions
        chmod($directory, 0777);
        if (!is_writable($directory)) {
            return ['status' => 'error', 'message' => "Erreur: Le répertoire $directory n'est pas accessible en écriture"];
        }
    }
    
    // Sauvegarder le fichier avec encodage UTF-8 explicite
    $json = json_encode($licenses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['status' => 'error', 'message' => "Erreur d'encodage JSON: " . json_last_error_msg()];
    }
    
    $result = file_put_contents($licenseFile, $json, LOCK_EX);
    if ($result === false) {
        return ['status' => 'error', 'message' => "Erreur: Impossible d'écrire dans le fichier $licenseFile"];
    }
    
    return ['status' => 'success'];
}

// Fonction pour créer une nouvelle licence
function createLicense($client, $email, $expiryDays, $prefix, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    if (isset($licenses['status']) && $licenses['status'] === 'error') {
        return $licenses; // Retourner l'erreur
    }
    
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
    $saveResult = saveLicenses($licenses, $licenseFile);
    if ($saveResult['status'] === 'success') {
        return [
            'status' => 'success',
            'license' => $licenseKey,
            'message' => 'Licence créée avec succès'
        ];
    } else {
        return $saveResult;
    }
}

// Fonction pour mettre à jour le statut d'une licence
function updateLicenseStatus($licenseKey, $status, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    if (isset($licenses['status']) && $licenses['status'] === 'error') {
        return $licenses; // Retourner l'erreur
    }
    
    // Vérifier si la licence existe
    if (!isset($licenses[$licenseKey])) {
        return ['status' => 'error', 'message' => 'Licence non trouvée'];
    }
    
    // Mettre à jour le statut
    $licenses[$licenseKey]['status'] = $status;
    
    // Sauvegarder les licences
    return saveLicenses($licenses, $licenseFile);
}

// Fonction pour prolonger une licence
function extendLicense($licenseKey, $days, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    if (isset($licenses['status']) && $licenses['status'] === 'error') {
        return $licenses; // Retourner l'erreur
    }
    
    // Vérifier si la licence existe
    if (!isset($licenses[$licenseKey])) {
        return ['status' => 'error', 'message' => 'Licence non trouvée'];
    }
    
    // Calculer la nouvelle date d'expiration
    $currentExpiry = $licenses[$licenseKey]['expires'];
    $newExpiry = date('Y-m-d H:i:s', strtotime($currentExpiry . " +$days days"));
    
    // Mettre à jour la date d'expiration
    $licenses[$licenseKey]['expires'] = $newExpiry;
    
    // Sauvegarder les licences
    return saveLicenses($licenses, $licenseFile);
}

// Fonction pour supprimer une licence
function deleteLicense($licenseKey, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    if (isset($licenses['status']) && $licenses['status'] === 'error') {
        return $licenses; // Retourner l'erreur
    }
    
    // Vérifier si la licence existe
    if (!isset($licenses[$licenseKey])) {
        return ['status' => 'error', 'message' => 'Licence non trouvée'];
    }
    
    // Supprimer la licence
    unset($licenses[$licenseKey]);
    
    // Sauvegarder les licences
    return saveLicenses($licenses, $licenseFile);
}

// Fonction pour obtenir les détails d'une licence
function getLicenseDetails($licenseKey, $licenseFile) {
    // Charger les licences existantes
    $licenses = loadLicenses($licenseFile);
    if (isset($licenses['status']) && $licenses['status'] === 'error') {
        return $licenses; // Retourner l'erreur
    }
    
    // Vérifier si la licence existe
    if (!isset($licenses[$licenseKey])) {
        return ['status' => 'error', 'message' => 'Licence non trouvée'];
    }
    
    // Retourner les détails de la licence
    return [
        'status' => 'success',
        'license' => [
            'key' => $licenseKey,
            'client' => $licenses[$licenseKey]['client'],
            'email' => $licenses[$licenseKey]['email'],
            'status' => $licenses[$licenseKey]['status'],
            'created' => $licenses[$licenseKey]['created'],
            'expires' => $licenses[$licenseKey]['expires'],
            'domains' => $licenses[$licenseKey]['domains'],
            'ips' => $licenses[$licenseKey]['ips'],
            'last_check' => $licenses[$licenseKey]['last_check'],
            'check_count' => $licenses[$licenseKey]['check_count']
        ]
    ];
}

// Variables pour le traitement des actions
$message = '';
$licensesList = [];

// Traitement des actions si connecté
if ($isLoggedIn) {
    // Récupérer la liste des licences
    $licensesList = loadLicenses(LICENSE_FILE);
    if (isset($licensesList['status']) && $licensesList['status'] === 'error') {
        $message = $licensesList['message'];
        $licensesList = [];
    }
    
    // Créer une nouvelle licence
    if (isset($_POST['create_license']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Vérification du jeton CSRF - temporairement désactivée pour le débogage
        // if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        //     $message = 'Erreur : Jeton de sécurité invalide. Veuillez réessayer.';
        // } else {
            // Débogage - enregistrer les données du formulaire
            $debug_info = "POST reçu: " . print_r($_POST, true);
            file_put_contents(__DIR__ . '/data/debug.log', $debug_info, FILE_APPEND);
            
            $client = isset($_POST['client']) ? $_POST['client'] : 'Client';
            $email = isset($_POST['email']) ? $_POST['email'] : '';
            $expiryDays = isset($_POST['expiry_days']) ? intval($_POST['expiry_days']) : 365;
            $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
            
            if (empty($client) || $quantity < 1 || $expiryDays < 1) {
                $message = 'Erreur : Veuillez remplir tous les champs obligatoires correctement.';
            } else {
                $generatedLicenses = [];
                
                for ($i = 0; $i < $quantity; $i++) {
                    $result = createLicense($client, $email, $expiryDays, LICENSE_PREFIX, LICENSE_FILE);
                    
                    if ($result['status'] === 'success') {
                        $generatedLicenses[] = $result['license'];
                    }
                }
                
                if (!empty($generatedLicenses)) {
                    $message = 'Licence(s) créée(s) avec succès : ' . implode(', ', $generatedLicenses);
                    
                    // Rafraîchir la liste des licences
                    $licensesList = loadLicenses(LICENSE_FILE);
                    if (isset($licensesList['status']) && $licensesList['status'] === 'error') {
                        $message .= ' Mais erreur lors du rafraîchissement : ' . $licensesList['message'];
                        $licensesList = [];
                    }
                    
                    // Régénérer le jeton CSRF pour éviter la double soumission
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_token'];
                } else {
                    $message = 'Erreur : Aucune licence n\'a pu être créée.';
                }
            }
        // }
    }
    
    // Mettre à jour le statut d'une licence
    if (isset($_POST['update_license']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Vérification du jeton CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $message = 'Erreur : Jeton de sécurité invalide. Veuillez réessayer.';
        } else {
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            $status = isset($_POST['status']) ? $_POST['status'] : '';
            
            if (empty($licenseKey) || empty($status)) {
                $message = 'Erreur : Paramètres manquants.';
            } else {
                $result = updateLicenseStatus($licenseKey, $status, LICENSE_FILE);
                
                if ($result['status'] === 'success') {
                    $message = 'Statut de la licence mis à jour avec succès.';
                    
                    // Rafraîchir la liste des licences
                    $licensesList = loadLicenses(LICENSE_FILE);
                    if (isset($licensesList['status']) && $licensesList['status'] === 'error') {
                        $message .= ' Mais erreur lors du rafraîchissement : ' . $licensesList['message'];
                        $licensesList = [];
                    }
                } else {
                    $message = 'Erreur : ' . ($result['message'] ?? 'Erreur inconnue');
                }
            }
        }
    }
    
    // Allonger la durée d'une licence
    if (isset($_POST['extend_license']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Vérification du jeton CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $message = 'Erreur : Jeton de sécurité invalide. Veuillez réessayer.';
        } else {
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            $extendDays = isset($_POST['extend_days']) ? intval($_POST['extend_days']) : 0;
            
            if (empty($licenseKey) || $extendDays <= 0) {
                $message = 'Erreur : Paramètres manquants ou invalides.';
            } else {
                $result = extendLicense($licenseKey, $extendDays, LICENSE_FILE);
                
                if ($result['status'] === 'success') {
                    $message = 'Durée de la licence prolongée avec succès.';
                    
                    // Rafraîchir la liste des licences
                    $licensesList = loadLicenses(LICENSE_FILE);
                    if (isset($licensesList['status']) && $licensesList['status'] === 'error') {
                        $message .= ' Mais erreur lors du rafraîchissement : ' . $licensesList['message'];
                        $licensesList = [];
                    }
                } else {
                    $message = 'Erreur : ' . ($result['message'] ?? 'Erreur inconnue');
                }
            }
        }
    }
    
    // Supprimer une licence
    if (isset($_POST['delete_license']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Vérification du jeton CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $message = 'Erreur : Jeton de sécurité invalide. Veuillez réessayer.';
        } else {
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            
            if (empty($licenseKey)) {
                $message = 'Erreur : Licence non spécifiée.';
            } else {
                $result = deleteLicense($licenseKey, LICENSE_FILE);
                
                if ($result['status'] === 'success') {
                    $message = 'Licence supprimée avec succès.';
                    
                    // Rafraîchir la liste des licences
                    $licensesList = loadLicenses(LICENSE_FILE);
                    if (isset($licensesList['status']) && $licensesList['status'] === 'error') {
                        $message .= ' Mais erreur lors du rafraîchissement : ' . $licensesList['message'];
                        $licensesList = [];
                    }
                } else {
                    $message = 'Erreur : ' . ($result['message'] ?? 'Erreur inconnue');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Licences</title>
    <style>
        :root {
            --bg-color: #121212;
            --card-bg: #1e1e1e;
            --text-color: #e0e0e0;
            --text-muted: #a0a0a0;
            --border-color: #333;
            --primary-color: #5d5dff;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #3498db;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        h1, h2, h3 {
            color: var(--text-color);
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .card {
            background-color: var(--card-bg);
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid var(--border-color);
        }
        
        .form-row {
            margin-bottom: 20px;
        }
        
        .form-row label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-muted);
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            background-color: #2d2d2d;
            color: var(--text-color);
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(93, 93, 255, 0.2);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 20px;
            border: 1px solid var(--border-color);
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        th {
            background-color: #252525;
            font-weight: 600;
            color: var(--text-color);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr {
            background-color: var(--card-bg);
            transition: background-color 0.2s;
        }
        
        tr:hover {
            background-color: #252525;
        }
        
        .message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            font-size: 15px;
        }
        
        .success {
            background-color: rgba(46, 204, 113, 0.15);
            border-left: 4px solid var(--success-color);
            color: #2ecc71;
        }
        
        .error {
            background-color: rgba(231, 76, 60, 0.15);
            border-left: 4px solid var(--danger-color);
            color: #e74c3c;
        }
        
        .warning {
            background-color: rgba(243, 156, 18, 0.15);
            border-left: 4px solid var(--warning-color);
            color: #f39c12;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            margin-right: 10px;
            margin-bottom: 10px;
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }
        
        .btn-danger {
            background-color: var(--danger-color);
        }
        
        .btn-success {
            background-color: var(--success-color);
        }
        
        .btn-warning {
            background-color: var(--warning-color);
        }
        
        .btn-info {
            background-color: var(--info-color);
        }
        
        .btn-secondary {
            background-color: #4a4a4a;
        }
        
        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .license-actions {
            display: flex;
            gap: 8px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 10;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background-color: var(--card-bg);
            margin: 10% auto;
            padding: 25px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            width: 400px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            animation: modalFadeIn 0.3s;
        }
        
        @keyframes modalFadeIn {
            from {opacity: 0; transform: translateY(-20px);}
            to {opacity: 1; transform: translateY(0);}
        }
        
        .close {
            color: var(--text-muted);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .close:hover {
            color: var(--text-color);
        }
        
        .tabs {
            display: flex;
            margin-bottom: 25px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .tab {
            padding: 12px 20px;
            cursor: pointer;
            margin-right: 5px;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            transition: all 0.3s;
            color: var(--text-muted);
        }
        
        .tab:hover {
            color: var(--text-color);
        }
        
        .tab.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .status-active {
            background-color: rgba(46, 204, 113, 0.15);
            color: var(--success-color);
        }
        
        .status-inactive {
            background-color: rgba(243, 156, 18, 0.15);
            color: var(--warning-color);
        }
        
        .status-expired {
            background-color: rgba(231, 76, 60, 0.15);
            color: var(--danger-color);
        }
        
        .copy-btn {
            cursor: pointer;
            color: var(--primary-color);
            margin-left: 8px;
            transition: color 0.2s;
        }
        
        .copy-btn:hover {
            color: var(--text-color);
        }
        
        .license-key {
            font-family: monospace;
            background-color: #252525;
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
            word-break: break-all;
            border: 1px solid var(--border-color);
        }
        
        .login-form {
            max-width: 400px;
            margin: 100px auto;
        }
        
        .text-center {
            text-align: center;
        }
        
        .mb-4 {
            margin-bottom: 20px;
        }
        
        .logo {
            font-size: 40px;
            margin-bottom: 20px;
            color: var(--primary-color);
        }
        
        .hint {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stats-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .stats-value {
            font-size: 36px;
            font-weight: 700;
            margin: 15px 0;
            color: var(--primary-color);
        }
        
        .stats-detail {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 10px;
        }
        
        .servers-list {
            text-align: left;
            margin-top: 10px;
            padding-left: 20px;
            max-height: 150px;
            overflow-y: auto;
            font-size: 13px;
        }
        
        details {
            margin-top: 10px;
        }
        
        summary {
            cursor: pointer;
            padding: 5px 0;
            user-select: none;
        }
        
        summary:hover {
            color: var(--text-color);
        }
        
        .show-details-btn {
            margin-top: 5px;
            font-size: 11px;
            padding: 3px 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$isLoggedIn): ?>
            <!-- Formulaire de connexion -->
            <div class="card login-form">
                <div class="text-center">
                    <div class="logo">🔑</div>
                    <h1 class="mb-4">Administration des Licences</h1>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="message error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="form-row">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" required autofocus>
                    </div>
                    <div class="form-row">
                        <button type="submit" name="login" class="btn btn-success" style="width: 100%">Connexion</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Interface d'administration -->
            <div class="nav">
                <h1>Gestion des Licences</h1>
                <a href="?logout=1" class="btn btn-danger">Déconnexion</a>
            </div>
            
            <?php 
            // Débogage - Afficher les variables POST pour voir si le formulaire est soumis
            if (!empty($_POST)) {
                echo '<div style="background-color: #ffd; padding: 10px; margin-bottom: 15px; border: 1px solid #dda;">';
                echo '<h3>Données POST reçues:</h3>';
                echo '<pre>' . htmlspecialchars(print_r($_POST, true)) . '</pre>';
                echo '</div>';
            }
            ?>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo strpos($message, 'Erreur') === 0 ? 'error' : 'success'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                    <?php if (strpos($message, 'JSON') !== false): ?>
                        <p>Détails: <?php echo json_last_error_msg(); ?></p>
                        <p>Essayez de recharger la page pour résoudre ce problème.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="tabs">
                <div class="tab active" data-tab="generate">Générer des licences</div>
                <div class="tab" data-tab="manage">Gérer les licences</div>
                <div class="tab" data-tab="stats">Statistiques</div>
            </div>
            
            <!-- Onglet Générer des licences -->
            <div id="generate-tab" class="tab-content active">
                <div class="card">
                    <h2>Générer des licences</h2>
                    <div class="form-section">
                        <h2>Créer une Licence</h2>
                        <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>" id="create-license-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <div class="form-row">
                                <label for="client">Nom du Client</label>
                                <input type="text" id="client" name="client" value="Client" required>
                            </div>
                            
                            <div class="form-row">
                                <label for="email">Email (facultatif)</label>
                                <input type="email" id="email" name="email">
                                <div class="hint">Laisser vide si pas nécessaire</div>
                            </div>
                            
                            <div class="form-row">
                                <label for="expiry_days">Durée de validité (jours)</label>
                                <input type="number" id="expiry_days" name="expiry_days" value="365" min="1" required>
                            </div>
                            
                            <div class="form-row">
                                <label for="quantity">Nombre de licences</label>
                                <input type="number" id="quantity" name="quantity" value="1" min="1" max="50" required>
                            </div>
                            
                            <div class="form-row">
                                <input type="submit" name="create_license" value="Générer" class="btn btn-success">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Onglet Gérer les licences -->
            <div id="manage-tab" class="tab-content">
                <div class="card">
                    <h2>Licences existantes</h2>
                    
                    <?php if (empty($licensesList)): ?>
                        <p>Aucune licence trouvée.</p>
                    <?php else: ?>
                        <div id="licenses-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Licence</th>
                                        <th>Client</th>
                                        <th>Statut</th>
                                        <th>Serveurs</th>
                                        <th>Création</th>
                                        <th>Expiration</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($licensesList as $key => $license): ?>
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars($key); ?>
                                                <span class="copy-btn" data-license="<?php echo htmlspecialchars($key); ?>" title="Copier">📋</span>
                                            </td>
                                            <td><?php echo htmlspecialchars($license['client']); ?></td>
                                            <td>
                                                <?php
                                                $statusClasses = [
                                                    'active' => 'status-active',
                                                    'inactive' => 'status-inactive',
                                                    'expired' => 'status-expired'
                                                ];
                                                $statusClass = $statusClasses[$license['status']] ?? '';
                                                ?>
                                                <span class="status-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($license['status']); ?></span>
                                            </td>
                                            <td>
                                                <?php 
                                                    // Affiche les domaines enregistrés (représentant les serveurs)
                                                    $domains = [];
                                                    $ips = [];
                                                    
                                                    if (isset($license['domains']) && is_array($license['domains'])) {
                                                        foreach ($license['domains'] as $domain) {
                                                            if ($domain != '*') {
                                                                $domains[] = $domain;
                                                            }
                                                        }
                                                    }
                                                    
                                                    if (isset($license['ips']) && is_array($license['ips'])) {
                                                        foreach ($license['ips'] as $ip) {
                                                            if ($ip != '*') {
                                                                $ips[] = $ip;
                                                            }
                                                        }
                                                    }
                                                    
                                                    echo count($domains) . ' domaine(s)<br>';
                                                    echo count($ips) . ' IP(s)';
                                                    
                                                    if (!empty($domains) || !empty($ips)) {
                                                        echo '<button class="btn btn-sm btn-info show-details-btn" data-license="' . htmlspecialchars($key) . '">Détails</button>';
                                                    }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($license['created']); ?></td>
                                            <td><?php echo htmlspecialchars($license['expires']); ?></td>
                                            <td class="license-actions">
                                                <?php if ($license['status'] === 'active'): ?>
                                                    <form method="post" action="" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="license" value="<?php echo htmlspecialchars($key); ?>">
                                                        <input type="hidden" name="status" value="inactive">
                                                        <button type="submit" name="update_license" class="btn btn-sm btn-warning" title="Mettre en pause">⏸️</button>
                                                    </form>
                                                <?php elseif ($license['status'] === 'inactive' || $license['status'] === 'expired'): ?>
                                                    <form method="post" action="" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="license" value="<?php echo htmlspecialchars($key); ?>">
                                                        <input type="hidden" name="status" value="active">
                                                        <button type="submit" name="update_license" class="btn btn-sm btn-success" title="Activer">▶️</button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-sm btn-info extend-btn" data-license="<?php echo htmlspecialchars($key); ?>" title="Prolonger">📅</button>
                                                
                                                <form method="post" action="" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette licence ?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                    <input type="hidden" name="license" value="<?php echo htmlspecialchars($key); ?>">
                                                    <button type="submit" name="delete_license" class="btn btn-sm btn-danger" title="Supprimer">🗑️</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Onglet Statistiques -->
            <div id="stats-tab" class="tab-content">
                <div class="card">
                    <h2>Statistiques</h2>
                    <div style="text-align: right; margin-bottom: 15px;">
                        <button id="refresh-stats" class="btn btn-sm btn-info">Rafraîchir les statistiques</button>
                    </div>
                    
                    <?php
                    // Préparation des statistiques
                    $totalLicenses = count($licensesList);
                    $activeLicenses = 0;
                    $expiredLicenses = 0;
                    $inactiveLicenses = 0;
                    $uniqueDomains = [];
                    $uniqueIPs = [];
                    $totalChecks = 0;
                    
                    foreach ($licensesList as $license) {
                        // Compter par statut
                        if ($license['status'] === 'active') {
                            $activeLicenses++;
                        } elseif ($license['status'] === 'expired') {
                            $expiredLicenses++;
                        } elseif ($license['status'] === 'inactive') {
                            $inactiveLicenses++;
                        }
                        
                        // Collecter les domaines et IPs
                        if (isset($license['domains']) && is_array($license['domains'])) {
                            foreach ($license['domains'] as $domain) {
                                if ($domain !== '*') {
                                    $uniqueDomains[$domain] = true;
                                }
                            }
                        }
                        
                        if (isset($license['ips']) && is_array($license['ips'])) {
                            foreach ($license['ips'] as $ip) {
                                if ($ip !== '*') {
                                    $uniqueIPs[$ip] = true;
                                }
                            }
                        }
                        
                        // Compteur de vérifications
                        if (isset($license['check_count'])) {
                            $totalChecks += $license['check_count'];
                        }
                    }
                    ?>
                    
                    <div class="stats-grid">
                        <div class="stats-card">
                            <h3>Licences</h3>
                            <div class="stats-value"><?php echo $totalLicenses; ?></div>
                            <div class="stats-detail">
                                <span class="status-badge status-active"><?php echo $activeLicenses; ?> actives</span>
                                <span class="status-badge status-inactive"><?php echo $inactiveLicenses; ?> inactives</span>
                                <span class="status-badge status-expired"><?php echo $expiredLicenses; ?> expirées</span>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <h3>Serveurs</h3>
                            <div class="stats-value"><?php echo count($uniqueDomains); ?></div>
                            <div class="stats-detail">
                                <?php if (!empty($uniqueDomains)): ?>
                                <details>
                                    <summary>Liste des domaines</summary>
                                    <ul class="servers-list">
                                        <?php foreach (array_keys($uniqueDomains) as $domain): ?>
                                            <li><?php echo htmlspecialchars($domain); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                                <?php else: ?>
                                <p>Aucun domaine enregistré</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <h3>Adresses IP</h3>
                            <div class="stats-value"><?php echo count($uniqueIPs); ?></div>
                            <div class="stats-detail">
                                <?php if (!empty($uniqueIPs)): ?>
                                <details>
                                    <summary>Liste des IPs</summary>
                                    <ul class="servers-list">
                                        <?php foreach (array_keys($uniqueIPs) as $ip): ?>
                                            <li><?php echo htmlspecialchars($ip); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                                <?php else: ?>
                                <p>Aucune IP enregistrée</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <h3>Vérifications</h3>
                            <div class="stats-value"><?php echo $totalChecks; ?></div>
                            <div class="stats-detail">
                                <p>Nombre total de vérifications de licence</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Modal pour prolonger une licence -->
            <div id="extend-modal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h3>Prolonger la licence</h3>
                    <form method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" id="extend-license" name="license" value="">
                        <div class="form-row">
                            <label for="extend-days">Nombre de jours</label>
                            <input type="number" id="extend-days" name="extend_days" value="30" min="1" required>
                        </div>
                        <div class="form-row">
                            <button type="submit" name="extend_license" class="btn btn-success">Prolonger</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Modal pour afficher les détails d'une licence -->
            <div id="details-modal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h3>Détails des serveurs</h3>
                    <div id="server-details-content">
                        <!-- Le contenu sera rempli dynamiquement par JavaScript -->
                    </div>
                </div>
            </div>
            
            <script>
                // Gestion des onglets
                document.querySelectorAll('.tab').forEach(tab => {
                    tab.addEventListener('click', function() {
                        // Supprimer la classe active de tous les onglets
                        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                        
                        // Ajouter la classe active à l'onglet cliqué
                        this.classList.add('active');
                        document.getElementById(this.dataset.tab + '-tab').classList.add('active');
                    });
                });
                
                // Gestion de la copie des licences
                document.querySelectorAll('.copy-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const license = this.dataset.license;
                        navigator.clipboard.writeText(license).then(() => {
                            this.textContent = '✓';
                            setTimeout(() => { this.textContent = '📋'; }, 2000);
                        });
                    });
                });
                
                // Gestion du modal pour prolonger les licences
                const extendModal = document.getElementById('extend-modal');
                const detailsModal = document.getElementById('details-modal');
                const closeBtns = document.querySelectorAll('.close');
                
                document.querySelectorAll('.extend-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        document.getElementById('extend-license').value = this.dataset.license;
                        extendModal.style.display = 'block';
                    });
                });
                
                // Gestion du modal pour afficher les détails des serveurs
                document.querySelectorAll('.show-details-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const license = this.dataset.license;
                        // Récupérer les détails de la licence via une requête AJAX
                        fetch('verify.php?action=details', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `password=<?php echo ADMIN_PASSWORD; ?>&license=${license}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                // Remplir le contenu du modal
                                const detailsContent = document.getElementById('server-details-content');
                                const license = data.license;
                                
                                let html = `<h4>Licence: ${license.key}</h4>`;
                                
                                // Domaines
                                html += '<h5>Domaines enregistrés:</h5>';
                                if (license.domains && license.domains.length > 0) {
                                    html += '<ul>';
                                    license.domains.forEach(domain => {
                                        if (domain !== '*') {
                                            html += `<li>${domain}</li>`;
                                        }
                                    });
                                    html += '</ul>';
                                } else {
                                    html += '<p>Aucun domaine spécifique enregistré</p>';
                                }
                                
                                // IPs
                                html += '<h5>Adresses IP enregistrées:</h5>';
                                if (license.ips && license.ips.length > 0) {
                                    html += '<ul>';
                                    license.ips.forEach(ip => {
                                        if (ip !== '*') {
                                            html += `<li>${ip}</li>`;
                                        }
                                    });
                                    html += '</ul>';
                                } else {
                                    html += '<p>Aucune IP spécifique enregistrée</p>';
                                }
                                
                                // Historique des vérifications
                                html += `<h5>Historique des vérifications:</h5>`;
                                if (license.check_info && license.check_info.length > 0) {
                                    html += '<div style="max-height: 300px; overflow-y: auto;">';
                                    html += '<table style="width: 100%; font-size: 12px;">';
                                    html += '<thead><tr><th>Date</th><th>Domaine</th><th>IP</th><th>Appareil</th></tr></thead>';
                                    html += '<tbody>';
                                    
                                    license.check_info.forEach(check => {
                                        const userAgent = check.user_agent || 'Inconnu';
                                        const isMobile = userAgent.includes('Mobile') ? 'Mobile' : 'Desktop';
                                        
                                        html += `<tr>
                                            <td>${check.date || 'Inconnu'}</td>
                                            <td>${check.domain || 'Inconnu'}</td>
                                            <td>${check.ip || 'Inconnu'}</td>
                                            <td>${isMobile}</td>
                                        </tr>`;
                                    });
                                    
                                    html += '</tbody></table>';
                                    html += '</div>';
                                } else {
                                    html += `<p>Aucun historique disponible</p>`;
                                }
                                
                                // Informations supplémentaires
                                html += `<h5>Dernière vérification:</h5>`;
                                html += `<p>${license.last_check || 'Jamais'}</p>`;
                                
                                html += `<h5>Nombre de vérifications:</h5>`;
                                html += `<p>${license.check_count || 0}</p>`;
                                
                                // Analyse technique
                                if (license.check_info && license.check_info.length > 0) {
                                    html += `<h5>Analyse technique de la dernière connexion:</h5>`;
                                    const lastCheck = license.check_info[license.check_info.length - 1];
                                    
                                    html += `<div class="tech-details">`;
                                    html += `<p><strong>User Agent:</strong> ${lastCheck.user_agent || 'Inconnu'}</p>`;
                                    html += `<p><strong>Referer:</strong> ${lastCheck.referer || 'Inconnu'}</p>`;
                                    
                                    // Obtenir des informations sur l'IP
                                    if (lastCheck.ip) {
                                        html += `<p><strong>Recherche IP:</strong> <a href="https://whatismyipaddress.com/ip/${lastCheck.ip}" target="_blank">Détails de l'IP ${lastCheck.ip}</a></p>`;
                                    }
                                    
                                    // Obtenir des informations sur le domaine
                                    if (lastCheck.domain) {
                                        html += `<p><strong>Whois:</strong> <a href="https://who.is/whois/${lastCheck.domain}" target="_blank">Whois de ${lastCheck.domain}</a></p>`;
                                        html += `<p><strong>Site web:</strong> <a href="http://${lastCheck.domain}" target="_blank">Visiter ${lastCheck.domain}</a></p>`;
                                    }
                                    
                                    html += `</div>`;
                                }
                                
                                detailsContent.innerHTML = html;
                                detailsModal.style.display = 'block';
                            } else {
                                alert('Erreur: ' + (data.message || 'Impossible de récupérer les détails'));
                            }
                        })
                        .catch(error => {
                            console.error('Erreur:', error);
                            alert('Erreur: Impossible de récupérer les détails du serveur');
                        });
                    });
                });
                
                closeBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        extendModal.style.display = 'none';
                        detailsModal.style.display = 'none';
                    });
                });
                
                window.addEventListener('click', function(event) {
                    if (event.target === extendModal) {
                        extendModal.style.display = 'none';
                    }
                    if (event.target === detailsModal) {
                        detailsModal.style.display = 'none';
                    }
                });
                
                // Ajouter ici le code JavaScript pour le bouton de rafraîchissement
                document.getElementById('refresh-stats').addEventListener('click', function() {
                    // Afficher un indicateur de chargement
                    this.innerHTML = 'Rafraîchissement...';
                    this.disabled = true;
                    
                    // Recharger la page pour mettre à jour les statistiques
                    location.reload();
                });
                
                // Désactiver la resoumission du formulaire lors du rafraîchissement
                if (window.history.replaceState) {
                    window.history.replaceState(null, null, window.location.href);
                }
                
                // Version simplifiée de la gestion du formulaire
                document.getElementById('create-license-form').addEventListener('submit', function(e) {
                    console.log('Formulaire soumis');
                    return true; // Permettre la soumission normale
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html> 